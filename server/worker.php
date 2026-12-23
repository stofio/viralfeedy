<?php
function vfFetch(string $handle):array{
    $version=getenv('VF_GRAPH_VERSION');
    $id=getenv('VF_IG_ID');
    if(!preg_match('/^v[0-9]+\.0$/D',$version)||!ctype_digit($id)||!getenv('VF_TOKEN'))throw new RuntimeException('Configurazione Meta assente');
    $fields="business_discovery.username($handle){id,username,followers_count,profile_picture_url,media.limit(25){id,caption,media_type,media_product_type,permalink,media_url,thumbnail_url,timestamp,comments_count,like_count,view_count}}";
    $http=curl_init("https://graph.facebook.com/$version/$id?fields=".rawurlencode($fields));
    $quota=null;
    curl_setopt_array($http,[CURLOPT_HTTPHEADER=>['Authorization: Bearer '.getenv('VF_TOKEN')],CURLOPT_TIMEOUT=>25,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_HEADERFUNCTION=>function($c,$line)use(&$quota){
            if(stripos($line,'x-app-usage:')===0){
                $u=json_decode(substr($line,12),true);
                if($u)$quota=min(100,max(array_map('intval',$u)));
            }
            return strlen($line);
        }]);
    $body=json_decode((string)curl_exec($http),true);
    $data=$body['business_discovery']??[];
    if(!isset($data['id'])||strtolower($data['username']??'')!==$handle)
        throw new RuntimeException('Meta '.(int)($body['error']['code']??0),(int)($body['error']['code']??0));
    return [$data,$quota];
}
function vfRun(PDO $db,callable $fetch):void{
    if(!$db->query("SELECT GET_LOCK('vf_worker',0)")->fetchColumn())return;
    try{
        $db->beginTransaction();
        $paused=$db->query('SELECT paused FROM vf_control WHERE id=1 FOR UPDATE')->fetchColumn();
        $db->exec('UPDATE vf_control SET heartbeat=NOW() WHERE id=1');
        $job=$paused?false:$db->query("SELECT m.*,a.handle FROM vf_monitor m JOIN vf_account a ON a.id=m.account WHERE m.due<=NOW() AND a.state='active' ORDER BY m.due,m.account LIMIT 1 FOR UPDATE")->fetch();
        if(!$job){$db->commit();return;}
        $id=$job['account'];$lease=bin2hex(random_bytes(16));
        vfQuery($db,'UPDATE vf_monitor SET lease=?,due=NOW()+INTERVAL 3 MINUTE WHERE account=?',[$lease,$id]);
        $db->commit();
        try{
            [$data,$quota]=$fetch($job['handle']);
            $db->beginTransaction();
            $a=vfQuery($db,'SELECT * FROM vf_account WHERE id=? FOR UPDATE',[$id])->fetch();
            if(!vfQuery($db,'SELECT hours FROM vf_monitor WHERE account=? AND lease=? FOR UPDATE',[$id,$lease])->fetchColumn()){
                $db->rollBack();return;
            }
            if($a['ig_id']!==null && $a['ig_id']!==(string)$data['id'])throw new UnexpectedValueException();
            vfQuery($db,'UPDATE vf_account SET ig_id=?,followers=?,measured=CURDATE(),avatar=? WHERE id=?',[$data['id'],$data['followers_count']??null,$data['profile_picture_url']??null,$id]);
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
            vfQuery($db,'UPDATE vf_monitor SET last_ok=NOW(),attempts=0,error=NULL,lease=NULL,due=NOW()+INTERVAL IF(EXISTS(SELECT 1 FROM vf_follow WHERE account=?),LEAST(hours,24),hours) HOUR WHERE account=?',[$id,$id]);
            vfQuery($db,"INSERT INTO vf_event(action,account) VALUES('Sync',?)",[$id]);
            vfQuery($db,'UPDATE vf_control SET quota=?,paused=IF(? >=80,1,paused) WHERE id=1',[$quota,$quota??0]);
            $db->commit();
        }catch(Throwable $e){
            if($db->inTransaction())$db->rollBack();
            $code=(int)$e->getCode();
            $error=str_starts_with($e->getMessage(),'Meta ')?'Meta '.$code:'Errore sync · '.$code;
            vfQuery($db,'UPDATE vf_monitor SET lease=NULL,error=?,due=NOW()+INTERVAL IF(attempts>=2,1440,15) MINUTE,attempts=attempts+1 WHERE account=? AND lease=?',[$error,$id,$lease]);
            vfQuery($db,"INSERT INTO vf_event(action,account,detail) VALUES('Errore',?,?)",[$id,$error]);
            if(in_array($code,[4,17,32,190,613],true))$db->exec('UPDATE vf_control SET paused=1');
        }
    }finally{
        if($db->inTransaction())$db->rollBack();
        $db->query("SELECT RELEASE_LOCK('vf_worker')");
    }
}
if(PHP_SAPI==='cli' && ($argv[1]??'')==='sync'){
    if(!getenv('VF_TOKEN')||!getenv('VF_IG_ID')||!getenv('VF_GRAPH_VERSION')||!extension_loaded('curl'))exit(2);
    vfRun(vfDb(),'vfFetch');exit;
}
