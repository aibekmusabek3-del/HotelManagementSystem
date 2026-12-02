$ErrorActionPreference = 'Stop'
Set-Location (Join-Path $PSScriptRoot '..')
function Assert-Exit([string]$message) { if ($LASTEXITCODE -ne 0) { throw "$message (exit $LASTEXITCODE)" } }
if (-not (Test-Path .env)) { & (Join-Path $PSScriptRoot 'init.ps1') }
if (-not (Select-String -Path .env -Pattern '^APP_ENV=local\s*$' -Quiet)) { throw 'Acceptance requires local environment' }
docker compose config --quiet
Assert-Exit 'Compose validation failed'
docker compose up -d --build --wait
Assert-Exit 'Build/start failed'
docker compose exec -T backend php artisan db:seed --force
Assert-Exit 'Demo seed failed'
$r = Invoke-RestMethod 'http://localhost:8080/api/v1/health' -TimeoutSec 15
if ($r.success -ne $true -or $r.application -ne 'Hotel Management System' -or $r.database -ne 'ok') { throw 'Health failed' }
$r | ConvertTo-Json
docker compose exec -T -e APP_ENV=testing -e DB_DATABASE=hotel_management_test backend php artisan migrate:fresh --seed --force
Assert-Exit 'Isolated test migration failed'
docker compose exec -T -e APP_ENV=testing -e DB_DATABASE=hotel_management_test backend php artisan test
Assert-Exit 'Pest failed'
python scripts/concurrency.py --confirm-dev
Assert-Exit 'MySQL concurrency HTTP test failed'
Write-Host 'Automated subset passed. Check browser flows, k6, TLS, and backup/restore separately in ACCEPTANCE.md.'
