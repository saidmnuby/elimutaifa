<?php
declare(strict_types=1);
require_once dirname(__DIR__,2).'/includes/admin_auth.php';
require_once dirname(__DIR__,2).'/includes/ad_networks.php';
require_once dirname(__DIR__).'/_layout.php';
et_admin_boot(); $user=et_require_admin(); $db=et_db(); $main=et_email_main_owner($db,(int)$user['id']); $error='';
$units=et_ad_units($db); $id=(string)($_GET['id'] ?? '');
if(!$main) { http_response_code(403); exit('Only the main owner can configure network ads.'); }
if($id!=='' && !isset($units[$id])) { http_response_code(404); exit('Ad unit not found.'); }
$values=$units[$id] ?? ['name'=>'','provider'=>'adsense','slot'=>'bottom','status'=>'draft','publisher'=>'','unit_code'=>'','script_url'=>'','targets'=>['home'],'priority'=>0,'starts_at'=>null,'ends_at'=>null,'consent_ready'=>false];
if($_SERVER['REQUEST_METHOD']==='POST') {
    try {
        if(!$main) throw new RuntimeException('Only the main owner can configure network ads.');
        if(!et_verify_csrf($_POST['csrf_token'] ?? null)) throw new RuntimeException('This request has expired. Reload the page.');
        $input=$_POST;
        if(($input['provider']??'')==='adsense_auto') { $input['name']='Google Auto ads / Vignette'; $input['starts_at']=''; $input['ends_at']=''; }
        $unit=et_ad_validate($input);
        if($unit['status']==='published' && et_ad_target_reserved(et_ad_reserved_pages($db,0,$id),$unit['slot'],$unit['targets'])) throw new InvalidArgumentException('This position is already assigned on a selected page. Edit the existing placement or choose another page or position.');
        if($unit['status']==='published') foreach($units as $existingId=>$existing) {
            if($existingId===$id || $existing['status']!=='published') continue;
            $google=in_array($unit['provider'],['adsense','adsense_auto'],true);
            $existingGoogle=in_array($existing['provider'],['adsense','adsense_auto'],true);
            if($google && $existingGoogle && $existing['publisher']!==$unit['publisher']) throw new RuntimeException('Use the same AdSense publisher account for published units and Auto ads.');
            if($existing['provider']!==$unit['provider']) continue;
            if($unit['provider']==='adsense_auto') throw new RuntimeException('Auto ads are already published. Edit their display pages instead of creating another setup.');
            if($existing['unit_code']===$unit['unit_code']) throw new RuntimeException('This ad unit is already published. Edit its display pages instead of publishing a duplicate.');
        }
        if($id!=='' && !isset($units[$id])) throw new RuntimeException('Ad unit not found.');
        $id=$id ?: bin2hex(random_bytes(12)); $unit['id']=$id; $unit['updated_at']=et_utc_now();
        et_email_save($db,'ad_unit_'.$id,json_encode($unit,JSON_THROW_ON_ERROR));
        et_audit((int)$user['id'],'network_ad_saved','ad_unit',null,$unit['provider'].' '.$unit['name']);
        et_flash('success','Ad unit saved. Publishing follows your schedule and display pages.'); et_redirect('networks.php');
    } catch(Throwable $e) { $values=array_replace($values,$_POST); $error=$e instanceof PDOException?'Could not save this ad unit.':$e->getMessage(); }
}
et_admin_header($id?'Edit network ad unit':'Add network ad unit',$user,'placements','../');
?>
<link rel="stylesheet" href="../assets/sponsors.css?v=elimutaifa-routeafrica-20261010-145423-b9f40f">
<div class="admin-page-heading"><p>Set up your provider and choose where ads can appear.</p><a class="admin-button secondary" href="networks.php">Back to network ads</a></div>
<?php if($error): ?><div class="admin-alert error"><?= et_e($error) ?></div><?php endif; ?>

