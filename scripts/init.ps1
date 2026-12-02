$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
if (Test-Path .env) { throw '.env already exists; not overwriting' }
$rng = [System.Security.Cryptography.RandomNumberGenerator]::Create()
function New-Secret([int]$n, [switch]$Base64) {
    $bytes = New-Object byte[] $n
    $rng.GetBytes($bytes)
    if ($Base64) { return [Convert]::ToBase64String($bytes) }
    return ([BitConverter]::ToString($bytes)).Replace('-', '').ToLowerInvariant()
}
$content = [IO.File]::ReadAllText((Join-Path (Get-Location) '.env.example'))
$content = $content -replace '(?m)^APP_KEY=$', ('APP_KEY=base64:' + (New-Secret 32 -Base64))
$content = $content -replace '(?m)^DB_PASSWORD=$', ('DB_PASSWORD=' + (New-Secret 24))
$content = $content -replace '(?m)^DB_ROOT_PASSWORD=$', ('DB_ROOT_PASSWORD=' + (New-Secret 24))
$content = $content -replace '(?m)^DEMO_PASSWORD=$', ('DEMO_PASSWORD=' + (New-Secret 12))
$content = $content -replace '(?m)^PAYMENT_WEBHOOK_SECRET=$', ('PAYMENT_WEBHOOK_SECRET=' + (New-Secret 32))
[IO.File]::WriteAllText((Join-Path (Get-Location) '.env'), $content, [Text.UTF8Encoding]::new($false))
$rng.Dispose()
Write-Host 'Created .env; demo password is in DEMO_PASSWORD.'
