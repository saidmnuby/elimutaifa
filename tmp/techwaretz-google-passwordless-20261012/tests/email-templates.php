<?php
declare(strict_types=1);

// Pure rendering checks. Never load private config, connect to a database or send mail.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__.'/../includes/email-templates.php';
require __DIR__.'/../lib/phpmailer/Exception.php';
require __DIR__.'/../lib/phpmailer/PHPMailer.php';

$checks = 0;
function email_check(bool $condition, string $label): void {
    global $checks;
    if (!$condition) throw new RuntimeException($label);
    $checks++;
}
function email_document(string $html): DOMDocument {
    $document = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    try { $loaded = $document->loadHTML($html); }
    finally { libxml_clear_errors(); libxml_use_internal_errors($previous); }
    email_check($loaded, 'rendered HTML is parseable');
    return $document;
}
function email_body_shape(array $content): DOMDocument {
    email_check(isset($content['html'], $content['text']) && is_string($content['html']) && is_string($content['text']) && $content['html'] !== '' && $content['text'] !== '', 'both HTML and plain-text email alternatives exist');
    email_check(preg_match('//u', $content['html']) === 1 && preg_match('//u', $content['text']) === 1, 'email alternatives are valid UTF-8');
    $document = email_document($content['html']);
    $xpath = new DOMXPath($document);
    email_check($xpath->query('//script|//iframe|//object|//embed|//form')->length === 0, 'email includes no executable or embedded active content');
    $eventHandler = false;
    $executableUrl = false;
    foreach ($xpath->query('//*') as $element) {
        foreach ($element->attributes as $attribute) {
            if (str_starts_with(strtolower($attribute->name), 'on')) $eventHandler = true;
            if (in_array(strtolower($attribute->name), ['href', 'src', 'action'], true) && preg_match('/^\s*(?:javascript|vbscript):/i', $attribute->value)) $executableUrl = true;
        }
    }
    email_check(!$eventHandler, 'email has no event-handler attributes');
    email_check(!$executableUrl, 'email has no executable URL attributes');
    $remoteAsset = false;
    foreach ($xpath->query('//img[@src]|//script[@src]|//link[@href]|//source[@src]|//video[@src]|//audio[@src]|//iframe[@src]') as $resource) {
        $source = $resource->getAttribute($resource->hasAttribute('src') ? 'src' : 'href');
        if (preg_match('~^\s*(?:https?:)?//~i', $source)) $remoteAsset = true;
    }
    foreach ($xpath->query('//style|//*[@style]') as $element) {
        $css = strtolower($element->nodeName) === 'style' ? $element->textContent : $element->getAttribute('style');
        if (preg_match('~@import|url\(\s*[\'"]?\s*(?:https?:)?//~i', $css)) $remoteAsset = true;
    }
    email_check(!$remoteAsset, 'email needs no remote images, fonts or stylesheets');
    return $document;
}
function email_normalize_lines(string $body): string {
    return rtrim(str_replace(["\r\n", "\r"], "\n", $body), "\n");
}
function email_mime_parts(array $content, string $subject): array {
    $mail = new PHPMailer\PHPMailer\PHPMailer(true);
    $mail->CharSet = 'UTF-8';
    $mail->setFrom('synthetic-sender@example.invalid', 'TechwareTz fixture');
    $mail->addAddress('synthetic-recipient@example.invalid', 'Synthetic recipient');
    $mail->Subject = $subject;
    $mail->isHTML(true);
    $mail->Body = $content['html'];
    $mail->AltBody = $content['text'];
    // preSend builds MIME locally. Never call send, postSend or an SMTP transport.
    email_check($mail->preSend(), 'PHPMailer serializes the synthetic email without delivery');
    email_check($mail->CharSet === 'UTF-8', 'mailer is configured for Unicode body and header encoding');
    $mime = $mail->getSentMIMEMessage();
    [$headers, $body] = preg_split('/\r?\n\r?\n/', $mime, 2);
    email_check((bool)preg_match('/Content-Type:\s*multipart\/alternative;\s*boundary="([^"]+)"/i', $headers, $boundary), 'serialized email uses multipart/alternative');
    email_check((bool)preg_match('/Subject:\s*=\?UTF-8\?/i', $headers), 'Unicode subject is MIME encoded as UTF-8');
    $decoded = [];
    foreach (explode('--'.$boundary[1], $body) as $part) {
        $part = ltrim($part, "\r\n");
        if ($part === '' || str_starts_with($part, '--')) continue;
        $sections = preg_split('/\r?\n\r?\n/', $part, 2);
        if (count($sections) !== 2 || !preg_match('/Content-Type:\s*(text\/(?:plain|html));\s*charset="?([^"\s;]+)/i', $sections[0], $type)) continue;
        preg_match('/Content-Transfer-Encoding:\s*([^\r\n]+)/i', $sections[0], $encoding);
        $encoded = $sections[1];
        $decoded[$type[1]] = match (strtolower(trim($encoding[1] ?? '7bit'))) {
            'quoted-printable' => quoted_printable_decode($encoded),
            'base64' => base64_decode($encoded, true),
            '7bit', '8bit', 'binary' => $encoded,
            default => throw new RuntimeException('Unexpected MIME transfer encoding'),
        };
        if (!is_string($decoded[$type[1]])) throw new RuntimeException('MIME transfer decoding failed');
        // PHPMailer validly downgrades an entirely ASCII alternative to us-ascii.
        email_check(strcasecmp($type[2], 'UTF-8') === 0 || (strcasecmp($type[2], 'us-ascii') === 0 && !preg_match('/[\x80-\xff]/', $decoded[$type[1]])), 'serialized charset preserves Unicode or safely identifies ASCII-only content');
    }
    email_check(count($decoded) === 2 && isset($decoded['text/plain'], $decoded['text/html']), 'serialized email contains distinct plain-text and HTML parts');
    email_check(is_string($decoded['text/plain']) && email_normalize_lines($decoded['text/plain']) === email_normalize_lines($content['text']), 'plain alternative survives MIME serialization and transfer decoding');
    email_check(is_string($decoded['text/html']) && email_normalize_lines($decoded['text/html']) === email_normalize_lines($content['html']), 'HTML alternative survives MIME serialization and transfer decoding');
    return $decoded;
}

