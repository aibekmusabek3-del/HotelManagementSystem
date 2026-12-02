$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
function Assert-Exit([string]$message) { if ($LASTEXITCODE -ne 0) { throw "$message (exit $LASTEXITCODE)" } }
if (-not (Test-Path 'backend/tests/Feature/AcceptanceAuditTest.php')) { throw 'Audit patch missing' }
if (-not (Test-Path '.env') -or -not (Select-String -Path '.env' -Pattern '^APP_ENV=local\s*$' -Quiet)) { throw 'Local .env required; production is not supported' }
New-Item -ItemType Directory -Force evidence | Out-Null
docker compose config --quiet
Assert-Exit 'Compose config failed'
docker compose build backend frontend
Assert-Exit 'Build failed'
docker compose up -d --no-deps --no-build --force-recreate --wait --wait-timeout 180 backend queue frontend
Assert-Exit 'Container start failed'
docker compose exec -T nginx nginx -t
Assert-Exit 'Nginx config failed'
docker compose up -d --no-deps --no-build --force-recreate --wait --wait-timeout 60 nginx
Assert-Exit 'Nginx restart failed'
Start-Sleep -Seconds 12
$r=Invoke-RestMethod 'http://localhost:8080/api/v1/health' -TimeoutSec 15
if ($r.success -ne $true -or $r.database -ne 'ok') { throw 'Health check failed' }
$r | ConvertTo-Json
docker compose ps
# TestCase and phpunit.xml additionally enforce the isolated MySQL database.
# Native stderr on PowerShell 5.1 must not stop the pipeline before exit code capture.
$oldPreference=$ErrorActionPreference
try {
    $ErrorActionPreference='Continue'
    docker compose exec -T -e APP_ENV=testing -e DB_DATABASE=hotel_management_test backend php artisan test --display-warnings 2>&1 | Tee-Object -FilePath evidence/audit-tests.txt
    $testExit=$LASTEXITCODE
} finally { $ErrorActionPreference=$oldPreference }
Write-Host "Pest exit code: $testExit"
if ($testExit -ne 0) { throw 'Audit tests failed; see evidence/audit-tests.txt' }
docker compose exec -T backend php artisan queue:failed
Assert-Exit 'Queue check failed'
Write-Host 'Audit suite passed. Remaining browser, real notification and final review checks are separate.'
