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
echo "Testing bounds and format fixtures passed\n";