set_error_handler(static function(int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});
$previousTimezone = date_default_timezone_get();
try {
    // This differs from EAT deliberately, so system timezone cannot hide an error.
    date_default_timezone_set('America/Los_Angeles');
    $fields = ['name', 'email', 'phone', 'plan', 'type', 'style', 'siteName', 'colours', 'readiness', 'budget', 'reference', 'details', 'audience', 'goals', 'pages', 'features', 'integrations', 'domain', 'timeline', 'contentNeeds'];
    $data = [];
    foreach ($fields as $field) $data[$field] = 'Fixture '.$field.' value';
    $data['email'] = 'synthetic-customer@example.invalid';
    $data['details'] = 'Maelezo ya mfano wa majaribio pekee — hakuna oda halisi.';
    $order = ['reference' => 'TW-SYNTHETIC-EXAMPLE', 'createdAt' => '2026-10-10T23:45:00+00:00', 'status' => 'building', 'data' => $data];
    $content = tw_order_email_content($order);
    $document = email_body_shape($content);
    $renderedText = $document->textContent;
    foreach ($fields as $field) {
        email_check(str_contains($content['text'], $data[$field]), 'plain-text order includes '.$field);
        email_check(str_contains($renderedText, $data[$field]), 'HTML order includes '.$field);
    }
    email_check(str_contains($renderedText, $order['reference']) && str_contains($content['text'], $order['reference']), 'order reference appears in both alternatives');
    email_check(stripos($renderedText, 'building') !== false && stripos($content['text'], 'building') !== false, 'order status appears in both alternatives');
    foreach ([$renderedText, $content['text']] as $alternative) {
        email_check((str_contains($alternative, '11 Oct 2026') || str_contains($alternative, '2026-10-11')) && str_contains($alternative, '02:45') && str_contains($alternative, 'EAT'), 'received timestamp uses Africa/Dar_es_Salaam and crosses the UTC date boundary');
    }
    email_check(!preg_match('/<(?:html|body|table|tr|td|div|span|style)\b/i', $content['text']), 'plain alternative has no renderer HTML markup');
    email_check(!str_contains($content['html'], 'PREVIEW ONLY') && !str_contains($content['text'], 'PREVIEW ONLY'), 'actual email content does not contain preview-only banners');

    $sensitive = [
        'token' => 'synthetic-private-tracking-token',
        'trackingToken' => 'synthetic-tracking-camelcase',
        'tracking_code' => 'synthetic-tracking-code',
        'token_hash' => 'synthetic-token-hash',
        'password' => 'synthetic-password-secret',
        'password_hash' => 'synthetic-password-hash',
        'smtp_password' => 'synthetic-smtp-secret',
        'google_oauth_client_secret' => 'synthetic-google-secret',
        'private_key' => 'synthetic-private-key',
        'access_token' => 'synthetic-provider-access-token',
        'otp' => 'synthetic-order-otp-secret',
        'arbitrary_extra' => 'synthetic-unrecognized-field',
    ];
    $privateOrder = $order + $sensitive;
    $privateOrder['data'] += $sensitive;
    $privateContent = tw_order_email_content($privateOrder);
    foreach ($sensitive as $value) email_check(!str_contains($privateContent['html'], $value) && !str_contains($privateContent['text'], $value), 'unrecognized and sensitive fields stay out of owner notifications');

    $payload = '<img src="https://attacker.invalid/pixel" onerror="alert(1)"><script>alert(2)</script> & "quoted"';
    $injectionOrder = $order;
    foreach ($fields as $field) $injectionOrder['data'][$field] = $payload;
    $injectionOrder['reference'] = '</td><img src="https://attacker.invalid/reference" onerror="alert(3)">';
    $injectionOrder['status'] = '<script>alert(4)</script>';
    $injectionContent = tw_order_email_content($injectionOrder);
    $injectionDocument = email_body_shape($injectionContent);
    $injectionXpath = new DOMXPath($injectionDocument);
    email_check($injectionXpath->query('//img|//script')->length === 0, 'order fields cannot inject image tags or scripts');
    email_check(str_contains($injectionDocument->textContent, $payload) && str_contains($injectionContent['text'], $payload), 'escaped HTML and plain alternatives preserve customer input as text');
    email_check(str_contains($injectionDocument->textContent, $injectionOrder['reference']), 'reference is escaped as body text');
    $multilineOrder = $order;
    $multilineOrder['data']['details'] = "First fixture line\nSecond fixture line & final note";
    $multilineContent = tw_order_email_content($multilineOrder);
    email_check(str_contains($multilineContent['text'], $multilineOrder['data']['details']) && str_contains($multilineContent['html'], 'First fixture line') && str_contains($multilineContent['html'], 'Second fixture line &amp; final note'), 'multiline project details remain readable in both alternatives');

    $legacyOrder = $order;
    foreach (['audience', 'goals', 'pages', 'features', 'integrations', 'domain', 'timeline', 'contentNeeds'] as $optional) unset($legacyOrder['data'][$optional]);
    $legacyContent = tw_order_email_content($legacyOrder);
    email_check(str_contains($legacyContent['text'], $order['reference']) && str_contains($legacyContent['html'], $data['siteName']), 'legacy orders render without optional requirements or warnings');

    $otp = tw_otp_email_content('012345');
    $otpDocument = email_body_shape($otp);
    email_check(str_contains($otpDocument->textContent, '012345') && str_contains($otp['text'], '012345'), 'OTP preserves exactly six digits including a leading zero');
    foreach ([$otpDocument->textContent, $otp['text']] as $alternative) {
        email_check((bool)preg_match('/10\s+minutes/i', $alternative), 'OTP explains ten-minute expiry in English');
        email_check((bool)preg_match('/dakika\s+10/i', $alternative), 'OTP explains ten-minute expiry in Kiswahili');
        email_check((bool)preg_match('/do not share|never share/i', $alternative), 'OTP includes English security guidance');
        email_check((bool)preg_match('/usimpe|usishiriki|usitoe/i', $alternative), 'OTP includes Kiswahili security guidance');
    }
    email_check(!preg_match('/<(?:html|body|table|tr|td|div|span|style)\b/i', $otp['text']), 'OTP plain alternative has no renderer HTML markup');
    $zeroOtp = tw_otp_email_content('000000');
    email_check(str_contains($zeroOtp['html'], '000000') && str_contains($zeroOtp['text'], '000000'), 'valid all-zero six-digit code is not treated as missing');
    foreach (['', '12345', '1234567', ' 123456', "123456\n", '１２３４５６', '<script>', '12a456'] as $invalidCode) {
        try { tw_otp_email_content($invalidCode); throw new LogicException('invalid OTP accepted'); }
        catch (InvalidArgumentException) { email_check(true, 'non-six-ASCII-digit OTP is refused before rendering'); }
    }
    $orderMime = email_mime_parts($privateContent, 'TechwareTz — synthetic order');
    email_check(str_contains($orderMime['text/plain'], $order['reference']) && str_contains($orderMime['text/plain'], '11 Oct 2026 02:45 EAT') && str_contains($orderMime['text/plain'], $data['details']), 'serialized order preserves reference, EAT and Unicode project details');
    foreach ($sensitive as $value) email_check(!str_contains($orderMime['text/plain'], $value) && !str_contains($orderMime['text/html'], $value), 'serialized owner email contains no sensitive or unknown fields');
    $otpMime = email_mime_parts($otp, 'TechwareTz — synthetic email verification');
    email_check(str_contains($otpMime['text/plain'], '012345') && str_contains($otpMime['text/html'], '012345') && str_contains($otpMime['text/plain'], '10 minutes') && str_contains($otpMime['text/plain'], 'dakika 10'), 'serialized OTP preserves leading-zero code and bilingual expiry');
    email_check(!function_exists('tw_db') && !function_exists('tw_mailer') && !function_exists('tw_config'), 'pure email renderer loads no database, SMTP or private-config helpers');
    email_check(count(array_filter(get_included_files(), static fn(string $file): bool => str_ends_with(str_replace('\\', '/', $file), '/storage/config.php'))) === 0, 'private configuration is never loaded');
} finally {
    date_default_timezone_set($previousTimezone);
    restore_error_handler();
}
echo 'PASS: '.$checks." isolated email-template checks. Synthetic fixtures only; no SMTP, Google, private configuration or database used.\n";
