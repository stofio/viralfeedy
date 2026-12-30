<?php
// One private, resumable import. It never enrolls an account in vf_monitor.
const VF_BATCH_TARGET="niche IN (9,10,11) AND state='active' AND is_public=1";
const VF_GAMBLING_TARGET="niche=13 AND state='active' AND is_public=1";
const VF_BATCH_POLICY=['cap'=>35,'threshold'=>55];

function vfBatchPlan(array $accounts):array{
    $groups=[9=>[],10=>[],11=>[]];
    foreach($accounts as $a)$groups[(int)$a['niche']][]=[(int)$a['id'],$a['handle'],null];
    $todo=[];
    for($i=0;$i<max(array_map('count',$groups));$i++){
        foreach($groups as $group)if(isset($group[$i]))$todo[]=$group[$i];
    }
    if(!$todo)throw new DomainException('Nessun profilo disponibile.');
    return ['total'=>count($todo),'todo'=>$todo,'checked'=>0,'complete'=>0,'errors'=>[],
        'read'=>0,'added'=>0,'pages'=>0,'failures'=>0,'after'=>0,'tries'=>0,'status'=>'paused',
        'note'=>'','beat'=>0,'created'=>time(),'source'=>null];
}
function vfBatchLock(PDO $db,callable $fn,string $slot='backfill'):mixed{
    $lock='vf_collect_'.($slot==='backfill'?'history':$slot);
    if(!vfQuery($db,'SELECT GET_LOCK(?,18)',[$lock])->fetchColumn())throw new DomainException('Raccolta occupata. Riprova.');
    try{return $fn();}
    finally{vfQuery($db,'SELECT RELEASE_LOCK(?)',[$lock]);}
}
function vfBatchPause(array &$s,string $reason):void{
    $s['status']='paused';$s['note']=$reason;
}
function vfBatchLaunch(string $slot='backfill'):bool{
    if(!function_exists('proc_open')||!is_executable('/usr/bin/php')||!is_executable('/usr/bin/setsid'))return false;
    $env=[];
    foreach(['VF_DSN','VF_USER','VF_PASS','VF_META_KEY','VF_META_DIR'] as $key){
        if(getenv($key)!==false)$env[$key]=getenv($key);
    }
    $null=['file','/dev/null','a'];
    // Only the single-file production release is executable. No input from the request.
    $job=@proc_open(['/usr/bin/setsid','-f','/usr/bin/php',__FILE__,match($slot){'saved-history'=>'collect-saved','profiles'=>'collect-profiles','gambling-history'=>'collect-gambling',default=>'collect-history'}],
        [['file','/dev/null','r'],$null,$null],$pipes,null,$env);
    return is_resource($job)&&proc_close($job)===0;
}
// Narrow a paused run without refetching the first pages or dropping cursors.
// The original checkpoint stays encrypted and is never scheduled by this run.
function vfBatchAstrology(array $prior,array $accounts,array $events):array{
    $accounts=array_values(array_filter($accounts,fn($a)=>(int)$a['niche']===9));
    $s=vfBatchPlan($accounts);
    $s['scope']=9;$s['parked']=$prior;$s['source']=$prior['source']??null;
    $remaining=[];$pages=[];
    foreach($prior['todo']??[] as [$id,$handle,$cursor]){
        if($cursor!==null)$pages[$id]=[$id,$handle,$cursor];
    }
    $history=[];
    foreach($s['todo'] as $row){
        [$id,$handle]=$row;
        if(isset($pages[$id])&&$pages[$id][1]===$handle){
            $history[]=$pages[$id];$s['checked']++;
        }elseif(isset($prior['errors'][$handle])){
            $s['errors'][$handle]=$prior['errors'][$handle];$s['checked']++;
        }else $remaining[]=$row;
    }
    $s['todo']=array_merge($remaining,$history);
    if(!$s['todo'])throw new DomainException('Nessun profilo in coda.');
    foreach($events as $e){
        if(preg_match('/^([0-9]+) letti · ([0-9]+) nuovi$/D',$e,$m)){
            $s['pages']++;$s['read']+=(int)$m[1];$s['added']+=(int)$m[2];
        }
    }
    return $s;
}
function vfBatchTarget(array $s):string{
    if(($s['scope']??null)==='gambling')return VF_GAMBLING_TARGET;
    if(in_array($s['scope']??null,['saved','profiles'],true))return "niche IN (".vfNicheIds().") AND state='active' AND is_public=1";
    return VF_BATCH_TARGET.(($s['scope']??null)===9?' AND niche=9':'');
}
function vfBatchAction(PDO $db,string $do):void{
    vfBatchLock($db,function()use($db,$do){
        $s=vfVault(null,'backfill');
        if($do==='pause' && ($s['status']??'')==='active'){
            vfBatchPause($s,'Pausa manuale.');
        }else{
            if($do==='astrology' && ($s['status']??'')==='paused' && !isset($s['scope'])){
                $accounts=$db->query("SELECT id,handle,niche FROM vf_account WHERE ".VF_BATCH_TARGET." AND niche=9 ORDER BY followers DESC,id")->fetchAll();
                $events=vfQuery($db,"SELECT e.detail FROM vf_event e JOIN vf_account a ON e.account=a.id
                    WHERE e.action='Storico' AND a.niche=9 AND e.created>=FROM_UNIXTIME(?)",[$s['created']])->fetchAll(PDO::FETCH_COLUMN);
                $s=vfBatchAstrology($s,$accounts,$events);
            }elseif($do==='start' && !$s){
                $s=vfBatchPlan($db->query("SELECT id,handle,niche FROM vf_account WHERE ".VF_BATCH_TARGET." ORDER BY followers DESC,id")->fetchAll());
            }elseif($do!=='resume'||!$s||!$s['todo']||($s['status']==='active'&&$s['beat']>time()-105)){
                throw new DomainException('Aggiorna lo stato prima di procedere.');
            }
            $s['status']='active';$s['beat']=0;$s['failures']=0;
            $s['expires']=time()+48*3600;
            $s['until']=time()+30*86400;
            $s['note']='Avvio in corso.';
            if(!vfBatchLaunch())vfBatchPause($s,'Avvio automatico non disponibile. Avvia il processo sul server.');
        }
        vfVault($s,'backfill');
    });
}
function vfBatchFields(string $handle,?string $cursor,int $limit):string{
    if(!preg_match('/^(?!.*\.\.)(?!\.)[a-z0-9._]{1,30}(?<!\.)$/D',$handle))throw new UnexpectedValueException();
    if($cursor!==null&&!preg_match('/^[A-Za-z0-9_\-+=\/.]{1,2048}$/D',$cursor))throw new UnexpectedValueException();
    $after=$cursor===null?'':'.after('.$cursor.')';
    return "business_discovery.username($handle){id,username,followers_count,profile_picture_url,media_count,media.limit($limit)".$after.
        '{id,media_type,media_product_type,timestamp,caption,permalink,like_count,comments_count,thumbnail_url,media_url,view_count}}';
}
function vfBatchAdvance(array &$s,?string $next,?string $error=null):void{
    [$id,$handle,$cursor]=array_shift($s['todo']);
    if($cursor===null)$s['checked']++;
    if($next!==null && ($next===$cursor || !preg_match('/^[A-Za-z0-9_\-+=\/.]{1,2048}$/D',$next)))$error='Cursore non valido o ripetuto';
    if($error!==null){
        $s['errors'][$handle]=$error;
        if(++$s['failures']>=10)vfBatchPause($s,'10 profili consecutivi con errori. Controlla Instagram API.');
    }else{
        $s['failures']=0;
        if($next!==null)$s['todo'][]=[$id,$handle,$next];
        else $s['complete']++;
    }
    $s['tries']=0;
    unset($s['cooldownRetry']);
    if(!$s['todo']){$s['status']='done';$s['note']='Raccolta terminata. Controlla eventuali esclusioni.';}
}
function vfBatchMedia(array $data,bool $all=false):array{
    $out=[];
    foreach($data['media']['data']??[] as $m){
        if(!in_array($m['media_type']??'', ($all?['VIDEO','CAROUSEL_ALBUM','IMAGE']:['VIDEO','CAROUSEL_ALBUM']),true))continue;
        if(!isset($m['id'],$m['timestamp'],$m['permalink'])||strtotime($m['timestamp'])===false)throw new UnexpectedValueException();
        if($m['media_type']==='VIDEO' && preg_match('~/reels?/~',$m['permalink']))$m['media_product_type']='REELS';
        $out[]=$m;
    }
    return $out;
}
// Scale the page down near the usage threshold. The existing graph lock and
// cooldown remain authoritative, even for retries and profile errors.
function vfBatchSize(int $tries,array $budget):int{
    $peak=($budget['stamp']&&strtotime($budget['stamp'].' UTC')>time()-3600)?vfTestPeak($budget['usage']):0;
    $level=max($tries,$peak>=50?2:($peak>=45?1:0));
    return [200,100,50][$level]??50;
}
function vfBatchFailure(array &$s,int $code):void{
    if(in_array($code,[10,190,200],true)){vfBatchPause($s,vfMetaMessage(new RuntimeException('Meta '.$code,$code)));return;}
    if(in_array($code,[100,110],true)){
        vfBatchAdvance($s,null,$code===110?'Meta 110 · profilo non disponibile':'Meta 100 · profilo o campi non disponibili');
        return;
    }
    // A server or network fault might affect all profiles. Preserve the cursor
    // and give the service time to recover before deciding what to do next.
    if(++$s['tries']<=2){$s['after']=time()+60*$s['tries'];$s['note']='Nuovo tentativo con pagina ridotta.';return;}
    $s['tries']=0;
    if(in_array($code,[0,1,2],true)&&empty($s['cooldownRetry'])){
        $s['cooldownRetry']=true;
        $s['after']=time()+3600;
        $s['note']='Attesa di un’ora per errore temporaneo Meta.';
        return;
    }
    vfBatchPause($s,'Errore Meta '.$code.' dopo tre tentativi.');
}
function vfBatchStep(PDO $db,array &$s):void{
    $cfg=vfVault();
    if(time()>$s['until']){vfBatchPause($s,'Controllo dopo 30 giorni. Riprendi per continuare.');return;}
    if(empty($cfg['id'])||empty($cfg['token'])){
        $s['note']='In attesa del collegamento Instagram.';
        if($s['source']!==null||time()>$s['expires'])vfBatchPause($s,'Collega Instagram e riprendi la raccolta.');
        return;
    }
    $s['source']??=$cfg['id'];
    if($s['source']!==$cfg['id']){vfBatchPause($s,'Account API cambiato. Ripristina il collegamento iniziale.');return;}
    if(disk_free_space(__DIR__)<3*1024**3){vfBatchPause($s,'Spazio disponibile inferiore a 3 GB.');return;}
    $b=vfBudget($db);
    if($b['wait']||$b['hour']>=VF_BATCH_POLICY['cap']||($b['stamp']&&strtotime($b['stamp'].' UTC')>time()-3600&&vfTestPeak($b['usage'])>=VF_BATCH_POLICY['threshold'])){
        $s['note']='Attesa automatica per il limite API.';return;
    }
    if(time()<$s['after']){$s['note']='Attesa fino alle '.gmdate('H:i:s',$s['after']).' UTC.';return;}
    [$id,$handle,$cursor]=$s['todo'][0];
    $sql="SELECT * FROM vf_account WHERE id=? AND handle=? AND ".vfBatchTarget($s);
    if(!vfQuery($db,$sql,[$id,$handle])->fetch()){vfBatchAdvance($s,null,'Profilo modificato o inattivo');return;}
    $s['after']=time()+6;
    $limit=vfBatchSize($s['tries'],$b);
    $s['note']='Ultimo tentativo · @'.$handle.' · fino a '.$limit.' post';
    try{
        $profileOnly=($s['scope']??null)==='profiles';
        $fields=$profileOnly?vfProfileFields($handle):vfBatchFields($handle,$cursor,$limit);
        $GLOBALS['vfTestPolicy']=VF_BATCH_POLICY;
        try{
            [$result]=vfGraph(vfDigits($cfg['id']),['fields'=>$fields],$cfg['token']);
        }catch(DomainException $e){
            $s['note']='Attesa API.';return;
        }catch(RuntimeException $e){
            if($e instanceof PDOException)throw $e;
            $code=(int)$e->getCode();
            if(vfBudget($db)['wait']){$s['note']='Attesa automatica per il limite API.';return;}
            vfBatchFailure($s,$code);return;
        }finally{unset($GLOBALS['vfTestPolicy']);}
        $d=$result['business_discovery']??[];
        if(empty($d['id'])||strtolower($d['username']??'')!==$handle){
            vfBatchAdvance($s,null,'Profilo non disponibile');return;
        }
        if($profileOnly){
            $db->beginTransaction();
            $a=vfQuery($db,$sql.' FOR UPDATE',[$id,$handle])->fetch();
            if(!$a||($a['ig_id']!==null&&(string)$a['ig_id']!==(string)$d['id']))throw new UnexpectedValueException();
            vfQuery($db,'UPDATE vf_account SET ig_id=?,name=COALESCE(NULLIF(?,\'\'),name),followers=?,measured=CURDATE(),avatar=? WHERE id=?',
                [$d['id'],$d['name']??null,$d['followers_count']??null,$d['profile_picture_url']??null,$id]);
            foreach(['biography','website','follows_count','media_count'] as $key){
                if(!isset($d[$key])||!is_scalar($d[$key]))continue;
                // vf_event.detail is VARCHAR(240); retain Unicode characters, not bytes.
                preg_match('/^.{0,240}/us',(string)$d[$key],$m);
                vfQuery($db,'INSERT INTO vf_event(action,account,detail) VALUES(?,?,?)',['Profile '.$key,$id,$m[0]??'']);
            }
            vfQuery($db,"INSERT INTO vf_event(action,account,detail) VALUES('Profilo aggiornato',?,?)",[$id,'Metadati Instagram · nessun post']);
            $db->commit();$s['pages']++;vfBatchAdvance($s,null);return;
        }
        $raw=$d['media']['data']??[];
        if(!isset($d['media']['data']) && ($d['media_count']??1)>0){
            vfBatchAdvance($s,null,'Media non disponibili');return;
        }
        $next=$raw?($d['media']['paging']['cursors']['after']??null):null;
        $d['media']['data']=vfBatchMedia($d,in_array($s['scope']??null,['saved','gambling'],true));
        $db->beginTransaction();
        $a=vfQuery($db,$sql.' FOR UPDATE',[$id,$handle])->fetch();
        if(!$a)throw new UnexpectedValueException();
        [, $total,$before]=vfSavePage($db,$a,$d,true);
        vfQuery($db,"INSERT INTO vf_event(action,account,detail) VALUES('Storico',?,?)",[$id,count($raw).' letti · '.($total-$before).' nuovi']);
        $db->commit();
        $s['pages']++;$s['added']+=$total-$before;$s['read']+=count($raw);
        vfBatchAdvance($s,$next?:null);
    }catch(UnexpectedValueException $e){
        if($db->inTransaction())$db->rollBack();
        vfBatchAdvance($s,null,'Identità, dati o cursore non validi');
    }
}
function vfBatchLoop(string $slot='backfill'):void{
    $db=vfDb();
    if(!vfQuery($db,'SELECT GET_LOCK(?,0)',[$slot==='backfill'?'vf_history_runner':'vf_runner_'.$slot])->fetchColumn())return;
    while(true){
        clearstatcache();
        $delay=vfBatchLock($db,function()use($db,$slot){
            $s=vfVault(null,$slot);
            if(($s['status']??'')!=='active')return 0;
            try{vfBatchStep($db,$s);}
            catch(Throwable $e){
                if($db->inTransaction())$db->rollBack();
                vfBatchPause($s,'Verifica necessaria · '.get_class($e).' '.(int)$e->getCode());
            }
            $s['beat']=time();
            vfVault($s,$slot);
            return $s['status']!=='active'?0:(str_starts_with($s['note'],'Attesa')||!$s['source']?30:6);
        },$slot);
        if(!$delay)break;
        sleep($delay);
    }
}
function vfProfileFields(string $handle):string{
    if(!preg_match('/^(?!.*\.\.)(?!\.)[a-z0-9._]{1,30}(?<!\.)$/D',$handle))throw new UnexpectedValueException();
    return "business_discovery.username($handle){id,username,name,followers_count,profile_picture_url,biography,website,follows_count,media_count}";
}
function vfQueueActivate(array &$s,string $slot):void{
    $s['status']='active';$s['beat']=0;$s['failures']=0;
    $s['expires']=time()+48*3600;$s['until']=time()+30*86400;$s['note']='Avvio in corso.';
    // Save the checkpoint before releasing the lock; the runner takes the same lock.
    vfVault($s,$slot);
    if(!vfBatchLaunch($slot)){vfBatchPause($s,'Avvio automatico non disponibile. Riprendi la raccolta.');vfVault($s,$slot);}
}
function vfSavedHistoryAction(PDO $db,array $r):void{
    vfBatchLock($db,function()use($db,$r){
        $slot='saved-history';$s=vfVault(null,$slot);$do=$r['do']??'';
        if($do==='pause'&&($s['status']??'')==='active'){
            vfBatchPause($s,'Pausa manuale.');vfVault($s,$slot);return;
        }
        if($do==='resume'&&!empty($s['todo'])&&(($s['status']??'')!=='active'||($s['beat']??0)<time()-105)){
            vfQueueActivate($s,$slot);return;
        }
        if($do!=='start'||!empty($s['todo']))throw new DomainException('Raccolta già in coda. Riprendi o metti in pausa.');
        $saved=vfSavedAccounts($db);
        $handles=array_values(array_intersect($saved,is_array($r['handles']??null)?array_filter($r['handles'],'is_string'):[]));
        if(!$handles)throw new DomainException('Seleziona almeno un account salvato.');
        $accounts=[];
        foreach(array_chunk($handles,500) as $chunk){
            $marks=implode(',',array_fill(0,count($chunk),'?'));
            $accounts=array_merge($accounts,vfQuery($db,"SELECT id,handle,niche FROM vf_account WHERE handle IN ($marks) AND state='active' AND is_public=1 ORDER BY id",$chunk)->fetchAll());
        }
        $s=vfBatchPlan($accounts);$s['scope']='saved';vfQueueActivate($s,$slot);
    },'saved-history');
}
// Separate checkpoint: never overwrite the existing astrology or saved history.
function vfGamblingHistoryAction(PDO $db,string $do):void{
    $slot='gambling-history';
    vfBatchLock($db,function()use($db,$do,$slot){
        $s=vfVault(null,$slot);
        if($do==='pause'&&($s['status']??'')==='active'){
            vfBatchPause($s,'Pausa manuale.');vfVault($s,$slot);return;
        }
        if($do==='resume'&&!empty($s['todo'])&&(($s['status']??'')!=='active'||($s['beat']??0)<time()-105)){
            vfQueueActivate($s,$slot);return;
        }
        if($do!=='start'||$s)throw new DomainException('Aggiorna lo stato prima di procedere.');
        $s=vfBatchPlan($db->query("SELECT id,handle,niche FROM vf_account WHERE ".VF_GAMBLING_TARGET." ORDER BY COALESCE(followers,0) DESC,id")->fetchAll());
        $s['scope']='gambling';
        vfQueueActivate($s,$slot);
    },$slot);
}
// Enqueue metadata only after insertion, without modifying the history worker.
function vfQueueProfiles(PDO $db,array $accounts):void{
    if(!$accounts)return;
    vfBatchLock($db,function()use($accounts){
        $slot='profiles';$s=vfVault(null,$slot);
        if(empty($s['todo'])){$s=vfBatchPlan($accounts);$s['scope']='profiles';}
        else {
            $known=array_column($s['todo'],0);
            foreach($accounts as $a)if(!in_array((int)$a['id'],$known,true)){
                $s['todo'][]=[(int)$a['id'],$a['handle'],null];$s['total']++;
            }
        }
        if(($s['status']??'')==='active'&&($s['beat']??0)>time()-105)vfVault($s,$slot);
        else vfQueueActivate($s,$slot);
    },'profiles');
}
function vfBatchPage(PDO $db,string $csrf,bool $gambling=false):void{
    $s=vfVault(null,$gambling?'gambling-history':'backfill');
    $cfg=vfVault();$linked=!empty($cfg['token'])&&!empty($cfg['id']);
    $scope=$gambling?'13':(($s['scope']??null)===9?'9':'9,10,11');
    $targets=$db->query("SELECT niche,COUNT(*) n FROM vf_account WHERE ".vfBatchTarget($gambling?['scope'=>'gambling']:$s)." GROUP BY niche ORDER BY niche")->fetchAll(PDO::FETCH_KEY_PAIR);
    $coverage=$db->query("SELECT a.niche,COUNT(DISTINCT a.id) profiles,
        SUM(p.format IN ('reel','video')) videos,
        SUM(p.format IN ('reel','video') AND p.views IS NULL) missing_views,
        SUM(p.format IN ('reel','video') AND p.views>=1000000) million,
        SUM(p.format='carousel') carousels, SUM(p.format='image') images
        FROM vf_account a JOIN vf_post p ON p.account=a.id
        WHERE a.niche IN ($scope) AND a.state='active' AND a.is_public=1 AND p.visible=1
        GROUP BY a.niche")->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
    echo '<h2>Raccolta dello storico'.($gambling?' · Gambling':'').'</h2><nav><a href="?admin&tab=backfill"'.(!$gambling?' class="on"':'').'>Astrologia e spiritualità</a><a href="?admin&tab=backfill&scope=gambling"'.($gambling?' class="on"':'').'>Gambling</a></nav><section>';
    foreach($targets as $id=>$count){
        $c=$coverage[$id]??[];
        echo '<article>'.vfHtml(VF_NICHES[$id]).'<strong>'.(int)($c['profiles']??0).' / '.(int)$count.'</strong>profili con post visibili
            <p>'.(int)($c['videos']??0).' reel e video · '.(int)($c['carousels']??0).' caroselli'.($gambling?' · '.(int)($c['images']??0).' immagini':'').'</p>
            <b>'.(int)($c['million']??0).' video con almeno 1 milione di visualizzazioni</b><br>
            <small>'.(int)($c['missing_views']??0).' video senza conteggio visualizzazioni</small></article>';
    }
    echo '</section><p>Prima fino a 200 contenuti recenti di ogni profilo, poi le pagine precedenti a rotazione. Salviamo dati, link e metriche di reel, video, caroselli'.($gambling?' e immagini':'').'. Nessun file multimediale scaricato. La coda dei monitorati resta invariata.</p>
    <p>Massimo 35 richieste/ora. Pagine ridotte al 45% e al 50% di utilizzo Meta, pausa automatica al 55%. Puoi chiudere la pagina. Verifica dopo 30 giorni.</p>';
    if(!$linked)echo '<p><a href="?admin&tab=meta"><b>Collega Instagram ↗</b></a> · Una raccolta in attesa parte automaticamente se colleghi Instagram entro 48 ore dall’avvio.</p>';
    echo '<form method="post"><input type="hidden" name="csrf" value="'.vfHtml($csrf).'">';
    if(!$s)echo '<button class="on" name="do" value="start">Avvia raccolta · '.array_sum($targets).' profili</button>';
    else{
        $active=$s['status']==='active';
        $stale=$active&&$s['beat']<time()-105;
        $label=['active'=>'Attiva','paused'=>'In pausa','done'=>'Terminata'][$s['status']];
        if($stale)$label=$s['beat']?'Processo non aggiornato':'In attesa del processo';
        echo '<strong>'.$label.'</strong><span>'.vfHtml($s['note']).'</span>';
        if($s['status']==='paused'&&!isset($s['scope']))echo '<button class="on" name="do" value="astrology">Raccogli solo Astrologia e zodiaco</button>';
        if($active)echo '<button name="do" value="pause">Pausa raccolta</button>';
        if($s['todo']&&(!$active||$stale))echo '<button name="do" value="resume">Riprendi raccolta</button>';
    }
    if($scope==='9')echo '<a href="/?zodiac=top#esplora">Più visti ↗</a> <a href="/?zodiac=1m#esplora">Solo 1M+ ↗</a> ';
    echo '<a href="?admin&tab=backfill'.($gambling?'&scope=gambling':'').'">Aggiorna stato</a> <a href="/#esplora">Apri Esplora ↗</a></form>';
    if($s){
        echo '<section>';
        foreach(['Primo passaggio'=>$s['checked'].' / '.$s['total'],'Storici completati'=>$s['complete'],'Profili in coda'=>count($s['todo']),'Pagine elaborate'=>$s['pages'],'Post esaminati'=>$s['read'],'Nuovi post'=>$s['added'],'Esclusi o incompleti'=>count($s['errors'])] as $label=>$n)
            echo '<article><small>'.$label.'</small><strong>'.$n.'</strong></article>';
        echo '</section><p>Ultimo segnale dal processo · '.($s['beat']?gmdate('d/m/Y H:i:s',$s['beat']).' UTC':'—').'</p>';
        if($s['status']==='active'){
            $budget=vfBudget($db);
            echo '<p>Richieste nell’ultima ora · '.$budget['hour'].' / '.VF_BATCH_POLICY['cap'].' per la raccolta, incluse le altre chiamate API.</p>';
            if($budget['wait'])echo '<p>Protezione API · prossima verifica dopo le '.gmdate('H:i:s',time()+$budget['wait']).' UTC.</p>';
        }
        if(!$linked && $s['status']==='active')echo '<p>Attesa fino al '.gmdate('d/m/Y H:i',$s['expires']).' UTC.</p>';
        if($s['errors']){
            echo '<details><summary>Profili da verificare</summary>';
            foreach($s['errors'] as $name=>$why)echo '<p>@'.vfHtml($name).' · '.vfHtml($why).'</p>';
            echo '</details>';
        }
    }
    echo '</main></html>';
}
