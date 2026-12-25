<?php
declare(strict_types=1);

function vfDb(): PDO {
    $db=new PDO(getenv('VF_DSN') ?: 'mysql:unix_socket=/run/mysqld/mysqld.sock;dbname=viralfeedy;charset=utf8mb4',
        getenv('VF_USER') ?: 'viralfeedy', getenv('VF_PASS') ?: throw new RuntimeException('Configure VF_PASS'),
        [PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec("SET time_zone='+00:00'");
    return $db;
}
function vfQuery(PDO $db,string $sql,array $args=[]): PDOStatement {
    $s=$db->prepare($sql);
    $s->execute($args);
    return $s;
}
// Fetch a narrow page first. Fetch captions and cover URLs only for those IDs.
function vfFeed(PDO $db,string $sort,?int $niche,?string $format,?array $cursor): array {
    $key=['latest'=>'published','views'=>'views','likes'=>'likes','trending'=>'score'][$sort]??throw new InvalidArgumentException();
    $where="visible=1 AND $key IS NOT NULL";
    $args=[];
    foreach(['niche'=>$niche,'format'=>$format] as $k=>$v){
        if($v!==null){$where.=" AND $k=?";$args[]=$v;}
    }
    if($cursor){
        $where.=" AND ($key < ? OR ($key=? AND id<?))";
        array_push($args,$cursor[0],$cursor[0],$cursor[1]);
    }
    return vfQuery($db,"SELECT p.*,a.handle,c.permalink,c.thumbnail,c.caption FROM
      (SELECT id FROM vf_post WHERE $where ORDER BY $key DESC,id DESC LIMIT 24) page
      JOIN vf_post p ON p.id=page.id JOIN vf_account a ON a.id=p.account
      JOIN vf_content c ON c.post=p.id ORDER BY p.$key DESC,p.id DESC",$args)->fetchAll();
}
function vfAction(PDO $db,string $action,array $ids,int $niche):void {
    $db->beginTransaction();
    try {
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE');
        if(in_array($action,['Pausa','Riprendi'],true)){
            vfQuery($db,'UPDATE vf_control SET paused=? WHERE id=1',[(int)($action==='Pausa')]);
            vfQuery($db,'INSERT INTO vf_event(action) VALUES(?)',[$action]);
        }else{
            if(!$ids || count($ids)>100)throw new DomainException('Seleziona da 1 a 100 profili.');
            foreach($ids as $id){
                $row=vfQuery($db,'SELECT * FROM vf_account WHERE id=? FOR UPDATE',[$id])->fetch();
                if(!$row)throw new DomainException('Profilo assente');
                if(in_array($action,['Attiva','Archivia','Revisione'],true)){
                    $state=['Attiva'=>'active','Archivia'=>'archive','Revisione'=>'review'][$action];
                    $target=$niche ?: $row['niche'];
                    if($state==='active' && (!$target || !$row['is_public']))throw new DomainException('Serve una nicchia e una fonte pubblica autorizzata.');
                    vfQuery($db,"UPDATE vf_account SET state=?,niche=?,reason='Scelta admin' WHERE id=?",[$state,$target,$id]);
                    vfQuery($db,'UPDATE vf_post SET visible=?,niche=COALESCE(?,niche) WHERE account=?',[(int)($state==='active'),$target,$id]);
                    if($state!=='active')vfQuery($db,'DELETE FROM vf_monitor WHERE account=?',[$id]);
                }elseif($action==='Rimuovi'){
                    vfQuery($db,'DELETE FROM vf_monitor WHERE account=?',[$id]);
                }elseif(in_array($action,['6','24','48','168','Aggiorna'],true)){
                    if($row['state']!=='active')throw new DomainException('Seleziona solo profili attivi.');
                    vfQuery($db,"INSERT INTO vf_monitor(account,hours,due) VALUES(?,?,NOW()) ON DUPLICATE KEY UPDATE ".
                        ($action==='Aggiorna'?'due=IF(lease IS NULL,NOW(),due),attempts=0':'hours=VALUES(hours)'),[$id,(int)$action ?:48]);
                }else throw new DomainException('Azione sconosciuta');
                vfQuery($db,'INSERT INTO vf_event(action,account,detail) VALUES(?,?,?)',[$action,$id,$row['state'].' / '.$row['niche'].' → '.($niche?:'–')]);
            }
            if($db->query('SELECT COUNT(*) FROM vf_monitor')->fetchColumn()>50)throw new DomainException('Limite pilota di 50 profili superato.');
        }
        $db->commit();
    }catch(Throwable $e){$db->rollBack();throw $e;}
}
function vfHtml($s):string{return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function vfGroupSnapshot(PDO $db,string $group,bool $lock=false):array {
    if(!in_array($group,['archive','review'],true))throw new DomainException('Gruppo non valido');
    $ids=$db->query("SELECT id FROM vf_account WHERE state='$group' ORDER BY id".($lock?' FOR UPDATE':''))->fetchAll(PDO::FETCH_COLUMN);
    return [count($ids),hash('sha256',$group.implode(',',$ids))];
}
function vfPurgeGroup(PDO $db,string $group):void {
    $db->beginTransaction();
    try {
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE');
        [$count,$hash]=vfGroupSnapshot($db,$group,true);
        if(!$count || !hash_equals($hash,(string)($_POST['snapshot']??'')) || ($_POST['confirm']??'')!=="ELIMINA $count")
            throw new DomainException('Verifica il numero e la conferma. Nessuna eliminazione.');
        foreach(['vf_follow','vf_monitor','vf_post'] as $table)
            $db->exec("DELETE t FROM $table t JOIN vf_account a ON a.id=t.account WHERE a.state='$group'");
        $deleted=$db->exec("DELETE FROM vf_account WHERE state='$group'");
        if($deleted!==$count)throw new DomainException('Archivio modificato. Nessuna eliminazione.');
        vfQuery($db,"INSERT INTO vf_event(action,detail) VALUES('Pulizia $group',?)",["$count profili"]);
        $db->commit();
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        throw new DomainException('Eliminazione annullata. Controlla conferma, archivio e permessi del database.');
    }
}
function vfAdmin(PDO $db):void {
    $token=$_SESSION['csrf']??=bin2hex(random_bytes(24));
    if(isset($_GET['manual']))vfManual($db,$token);
    if(($_GET['tab']??'')==='meta')vfMetaFlow($db,$token);
    $message='';
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(!hash_equals($token,(string)($_POST['csrf']??''))){http_response_code(403);exit;}
        try{
            if(($_POST['do']??'')==='purgeGroup')vfPurgeGroup($db,(string)($_GET['tab']??''));
            else vfAction($db,(string)$_POST['do'],array_map('intval',$_POST['ids']??[]),(int)($_POST['target']??0));
            header('Location: ?admin&'.http_build_query(array_diff_key($_GET,['admin'=>1])),true,303);exit;
        }catch(DomainException $e){$message=$e->getMessage();}
    }
    $control=$db->query('SELECT * FROM vf_control')->fetch();
    $niches=$db->query('SELECT id,label FROM vf_niche')->fetchAll(PDO::FETCH_KEY_PAIR);
    $counts=$db->query('SELECT state,COUNT(*) FROM vf_account GROUP BY state')->fetchAll(PDO::FETCH_KEY_PAIR);
    $stats=$db->query('SELECT COUNT(*) monitored,COUNT(last_ok) synced,COUNT(error) errors,SUM(due<=NOW()) waiting FROM vf_monitor')->fetch();
    $posts=$db->query('SELECT COUNT(*) FROM vf_post WHERE visible=1')->fetchColumn();
    $nonce=base64_encode(random_bytes(18));
    header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; script-src 'nonce-$nonce'; connect-src 'self'; img-src https://*.cdninstagram.com https://*.fbcdn.net; form-action 'self' https://www.facebook.com; frame-ancestors 'none'; base-uri 'none'");
    echo '<!doctype html><html lang="it"><meta charset=utf-8><meta name=viewport content="width=device-width,initial-scale=1"><title>Viralfeedy · Admin</title><style nonce="'.$nonce.'">
    *{box-sizing:border-box}body{margin:auto;max-width:1320px;padding:3vw;background:#f5f7f8;color:#172b32;font:14px/1.55 system-ui}
    header,nav,section,form{display:flex;gap:10px;flex-wrap:wrap;align-items:center}header{justify-content:space-between}
    article,main{background:white;border:1px solid #dee6e8;border-radius:16px;padding:18px;margin:9px 0}
    article{flex:1 0 130px}strong{display:block;font-size:27px}small{color:#57707a}a{color:#08624f;text-decoration:none}
    button,select,input,nav a{padding:9px 12px;border:1px solid #dce4e7;border-radius:8px;background:white;color:inherit;font:inherit}
    button,select{cursor:pointer}button:hover,nav a:hover,.on{background:#133932;color:white}b{color:#00765c}
    div{overflow:auto;width:100%}table{border-collapse:collapse;width:100%;text-align:left;white-space:nowrap}td,th{padding:12px;border-bottom:1px solid #ecedef}
    th{color:#597078;font-size:12px}input[type=checkbox]{accent-color:#008765;width:17px;height:17px}.scroll{overflow:auto}.scroll img{object-fit:cover;border-radius:6px}</style>
    <header><h2>viralfeedy <b> / Admin</b></h2><a href="?security">Sicurezza · Esci</a><a href="/">Apri sito ↗</a></header><section>';
    foreach(['Attivi'=>['active',$counts['active']??0],'Monitorati'=>['monitored',$stats['monitored'].' / 50'],'Sincronizzati'=>['synced',$stats['synced']],'Post visibili'=>['totalPosts',$posts],'Errori'=>['failed',$stats['errors']]] as $k=>[$key,$v])
        echo "<article><small>$k</small><strong id='$key'>$v</strong></article>";
    echo '</section>';
    $tab=$_GET['tab']??'pilot';
    vfPanel($db,$nonce,$token,in_array($tab,['pilot','active','queue'],true));
    echo '<nav>';
    foreach(['pilot'=>'Pilota','active'=>'Attivi','review'=>'Revisione','archive'=>'Archivio','queue'=>'Coda','posts'=>'Post','logs'=>'Registro','meta'=>'Instagram API'] as $k=>$label)
        echo '<a class="'.($tab===$k?'on':'').'" href="?admin&tab='.$k.'">'.$label.' '.($counts[$k]??'').'</a>';
    echo '</nav><main><b>'.vfHtml($message).'</b>';
    if($tab==='meta'){vfMetaPage($token,$nonce);return;}
    if($tab==='posts'){
        echo '<h3>Ultimi 100 · UTC</h3><div class="scroll"><table><thead><tr><th>Post</th><th>Account</th><th>Data</th><th>Formato</th><th>Mi piace</th><th>Views</th><th>Commenti</th><th>Performance</th></tr></thead><tbody>';
        foreach($db->query('SELECT published,handle,format,likes,views,comments,score,thumbnail,permalink FROM vf_post p JOIN vf_account a ON p.account=a.id JOIN vf_content c ON c.post=p.id ORDER BY published DESC LIMIT 100') as $r){
            $cover='Apri ↗';
            if(preg_match('~^https://[a-z0-9.-]+[.](cdninstagram[.]com|fbcdn[.]net)/~i',$r['thumbnail']??''))
                $cover='<img width="48" height="60" loading="lazy" referrerpolicy="no-referrer" alt="Apri" src="'.vfHtml($r['thumbnail']).'">';
            echo '<tr><td>';
            if(preg_match('~^https://(www[.])?instagram[.]com/~i',$r['permalink']))echo '<a target="_blank" rel="noreferrer" href="'.vfHtml($r['permalink']).'">'.$cover.'</a>';
            else echo '—';
            echo '</td>';
            foreach(['handle','published','format','likes','views','comments'] as $k)echo '<td>'.vfHtml((string)($r[$k]??'—')).'</td>';
            echo '<td>'.($r['score']===null?'—':number_format($r['score'],2,',','.').'×').'</td></tr>';
        }
        echo '</tbody></table></div>';
        return;
    }
    if($tab==='logs'){
        $sql='SELECT created,handle,action,detail FROM vf_event LEFT JOIN vf_account ON account=vf_account.id ORDER BY vf_event.id DESC LIMIT 100';
        echo '<h3>Ultimi 100 · UTC</h3>';
        foreach($db->query($sql) as $r)echo '<p>'.vfHtml(implode(' · ',array_map(fn($x)=>$x??'–',$r))).'</p>';
        return;
    }
    if($tab==='active'){
        $brands=explode(' ','adobe airbnb asus oreo benandjerrys kikomilano benetton maxmara elfcosmetics sephora maybelline maccosmetics bondisands rayban kappa gymshark lululemon getyourguide tripadvisor ritzparis expedia trivago canva linkedin patreon chatgpt openai logitech github djiglobal duolingo britishcouncil coursera ikeausa');
        $marks=implode(',',array_fill(0,count($brands),'?'));
        $matches=vfQuery($db,"SELECT id,handle FROM vf_account WHERE state='active' AND handle IN ($marks) ORDER BY handle",$brands)->fetchAll();
        if($matches){
            echo '<details><summary>Marchi e piattaforme ('.count($matches).')</summary><form method="post" action="?admin&tab=active"><input type="hidden" name="csrf" value="'.vfHtml($token).'">';
            foreach($matches as $brand)echo '<label style="display:inline-block;padding:8px"><input type="checkbox" name="ids[]" value="'.(int)$brand['id'].'" checked> @'.vfHtml($brand['handle']).'</label>';
            echo '<p><button name="do" value="Archivia">Archivia i marchi selezionati</button></p></form></details>';
        }
    }
    if(in_array($tab,['archive','review'],true) && !empty($counts[$tab])){
        $label=$tab==='review'?'i profili in Revisione':'tutto l’archivio';
        [$count,$hash]=vfGroupSnapshot($db,$tab);
        echo '<details><summary>Elimina definitivamente '.$label.' ('.$count.')</summary>
        <form method="post" action="?admin&tab='.$tab.'"><input type="hidden" name="csrf" value="'.vfHtml($token).'">
        <input type="hidden" name="snapshot" value="'.$hash.'">
        <p>Include anche i profili fuori pagina e nascosti dai filtri, i loro post e i dati associati. Sposta prima i profili da conservare in un altro gruppo.</p>
        <label>Scrivi ELIMINA '.$count.' <input name="confirm" required autocomplete="off" pattern="ELIMINA '.$count.'"></label>
        <button name="do" value="purgeGroup">Elimina definitivamente</button></form></details>';
    }
    $cond=match($tab){ 'pilot'=>"pilot IS NOT NULL AND state='active'",'queue'=>'m.account IS NOT NULL','archive'=>"state='archive'",'review'=>"state='review'",default=>"state='active'"};
    $args=[];$q=trim((string)($_GET['q']??''));$n=(int)($_GET['n']??0);
    if($q!==''){$cond.=' AND (handle LIKE ? OR name LIKE ?)';$args[]='%'.$q.'%';$args[]='%'.$q.'%';}
    if($n){$cond.=' AND niche=?';$args[]=$n;}
    $page=max(0,min(5000,(int)($_GET['p']??0)));
    $order=match($tab){'pilot'=>'pilot','queue'=>'due',default=>'handle'};
    $rows=vfQuery($db,"SELECT a.*,m.*,(SELECT COUNT(*) FROM vf_post WHERE account=a.id) num FROM vf_account a LEFT JOIN vf_monitor m ON a.id=m.account WHERE $cond ORDER BY $order,a.id LIMIT 51 OFFSET ".($page*50),$args)->fetchAll();
    echo '<form><input type=hidden name=admin><input type=hidden name=tab value="'.vfHtml($tab).'"><input name=q placeholder="Nome o username" value="'.vfHtml($q).'"><select name=n><option value=0>Tutte le nicchie</option>';
    foreach($niches as $i=>$s)echo '<option value="'.$i.'" '.($n===$i?'selected':'').'>'.vfHtml($s).'</option>';
    echo '</select><button>Cerca</button></form><hr><form method=post><input type=hidden name=csrf value="'.$token.'"><select name=target><option value=0>Mantieni nicchia</option>';
    foreach($niches as $i=>$s)echo '<option value="'.$i.'">'.vfHtml($s).'</option>';
    echo '</select><select name=do required><option value="">Azione sui selezionati</option>';
    foreach(['Attiva','Revisione','Archivia','Rimuovi'] as $v)
        echo '<option value="'.$v.'">'.(is_numeric($v)?"Monitora ogni $v h":($v==='Rimuovi'?'Sospendi monitoraggio':$v)).'</option>';
    echo '</select><button class=on>Applica</button><div><table><tr><th></th><th>Profilo</th><th>Nicchia</th><th>Stato</th><th>Post</th><th>Ultimo aggiornamento UTC</th><th>Errore</th></tr>';
    foreach(array_slice($rows,0,50) as $r){
        $h=vfHtml($r['handle']);
        echo '<tr><td><input type=checkbox name="ids[]" '.($r['state']==='active'&&$r['is_public']?'data-fetch="'.$h.'" data-synced="'.$r['last_ok'].'"':'').' aria-label="'.$h.'" value="'.$r['id'].'"></td><td><a target=_blank rel=noopener href="https://www.instagram.com/'.$h.'/">@'.$h.'</a><br><small>'.vfHtml($r['country'].' '.$r['name']).'</small></td><td>'.vfHtml($niches[$r['niche']]??$r['source_topic']).'<br><small>'.vfHtml($r['subtopic']).'</small></td><td>'.vfHtml($r['state']).'<br><small>'.($r['is_public']?vfHtml($r['reason']):'Fonte riservata').'</small></td><td class="num">'.$r['num'].'</td><td class="when">'.($r['last_ok']??'—').'</td><td class="err">'.vfHtml($r['error']).'</td></tr>';
    }
    echo '</table></div></form>';
    foreach([-1=>'← Indietro',1=>'Avanti →'] as $i=>$s)if($i<0?$page>0:count($rows)>50)
        echo '<a href="?'.vfHtml(http_build_query(['p'=>$page+$i]+$_GET)).'">'.$s.'</a> ';
    echo '</main></html>';
}
