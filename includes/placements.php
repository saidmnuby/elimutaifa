<?php
declare(strict_types=1);
require_once __DIR__ . '/content.php';

function et_placement_pages(): array
{
    $pages = ['home'=>'Home','about'=>'About','contact'=>'Contact','privacy'=>'Privacy',
        'contribution'=>'Michango / ujumbe','announcements'=>'Matangazo / articles',
        'form-one'=>'Form One search','form-one-schools'=>'Form One school browsing','form-one-results'=>'Form One selection results',
        'form-one-error'=>'Form One error','form-five'=>'Form Five search','form-five-schools'=>'Form Five school browsing',
        'form-five-results'=>'Form Five selection results','form-five-error'=>'Form Five error'];
    foreach (['acsee','csee','ftna','psle','sfna'] as $exam) {
        $pages[$exam] = strtoupper($exam) . ' — search';
        $pages[$exam . '-results'] = strtoupper($exam) . ' — results';
        $pages[$exam . '-error'] = strtoupper($exam) . ' — error';
    }
    foreach (['acsee','csee','ftna','psle','sfna'] as $exam) { $pages[$exam . '-schools'] = strtoupper($exam) . ' — schools'; }
    return $pages;
}

function et_placement_targets(): array
{
    return ['all'=>'Kurasa zote za umma','levels'=>'Search pages zote','results'=>'Result pages zote',
        'schools'=>'School lists zote','information'=>'Kurasa za taarifa','errors'=>'Error pages zote'] + et_placement_pages();
}

function et_placement_matches(array $targets, string $page): bool
{
    if (!isset(et_placement_pages()[$page])) { return false; }
    if (in_array($page, ['acsee-schools','csee-schools','ftna-schools'], true) && in_array(substr($page,0,-8),$targets,true)) { return true; }
    if (in_array('all', $targets, true) || in_array($page, $targets, true)) { return true; }
    $group = str_ends_with($page, '-results') ? 'results'
        : (str_ends_with($page, '-schools') ? 'schools'
        : (str_ends_with($page, '-error') ? 'errors'
        : (in_array($page, ['acsee','csee','ftna','psle','sfna','form-one','form-five'], true) ? 'levels' : 'information')));
    return in_array($group, $targets, true);
}

function et_placement_target_coverage(): array
{
    $coverage=[];
    foreach (et_placement_targets() as $target=>$label) {
        $coverage[$target]=array_values(array_filter(array_keys(et_placement_pages()), static fn($page)=>et_placement_matches([$target],$page)));
    }
    return $coverage;
}

function et_placement_unique_targets(array $targets): array
{
    $coverage=et_placement_target_coverage();
    return array_values(array_filter($targets, static function($target) use($targets,$coverage) {
        if (!is_string($target) || !isset($coverage[$target])) return true;
        foreach ($targets as $parent) {
            if ($parent===$target || !is_string($parent) || !isset($coverage[$parent])) continue;
            if (count($coverage[$parent])>count($coverage[$target]) && !array_diff($coverage[$target],$coverage[$parent])) return false;
        }
        return true;
    }));
}

function et_square_placement_page(string $page): bool
{
    return isset(et_placement_pages()[$page]) && (str_ends_with($page, '-schools') || str_ends_with($page, '-results') || in_array($page,['acsee','csee','ftna','psle','sfna'],true) || in_array($page, ['form-one','form-five','form-one-results','form-five-results','form-one-error','form-five-error'], true));
}

