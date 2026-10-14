<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2).'/includes/form_one.php';
require_once dirname(__DIR__, 2).'/includes/selection_navigation.php';
require_once dirname(__DIR__, 2).'/includes/selection_activity.php';
$schoolBrowseOnly = defined('FORM_ONE_SCHOOL_BROWSE');
$assetRoot = $schoolBrowseOnly ? '../../../' : '../../';
$moduleRoot = $schoolBrowseOnly ? '../' : './';
$request=et_selection_request('form-one',true);
header('Cache-Control: no-store'); header('Referrer-Policy: same-origin');
function fo_e(mixed $value): string { return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); }
$cycles=[]; $cycle=''; $action=(string)($request['action']??'');
$region=(string)($request['region']??''); $council=(string)($request['council']??''); $school=(string)($request['school']??'');
$candidate=strtoupper(trim((string)($request['candidate']??''))); $entries=[]; $records=[]; $error=''; $heading=$schoolBrowseOnly?'Tafuta kupitia shule':'Form One selection'; $stage=''; $source=''; $fetchedAt=null;
try {
    $cycles=fo_cycles();
    if(!$cycles) throw new RuntimeException('NO_CYCLES');
    $cycle=(string)(($request['cycle']??'')?:array_key_first($cycles));
    if($action==='expired') throw new InvalidArgumentException('SEARCH_EXPIRED');
    if (!isset($cycles[$cycle])) throw new InvalidArgumentException('INVALID_SELECTION');
    if ($action!=='') {
        if (!in_array($action,['browse','candidate'],true)) throw new InvalidArgumentException('INVALID_SELECTION');
        if ($action==='candidate') [$hintRegion,$hintCouncil]=fo_candidate_location($candidate);
        $base=$cycles[$cycle]['url']; $response=fo_fetch($base); $entries=fo_links($response['html'],$base); $stage='region'; $heading='Chagua mkoa uliosoma';
        if ($action==='candidate') {
            $found=null; foreach ($entries as $entry) if (strtolower(str_replace(' ','-',$entry['id']))===$hintRegion) $found=$entry;
            if (!$found) throw new RuntimeException('DIRECTORY_LOOKUP'); $region=$found['id'];
        }
        if ($region!=='') {
            $selected=fo_entry($entries,$region); $base=$selected['url']; $response=fo_fetch($base); $entries=fo_links($response['html'],$base); $stage='council'; $heading='--Chagua halmashauri-- · '.$selected['name'];
            if ($action==='candidate') {
                $found=null; foreach ($entries as $entry) if (fo_normalize($entry['name'])===fo_normalize($hintCouncil)) $found=$entry;
                if (!$found) throw new RuntimeException('DIRECTORY_LOOKUP'); $council=$found['id'];
            }
        }
        if ($council!=='') {
            if ($region==='') throw new InvalidArgumentException('INVALID_SELECTION');
            $selected=fo_entry($entries,$council); $base=$selected['url']; $response=fo_fetch($base); $entries=fo_links($response['html'],$base,true); $stage='school'; $heading='Shule za msingi · '.$selected['name'];
            if ($action==='candidate') $school=explode('-',$candidate)[0];
        }
        if ($school!=='') {
            if ($council==='') throw new InvalidArgumentException('INVALID_SELECTION');
            $selected=fo_entry($entries,$school); $base=$selected['url']; $response=fo_fetch($base); $records=fo_records($response['html'],$base,$school); $heading=$selected['name']; $entries=[]; $stage='records';
            if ($action==='candidate') {
                $records=array_values(array_filter($records,static fn($row)=>$row['candidate']===$candidate));
                if (!$records) { $error='Namba hii haijapatikana kwenye orodha ya shule katika round hii. Hii si uthibitisho wa mwisho kwamba mwanafunzi hakuchaguliwa.'; http_response_code(404); }
            }
        }
        $source=$base; $fetchedAt=$response['fetched_at']??time();
    }
} catch (Throwable $exception) {
    $code=$exception->getMessage();
    et_selection_report_failure('form-one',$code,$base??'');
    $error=match($code) {
        'NO_CYCLES'=>'Hakuna selection cycle iliyochapishwa kwa sasa. Jaribu tena baadaye.',
        'SEARCH_EXPIRED'=>'Search hii imeisha muda au si ya kikao hiki. Tafuta mwanafunzi tena hapa chini.',
        'INVALID_CANDIDATE'=>'Namba ya PSLE si sahihi. Mfano: PS2402026-0126.',
        'INVALID_SELECTION'=>'Chaguo halijapatikana. Anza tena au tumia njia ya mkoa na halmashauri.',
        'DIRECTORY_LOOKUP'=>'Hatukuweza kutambua council ya index hii. Tumia school browsing hapa chini.',
        'RATE_LIMIT'=>'Requests zimekuwa nyingi. Subiri dakika moja kisha jaribu tena.',
        'SOURCE_FORMAT'=>'Muundo wa source haujatambulika au orodha haina candidate rows zinazotarajiwa. Hatuwezi kuthibitisha selection kwa sasa.',
        default=>'Chanzo cha TAMISEMI hakijapatikana kwa sasa. Jaribu tena baadaye; hili halimaanishi kwamba mwanafunzi hakuchaguliwa.'
    };
    $entries=[]; $records=[]; http_response_code($exception instanceof InvalidArgumentException?400:503);
}
$isResponse=$action!=='';
// Directory-only responses reuse the validated source hierarchy, not rendered HTML.
if (($_GET['directory'] ?? '') === '1') {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Robots-Tag: noindex, nofollow, noarchive');
    echo json_encode(['stage' => $stage, 'error' => $error, 'entries' => array_map(
        static fn(array $entry): array => ['id' => $entry['id'], 'name' => $entry['name']],
        $entries
    )], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
if ($error === '' && $stage === 'records' && !empty($records)) et_record_search_success();
if($isResponse || $error!=='') header('X-Robots-Tag: noindex, nofollow, noarchive');
$cycleInfo=$cycles[$cycle]??null;
$placementPage=et_selection_placement_page('form-one',$stage,$error!=='');
?>
<!doctype html><html lang="sw"><head><meta name="theme-color" content="#031B4E"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= fo_e($heading) ?> | ElimuTaifa</title><meta name="robots" content="<?= ($isResponse || $error!=='' || $schoolBrowseOnly)?'noindex,nofollow,noarchive':'index,follow' ?>"><meta name="description" content="Tafuta uchaguzi wa Kidato cha Kwanza kwa namba ya PSLE au shule ya msingi kupitia ElimuTaifa."><link rel="canonical" href="https://saidmnuby.github.io/elimutaifa/selection/form-one/"><link rel="icon" href="<?= fo_e($assetRoot) ?>assets/img/brand/favicon32px.ico"><link rel="stylesheet" href="<?= fo_e($assetRoot) ?>assets/css/style.css"><link rel="stylesheet" href="<?= fo_e($assetRoot) ?>assets/css/education.css"><link rel="stylesheet" href="<?= fo_e($moduleRoot) ?>style.css?v=20261012.6"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"><script src="<?= fo_e($moduleRoot) ?>script.js?v=20261012.6" defer></script><script src="<?= fo_e($assetRoot) ?>assets/js/placements.js?v=20261005.45" defer></script><script src="<?= fo_e($assetRoot) ?>assets/js/monitoring.js" defer></script><link rel="stylesheet" href="<?= fo_e($assetRoot) ?>assets/css/secondary-school-loading.css?v=20261004.1"><script src="<?= fo_e($assetRoot) ?>assets/js/secondary-school-loading.js?v=20261004.1" defer></script><meta property="og:type" content="website"><meta property="og:site_name" content="ElimuTaifa"><meta property="og:title" content="<?= fo_e($heading) ?> | ElimuTaifa"><meta property="og:description" content="Tafuta uchaguzi wa Kidato cha Kwanza kwa namba ya PSLE au shule ya msingi kupitia ElimuTaifa."><meta property="og:url" content="https://saidmnuby.github.io/elimutaifa/selection/form-one/"><meta property="og:image" content="https://saidmnuby.github.io/elimutaifa/assets/img/brand/rectangle.jpg"><meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?= fo_e($heading) ?> | ElimuTaifa"><meta name="twitter:description" content="Tafuta uchaguzi wa Kidato cha Kwanza kwa namba ya PSLE au shule ya msingi kupitia ElimuTaifa."><meta name="twitter:image" content="https://saidmnuby.github.io/elimutaifa/assets/img/brand/rectangle.jpg"><link rel="stylesheet" href="../../assets/css/footer.css?v=20261005.2">
<link rel="stylesheet" href="<?= fo_e($assetRoot) ?>assets/css/selection-mobile-layout.css?v=20261012.5"><script src="<?= fo_e($assetRoot) ?>assets/js/school-mobile-layout.js?v=20261012.5" defer></script></head>
<body class="education-page <?= $isResponse?'level-results':'level-landing' ?> <?= $schoolBrowseOnly?'form-one-school-browser':'form-one-home' ?>" data-exam="form-one"><div class="sidebar-overlay" id="sidebarOverlay"></div><?php require_once dirname(__DIR__, 2).'/includes/selection_sidebar.php'; et_selection_sidebar('form-one', $schoolBrowseOnly ? 1 : 0); ?>
<div class="main-wrapper"><header class="header-banner"><div class="header-left"><button class="mobile-menu-btn" id="menuToggle" aria-label="Fungua menyu"><i class="fa-solid fa-bars"></i></button><div class="logo-section"><span class="logo-icon brand-logo" role="img" aria-label="ElimuTaifa logo"></span><div class="header-title"><div class="header-brand">ElimuTaifa</div><p>#Prepare for success</p></div></div></div><div class="datetime-display"><?= $schoolBrowseOnly ? 'Form One · School search' : 'Form One Selection' ?></div></header>
<div data-et-placement-slot="top" data-et-placement-page="<?= fo_e($placementPage) ?>" hidden></div>
<main class="content-container"><div class="fo-grid"><div class="fo-context-column"><section class="intro-card fo-context">
    <div class="badge-fast">FORM ONE SELECTION</div>
    <h1><?= fo_e($heading) ?></h1>
    <?php if($cycleInfo): ?><div class="fo-cycle"><strong>Intake <?= fo_e($cycleInfo['intake_year']) ?></strong><span>PSLE <?= fo_e($cycleInfo['exam_year']) ?> · <?= fo_e($cycleInfo['round_label']) ?></span></div><?php endif; ?>
    <?php if(!$isResponse): ?><p class="fo-guide"><?= $schoolBrowseOnly ? 'Chagua mkoa, halmashauri na shule ya msingi uliyosoma.' : 'Tafuta kwa namba ya PSLE au fuata shule uliyosoma.' ?></p><?php endif; ?>
    <div class="fo-context-footer">
        <?php if($fetchedAt): ?><p class="fo-meta">Data: <?= fo_e((new DateTimeImmutable('@'.$fetchedAt))->setTimezone(new DateTimeZone('Africa/Dar_es_Salaam'))->format('d/m/Y H:i')) ?> EAT</p><?php endif; ?>
        <nav class="fo-context-actions" aria-label="Search na source"><a href="./">Search mpya</a><?php if($source): ?><a href="<?= fo_e($source) ?>" target="_blank" rel="noopener noreferrer">Source rasmi ↗</a><?php endif; ?></nav>
    </div>
</section></div>
<section class="right-column fo-column"><?php if($error): ?><div class="fo-error" role="alert"><?= fo_e($error) ?></div><?php endif; ?>
<?php if($cycles && (!$isResponse || $error)): ?>
    <?php if(!$schoolBrowseOnly): ?>
        <?php $indexSearchActive = $action === 'candidate'; ?>
        <div class="fo-search-modes" role="group" aria-label="Chagua njia ya kutafuta">
            <button type="button" data-search-mode="school" aria-controls="fo-school-search-panel" aria-pressed="<?= $indexSearchActive ? 'false' : 'true' ?>">School search</button>
            <button type="button" data-search-mode="index" aria-controls="fo-index-search-panel" aria-pressed="<?= $indexSearchActive ? 'true' : 'false' ?>">Index search</button>
        </div>
        <section class="card fo-search-panel" id="fo-index-search-panel"<?= $indexSearchActive ? '' : ' hidden' ?>>
            <h2>Tafuta mwanafunzi</h2>
            <form method="post"><input type="hidden" name="action" value="candidate"><label class="form-label" for="candidate">Namba ya PSLE <span class="fo-example">Mfano: PS2402026-0126</span></label><input type="text" class="form-input" id="candidate" name="candidate" maxlength="15" pattern="[Pp][Ss][0-9]{7}-[0-9]{3,4}" value="<?= fo_e($candidate) ?>" required autocomplete="off"><label class="form-label" for="cycle">Selection cycle</label><select class="form-input" id="cycle" name="cycle"><?php foreach($cycles as $key=>$value): ?><option value="<?= fo_e($key) ?>"<?= $cycle===(string)$key?' selected':'' ?>><?= fo_e($value['label']) ?></option><?php endforeach; ?></select><button class="btn-submit" type="submit">Angalia selection</button></form>
        </section>
    <?php endif; ?>
    <section class="card fo-search-panel" id="fo-school-search-panel"<?= !$schoolBrowseOnly && $indexSearchActive ? ' hidden' : '' ?>><h2>Tafuta kupitia shule</h2><form method="get" action="<?= $schoolBrowseOnly ? './' : 'schools/' ?>"><input type="hidden" name="action" value="browse"><label class="form-label" for="browse-cycle">Selection cycle</label><select class="form-input" id="browse-cycle" name="cycle"><?php foreach($cycles as $key=>$value): ?><option value="<?= fo_e($key) ?>"<?= $cycle===(string)$key?' selected':'' ?>><?= fo_e($value['label']) ?></option><?php endforeach; ?></select><p>Chagua mkoa, halmashauri na shule ya msingi uliyosoma.</p><button class="btn-submit" type="submit">Chagua mkoa</button></form></section>
<?php endif; ?>
<?php if($entries): ?><section class="school-search"><label class="form-label" for="fo-filter">Tafuta <?= $stage==='school'?'shule':($stage==='region'?'mkoa':'halmashauri') ?></label><input class="form-input" type="search" id="fo-filter" placeholder="Anza kuandika…"><p id="fo-count" aria-live="polite"></p></section><section class="card fo-list"><?php foreach($entries as $entry): ?><form method="get" action="./" data-fo-item="<?= fo_e($entry['name']) ?>"><input type="hidden" name="action" value="browse"><input type="hidden" name="cycle" value="<?= fo_e($cycle) ?>"><?php foreach(['region'=>$region,'council'=>$council] as $field=>$value): ?><?php if($field!==$stage && $value!==''): ?><input type="hidden" name="<?= $field ?>" value="<?= fo_e($value) ?>"><?php endif; ?><?php endforeach; ?><button class="fo-list-button" name="<?= $stage ?>" value="<?= fo_e($entry['id']) ?>"><?= fo_e($entry['name']) ?> <span>👆🏽</span></button></form><?php endforeach; ?><p id="fo-empty" hidden>Hakuna chaguo linalolingana.</p></section><?php endif; ?>
<?php if($records): require __DIR__ . '/_results.php'; endif; ?>
<script src="<?= fo_e($assetRoot) ?>assets/js/selection-directory.js?v=20261004.1" defer></script>
</section></div></main><div data-et-placement-slot="bottom" data-et-placement-page="<?= fo_e($placementPage) ?>" hidden></div><footer class="footer et-system-footer"><span>&copy; 2026 ElimuTaifa <b>&middot;</b> TechwareTz</span><nav aria-label="Footer links"><a href="https://whatsapp.com/channel/0029VbDeDTQAzNbpq2EF6F2l" target="_blank" rel="noopener noreferrer">WhatsApp Channel &#8599;</a><a href="../../privacy/">Privacy Policy</a><a href="../../privacy/#terms">Terms of Use</a></nav></footer><div class="et-school-square" data-et-placement-slot="square" data-et-placement-page="<?= fo_e($placementPage) ?>" hidden></div></div></body></html>
