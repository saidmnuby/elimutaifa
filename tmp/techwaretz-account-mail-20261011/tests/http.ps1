$ErrorActionPreference='Stop'
# Only run against the dedicated fixture server using storage/http-tests.sqlite.
$base='http://127.0.0.1:8094/'
$customer=New-Object Microsoft.PowerShell.Commands.WebRequestSession
$other=New-Object Microsoft.PowerShell.Commands.WebRequestSession
$owner=New-Object Microsoft.PowerShell.Commands.WebRequestSession
function RequestJson($path,$session,$data=$null,$csrf='') {
    $args=@{Uri=($base+$path);WebSession=$session;UseBasicParsing=$true;TimeoutSec=15}
    if($null -ne $data){$args.Method='POST';$args.ContentType='application/json; charset=utf-8';$args.Body=[System.Text.Encoding]::UTF8.GetBytes(($data|ConvertTo-Json));$args.Headers=@{'X-CSRF-Token'=$csrf}}
    return Invoke-WebRequest @args
}
function ExpectStatus($expected,[scriptblock]$action){
    try{$r=& $action;if($r.StatusCode -ne $expected){throw "Expected $expected, got $($r.StatusCode)"}}
    catch{if($_.Exception.Response.StatusCode.value__ -ne $expected){throw}}
}
$csrf=((RequestJson 'auth.php' $customer).Content|ConvertFrom-Json).csrf
$order=@{name='Synthetic HTTP fixture';email='ignored@example.invalid';phone='';plan='Free';type='Portfolio';style='Forma';siteName='HTTP fixture';colours='';readiness='Ready';budget='';reference='';details='Synthetic isolated order for security verification only.';consent='on'}
ExpectStatus 401 {RequestJson 'api.php' $customer $order $csrf}
$email='fixture-'+[Guid]::NewGuid().ToString('N')+'@example.invalid'
$registration=@{action='register';name='Synthetic customer';email=$email;password='synthetic-http-password';consent=$true}
$r=RequestJson 'auth.php' $customer $registration $csrf
if($r.StatusCode -ne 201){throw 'Registration failed'}
$auth=$r.Content|ConvertFrom-Json;$csrf=$auth.csrf
ExpectStatus 403 {RequestJson 'api.php' $customer $order $csrf}
# Issue only to the isolated fixture through an injected transport; no email is sent.
$otp=& C:\xampp\php\php.exe "$PSScriptRoot/issue-fixture-otp.php" $auth.user.id
if($LASTEXITCODE -ne 0){throw 'Fixture OTP failed'}
$auth=(RequestJson 'auth.php' $customer @{action='verify_otp';code="$otp"} $csrf).Content|ConvertFrom-Json
$csrf=$auth.csrf
if(!$auth.user.email_verified){throw 'Email verification failed'}
ExpectStatus 403 {RequestJson 'api.php' $customer $order 'bad-csrf'}
# Optional wizard answers remain strings, character-bounded and compatible with old clients.
$invalid=$order.Clone();$invalid.audience=@('unexpected','array');ExpectStatus 422 {RequestJson 'api.php' $customer $invalid $csrf}
$invalid=$order.Clone();$invalid.features=$null;ExpectStatus 422 {RequestJson 'api.php' $customer $invalid $csrf}
$invalid=$order.Clone();$invalid.goals='x'*1001;ExpectStatus 422 {RequestJson 'api.php' $customer $invalid $csrf}
$invalid=$order.Clone();$invalid.padding='x'*64001;ExpectStatus 413 {RequestJson 'api.php' $customer $invalid $csrf}
# Exercise exact character limits with multibyte data and a body larger than the old 16KB cap.
$multibyte=[char]0x754c
foreach($entry in @{audience=500;goals=1000;pages=1000;features=1500;integrations=1000;domain=300;timeline=300;contentNeeds=1000}.GetEnumerator()){$order[$entry.Key]=([string]$multibyte)*$entry.Value}
if([System.Text.Encoding]::UTF8.GetByteCount(($order|ConvertTo-Json)) -le 16000){throw 'Extended request fixture must exceed the old body cap'}
$r=RequestJson 'api.php' $customer $order $csrf
if($r.StatusCode -ne 201){throw 'Order failed'}
$placed=$r.Content|ConvertFrom-Json
$orders=(RequestJson 'orders.php' $customer).Content|ConvertFrom-Json
if(@($orders.orders).Count -ne 1){throw 'Customer orders incorrect'}
$track=(RequestJson ('api.php?token='+$placed.token) $customer).Content|ConvertFrom-Json
if($track.status -ne 'received'){throw 'Tracking failed'}
$otherCsrf=((RequestJson 'auth.php' $other).Content|ConvertFrom-Json).csrf
$registration.email='other-'+[Guid]::NewGuid().ToString('N')+'@example.invalid'
RequestJson 'auth.php' $other $registration $otherCsrf|Out-Null
$otherOrders=(RequestJson 'orders.php' $other).Content|ConvertFrom-Json
if(@($otherOrders.orders).Count -ne 0){throw 'Cross-customer data leak'}
$logout=(RequestJson 'auth.php' $customer @{action='logout'} $csrf).Content|ConvertFrom-Json
ExpectStatus 401 {RequestJson 'orders.php' $customer}
ExpectStatus 401 {RequestJson 'auth.php' $customer @{action='login';email=$email;password='incorrect-password'} $logout.csrf}
$auth=(RequestJson 'auth.php' $customer @{action='login';email=$email;password='synthetic-http-password'} $logout.csrf).Content|ConvertFrom-Json
if(!$auth.user){throw 'Sign in failed'}
# Protected owner flow, using a test-only password configured on the fixture server.
$page=Invoke-WebRequest -Uri ($base+'admin.php') -WebSession $owner -UseBasicParsing
$ownerCsrf=[regex]::Match($page.Content,'name="csrf" value="([a-f0-9]+)"').Groups[1].Value
$page=Invoke-WebRequest -Uri ($base+'admin.php') -Method Post -WebSession $owner -Body @{csrf=$ownerCsrf;action='login';password='fixture-owner-password'} -UseBasicParsing
if(!$page.Content.Contains('Sign out')){throw 'Owner sign in failed'}
$ownerCsrf=[regex]::Match($page.Content,'name="csrf" value="([a-f0-9]+)"').Groups[1].Value
$id=[regex]::Match($page.Content,'name="id" value="([0-9]+)"').Groups[1].Value
Invoke-WebRequest -Uri ($base+'admin.php') -Method Post -WebSession $owner -Body @{csrf=$ownerCsrf;action='status';id=$id;status='building'} -UseBasicParsing|Out-Null
$updated=(RequestJson ('api.php?token='+$placed.token) $customer).Content|ConvertFrom-Json
if($updated.status -ne 'building'){throw 'Owner update did not reach tracking'}
Write-Output 'PASS: mandatory login, registration, OTP, CSRF, wizard fields at Unicode character limits, >16KB JSON acceptance, array/null/overlength rejection, 64KB body cap, order storage, customer isolation, tracking, logout, wrong password, sign in and owner status update.'
