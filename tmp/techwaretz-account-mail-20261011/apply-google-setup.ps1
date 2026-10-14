$ErrorActionPreference = 'Stop'
$stageRoot = 'C:\xampp\htdocs\elimutaifa\tmp\techwaretz-account-mail-20261011'
$liveRoot = 'C:\xampp\htdocs\techwaretz'
if ((Resolve-Path -LiteralPath $liveRoot).Path -ne $liveRoot) { throw 'Unexpected target directory.' }
$manifest = Get-Content -LiteralPath (Join-Path $stageRoot 'oauth-apply-manifest.json') -Raw | ConvertFrom-Json
$allowedFiles = @('setup-google-auth.php', 'tests/setup-google-auth.php', 'README.md', 'SETUP.md')
if ($manifest.Count -ne $allowedFiles.Count) { throw 'Unexpected manifest.' }
foreach ($entry in $manifest) {
    if ($entry.relative -notin $allowedFiles) { throw 'Unexpected file.' }
    $sourcePath = Join-Path $stageRoot $entry.relative
    $targetPath = Join-Path $liveRoot $entry.relative
    if ((Get-FileHash -LiteralPath $sourcePath -Algorithm SHA256).Hash -ne $entry.sourceHash) { throw 'Source changed after review.' }
    if ($null -eq $entry.targetHash) {
        if (Test-Path -LiteralPath $targetPath) { throw 'Target was created after review.' }
    } elseif (!(Test-Path -LiteralPath $targetPath -PathType Leaf) -or (Get-FileHash -LiteralPath $targetPath -Algorithm SHA256).Hash -ne $entry.targetHash) {
        throw 'Target changed after review.'
    }
}
$backupRoot = Join-Path $stageRoot ('before-google-setup-' + (Get-Date -Format 'yyyyMMdd-HHmmss'))
foreach ($entry in $manifest) {
    $sourcePath = Join-Path $stageRoot $entry.relative
    $targetPath = Join-Path $liveRoot $entry.relative
    if (Test-Path -LiteralPath $targetPath -PathType Leaf) {
        $backupPath = Join-Path $backupRoot $entry.relative
        New-Item -ItemType Directory -Path (Split-Path -Parent $backupPath) -Force | Out-Null
        Copy-Item -LiteralPath $targetPath -Destination $backupPath
    }
    New-Item -ItemType Directory -Path (Split-Path -Parent $targetPath) -Force | Out-Null
    Copy-Item -LiteralPath $sourcePath -Destination $targetPath -Force
    if ((Get-FileHash -LiteralPath $targetPath -Algorithm SHA256).Hash -ne $entry.sourceHash) { throw 'Copy validation failed.' }
}
Write-Output 'Four reviewed code/documentation files installed. Private config and runtime data unchanged.'
& C:\xampp\php\php.exe -l (Join-Path $liveRoot 'setup-google-auth.php')
if ($LASTEXITCODE -ne 0) { throw 'PHP lint failed.' }
& C:\xampp\php\php.exe (Join-Path $liveRoot 'setup-google-auth.php') --status
if ($LASTEXITCODE -notin @(0, 2)) { throw 'Local OAuth status check failed.' }
