<?php
declare(strict_types=1);

// Test-only router. The runner copies it beside a synthetic, minimal app.
// Apache and ordinary PHP execution must never expose this fixture endpoint.
if (PHP_SAPI !== 'cli-server' || getenv('TW_GOOGLE_LINK_HTTP_TEST') !== '1' ||
    !in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
    http_response_code(404); exit;
}
$path = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
if ($path === '/auth.php') { require __DIR__.'/auth.php'; exit; }
if ($path !== '/_fixture' || ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' ||
    !is_string(getenv('TW_GOOGLE_LINK_HTTP_TOKEN')) || strlen((string)getenv('TW_GOOGLE_LINK_HTTP_TOKEN')) !== 64 ||
    !hash_equals((string)getenv('TW_GOOGLE_LINK_HTTP_TOKEN'), $_SERVER['HTTP_X_FIXTURE_TOKEN'] ?? '')) {
    http_response_code(404); exit;
}
require __DIR__.'/includes/google-auth.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
tw_session();
$data = json_decode((string)file_get_contents('php://input'), true);
if (!is_array($data) || !in_array($data['action'] ?? '', ['reset', 'status'], true)) {
    http_response_code(422); echo '{}'; exit;
}
$db = tw_db();
if ($data['action'] === 'reset') {
    // The harness contains its own fresh SQLite file; no production connection exists.
    foreach (['tw_google_identities', 'tw_email_verification', 'tw_jobs', 'tw_orders', 'tw_limits', 'tw_users'] as $table) {
        $db->exec('DELETE FROM '.$table);
    }
    $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
    $insert = $db->prepare('INSERT INTO tw_users(name,email,password_hash,created_at) VALUES(?,?,?,?)');
    $insert->execute(['Synthetic target', 'target@example.invalid', password_hash('synthetic-target-password', PASSWORD_DEFAULT), '2026-01-01T00:00:00+00:00']);
    $target = (int)$db->lastInsertId();
    $insert->execute(['Synthetic other', 'other@example.invalid', password_hash('synthetic-other-password', PASSWORD_DEFAULT), '2026-01-02T00:00:00+00:00']);
    $other = (int)$db->lastInsertId();
    $db->prepare('INSERT INTO tw_email_verification(user_id,code_hash,expires_at,attempts,verified_at) VALUES(?,?,?,?,?)')->execute([
        $target, password_hash('004321', PASSWORD_DEFAULT), 1800000000, 2, null,
    ]);
    $db->prepare('INSERT INTO tw_email_verification(user_id,verified_at) VALUES(?,?)')->execute([$other, '2026-01-02T00:00:00+00:00']);
    $order = $db->prepare('INSERT INTO tw_orders(reference,token_hash,user_id,created_at,updated_at,status,consent_version,details_json) VALUES(?,?,?,?,?,?,?,?)');
    foreach ([['TW-SYNTHETIC-TARGET', $target], ['TW-SYNTHETIC-OTHER', $other], ['TW-SYNTHETIC-UNCLAIMED', null]] as [$reference, $id]) {
        $order->execute([$reference, hash('sha256', $reference), $id, '2026-01-03T00:00:00+00:00', '2026-01-03T00:00:00+00:00', 'received', 'synthetic', '{"details":"Synthetic fixture only"}']);
    }
    $profile = ['sub' => 'synthetic-http-google-sub', 'email' => 'target@example.invalid', 'name' => 'Synthetic profile', 'email_verified' => true];
    $scenario = $data['scenario'] ?? 'none';
    if ($scenario !== 'none') {
        if (!tw_google_offer_existing_link($_SESSION, $profile)) throw new RuntimeException('Fixture pending proof was not accepted');
        if ($scenario === 'expired') $_SESSION['google_link_pending']['created_at'] = time() - 601;
        elseif ($scenario === 'malformed') $_SESSION['google_link_pending']['target_id'] = 'not-an-integer';
        elseif ($scenario === 'future') $_SESSION['google_link_pending']['created_at'] = time() + 60;
        elseif ($scenario !== 'valid') throw new RuntimeException('Unknown synthetic scenario');
    }
    $_SESSION['fixture_target'] = $target;
    $_SESSION['fixture_other'] = $other;
}
$snapshot = [];
foreach (['tw_users', 'tw_orders', 'tw_email_verification', 'tw_jobs'] as $table) {
    $snapshot[$table] = $db->query('SELECT * FROM '.$table.' ORDER BY 1')->fetchAll();
}
$identity = $db->query('SELECT google_sub,user_id FROM tw_google_identities ORDER BY google_sub')->fetchAll();
echo json_encode([
    'csrf' => $_SESSION['csrf'],
    'target_id' => (int)($_SESSION['fixture_target'] ?? 0),
    'other_id' => (int)($_SESSION['fixture_other'] ?? 0),
    'authenticated_id' => isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null,
    'pending_stored' => isset($_SESSION['google_link_pending']),
    'preserved_snapshot' => hash('sha256', json_encode($snapshot, JSON_THROW_ON_ERROR)),
    'identity_count' => count($identity),
    'identity_target_id' => isset($identity[0]) ? (int)$identity[0]['user_id'] : null,
    'identity_subject_matches' => isset($identity[0]) && $identity[0]['google_sub'] === 'synthetic-http-google-sub',
], JSON_THROW_ON_ERROR);
