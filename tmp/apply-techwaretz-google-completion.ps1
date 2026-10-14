$ErrorActionPreference = 'Stop'
$taskStage = 'C:\xampp\htdocs\elimutaifa\tmp\techwaretz-google-passwordless-20261012'
$taskTarget = 'C:\xampp\htdocs\techwaretz'
$taskBackup = 'C:\xampp\htdocs\elimutaifa\tmp\techwaretz-google-passwordless-backup-20261012'
$taskFiles = @(
    'includes\google-auth.php', 'includes\google-completion.php', 'includes\email-templates.php',
    'auth.php', 'google-auth.php', 'account.php', 'assets\account.js', 'assets\account.css',
    'README.md', 'SETUP.md', 'tests\google-auth.php', 'tests\google-completion.php',
    'tests\google-completion-http.php', 'tests\google-completion-fixture-router.php',
    'tests\google-passwordless-ui.cjs', 'index.html', 'pricing.html', 'templates.html', 'ai.html',
    'request.php', 'assets\app.js', 'assets\request.js', 'privacy.html', 'assets\privacy.css', 'assets\privacy.js',
    'contact.html', 'assets\navigation.css', 'assets\navigation.js'
)
$taskManifest = Get-Content -LiteralPath (Join-Path $taskStage 'apply-manifest.json') -Raw | ConvertFrom-Json
if ($taskManifest.Count -ne $taskFiles.Count) { throw 'Unexpected manifest count.' }
if (Test-Path -LiteralPath $taskBackup) { throw 'Backup directory already exists. Review before rerunning.' }
foreach ($taskRelative in $taskFiles) {
    $taskEntry = @($taskManifest | Where-Object { $_.path -eq $taskRelative })
    if ($taskEntry.Count -ne 1) { throw 'Missing or duplicate manifest entry.' }
    $taskSourceFile = [IO.Path]::GetFullPath((Join-Path $taskStage $taskRelative))
    $taskTargetFile = [IO.Path]::GetFullPath((Join-Path $taskTarget $taskRelative))
    if (-not $taskSourceFile.StartsWith($taskStage + '\', [StringComparison]::OrdinalIgnoreCase) -or
        -not $taskTargetFile.StartsWith($taskTarget + '\', [StringComparison]::OrdinalIgnoreCase)) { throw 'Path escaped expected roots.' }
    if ((Get-FileHash -LiteralPath $taskSourceFile -Algorithm SHA256).Hash -ne $taskEntry[0].stagedHash) { throw 'Staged file changed after review.' }
    $taskExists = Test-Path -LiteralPath $taskTargetFile -PathType Leaf
    if ($taskExists -ne $taskEntry[0].existed) { throw 'Target file changed after snapshot.' }
    if ($taskExists -and (Get-FileHash -LiteralPath $taskTargetFile -Algorithm SHA256).Hash -ne $taskEntry[0].originalHash) { throw 'Target file changed after snapshot.' }
}
New-Item -ItemType Directory -Path $taskBackup | Out-Null
foreach ($taskRelative in $taskFiles) {
    $taskTargetFile = Join-Path $taskTarget $taskRelative
    if (Test-Path -LiteralPath $taskTargetFile -PathType Leaf) {
        $taskBackupFile = Join-Path $taskBackup $taskRelative
        New-Item -ItemType Directory -Path ([IO.Path]::GetDirectoryName($taskBackupFile)) -Force | Out-Null
        Copy-Item -LiteralPath $taskTargetFile -Destination $taskBackupFile
    }
}
foreach ($taskRelative in $taskFiles) {
    $taskSourceFile = Join-Path $taskStage $taskRelative
    $taskTargetFile = Join-Path $taskTarget $taskRelative
    Copy-Item -LiteralPath $taskSourceFile -Destination $taskTargetFile
    if ((Get-FileHash -LiteralPath $taskTargetFile -Algorithm SHA256).Hash -ne
        (Get-FileHash -LiteralPath $taskSourceFile -Algorithm SHA256).Hash) { throw 'Copy verification failed.' }
}
Write-Output ('Applied and hash-verified ' + $taskFiles.Count + ' code/documentation files; original code backed up. Private configuration and runtime data were not copied.')
