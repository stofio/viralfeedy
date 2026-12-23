<?php
// Disposable seeded database only.
require 'server/backend.php';
require 'server/manual.php';
require 'server/meta.php';
require 'server/worker.php';
$db=vfDb();
if($db->query('SELECT DATABASE()')->fetchColumn()!=='vf_test')exit(2);
$ids=$db->query('SELECT id FROM vf_account WHERE pilot IS NOT NULL ORDER BY pilot')->fetchAll(PDO::FETCH_COLUMN);
assert(count($ids)===50);
vfAction($db,'48',$ids,0);
try{
    vfAction($db,'24',[$db->query("SELECT id FROM vf_account WHERE state='active' AND pilot IS NULL LIMIT 1")->fetchColumn()],0);
    assert(false);
}catch(DomainException $e){}
$fake=fn($h)=>[['id'=>'1','username'=>$h,'media'=>['data'=>[['id'=>'test','media_type'=>'IMAGE','timestamp'=>'2025-01-01','permalink'=>'https://www.instagram.com/p/test/','like_count'=>14]]]],32];
vfRun($db,$fake);
assert(count(vfFeed($db,'latest',null,null,null))===0);
vfAction($db,'Riprendi',[],0);
$db->exec('UPDATE vf_monitor SET due=NOW()+INTERVAL 1 DAY');
for($i=0;$i<2;$i++){
    vfAction($db,'Aggiorna',[$ids[0]],0);
    vfRun($db,$fake);
}
assert(count(vfFeed($db,'latest',null,null,null))===1);
assert(count(vfFeed($db,'views',null,null,null))===0);
vfAction($db,'Archivia',[$ids[0]],0);
assert(count(vfFeed($db,'latest',null,null,null))===0);
$db->exec("INSERT INTO vf_post(media_id,account,niche,format,published,observed,likes,views,score)
 SELECT seq,$ids[1],1+MOD(seq,8),'reel',NOW()-INTERVAL FLOOR(seq/4) SECOND,NOW(),seq,seq,FLOOR(seq/100) FROM seq_1_to_250000");
$db->exec("INSERT INTO vf_content(post,permalink) SELECT id,'test' FROM vf_post WHERE visible=1");
$db->query('ANALYZE TABLE vf_post')->fetchAll();
foreach(['latest'=>'published','trending'=>'score','likes'=>'likes','views'=>'views'] as $sort=>$key){
    $cursor=null;$seen=[];$time=[];
    for($i=0;$i<100;$i++){
        $start=hrtime(true);
        $rows=vfFeed($db,$sort,$sort==='trending'?4:null,null,$cursor);
        $time[]=(hrtime(true)-$start)/1e6;
        assert(count($rows)===24);
        foreach($rows as $r){
            assert(!isset($seen[$r['id']]));
            $seen[$r['id']]=true;
            $cursor=[$r[$key],$r['id']];
        }
    }
    sort($time);echo "$sort p95 ".$time[94]." ms\n";
}
