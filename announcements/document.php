<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/content.php';
if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['GET', 'HEAD'], true)) {
    header('Allow: GET, HEAD');
    http_response_code(405);
    exit;
}
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
$database = et_db();
$statement = $database->prepare("SELECT * FROM content_items WHERE id=:id AND media_type='pdf' AND status <> 'deleted' LIMIT 1");
$statement->execute(['id' => $id]);
$item = $statement->fetch();
$allowed = $item && et_content_document_is_public($item);
if (isset($_GET['preview'])) {
    require_once dirname(__DIR__) . '/includes/admin_auth.php';
    et_admin_boot();
    et_require_admin();
    $allowed = (bool)$item;
}
if (!$allowed || !et_is_managed_content_pdf((string)($item['media_url'] ?? ''))) {
    http_response_code(404);
    exit('PDF haipatikani.');
}
$path = dirname(__DIR__) . '/' . $item['media_url'];
if (!is_file($path)) {
    http_response_code(404);
    exit('PDF haipatikani.');
}
$filename = et_slugify((string)$item['title']) ?: 'elimutaifa-document';
header('Content-Type: application/pdf');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
header('Content-Security-Policy: sandbox; frame-ancestors \'self\'');
header('Content-Disposition: ' . (isset($_GET['download']) ? 'attachment' : 'inline') . '; filename="' . $filename . '.pdf"');
header('Content-Length: ' . filesize($path));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') readfile($path);