<form data-unsaved-guard method="post" class="admin-form"><input type="hidden" name="csrf_token" value="<?= et_e(et_csrf_token()) ?>">
<section class="form-section"><h2><?= $id?'Edit network ad unit':'Add network ad unit' ?></h2><p>Supported: AdSense Display, AdSense Auto ads / Vignette and Adsterra Native / Display Banner. Auto ads need only a publisher ID. Google manages their format and frequency; enable Vignette in your AdSense account.</p><div class="form-grid">
<div class="form-field" data-display-only<?= $values['provider']==='adsense_auto'?' hidden':'' ?>><label>Name<input name="name" maxlength="140" value="<?= et_e($values['name']) ?>" required></label></div>
<div class="form-field"><label>Provider<select name="provider" id="adProvider"><option value="adsense"<?= $values['provider']==='adsense'?' selected':'' ?>>Google AdSense</option><option value="adsense_auto"<?= $values['provider']==='adsense_auto'?' selected':'' ?>>Google Auto ads / Vignette</option><option value="adsterra"<?= $values['provider']==='adsterra'?' selected':'' ?>>Adsterra Native / Display Banner</option></select></label></div>
<div class="form-field" data-provider="google"<?= !in_array($values['provider'],['adsense','adsense_auto'],true)?' hidden':'' ?>><label>Publisher ID<input name="publisher" placeholder="ca-pub-…" value="<?= et_e($values['publisher']) ?>"></label><small>Copy ca-pub-... from your approved AdSense code.</small></div>
<div class="form-field" data-display-only<?= $values['provider']==='adsense_auto'?' hidden':'' ?>><label>Ad slot / Adsterra key<input name="unit_code" value="<?= et_e($values['unit_code']) ?>"></label><small>AdSense: data-ad-slot. Adsterra: the 32-character key in your provider code.</small></div>
<div class="form-field full" data-provider="adsterra"<?= $values['provider']!=='adsterra'?' hidden':'' ?>><label>Adsterra script URL<input name="script_url" type="url" value="<?= et_e($values['script_url']) ?>"></label><small>Exact HTTPS URL ending in /your-key/invoke.js from your provider dashboard. No pasted scripts.</small></div>
<div class="form-field" data-provider="adsterra"<?= $values['provider']!=='adsterra'?' hidden':'' ?>><label>Adsterra format<select name="ad_format"><?php foreach(ET_ADSTERRA_FORMATS as $format=>$label): ?><option value="<?= et_e($format) ?>"<?= ($values['ad_format']??'native')===$format?' selected':'' ?>><?= et_e($label) ?></option><?php endforeach; ?></select></label><small>Match your Adsterra code. Side: 160 x 300 / 160 x 600 or Native. Square: 300 x 250 or Native. Use a separate mobile unit for narrow screens.</small></div>
<div class="form-field" data-display-only<?= $values['provider']==='adsense_auto'?' hidden':'' ?>><label>Position<select name="slot"><option value="top"<?= $values['slot']==='top'?' selected':'' ?>>Above content</option><option value="bottom"<?= $values['slot']==='bottom'?' selected':'' ?>>Below content</option><option value="left"<?= $values['slot']==='left'?' selected':'' ?>>Left side (Announcements only)</option><option value="right"<?= $values['slot']==='right'?' selected':'' ?>>Right side (Announcements only)</option><option value="square"<?= $values['slot']==='square'?' selected':'' ?>>Square (Exams / Schools / Selections)</option></select></label></div>
<div class="form-field" data-display-only<?= $values['provider']==='adsense_auto'?' hidden':'' ?>><label>Priority<input name="priority" type="number" min="0" max="100" value="<?= (int)$values['priority'] ?>"></label><small>Shares the existing slot limits with direct sponsors. Higher priority wins.</small></div>
<div class="form-field"><label>Status<select name="status"><?php foreach(['draft','published','archived'] as $status): ?><option value="<?= $status ?>"<?= $values['status']===$status?' selected':'' ?>><?= ucfirst($status) ?></option><?php endforeach; ?></select></label><small>Choose Archived to pause delivery.</small></div>
<?php foreach(['starts_at'=>'Start (EAT)','ends_at'=>'End (EAT)'] as $field=>$label): ?><div class="form-field" data-display-only<?= $values['provider']==='adsense_auto'?' hidden':'' ?>><label><?= $label ?><input name="<?= $field ?>" type="datetime-local" value="<?= et_e($_SERVER['REQUEST_METHOD']==='POST' ? ($values[$field] ?? '') : et_utc_datetime_to_local($values[$field])) ?>"></label></div><?php endforeach; ?>
<p class="form-field full" id="autoAdsHelp" hidden>Manage Vignette formats, frequency and triggers in <a href="https://www.google.com/adsense/" target="_blank" rel="noopener noreferrer">Google AdSense</a>. All public pages are available. Use Vignette carefully so it does not interrupt results or selection searches. These page choices control this site's Auto ads loader. Also set Page exclusions in AdSense: existing display ad code can enable Auto ads.</p><fieldset class="form-field full placement-targets"><legend>Display pages</legend><div class="placement-target-grid"><?php foreach(et_placement_targets() as $key=>$label): if($key==='errors' || str_ends_with($key,'-error')) continue; ?><label><input type="checkbox" name="targets[]" value="<?= et_e($key) ?>"<?= in_array($key,is_array($values['targets'])?$values['targets']:[],true)?' checked':'' ?>><?= et_e(et_admin_label($label)) ?></label><?php endforeach; ?></div></fieldset>
<div class="form-field full sponsor-approval"><label class="sponsor-approval-choice" for="adConsentReady"><input id="adConsentReady" type="checkbox" name="consent_ready" aria-describedby="adConsentHelp"<?= !empty($values['consent_ready'])?' checked':'' ?>><span><strong>Ready to publish ads</strong><span>My provider has approved this site and ad unit. I have completed the required privacy and consent setup.</span></span></label><small id="adConsentHelp">Check this only when setup is complete. You can save a draft without checking it. This does not verify approval with your provider.</small></div>
</div><button class="admin-button" type="submit">Save ad unit</button> <a class="admin-button secondary" href="networks.php">Cancel</a></section></form>
<script>document.addEventListener('DOMContentLoaded',function(){const select=document.getElementById('adProvider');function update(){document.querySelectorAll('[data-provider]').forEach(function(field){field.hidden=field.dataset.provider==='google' ? !['adsense','adsense_auto'].includes(select.value) : field.dataset.provider!==select.value;field.querySelectorAll('input').forEach(function(input){input.disabled=field.hidden;});});document.querySelectorAll('[data-display-only]').forEach(function(field){field.hidden=select.value==='adsense_auto';field.querySelectorAll('input,select').forEach(function(input){input.disabled=field.hidden;});});document.getElementById('autoAdsHelp').hidden=select.value!=='adsense_auto';document.dispatchEvent(new Event('placement-provider-change'));}select.addEventListener('change',update);update();});</script>
<script type="application/json" id="placementTargetCoverage"><?= json_encode(et_placement_target_coverage(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script><script type="application/json" id="placementReservedPages"><?= json_encode(et_ad_reserved_pages($db,0,$id),JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?></script><script src="../assets/placement-targets.js?v=elimutaifa-routeafrica-20261010-145423-b9f40f" defer></script>
<script src="../assets/unsaved-guard.js?v=elimutaifa-routeafrica-20261010-145423-b9f40f" defer></script>
<?php et_admin_footer(); ?>
