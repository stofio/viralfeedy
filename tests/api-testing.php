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
echo "Testing bounds and format fixtures passed\n";
