<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/includes/content_monitoring.php';
function check_monitor(bool $ok,string $message): void {if(!$ok)throw new RuntimeException($message);}
$db=et_open_database(':memory:');
$item=['title'=>'Exam update','body'=>'Original information','source_name'=>'Source <example>','source_url'=>'https://example.com/results'];
et_content_save_monitor($db,7,$item,true,1,[]);
$meta=et_content_monitor_meta($db)[7];
check_monitor(et_content_is_reviewed($item,$meta),'Saved review missing');
$changed=$item;$changed['body']='Changed information';
check_monitor(!et_content_is_reviewed($changed,$meta),'Old review accepted for changed information');
et_content_save_monitor($db,7,$changed,false,1,$meta);
check_monitor(!et_content_is_reviewed($changed,et_content_monitor_meta($db)[7]),'Saving falsely renewed review');
$html=et_content_source_html($item,$meta);
check_monitor(str_contains($html,'Source &lt;example&gt;') && !str_contains($html,'<img'),'Source HTML invalid');
check_monitor(!str_contains(et_content_source_html($item,['source_logo'=>'javascript:alert(1)']),'<img'),'Unsafe logo rendered');
check_monitor(et_content_source_html(['source_url'=>'javascript:alert(1)'],[])==='','Unsafe source rendered');
echo "Content monitoring checks passed\n";
