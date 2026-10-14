<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/includes/content.php';
function pdf_check(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
$path = 'storage/content-documents/' . str_repeat('a', 32) . '.pdf';
$item = ['id'=>7,'title'=>'Notes <example>','media_type'=>'pdf','media_url'=>$path,'status'=>'published','destination_type'=>'internal','published_at'=>'2026-01-01 00:00:00','expires_at'=>null];
pdf_check(et_content_document_is_public($item, '2026-10-08 00:00:00'), 'Published PDF blocked');
foreach (['draft','archived','deleted'] as $status) pdf_check(!et_content_document_is_public(array_replace($item,['status'=>$status])), 'Private PDF exposed');
pdf_check(!et_content_document_is_public(array_replace($item,['published_at'=>'2099-01-01 00:00:00'])), 'Future PDF exposed');
pdf_check(!et_content_document_is_public(array_replace($item,['expires_at'=>'2020-01-01 00:00:00'])), 'Expired PDF exposed');
pdf_check(!et_is_managed_content_pdf('storage/content-documents/../email.php'), 'Traversal accepted');
pdf_check(!et_is_managed_content_pdf('https://example.com/file.pdf'), 'External PDF accepted');
$html = et_content_pdf_html($item, '/elimutaifa');
pdf_check(str_contains($html,'#page=1') && str_contains($html,'download=1') && str_contains($html,'Notes &lt;example&gt;'), 'Preview/download/escaping missing');
$input = ['title'=>'Test PDF notes','excerpt'=>str_repeat('Description ',3),'body'=>str_repeat('Full text ',4),'media_type'=>'pdf','media_url'=>$path];
[, $errors] = et_validate_content_input($input);
pdf_check(!$errors, 'Existing PDF cannot be retained');
[, $errors] = et_validate_content_input(array_replace($input,['media_url'=>'']));
pdf_check(isset($errors['media_url']), 'Missing PDF accepted');
[, $errors] = et_validate_content_input(array_replace($input,['media_url'=>'','_has_pdf_upload'=>true]));
pdf_check(!$errors, 'Pending upload rejected');
$temporary = tempnam(sys_get_temp_dir(), 'et-pdf-');
try {
    file_put_contents($temporary, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");
    pdf_check(et_validate_content_pdf_file($temporary, filesize($temporary)) === null, 'PDF signature rejected');
    pdf_check(et_validate_content_pdf_file($temporary, ET_CONTENT_PDF_MAX_BYTES + 1) !== null, 'Oversize accepted');
    file_put_contents($temporary, '<?php echo "not a PDF";');
    clearstatcache(true, $temporary);
    pdf_check(et_validate_content_pdf_file($temporary, filesize($temporary)) !== null, 'Disguised file accepted');
    [$stored, $error] = et_store_content_pdf_upload(['error'=>UPLOAD_ERR_OK,'tmp_name'=>$temporary,'size'=>filesize($temporary)]);
    pdf_check($stored === null && $error !== null, 'Non-upload accepted');
} finally { unlink($temporary); }
echo "PDF content checks passed\n";
