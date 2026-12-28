<?php
function vfFetch(string $handle):array{
    return vfDiscover(vfVault(),$handle);
}
// The caller holds the account row lock and controls the transaction.
function vfSavePage(PDO $db,array $a,array $data,bool $history=false):array{
    $id=(int)$a['id'];
    if($a['ig_id']!==null && $a['ig_id']!==(string)$data['id'])throw new UnexpectedValueException();
    vfQuery($db,'UPDATE vf_account SET ig_id=?,followers=?,measured=CURDATE(),avatar=? WHERE id=?',[$data['id'],$data['followers_count']??null,$data['profile_picture_url']??null,$id]);
    $before=vfQuery($db,'SELECT COUNT(*) FROM vf_post WHERE account=?',[$id])->fetchColumn();
    foreach($data['media']['data']??[] as $m){
        $format=match($m['media_type']){'IMAGE'=>'image','CAROUSEL_ALBUM'=>'carousel','VIDEO'=>($m['media_product_type']??'')==='REELS'?'reel':'video'};
        $metrics=[$m['like_count']??null,$m['view_count']??null,$m['comments_count']??null];
        vfQuery($db,'INSERT INTO vf_post(media_id,account,niche,format,published,observed,likes,views,comments)
            VALUES(?,?,?,?,?,NOW(),?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id),observed=NOW(),likes=VALUES(likes),views=VALUES(views),comments=VALUES(comments),score=NULL',
            [$m['id'],$id,$a['niche'],$format,gmdate('Y-m-d H:i:s',strtotime($m['timestamp'])),...$metrics]);
        $post=$db->lastInsertId();
        if((int)vfQuery($db,'SELECT account FROM vf_post WHERE id=?',[$post])->fetchColumn()!==(int)$id)throw new UnexpectedValueException();
        vfQuery($db,'INSERT INTO vf_content(post,caption,permalink,thumbnail) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE caption=VALUES(caption),thumbnail=VALUES(thumbnail),permalink=VALUES(permalink)',
            [$post,$m['caption']??null,$m['permalink'],$m['thumbnail_url']??($m['media_type']==='VIDEO'?null:($m['media_url']??null))]);
        vfQuery($db,'INSERT INTO vf_metric VALUES(?,NOW(),?,?,?) ON DUPLICATE KEY UPDATE likes=VALUES(likes),views=VALUES(views),comments=VALUES(comments)',[$post,...$metrics]);
    }
    vfScores($db,$id,$history?(int)$before:null);
    $total=(int)vfQuery($db,'SELECT COUNT(*) FROM vf_post WHERE account=?',[$id])->fetchColumn();
    $read=count($data['media']['data']??[]);
    return [$read,$total,$before];
}
function vfRun(PDO $db,callable $fetch,?int $selected=null):array{
    if(!$db->query("SELECT GET_LOCK('vf_worker',0)")->fetchColumn())throw new DomainException('Raccolta già in corso.');
    try{
        $db->beginTransaction();
        $paused=$db->query('SELECT paused FROM vf_control WHERE id=1 FOR UPDATE')->fetchColumn();
        $db->exec('UPDATE vf_control SET heartbeat=NOW() WHERE id=1');
        if($selected!==null){
            $job=vfQuery($db,"SELECT id account,handle FROM vf_account WHERE id=? AND niche IN (".vfNicheIds().") AND is_public=1 AND state='active' FOR UPDATE",[$selected])->fetch();
            if(!$job)throw new DomainException('Solo profili pubblici attivi.');
            vfQuery($db,"INSERT INTO vf_monitor(account,hours,due) VALUES(?,48,NOW()) ON DUPLICATE KEY UPDATE account=account",[$selected]);
            if($db->query('SELECT COUNT(*) FROM vf_monitor')->fetchColumn()>50)throw new DomainException('Limite di 50 profili. Rimuovi un profilo dalla coda.');
        }else{
            $job=$paused?false:$db->query("SELECT m.*,a.handle FROM vf_monitor m JOIN vf_account a ON a.id=m.account WHERE m.due<=NOW() AND a.niche IN (".vfNicheIds().") AND a.state='active' ORDER BY m.due,m.account LIMIT 1 FOR UPDATE")->fetch();
        if(!$job){$db->commit();return [];}
        }
        $id=$job['account'];$lease=bin2hex(random_bytes(16));
        vfQuery($db,'UPDATE vf_monitor SET lease=?,due=NOW()+INTERVAL 3 MINUTE WHERE account=?',[$lease,$id]);
        $db->commit();
        try{
            [$data,$quota]=$fetch($job['handle']);
            $db->beginTransaction();
            $a=vfQuery($db,'SELECT * FROM vf_account WHERE id=? FOR UPDATE',[$id])->fetch();
            if(!vfQuery($db,'SELECT hours FROM vf_monitor WHERE account=? AND lease=? FOR UPDATE',[$id,$lease])->fetchColumn()){
                $db->rollBack();return ['error'=>'Raccolta annullata'];
            }
            [$read,$total,$before]=vfSavePage($db,$a,$data);
            vfQuery($db,'UPDATE vf_monitor SET last_ok=NOW(),attempts=0,error=NULL,lease=NULL,due=NOW()+INTERVAL IF(EXISTS(SELECT 1 FROM vf_follow WHERE account=? AND user_id<>0),LEAST(hours,24),hours) HOUR WHERE account=?',[$id,$id]);
            vfQuery($db,"INSERT INTO vf_event(action,account,detail) VALUES('Sync',?,?)",[$id,"$read letti · ".($total-$before)." nuovi"]);
            vfQuery($db,'UPDATE vf_control SET quota=?,paused=IF(? >=80,1,paused) WHERE id=1',[$quota,$quota??0]);
            $db->commit();
            return ['read'=>$read,'added'=>$total-$before,'posts'=>$total,'time'=>gmdate('Y-m-d H:i:s')];
        }catch(Throwable $e){
            if($db->inTransaction())$db->rollBack();
            $code=(int)$e->getCode();
            $error=str_starts_with($e->getMessage(),'Meta ')?'Meta '.$code:'Errore sync · '.$code;
            vfQuery($db,'UPDATE vf_monitor SET lease=NULL,error=?,due=NOW()+INTERVAL IF(attempts>=2,1440,15) MINUTE,attempts=attempts+1 WHERE account=? AND lease=?',[$error,$id,$lease]);
            vfQuery($db,"INSERT INTO vf_event(action,account,detail) VALUES('Errore',?,?)",[$id,$error]);
            return ['error'=>vfMetaMessage($e),'stop'=>!($code===100||($e instanceof DomainException && str_starts_with($error,'Errore') && str_contains($e->getMessage(),'Profilo non disponibile')))];

        }
    }finally{
        if($db->inTransaction())$db->rollBack();
        $db->query("SELECT RELEASE_LOCK('vf_worker')");
    }
}
