$ErrorActionPreference = 'Stop'
$stagePath = 'C:\xampp\htdocs\elimutaifa\tmp\techwaretz-account-mail-20261011'
$targetPath = 'C:\xampp\htdocs\techwaretz'
$backupPath = Join-Path $stagePath 'before-mail-update'
$manifest = Get-Content -LiteralPath (Join-Path $stagePath 'apply-manifest.json') -Raw | ConvertFrom-Json
foreach ($entry in $manifest) {
    $sourceFile = [IO.Path]::GetFullPath((Join-Path $stagePath $entry.File))
    $targetFile = [IO.Path]::GetFullPath((Join-Path $targetPath $entry.File))
    if (-not $sourceFile.StartsWith($stagePath + '\', [StringComparison]::OrdinalIgnoreCase) -or -not $targetFile.StartsWith($targetPath + '\', [StringComparison]::OrdinalIgnoreCase)) { throw 'Unexpected target path.' }
    if (-not (Test-Path -LiteralPath $sourceFile -PathType Leaf)) { throw 'A reviewed source file is unavailable.' }
    $actualHash = if (Test-Path -LiteralPath $targetFile) { (Get-FileHash -LiteralPath $targetFile -Algorithm SHA256).Hash } else { '' }
    if ($actualHash -ne $entry.ExistingHash) { throw 'A destination changed since review; inspect before applying.' }
}
foreach ($entry in $manifest) {
    $sourceFile = Join-Path $stagePath $entry.File
    $targetFile = Join-Path $targetPath $entry.File
    if (Test-Path -LiteralPath $targetFile) {
        $backupFile = Join-Path $backupPath $entry.File
        [IO.Directory]::CreateDirectory((Split-Path -Parent $backupFile)) | Out-Null
        Copy-Item -LiteralPath $targetFile -Destination $backupFile
    }
    [IO.Directory]::CreateDirectory((Split-Path -Parent $targetFile)) | Out-Null
    Copy-Item -LiteralPath $sourceFile -Destination $targetFile
    if ((Get-FileHash -LiteralPath $sourceFile).Hash -ne (Get-FileHash -LiteralPath $targetFile).Hash) { throw 'Copied file did not verify.' }
}
Write-Output ('Applied and verified ' + $manifest.Count + ' reviewed files. Private config and runtime data were not changed.')
