$ErrorActionPreference = 'Stop'
$credentialFile = Join-Path $env:TEMP 'gred-soporte-demo-credentials.json'
if (-not (Test-Path -LiteralPath $credentialFile)) { throw 'No local demo credentials file found. Run start-demo.ps1 first.' }
$record = Get-Content -Raw -LiteralPath $credentialFile | ConvertFrom-Json
$secure = ConvertTo-SecureString $record.passwordProtectedForCurrentWindowsUser
$password = [Net.NetworkCredential]::new('', $secure).Password
Write-Output "URL: $($record.url)"
foreach ($account in $record.accounts) { Write-Output "$($account.role): $($account.email)" }
Write-Output "Synthetic password: $password"
$password = $null
