param([int]$Port = 8094)
$ErrorActionPreference = 'Stop'
# This runner serves only a newly created minimal fixture copy. It never reads
# storage/config.php or copies runtime data, credentials, mailers or Google transports.
if ($Port -lt 1024 -or $Port -gt 65535) { throw 'Use an unprivileged local fixture port.' }
$php = 'C:\xampp\php\php.exe'
$sourceRoot = [IO.Path]::GetFullPath((Join-Path $PSScriptRoot '..'))
$fixtureRoot = Join-Path $PSScriptRoot ('google-link-http-fixture-' + [Guid]::NewGuid().ToString('N'))
$fixtureRoot = [IO.Path]::GetFullPath($fixtureRoot)
if (!$fixtureRoot.StartsWith(([IO.Path]::GetFullPath($PSScriptRoot) + [IO.Path]::DirectorySeparatorChar), [StringComparison]::OrdinalIgnoreCase)) { throw 'Fixture path escaped the test directory.' }
$fixtureToken = ([Guid]::NewGuid().ToString('N') + [Guid]::NewGuid().ToString('N'))
$base = 'http://127.0.0.1:' + $Port + '/'
$script:checks = 0
$server = $null
function Check([bool]$Condition, [string]$Label) {
    if (!$Condition) { throw $Label }
    $script:checks++
}
function JsonRequest([string]$Path, $Session, $Data = $null, [string]$Csrf = '', [bool]$Fixture = $false) {
    $request = @{Uri=($base + $Path); WebSession=$Session; UseBasicParsing=$true; TimeoutSec=15; Headers=@{}}
    if ($null -ne $Data) {
        $request.Method = 'POST'
        $request.ContentType = 'application/json; charset=utf-8'
        $request.Body = [Text.Encoding]::UTF8.GetBytes(($Data | ConvertTo-Json -Depth 5 -Compress))
        $request.Headers['X-CSRF-Token'] = $Csrf
    }
    if ($Fixture) { $request.Headers['X-Fixture-Token'] = $fixtureToken }
    try {
        $response = Invoke-WebRequest @request
        $status = [int]$response.StatusCode
        $body = $response.Content
    } catch {
        if ($null -eq $_.Exception.Response) { throw }
        $response = $_.Exception.Response
        $status = [int]$response.StatusCode
        $reader = New-Object IO.StreamReader($response.GetResponseStream())
        try { $body = $reader.ReadToEnd() } finally { $reader.Dispose() }
    }
    $json = $null
    if ($body) { $json = $body | ConvertFrom-Json }
    return [pscustomobject]@{Status=$status; Json=$json; Body=$body}
}
function NewCase([string]$Scenario = 'valid') {
    $session = New-Object Microsoft.PowerShell.Commands.WebRequestSession
    $fixture = JsonRequest '_fixture' $session @{action='reset'; scenario=$Scenario} '' $true
    Check ($fixture.Status -eq 200) 'Synthetic fixture reset succeeds'
    return [pscustomobject]@{Session=$session; Seed=$fixture.Json}
}
function FixtureStatus($Case) {
    return (JsonRequest '_fixture' $Case.Session @{action='status'} '' $true).Json
}
function Login($Case, $Choice = $true, [string]$Email='target@example.invalid', [string]$Password='synthetic-target-password', [string]$Csrf='') {
    $payload = @{action='login'; email=$Email; password=$Password}
    if ($null -ne $Choice) { $payload.link_google = $Choice }
    if (!$Csrf) { $Csrf = $Case.Seed.csrf }
    return JsonRequest 'auth.php' $Case.Session $payload $Csrf
}
function Unchanged($Case, $State) {
    Check ($State.preserved_snapshot -eq $Case.Seed.preserved_snapshot) 'Existing users, password hashes, order ownership, OTP state and jobs are unchanged'
}
try {
    # Fail closed when another service occupies the fixture port; do not contact it.
    $probe = New-Object Net.Sockets.TcpListener([Net.IPAddress]::Loopback, $Port)
    try { $probe.Start() } finally { $probe.Stop() }
    New-Item -ItemType Directory -Path $fixtureRoot | Out-Null
    foreach ($dir in @('includes', 'storage', 'sessions')) { New-Item -ItemType Directory -Path (Join-Path $fixtureRoot $dir) | Out-Null }
    foreach ($file in @('auth.php', 'includes/backend.php', 'includes/google-auth.php')) {
        Copy-Item -LiteralPath (Join-Path $sourceRoot $file) -Destination (Join-Path $fixtureRoot $file)
    }
    Copy-Item -LiteralPath (Join-Path $PSScriptRoot 'google-link-http-router.php') -Destination (Join-Path $fixtureRoot 'router.php')
    # Synthetic empty config is defensive even if a new setting bypasses env overrides.
    [IO.File]::WriteAllText((Join-Path $fixtureRoot 'storage/config.php'), "<?php return [];`n", (New-Object Text.UTF8Encoding($false)))
    $start = New-Object Diagnostics.ProcessStartInfo
    $start.FileName = $php
    $start.Arguments = '-d display_errors=0 -d session.save_path="' + (Join-Path $fixtureRoot 'sessions') + '" -S 127.0.0.1:' + $Port + ' -t "' + $fixtureRoot + '" "' + (Join-Path $fixtureRoot 'router.php') + '"'
    $start.WorkingDirectory = $fixtureRoot
    $start.UseShellExecute = $false
    $start.CreateNoWindow = $true
    $start.RedirectStandardOutput = $true
    $start.RedirectStandardError = $true
    $start.EnvironmentVariables['TW_GOOGLE_LINK_HTTP_TEST'] = '1'
    $start.EnvironmentVariables['TW_GOOGLE_LINK_HTTP_TOKEN'] = $fixtureToken
    $start.EnvironmentVariables['TECHWARETZ_DB_DSN'] = 'sqlite:' + (Join-Path $fixtureRoot 'storage/fixture.sqlite')
    foreach ($key in @('DB_USER','DB_PASSWORD','SMTP_HOST','SMTP_USERNAME','SMTP_PASSWORD','GOOGLE_SPREADSHEET_ID','GOOGLE_SERVICE_ACCOUNT_FILE')) { $start.EnvironmentVariables['TECHWARETZ_' + $key] = '' }
    $start.EnvironmentVariables['TECHWARETZ_GOOGLE_OAUTH_CLIENT_ID'] = 'synthetic-http.apps.googleusercontent.com'
    $start.EnvironmentVariables['TECHWARETZ_GOOGLE_OAUTH_CLIENT_SECRET'] = 'synthetic-http-secret'
    $start.EnvironmentVariables['TECHWARETZ_GOOGLE_OAUTH_REDIRECT_URI'] = $base + 'google-auth.php'
    $server = New-Object Diagnostics.Process
    $server.StartInfo = $start
    if (!$server.Start()) { throw 'Synthetic PHP server could not start.' }
    # Drain both streams without displaying request logs or synthetic session values.
    # Otherwise a full redirected stderr pipe can block the PHP server mid-suite.
    $stdoutDrain = $server.StandardOutput.ReadToEndAsync()
    $stderrDrain = $server.StandardError.ReadToEndAsync()
    $ready = $false
    for ($attempt=0; $attempt -lt 40; $attempt++) {
        if ($server.HasExited) { throw 'Synthetic PHP server exited before readiness.' }
        $socket = New-Object Net.Sockets.TcpClient
        try { $socket.Connect('127.0.0.1', $Port); $ready=$true } catch { Start-Sleep -Milliseconds 100 } finally { $socket.Dispose() }
        if ($ready) { break }
    }
    if (!$ready) { throw 'Synthetic PHP server did not become ready.' }

    $case = NewCase 'none'
    $get = JsonRequest 'auth.php' $case.Session
    Check ($get.Status -eq 200 -and $get.Json.google_link_pending -is [bool] -and !$get.Json.google_link_pending) 'GET reports a strict false pending flag without proof'
    Check ($get.Json.csrf -cmatch '^[a-f0-9]{64}$' -and $null -eq $get.Json.user) 'GET provides CSRF and no authenticated user'
    $reply = Login $case
    Check ($reply.Status -eq 409 -and $reply.Json.error_code -eq 'link_expired') 'Explicit connection without server proof is rejected'
    $state = FixtureStatus $case
    Check ($state.identity_count -eq 0 -and $null -eq $state.authenticated_id) 'Missing proof creates no identity or authentication'
    Unchanged $case $state

    $case = NewCase
    $get = JsonRequest 'auth.php' $case.Session
    Check ($get.Json.google_link_pending -is [bool] -and $get.Json.google_link_pending) 'GET reports pending proof as a strict boolean'
    Check (!$get.Body.Contains('synthetic-http-google-sub') -and !$get.Body.Contains('target@example.invalid') -and !$get.Body.Contains('created_at')) 'GET does not expose pending Google proof contents'
    $reply = Login $case
    Check ($reply.Status -eq 200 -and $reply.Json.google_linked -eq $true -and !$reply.Json.google_link_pending) 'Explicit connection and valid password authenticate successfully'
    Check ([int]$reply.Json.user.id -eq $case.Seed.target_id -and !$reply.Json.user.email_verified) 'Connection preserves the target account and its unverified OTP requirement'
    Check ($reply.Json.csrf -ne $case.Seed.csrf) 'Successful connection rotates CSRF after session regeneration'
    $state = FixtureStatus $case
    Check ($state.identity_count -eq 1 -and $state.identity_subject_matches -and $state.identity_target_id -eq $case.Seed.target_id -and !$state.pending_stored) 'Only the matching Google identity is inserted and proof is consumed'
    Unchanged $case $state
    $logout = JsonRequest 'auth.php' $case.Session @{action='logout'} $reply.Json.csrf
    Check ($logout.Status -eq 200 -and $null -eq $logout.Json.user) 'Logout succeeds after connection'

    foreach ($choice in @($false, 'omit')) {
        $case = NewCase
        $value = $choice
        if ($choice -eq 'omit') { $value = $null }
        $reply = Login $case $value
        Check ($reply.Status -eq 200 -and !$reply.Json.google_linked -and !$reply.Json.google_link_pending) 'False or omitted choice signs in normally without connecting'
        $state = FixtureStatus $case
        Check ($state.identity_count -eq 0 -and !$state.pending_stored -and $state.authenticated_id -eq $case.Seed.target_id) 'Ordinary login clears proof and inserts no identity'
        Unchanged $case $state
    }

    $case = NewCase
    $reply = Login $case $true 'target@example.invalid' 'incorrect-synthetic-password'
    Check ($reply.Status -eq 401 -and $reply.Json.google_link_pending -eq $true) 'Wrong password is rejected and offers a pending retry'
    $state = FixtureStatus $case
    Check ($state.identity_count -eq 0 -and $null -eq $state.authenticated_id -and $state.pending_stored) 'Wrong password cannot connect or authenticate'
    Unchanged $case $state

    $case = NewCase
    $reply = Login $case $true 'other@example.invalid' 'synthetic-other-password'
    Check ($reply.Status -eq 409 -and $reply.Json.error_code -eq 'link_conflict') 'A valid password for a different account cannot use the pending identity'
    $state = FixtureStatus $case
    Check ($state.identity_count -eq 0 -and $null -eq $state.authenticated_id -and !$state.pending_stored) 'Account mismatch creates no link or authentication and consumes proof'
    Unchanged $case $state

    foreach ($scenario in @('expired','malformed','future')) {
        $case = NewCase $scenario
        $reply = Login $case
        Check ($reply.Status -eq 409 -and $reply.Json.error_code -eq 'link_expired') 'Expired, malformed or future proof is rejected'
        $state = FixtureStatus $case
        Check ($state.identity_count -eq 0 -and $null -eq $state.authenticated_id -and !$state.pending_stored) 'Invalid proof is discarded without connection or authentication'
        Unchanged $case $state
    }

    foreach ($choice in @('true', 1, @{value=$true})) {
        $case = NewCase
        $reply = Login $case $choice
        Check ($reply.Status -eq 422) 'Non-boolean connection choices are rejected by the HTTP API'
        $state = FixtureStatus $case
        Check ($state.identity_count -eq 0 -and $null -eq $state.authenticated_id) 'Invalid choice cannot create an identity or session'
        Unchanged $case $state
    }
    foreach ($invalidChoice in @('null', 'array')) {
        $case = NewCase
        $payload = @{action='login'; email='target@example.invalid'; password='synthetic-target-password'; link_google=$null}
        if ($invalidChoice -eq 'array') { $payload.link_google = @($true) }
        $reply = JsonRequest 'auth.php' $case.Session $payload $case.Seed.csrf
        Check ($reply.Status -eq 422) 'Explicit null and array connection choices are rejected by the HTTP API'
        $state = FixtureStatus $case
        Check ($state.identity_count -eq 0 -and $null -eq $state.authenticated_id) 'Null or array choice cannot create an identity or session'
        Unchanged $case $state
    }

    $case = NewCase
    $reply = Login $case $true 'target@example.invalid' 'synthetic-target-password' 'incorrect-synthetic-csrf'
    Check ($reply.Status -eq 403) 'Invalid CSRF rejects explicit connection'
    $state = FixtureStatus $case
    Check ($state.identity_count -eq 0 -and $null -eq $state.authenticated_id -and $state.pending_stored) 'CSRF rejection does not mutate the pending connection'
    Unchanged $case $state
    $logout = JsonRequest 'auth.php' $case.Session @{action='logout'} $case.Seed.csrf
    Check ($logout.Status -eq 200) 'Logout can cancel the pending connection'
    $state = FixtureStatus $case
    Check (!$state.pending_stored -and $state.identity_count -eq 0) 'Logout clears pending proof without inserting identity'

    Write-Output ('PASS: ' + $script:checks + ' isolated Google connection HTTP checks. Synthetic minimal app, SQLite and sessions only; no live config, accounts, mail or Google requests.')
} finally {
    if ($null -ne $server) {
        if (!$server.HasExited) { $server.Kill(); $server.WaitForExit() }
        if ($null -ne $stdoutDrain) { $null = $stdoutDrain.GetAwaiter().GetResult() }
        if ($null -ne $stderrDrain) { $null = $stderrDrain.GetAwaiter().GetResult() }
        $server.Dispose()
    }
    if (Test-Path -LiteralPath $fixtureRoot) {
        # Resolve again immediately before recursive cleanup and verify the workspace boundary.
        $resolved = (Resolve-Path -LiteralPath $fixtureRoot).Path
        $expectedParent = [IO.Path]::GetFullPath($PSScriptRoot) + [IO.Path]::DirectorySeparatorChar
        if (!$resolved.StartsWith($expectedParent, [StringComparison]::OrdinalIgnoreCase) -or [IO.Path]::GetFileName($resolved) -notmatch '^google-link-http-fixture-[a-f0-9]{32}$') { throw 'Refusing cleanup outside the generated fixture directory.' }
        Remove-Item -LiteralPath $resolved -Recurse -Force
    }
}
