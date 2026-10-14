$ErrorActionPreference = 'Stop'
$taskStage = 'C:\xampp\htdocs\elimutaifa\tmp\techwaretz-google-passwordless-20261012'
$taskTarget = 'C:\xampp\htdocs\techwaretz'
$taskManifest = Get-Content -LiteralPath (Join-Path $taskStage 'apply-manifest.json') -Raw | ConvertFrom-Json
$taskFiles = @('README.md','SETUP.md','tests\google-completion-http.php')
foreach ($taskFile in $taskFiles) {
    $taskExpected = @($taskManifest | Where-Object { $_.path -eq $taskFile })
    if ($taskExpected.Count -ne 1 -or (Get-FileHash -LiteralPath (Join-Path $taskTarget $taskFile)).Hash -ne $taskExpected[0].stagedHash) { throw 'Target changed since reviewed apply.' }
}
foreach ($taskFile in $taskFiles) {
    Copy-Item -LiteralPath (Join-Path $taskStage $taskFile) -Destination (Join-Path $taskTarget $taskFile)
    if ((Get-FileHash -LiteralPath (Join-Path $taskTarget $taskFile)).Hash -ne (Get-FileHash -LiteralPath (Join-Path $taskStage $taskFile)).Hash) { throw 'Verification copy mismatch.' }
}
Write-Output 'Saved verification notes and fixture cleanup fix. Application configuration and data untouched.'