function et_validate_placement(array $input): array
{
    $data = [];
    foreach (['title','description','image_url','sponsor_name','external_url'] as $field) { $data[$field] = trim((string) ($input[$field] ?? '')); }
    foreach (['kind'=>'system','format'=>'banner','slot'=>'bottom','status'=>'draft','destination_type'=>'external'] as $field=>$default) {
        $data[$field] = (string) ($input[$field] ?? $default);
    }
    $data['priority'] = filter_var($input['priority'] ?? 0, FILTER_VALIDATE_INT);
    $data['content_id'] = filter_var($input['content_id'] ?? 0, FILTER_VALIDATE_INT) ?: null;
    $targets = is_array($input['targets'] ?? null) ? array_values(array_unique($input['targets'], SORT_REGULAR)) : [];
    $errors = [];
    foreach ($targets as $target) { if (!is_string($target) || !isset(et_placement_targets()[$target])) { $errors[] = 'Invalid display page.'; } }
    if ($targets === []) { $errors[] = 'Choose at least one page or page group.'; }
    if (in_array($data['slot'], ['left','right'], true) && $targets !== ['announcements']) { $errors[] = 'Left and right positions require Announcements as the only display page.'; }
    if (in_array($data['slot'], ['square','sidebar_square'], true) && array_filter($targets, static fn($target)=>!is_string($target) || (!in_array($target,['schools','results','levels'],true) && !et_square_placement_page($target)))) { $errors[] = 'Square ads require school or selection pages only.'; }
    $data['targets'] = json_encode(et_placement_unique_targets($targets), JSON_THROW_ON_ERROR);
    if (mb_strlen($data['title']) < 3 || mb_strlen($data['title']) > 140) { $errors[] = 'Use 3–140 characters for the title.'; }
    if (mb_strlen($data['description']) > 300 || mb_strlen($data['sponsor_name']) > 120) { $errors[] = 'Use up to 300 characters for the description and 120 for the sponsor name.'; }
    foreach (['kind'=>['system','sponsor'],'format'=>['banner','card'],'slot'=>['top','bottom','left','right','square','sidebar_square'],
        'status'=>['draft','published','archived'],'destination_type'=>['internal','external']] as $field=>$values) {
        if (!in_array($data[$field], $values, true)) { $errors[] = $field . ' is invalid.'; }
    }
    if ($data['priority'] === false || $data['priority'] < 0 || $data['priority'] > 100) { $errors[] = 'Set priority between 0 and 100.'; }
    if ($data['kind'] === 'sponsor' && $data['sponsor_name'] === '') { $errors[] = 'Enter the sponsor name.'; }
    if ($data['image_url'] !== '' && (strlen($data['image_url']) > 2048 || !et_is_safe_image_url($data['image_url']))) { $errors[] = 'Use an HTTPS image URL or a valid uploaded image.'; }
    if ($data['destination_type'] === 'external') {
        if (strlen($data['external_url']) > 2048 || !et_is_safe_public_url($data['external_url'])
            || parse_url($data['external_url'], PHP_URL_SCHEME) !== 'https') { $errors[] = 'Enter a valid HTTPS destination URL.'; }
        $data['content_id'] = null;
    } else {
        $data['external_url'] = '';
        if (!$data['content_id'] || $data['content_id'] < 1) { $errors[] = 'Choose an internal article.'; }
    }
    foreach (['starts_at','ends_at'] as $field) {
        $raw = trim((string) ($input[$field] ?? ''));
        $data[$field] = $raw === '' ? null : et_local_datetime_to_utc($raw);
        if ($raw !== '' && (!$data[$field] || et_utc_datetime_to_local($data[$field]) !== $raw)) { $errors[] = 'Date for ' . $field . ' is invalid.'; }
    }
    if ($data['starts_at'] && $data['ends_at'] && $data['ends_at'] <= $data['starts_at']) { $errors[] = 'The end date must be after the start date.'; }
    return [$data, $errors];
}

function et_placement_entry(PDO $database, array $row, string $base): ?array
{
    if (!in_array($row['slot'], ['top', 'bottom', 'left', 'right', 'square', 'sidebar_square'], true)) { return null; }
    $href = $row['external_url'];
    if ($row['destination_type'] === 'internal') {
        $statement = $database->prepare("SELECT slug FROM content_items WHERE id=? AND destination_type='internal'
            AND status IN ('published','scheduled') AND published_at<=? AND (expires_at IS NULL OR expires_at>?)");
        $now = et_utc_now();
        $statement->execute([$row['content_id'], $now, $now]);
        $slug = $statement->fetchColumn();
        if (!$slug) { return null; }
        $href = $base . '/announcements/#announcement-' . rawurlencode((string) $slug);
    } elseif (!et_is_safe_public_url($href) || parse_url($href, PHP_URL_SCHEME) !== 'https') { return null; }
    $image = $row['image_url'];
    if ($image !== '' && !et_is_safe_image_url($image)) { return null; }
    if (et_is_managed_content_image($image)) { $image = $base . '/' . $image; }
    return ['id'=>(int)$row['id'],'title'=>$row['title'],'description'=>$row['description'],
        'kind'=>$row['kind'],'sponsor_name'=>$row['sponsor_name'],'format'=>$row['format'],'slot'=>$row['slot'],'priority'=>(int)$row['priority'],
        'image_url'=>$image,'href'=>$href,'external'=>$row['destination_type']==='external'];
}

function et_public_placements(PDO $database, string $page, string $base): array
{
    if (!isset(et_placement_pages()[$page])) { return []; }
    $statement = $database->prepare("SELECT * FROM placement_items WHERE status='published'
        AND (starts_at IS NULL OR starts_at<=?) AND (ends_at IS NULL OR ends_at>?) ORDER BY priority DESC,id DESC");
    $now = et_utc_now(); $statement->execute([$now,$now]);
    $items=[]; $slots=['top'=>0,'bottom'=>0,'left'=>0,'right'=>0,'square'=>0,'sidebar_square'=>0];
    while ($row=$statement->fetch()) {
        if (in_array($row['slot'], ['left','right'], true) && $page !== 'announcements') { continue; }
        if (in_array($row['slot'],['square','sidebar_square'],true) && !et_square_placement_page($page)) { continue; }
        $targets=json_decode($row['targets'],true);
        if (!is_array($targets) || !et_placement_matches($targets,$page) || !isset($slots[$row['slot']])) { continue; }
        if ($slots[$row['slot']] >= ($row['slot']==='bottom'?2:1)) { continue; }
        $entry=et_placement_entry($database,$row,$base);
        if ($entry) { $items[]=$entry; $slots[$row['slot']]++; }
        if ($slots['top']===1 && $slots['bottom']===2 && $slots['left']===1 && $slots['right']===1 && $slots['square']===1 && $slots['sidebar_square']===1) { break; }
    }
    return $items;
}
