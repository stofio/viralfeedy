<?php
require __DIR__.'/../server/api_testing.php';
function check($ok,$message){if(!$ok)throw new RuntimeException($message);}
$r=vfTestStart(['handle'=>'@sample.user','mode'=>'all','requests'=>999,'hour'=>999,'threshold'=>99,'posts'=>99999]);
check($r['handle']==='sample.user','Normalize account');
check($r['max_requests']===40 && $r['hour_cap']===40 && $r['threshold']===60 && $r['max_posts']===10000,'Safety bounds');
check(array_values(array_filter(array_column($r['plan'],'limit'),fn($n)=>$n===500))!==[],'Test 500');
check(vfTestFormat(['media_type'=>'VIDEO','media_product_type'=>'REELS'])==='reel','Reel');
check(vfTestFormat(['media_type'=>'CAROUSEL_ALBUM'])==='carousel','Carousel');
check(vfTestFormat(['media_type'=>'IMAGE'])==='image','Image excluded');
check(vfTestFormat(['media_type'=>'VIDEO'])==='video','Unknown video format');
check(vfTestPeak(['call_count'=>15,'total_time'=>50,'total_cputime'=>22])===50,'Usage peak');
try{vfTestStart(['handle'=>'x){token','mode'=>'all']);throw new RuntimeException('Invalid account accepted');}catch(DomainException $e){}
require __DIR__.'/../server/backfill.php';
$q=vfBatchPlan([['id'=>1,'niche'=>9,'handle'=>'one'],['id'=>2,'niche'=>9,'handle'=>'two'],['id'=>3,'niche'=>10,'handle'=>'three'],['id'=>4,'niche'=>11,'handle'=>'four']]);
check(array_column($q['todo'],0)===[1,3,4,2],'Mixed categories');
vfBatchAdvance($q,'abc');
check(array_column($q['todo'],0)===[3,4,2,1],'History after first pass');
vfBatchAdvance($q,null,'not eligible');vfBatchAdvance($q,null);vfBatchAdvance($q,null);
vfBatchAdvance($q,'abc');
check($q['checked']===4&&$q['complete']===2&&count($q['errors'])===2&&$q['status']==='done','Cursor termination');
check(str_contains(vfBatchFields('good.handle','abc=',200),'media.limit(200).after(abc=)'), 'Cursor field');
try{vfBatchFields('sample','x){token',200);throw new RuntimeException('Invalid cursor accepted');}catch(UnexpectedValueException $e){}
$media=vfBatchMedia(['media'=>['data'=>[['media_type'=>'IMAGE'],['id'=>'1234','media_type'=>'VIDEO','timestamp'=>'2026-01-01','permalink'=>'https://www.instagram.com/reel/sample/']]]]);
check(count($media)===1 && vfTestFormat($media[0])==='reel','Filter media');
$q=vfBatchPlan([['id'=>1,'niche'=>9,'handle'=>'one'],['id'=>2,'niche'=>10,'handle'=>'two']]);
$q['status']='active';
vfBatchFailure($q,110);
check($q['status']==='active' && $q['todo'][0][0]===2 && $q['checked']===1 && isset($q['errors']['one']),'Unavailable account cannot stall the batch');
vfBatchFailure($q,2);vfBatchFailure($q,2);vfBatchFailure($q,2);
check($q['after']>=time()+3598 && $q['todo'][0][0]===2,'Transient retry preserves the queue');
$budget=['stamp'=>gmdate('Y-m-d H:i:s'),'usage'=>['total_time'=>44]];
check(vfBatchSize(0,$budget)===200 && vfBatchSize(2,$budget)===50,'Batch size and retry');
$budget['usage']['total_time']=45;
check(vfBatchSize(0,$budget)===100,'Reduce near threshold');
$budget['usage']['total_time']=50;
check(vfBatchSize(0,$budget)===50,'Reduce again before cooldown');
$prior=['todo'=>[[1,'one','keep'],[2,'two','exclude'],[4,'four',null]],'errors'=>['three'=>'unavailable','five'=>'other']];
$astro=vfBatchAstrology($prior,[['id'=>1,'handle'=>'one','niche'=>9],['id'=>2,'handle'=>'two','niche'=>10],
    ['id'=>3,'handle'=>'three','niche'=>9],['id'=>4,'handle'=>'four','niche'=>9]],['200 letti · 116 nuovi']);
check($astro['todo']===[[4,'four',null],[1,'one','keep']] && $astro['checked']===2 && $astro['total']===3,'Only zodiac, preserve history');
check($astro['parked']===$prior && $astro['added']===116 && count($astro['errors'])===1 && str_ends_with(vfBatchTarget($astro),' AND niche=9'),'Scope guard and counters');
echo "Testing bounds and format fixtures passed\n";
check(!str_contains(vfProfileFields('test.profile'),'media.limit'),'Profile request has no post pagination');
check(str_contains(vfProfileFields('test.profile'),'profile_picture_url'),'Profile avatar included');
$all=vfBatchMedia(['media'=>['data'=>[['id'=>'10','media_type'=>'IMAGE','timestamp'=>'2026-01-01','permalink'=>'https://www.instagram.com/p/example/']]]],true);
check(count($all)===1,'Saved account history includes image posts');
$q=vfBatchPlan([['id'=>1,'niche'=>4,'handle'=>'psych'],['id'=>2,'niche'=>9,'handle'=>'astro'],['id'=>3,'niche'=>12,'handle'=>'cards']]);
check(count($q['todo'])===3,'Selected history includes all existing niches');

$q=vfBatchPlan([['id'=>1,'niche'=>13,'handle'=>'gambling.one'],['id'=>2,'niche'=>13,'handle'=>'gambling.two']]);
$q['scope']='gambling';
check(count($q['todo'])===2 && vfBatchTarget($q)===VF_GAMBLING_TARGET,'Isolated gambling batch targets all public active gambling accounts');
check(vfBatchTarget(['scope'=>9])!==vfBatchTarget($q),'Astrology scope unchanged');

require __DIR__.'/../server/backend.php';
$state=['accounts'=>['one','two']];
vfAccountFolderChange($state,['folder_action'=>'create','name'=>'Test A']);
vfAccountFolderChange($state,['folder_action'=>'create','name'=>'Test B']);
[$a,$b]=array_column($state['folders'],'key');
vfAccountFolderChange($state,['folder_action'=>'add','key'=>$a,'handles'=>['one','two']]);
vfAccountFolderChange($state,['folder_action'=>'add','key'=>$b,'handles'=>['one']]);
check($state['folders'][0]['ids']===['one','two'] && $state['folders'][1]['ids']===['one'],'Multi-folder accounts');
vfAccountFolderChange($state,['folder_action'=>'move','key'=>$b,'handles'=>['two']]);
check($state['folders'][0]['ids']===['one']&&$state['folders'][1]['ids']===['one','two'],'Move accounts');
vfAccountFolderChange($state,['folder_action'=>'rename','key'=>$b,'name'=>'Renamed']);
check($state['folders'][1]['name']==='Renamed','Rename folder');
vfAccountFolderChange($state,['folder_action'=>'delete','key'=>$a]);
check($state['accounts']===['one','two']&&count($state['folders'])===1,'Delete folder preserves saved accounts');
try{vfAccountFolderChange($state,['folder_action'=>'add','key'=>$b,'handles'=>['unknown']]);throw new RuntimeException('Unsaved account accepted');}catch(DomainException $e){}
