<?php
// CLI-only synthetic preview generation; never loads application configuration.
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require dirname(__DIR__).'/includes/email-templates.php';
$order=['reference'=>'TW-DEMO-20261011','createdAt'=>'2026-10-10T23:45:00+00:00','status'=>'received','data'=>[
'name'=>'Amina Demo','email'=>'amina@example.test','phone'=>'+255 000 000 000','plan'=>'Premium','type'=>'Custom','style'=>'Atlas',
'siteName'=>'Brightpath Learning','colours'=>'Techware blue, deep navy and warm white','readiness'=>'Help','budget'=>'TZS 1,500,000–2,500,000 / discuss the final scope',
'reference'=>'https://example.test/inspiration','details'=>"We need a learning website that helps students find courses, ask questions and follow announcements. The homepage should explain our offer clearly, with a sidebar for the course catalogue and a simple mobile menu.\n\nRequirements / Mahitaji:\n• Public course listings with search and filters.\n• Student accounts and project progress.\n• Clear prices, contact details and frequently asked questions.\n• English and Kiswahili content with an accessible mobile layout.\n\nPlease help us agree on a practical first release before adding payments and reporting. Our team will provide final copy, photos and brand guidelines.\n\nLong reference for wrapping: DEMO-".str_repeat('ABCDEFG12345',14),
'audience'=>'Students, tutors and parents in Tanzania','goals'=>"Make courses easier to discover.\nReduce repeated questions.\nCollect clear enquiries.",
'pages'=>"Home\nCourses\nAbout\nHelp & FAQ\nContact",'features'=>'Course search, student account, bilingual content, enquiry form and progress updates.',
'integrations'=>'Google Sheets for enquiries. Payment provider to be agreed after scope review.','domain'=>'We need help choosing a domain and hosting plan.',
'timeline'=>'First release in 4–6 weeks after content is approved.','contentNeeds'=>'Copy editing, course photos and help arranging the FAQ.'
]];
$mark=static function(string $html): string {
    return (string)preg_replace('/(<body[^>]*>)/','$1<div style="padding:13px 16px;background:#fff7dd;color:#624a0a;font:12px/1.7 Arial,sans-serif;text-align:center;">SAMPLE PREVIEW — synthetic details only. No email has been sent.<br>MFANO TU — taarifa za majaribio; hakuna email iliyotumwa.</div>',$html,1);
};
foreach(['order-email'=>tw_order_email_content($order),'otp-email'=>tw_otp_email_content('024681')] as $name=>$content){
    file_put_contents(__DIR__.'/'.$name.'.html',$mark($content['html']));
    file_put_contents(__DIR__.'/'.$name.'.txt',$content['text']);
}
echo "Synthetic email previews generated.\n";