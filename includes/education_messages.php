<?php
declare(strict_types=1);
require_once __DIR__.'/public_alerts.php';
function et_education_message_choices(PDO $db):array {
    $base=et_public_alerts_base();$choices=[];
    $currentYear=(int)(new DateTimeImmutable('now',new DateTimeZone('Africa/Dar_es_Salaam')))->format('Y');
    $firstYear=$currentYear-2;
    $build=static function(string $label,string $method,string $steps,string $url,string $button):array{return ['subject'=>'ElimuTaifa: '.$label.' · '.$method,'body'=>$label."\n\nNjia ya kutafuta: $method\n\n$steps\n\nHakiki taarifa kupitia link ya chanzo rasmi iliyo kwenye ukurasa. ElimuTaifa ni jukwaa huru; hakiki taarifa kwa taasisi husika.\n\nFungua ukurasa: $url",'action_url'=>$url,'action_label'=>$button,'guide'=>true];};
    foreach(et_exam_cycles(null,$db) as $cycle){
        $level=$cycle['level'];$year=(int)$cycle['year'];$key='results|'.$level.'|'.$year;$primary=in_array($level,['psle','sfna'],true);$example=$primary?'PS1234567-0001':'S1234/0001';$label='Matokeo '.strtoupper($level).' '.$year;$url=$base.'/results/'.$level.'/?year='.$year;
        if($year<$firstYear || $year>$currentYear)continue;
        $choices[$key]=$build($label,'Index search — kwa namba ya mtihani',"1. Bonyeza button ya Tafuta matokeo iliyo chini.\n2. Kwenye sehemu ya kutafuta kwa namba ya mtihani, hakikisha mwaka ni $year.\n3. Andika namba kamili ya mtihani kama ilivyo kwenye usajili wako. Mfano wa muundo: $example. Tumia namba yako, si mfano huu.\n4. Bonyeza kitufe cha kutafuta. Mfumo utaonyesha matokeo ya mwanafunzi mwenye namba hiyo.",$url,'Tafuta matokeo '.strtoupper($level).' '.$year);
        $schoolUrl=$primary?$url.'#school-search':$base.'/results/'.$level.'/schools/?year='.$year;
        $steps=$primary?"1. Bonyeza button ya Tafuta kupitia shule iliyo chini.\n2. Kwenye sehemu ya matokeo ya shule, hakikisha mwaka ni $year.\n3. Chagua mkoa na halmashauri/wilaya ya shule ya msingi.\n4. Fungua orodha ya shule, kisha chagua shule yako.\n5. Kwenye orodha ya matokeo ya shule, tafuta jina au namba yako ya mtihani.":"1. Bonyeza button ya Tafuta kupitia shule iliyo chini.\n2. Hakikisha mwaka ni $year.\n3. Tafuta jina au code ya shule/centre uliyofanyia mtihani, kisha ifungue.\n4. Kwenye orodha ya matokeo ya shule, tafuta jina au namba yako ya mtihani.";
        $choices[$key.'|school']=$build($label,'School search — kupitia shule',$steps,$schoolUrl,'Tafuta kupitia shule '.strtoupper($level).' '.$year);
    }
    foreach(['form-one'=>'fo_cycles','form-five'=>'f5_cycles'] as $level=>$loader)foreach($loader($db) as $cycle){
        $year=(int)$cycle['intake_year'];$exam=(int)$cycle['exam_year'];$key='selection|'.$level.'|'.$cycle['cycle_key'];$label='Selection '.($level==='form-one'?'Form One':'Form Five').' '.$year.' · '.$cycle['round_label'];$url=$base.'/selection/'.$level.'/?cycle='.rawurlencode($cycle['cycle_key']);
        if($year<$firstYear || $year>$currentYear)continue;
        $intro="Mwaka wa kujiunga: $year. Mwaka wa mtihani: $exam.\n\n";
        if($level==='form-one')$choices[$key]=$build($label,'Index search — kwa namba ya PSLE',$intro."1. Bonyeza button ya Tafuta selection kwa namba iliyo chini.\n2. Hakikisha selection cycle ni ".$cycle['label'].".\n3. Andika namba yako kamili ya PSLE ya mwaka $exam kama ilivyo kwenye usajili wako. Mfano wa muundo: PS1234567-001.\n4. Bonyeza Angalia selection ili kuona taarifa za mwanafunzi mwenye namba hiyo.",$url,'Tafuta selection kwa namba '.$year);
        $schoolUrl=$level==='form-one'?$base.'/selection/form-one/schools/?cycle='.rawurlencode($cycle['cycle_key']):$url;
        $school=$level==='form-one'?'shule ya msingi uliyofanyia PSLE':'shule/centre ya sekondari uliyofanyia CSEE';
        $schoolKey=$level==='form-one'?$key.'|school':$key;
        $choices[$schoolKey]=$build($label,'School search — kupitia shule',$intro."1. Bonyeza button ya Tafuta selection kupitia shule iliyo chini.\n2. Hakikisha selection cycle ni ".$cycle['label'].".\n3. Bonyeza Chagua mkoa, kisha chagua mkoa na halmashauri ya shule yako.\n4. Chagua $school mwaka $exam.\n5. Kwenye orodha ya waliochaguliwa ya shule hiyo, tafuta jina au namba yako. Njia hii hutumia orodha ya shule.\n6. Fungua link rasmi ya maelekezo ya kujiunga ikiwa ipo.",$schoolUrl,'Tafuta selection kupitia shule '.$year);
    }
    // One card per level/year, with clearly separated available search methods.
    foreach(array_keys($choices) as $key){
        if(!str_ends_with($key,'|school'))continue;
        $indexKey=substr($key,0,-7);if(!isset($choices[$indexKey]))continue;
        $index=$choices[$indexKey];$school=$choices[$key];
        $label=explode(' · Index search',$index['subject'])[0];
        $instructions=static function(string $body):string{$start=strpos($body,"Njia ya kutafuta:");$end=strpos($body,"\n\nHakiki taarifa kupitia");return substr($body,$start,$end-$start);};
        $choices[$indexKey]['subject']=$label;
        $indexSteps=str_replace('button ya Tafuta matokeo','button ya Fungua ukurasa',str_replace('button ya Tafuta selection kwa namba','button ya Fungua ukurasa',$instructions($index['body'])));
        $schoolSteps=str_replace('button ya Tafuta kupitia shule','button ya Fungua ukurasa',str_replace('button ya Tafuta selection kupitia shule','button ya Fungua ukurasa',$instructions($school['body'])));
        $schoolSteps=str_replace('1. Bonyeza button ya Fungua ukurasa iliyo chini.','1. Bonyeza button moja iliyo chini, kisha kwenye ukurasa huo chagua sehemu ya kutafuta kupitia shule.',$schoolSteps);
        $choices[$indexKey]['body']=preg_replace('/^ElimuTaifa:\s*/','',$label)."\n\nUkurasa mmoja una njia mbili. Chagua njia unayotaka kutumia:\n\n".$indexSteps."\n\n".$schoolSteps."\n\nHakiki taarifa kupitia link ya chanzo rasmi kwenye ukurasa. ElimuTaifa ni jukwaa huru.\n\nFungua ukurasa: ".$index['action_url'];
        $choices[$indexKey]['action_label']='Fungua ukurasa wa '.preg_replace('/^ElimuTaifa:\s*/','',$label);
        unset($choices[$key]);
    }
    return $choices;
}
