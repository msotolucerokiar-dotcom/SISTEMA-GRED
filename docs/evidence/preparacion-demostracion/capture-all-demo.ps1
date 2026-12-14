$ErrorActionPreference = 'Stop'
$folder = $PSScriptRoot
$credentialFile = Join-Path $env:TEMP 'gred-soporte-demo-credentials.json'
if (-not (Test-Path -LiteralPath $credentialFile)) { throw 'No demo credentials file found. Run start-demo.ps1 first.' }
$record = Get-Content -Raw -LiteralPath $credentialFile | ConvertFrom-Json
$secure = ConvertTo-SecureString $record.passwordProtectedForCurrentWindowsUser
$password = [Net.NetworkCredential]::new('', $secure).Password
$profiles = @(
    @{ role='worker'; email='phase6.worker01@example.invalid'; code='CSI-2026-800001'; task='1' },
    @{ role='csi_manager'; email='phase6.manager@example.invalid'; code='CSI-2026-800051'; task='1' },
    @{ role='technician'; email='phase6.technician01@example.invalid'; code='CSI-2026-800051'; task='1' },
    @{ role='intern'; email='phase6.intern05@example.invalid'; code='CSI-2026-800050'; task='1' }
)
try {
    foreach ($profile in $profiles) {
        $env:PHASE6_ORIGIN = 'http://127.0.0.1:18089'
        $env:PHASE6_ROLE = $profile.role
        $env:PHASE6_EMAIL = $profile.email
        $env:PHASE6_PASSWORD = $password
        $env:PHASE6_REQUEST_CODE = $profile.code
        $env:PHASE6_TASK_ID = $profile.task
        $output = & node (Join-Path $folder 'capture-demo-authenticated.cjs') 2>&1
        $exitCode = $LASTEXITCODE
        $output | Set-Content -LiteralPath (Join-Path $folder "visual-$($profile.role)-run.txt") -Encoding utf8
        if ($exitCode -ne 0) {
            $output | Write-Output
            throw "Authenticated Edge capture failed for role $($profile.role) (exit $exitCode)."
        }
        $inspectionPath = Join-Path $folder "visual/$($profile.role)/inspection.json"
        $inspection = Get-Content -Raw -LiteralPath $inspectionPath | ConvertFrom-Json
        $overflowCount = @($inspection.observations | Where-Object horizontalOverflow).Count
        $cspCount = @($inspection.diagnostics.cspViolations).Count
        $consoleCount = @($inspection.diagnostics.consoleErrors).Count
        $forbiddenCount = @($inspection.diagnostics.httpErrors | Where-Object { $_.status -eq 403 }).Count
        Write-Output "$($profile.role): $($inspection.observations.Count) route/viewport observations; overflow=$overflowCount; CSP=$cspCount; console=$consoleCount; expected403=$forbiddenCount."
    }
} finally {
    Remove-Item Env:PHASE6_ORIGIN,Env:PHASE6_ROLE,Env:PHASE6_EMAIL,Env:PHASE6_PASSWORD,Env:PHASE6_REQUEST_CODE,Env:PHASE6_TASK_ID -ErrorAction SilentlyContinue
    $password = $null
}
