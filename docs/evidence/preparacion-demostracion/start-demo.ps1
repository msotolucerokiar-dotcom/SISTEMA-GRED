param([switch]$Reset)
$ErrorActionPreference = 'Stop'
$root = (Resolve-Path (Join-Path $PSScriptRoot '../../..')).Path
$composeArgs = @('-p', 'gred-soporte-demo', '-f', (Join-Path $root 'docker-compose.yml'), '-f', (Join-Path $root 'docs/evidence/v2-phase-6-auditoria/compose.audit.yml'), '-f', (Join-Path $PSScriptRoot 'compose.demo.yml'))
$credentialFile = Join-Path $env:TEMP 'gred-soporte-demo-credentials.json'

function Invoke-DemoCompose([string[]]$Arguments) {
    & docker compose @composeArgs @Arguments
    if ($LASTEXITCODE -ne 0) { throw "docker compose exited with code $LASTEXITCODE" }
}
function New-RandomHex([int]$ByteCount) {
    $bytes = New-Object byte[] $ByteCount
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    try { $rng.GetBytes($bytes) } finally { $rng.Dispose() }
    return (($bytes | ForEach-Object { $_.ToString('x2') }) -join '')
}

$dbPassword = New-RandomHex 32
$restorePassword = New-RandomHex 32
$demoPassword = New-RandomHex 24
$env:PHASE6_DB_PASSWORD = $dbPassword
$env:PHASE6_RESTORE_PASSWORD = $restorePassword
$env:GRED_DEMO_PASSWORD = $demoPassword

try {
$existing = @(& docker compose @composeArgs ps -aq)
if ($LASTEXITCODE -ne 0) { throw 'Unable to inspect the isolated demo Compose project.' }
if ($existing.Count -gt 0 -and -not $Reset) {
    throw 'The isolated demo already has containers. Run reset-demo.ps1 to recreate its synthetic data.'
}
if ($existing.Count -gt 0) {
    Invoke-DemoCompose @('rm', '-sf', 'web', 'app', 'db')
}

    Invoke-DemoCompose @('config', '--quiet')
    Invoke-DemoCompose @('up', '-d', 'db', 'app', 'web')
    $healthy = $false
    for ($attempt = 0; $attempt -lt 60; $attempt++) {
        $state = (& docker compose @composeArgs ps --format json db | ConvertFrom-Json).Health
        if ($state -eq 'healthy') { $healthy = $true; break }
        Start-Sleep -Seconds 2
    }
    if (-not $healthy) { throw 'The isolated demo database did not become healthy.' }
    Invoke-DemoCompose @('exec', '-T', 'app', 'php', 'bin/migrate.php')
    Invoke-DemoCompose @('exec', '-T', 'app', 'php', 'docs/evidence/v2-phase-6-auditoria/seed-audit-data.php', '100')

    $securePassword = ConvertTo-SecureString $demoPassword -AsPlainText -Force
    $record = [ordered]@{
        url = 'http://localhost:18089'
        passwordProtectedForCurrentWindowsUser = ($securePassword | ConvertFrom-SecureString)
        accounts = @(
            @{ role = 'Responsable CSI'; email = 'phase6.manager@example.invalid' },
            @{ role = 'Locador CSI'; email = 'phase6.technician01@example.invalid' },
            @{ role = 'Practicante CSI'; email = 'phase6.intern05@example.invalid' },
            @{ role = 'Trabajador GRED'; email = 'phase6.worker01@example.invalid' }
        )
        credentialNote = 'Synthetic-only demo. Password encrypted with Windows DPAPI for the current user.'
    }
    $record | ConvertTo-Json -Depth 4 | Set-Content -LiteralPath $credentialFile -Encoding utf8
    $identity = [Security.Principal.WindowsIdentity]::GetCurrent().Name
    & icacls.exe $credentialFile /inheritance:r /grant:r "$($identity):(F)" | Out-Null
    if ($LASTEXITCODE -ne 0) { throw 'Could not restrict the local demo credential file ACL.' }
    Write-Output 'Demo started at http://localhost:18089 with 100 synthetic requests.'
    Write-Output "Credentials are encrypted for the current Windows user at: $credentialFile"
    Write-Output 'Run show-demo-credentials.ps1 locally to reveal the generated synthetic password.'
} finally {
    Remove-Item Env:PHASE6_DB_PASSWORD, Env:PHASE6_RESTORE_PASSWORD, Env:GRED_DEMO_PASSWORD -ErrorAction SilentlyContinue
    $dbPassword = $null
    $restorePassword = $null
    $demoPassword = $null
}
