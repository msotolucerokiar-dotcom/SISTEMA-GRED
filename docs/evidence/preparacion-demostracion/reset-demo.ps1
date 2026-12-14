$ErrorActionPreference = 'Stop'
& (Join-Path $PSScriptRoot 'start-demo.ps1') -Reset
if ($LASTEXITCODE -and $LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
