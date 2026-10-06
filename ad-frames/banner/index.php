<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/includes/ad_networks.php';
header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
$id = is_string($_GET['id'] ?? null) ? $_GET['id'] : '';
$page = is_string($_GET['page'] ?? null) ? $_GET['page'] : '';
$unit = null;
try {
    if (!isset(et_placement_pages()[$page])) throw new RuntimeException('Invalid page.');
    foreach (et_ad_public_units(et_db(), $page) as $candidate) {
        if ($candidate['network_id'] === $id && $candidate['provider'] === 'adsterra') { $unit = $candidate; break; }
    }
    if (!$unit || !isset(ET_ADSTERRA_FORMATS[$unit['ad_format']])) throw new RuntimeException('Unavailable banner.');
    // Publication/schedule were checked above. Stored UTC dates are not form inputs.
    et_ad_validate(array_replace(et_ad_units(et_db())[$id], ['consent_ready' => '1', 'starts_at' => '', 'ends_at' => '']));
} catch (Throwable $error) {
    error_log('ElimuTaifa banner configuration: ' . $error->getMessage());
    http_response_code(404);
    exit('Banner unavailable. Check published status, display page and selected Adsterra format.');
}
$native = $unit['ad_format'] === 'native';
if (!$native) {
    [$width, $height] = array_map('intval', explode('x', $unit['ad_format']));
    $options = ['key' => $unit['unit_code'], 'format' => 'iframe', 'height' => $height, 'width' => $width, 'params' => (object)[]];
}
?>
<!doctype html><html><head><meta charset="utf-8"><title>Advertisement</title><style>html,body{margin:0;padding:0;overflow:hidden}iframe{border:0}#banner-status{position:absolute;top:0;left:0;font:12px sans-serif;color:#536579;padding:8px;pointer-events:none}</style></head><body>
<div id="banner-status" role="status">Loading advertisement...</div>
<script>
function bannerStatus(message) { var status=document.getElementById('banner-status'); if(status) status.textContent=message; }
document.addEventListener('securitypolicyviolation',function(){bannerStatus('Banner blocked by Content Security Policy.');});
new MutationObserver(function(){
    if(document.querySelector('iframe') || document.querySelector('[id^="container-"]')?.childElementCount) { var status=document.getElementById('banner-status'); if(status) status.remove(); }
}).observe(document.body,{childList:true,subtree:true});
setTimeout(function(){
    var status=document.getElementById('banner-status');
    if(document.querySelector('iframe') || document.querySelector('[id^="container-"]')?.childElementCount) { if(status) status.remove(); }
    else if(status && status.textContent==='Loading advertisement...') bannerStatus('Provider did not create a banner. Check browser Console.');
},8000);
</script>
<?php if (!$native): ?>
<script>window.atOptions = <?= json_encode($options, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<?php else: ?>
<div id="container-<?= htmlspecialchars($unit['unit_code'], ENT_QUOTES, 'UTF-8') ?>"></div>
<?php endif; ?>
<script src="<?= htmlspecialchars($unit['script_url'], ENT_QUOTES, 'UTF-8') ?>" onerror="bannerStatus('Adsterra script failed to load. Check blocker or network.');"></script>
</body></html>
