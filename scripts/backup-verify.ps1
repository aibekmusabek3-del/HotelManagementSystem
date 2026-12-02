$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
if (-not (Test-Path 'docker-compose.yml')) { throw 'Place this script in the project scripts directory.' }
function Invoke-Docker {
    & docker @args
    if ($LASTEXITCODE -ne 0) { throw "Docker command failed (exit $LASTEXITCODE)" }
}
$stamp = [DateTime]::UtcNow.ToString('yyyyMMddTHHmmssZ') + '_' + [Guid]::NewGuid().ToString('N').Substring(0,8)
$work = "/tmp/hotel_backup_$stamp"
$schema = "hotel_verify_$stamp"
$backup = New-Item -ItemType Directory -Path (Join-Path (Get-Location) "backups\$stamp") -Force
$localTemp = New-Item -ItemType Directory -Path (Join-Path ([IO.Path]::GetTempPath()) "hotel_backup_$stamp")
$utf8 = New-Object System.Text.UTF8Encoding($false)
$scriptPath = Join-Path $localTemp.FullName 'operation.sh'
function Send-ShellScript([string]$service, [string]$body) {
    [IO.File]::WriteAllText($scriptPath, ($body.Replace("`r`n","`n") + "`n"), $utf8)
    Invoke-Docker compose cp $scriptPath "${service}:$work/operation.sh"
    Invoke-Docker compose exec -T $service sh "$work/operation.sh" $work $schema
}
$paused = $false
try {
    Invoke-Docker compose ps
    $paused = $true
    Invoke-Docker compose stop nginx
    Invoke-Docker compose stop -t 100 queue
    Invoke-Docker compose exec -T mysql mkdir -m 700 $work
    Invoke-Docker compose exec -T backend mkdir -m 700 $work
    Send-ShellScript mysql @'
set -eu
work=$1
export MYSQL_PWD="$MYSQL_PASSWORD"
mysqldump -u "$MYSQL_USER" --single-transaction --no-tablespaces --set-gtid-purged=OFF hotel_management > "$work/database.sql"
test -s "$work/database.sql"
mysql -u "$MYSQL_USER" -N -B hotel_management -e 'SELECT COUNT(*) FROM rooms; SELECT COUNT(*) FROM bookings; SELECT COUNT(*) FROM histories;' > "$work/live-counts.txt"
'@
    Send-ShellScript backend @'
set -eu
work=$1
tar -C /var/www/hotel/storage -czf "$work/files.tar.gz" app/private
test -s "$work/files.tar.gz"
'@
    Invoke-Docker compose cp "mysql:$work/database.sql" (Join-Path $backup.FullName 'database.sql')
    Invoke-Docker compose cp "mysql:$work/live-counts.txt" (Join-Path $backup.FullName 'live-counts.txt')
    Invoke-Docker compose cp "backend:$work/files.tar.gz" (Join-Path $backup.FullName 'files.tar.gz')
    $names = @('database.sql','files.tar.gz','live-counts.txt')
    $manifest = foreach ($name in $names) {
        $file = Get-Item (Join-Path $backup.FullName $name)
        if ($file.Length -le 0) { throw "Empty backup file: $name" }
        $hash = (Get-FileHash -Algorithm SHA256 $file.FullName).Hash.ToLowerInvariant()
        "$hash  $name"
    }
    [IO.File]::WriteAllText((Join-Path $backup.FullName 'SHA256SUMS'), (($manifest -join "`n") + "`n"), $utf8)
    Write-Host "`n=== BACKUP FILES ==="
    Get-ChildItem $backup.FullName | Select-Object Name,Length | Format-Table -AutoSize
    $manifest | Write-Output
    # Restore from the Windows copies, not the original temporary files.
    Invoke-Docker compose cp (Join-Path $backup.FullName 'database.sql') "mysql:$work/restore.sql"
    Invoke-Docker compose cp (Join-Path $backup.FullName 'live-counts.txt') "mysql:$work/restore-counts.txt"
    Invoke-Docker compose cp (Join-Path $backup.FullName 'files.tar.gz') "backend:$work/restore.tar.gz"
    $expectedSql = (Get-FileHash (Join-Path $backup.FullName 'database.sql')).Hash.ToLowerInvariant()
    $expectedFiles = (Get-FileHash (Join-Path $backup.FullName 'files.tar.gz')).Hash.ToLowerInvariant()
    $expectedCounts = (Get-FileHash (Join-Path $backup.FullName 'live-counts.txt')).Hash.ToLowerInvariant()
    foreach ($pair in @(@('mysql','restore.sql',$expectedSql),@('backend','restore.tar.gz',$expectedFiles),@('mysql','restore-counts.txt',$expectedCounts))) {
        $output = Invoke-Docker compose exec -T $pair[0] sha256sum "$work/$($pair[1])"
        $actual = ($output -split '\s+')[0]
        if ($actual -ne $pair[2]) { throw "SHA256 mismatch: $($pair[1])" }
    }
    Write-Host "`n=== RESTORE VERIFICATION ==="
    Write-Host 'SHA256: PASS (all 3 copied files)'
    Send-ShellScript mysql @'
set -eu
work=$1
schema=$2
case "$schema" in hotel_verify_*) ;; *) exit 1;; esac
export MYSQL_PWD="$MYSQL_ROOT_PASSWORD"
mysql -uroot -e "CREATE DATABASE \`$schema\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
trap 'mysql -uroot -e "DROP DATABASE \`$schema\`;"' EXIT
mysql -uroot "$schema" < "$work/restore.sql"
mysql -uroot -N -B "$schema" -e 'SELECT COUNT(*) FROM rooms; SELECT COUNT(*) FROM bookings; SELECT COUNT(*) FROM histories;' > "$work/restored-counts.txt"
test "$(cat "$work/restore-counts.txt")" = "$(cat "$work/restored-counts.txt")"
{ read -r rooms; read -r bookings; read -r histories; } < "$work/restored-counts.txt"
printf "Rooms: %s\nBookings: %s\nHistories: %s\n" "$rooms" "$bookings" "$histories"
echo 'Database row counts: PASS'
'@
    Send-ShellScript backend @'
set -eu
work=$1
mkdir "$work/restored"
tar -xzf "$work/restore.tar.gz" -C "$work/restored"
test -d "$work/restored/app/private"
(cd /var/www/hotel/storage/app/private; find . -type f -exec sha256sum {} \; | sort) > "$work/source-files.txt"
(cd "$work/restored/app/private"; find . -type f -exec sha256sum {} \; | sort) > "$work/restored-files.txt"
test "$(cat "$work/source-files.txt")" = "$(cat "$work/restored-files.txt")"
echo 'Private file contents: PASS'
'@
    Write-Host 'Database and file restore verification passed.'
    Write-Host "Backup directory: $($backup.FullName)"
} finally {
    # Temporary paths are unique; never remove live storage or database volumes.
    & docker compose exec -T mysql rm -rf $work
    & docker compose exec -T backend rm -rf $work
    Remove-Item -LiteralPath $localTemp.FullName -Recurse -Force
    if ($paused) {
        & docker compose start queue nginx
        if ($LASTEXITCODE -ne 0) { Write-Warning 'Restart queue and nginx manually.' }
    }
}
Invoke-Docker compose ps
