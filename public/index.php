<?php
// Generated with node tools/package.mjs. Edit the sources in dist/ instead.
declare(strict_types=1);

header('X-Viralfeedy: ready');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'sha256-GKJ/vTkygbgxKHtSoIshC9wX541PGKMXYBdKNduh/J8='; style-src 'self'; font-src 'self'; img-src 'self' https://*.cdninstagram.com https://*.fbcdn.net; connect-src 'self'; frame-src https://www.instagram.com; frame-ancestors 'none'; object-src 'none'; base-uri 'none'; form-action 'self'");




// IDs 1–8 belong to the original catalog, including its retired categories.
const VF_NICHES=[
    4=>'Psicologia e crescita personale',6=>'Business e marketing',3=>'Fitness e benessere',
    9=>'Astrologia e zodiaco',10=>'Tarocchi e divinazione',11=>'Spiritualità ed esoterismo',
    12=>'Pokémon TCG'
];
const VF_SUBTOPICS=[
    9=>['Segni zodiacali','Oroscopo','Tema natale e ascendente','Compatibilità tra segni',
        'Transiti e retrogradi','Fasi lunari','Meme zodiacali',
        'Astrologia vedica','Astrocartografia','Astrologia evolutiva'],
    10=>['Letture dei tarocchi','Tarocchi in amore','Significato degli arcani','Scegli una carta',
        'Carte oracolo e angeliche','Cartomanzia e sibille','Rune e pendolo','Chiromanzia',
        'Medianità e messaggi spiritici','Intuizione e chiaroveggenza','Mazzi e arte dei tarocchi'],
    11=>['Numerologia e numeri angelici','Manifestazione e legge di attrazione','Risveglio spirituale',
        'Meditazione e mantra','Chakra e aura','Reiki ed energia','Cristalli e pietre',
        'Rituali e magia','Interpretazione dei sogni','Anime gemelle e fiamme gemelle',
        'Karma e vite passate','Sincronicità e segnali','Angeli e guide spirituali',
        'Human Design','Bagni sonori e frequenze','Sciamanesimo e tradizioni ancestrali',
        'Energia femminile e archetipi','Feng Shui','Lavoro sull’ombra','Canalizzazione e registri akashici'],
    12=>['Prezzi e andamento del mercato',
         'Compravendita e trattative',
         'Fiere e scambi dal vivo',
         'Grading, condizioni e autenticità',
         'Uscite, ristampe e disponibilità',
         'Negozi, offerte e prodotti sigillati',
         'Carte giapponesi e importazione',
         'Spacchettamenti e pull',
         'Carte vintage e di alto valore',
         'Collezioni e raccoglitori',
         'Collezioni per Pokémon']
];
function vfNicheIds():string{return implode(',',array_keys(VF_NICHES));}
function vfTaxonomy():array{
    $result=[];
    foreach(VF_NICHES as $id=>$label)$result[$label]=VF_SUBTOPICS[$id]??[];
    return $result;
}
// Called inside the existing, serialized admin write transactions. Never repurpose a legacy ID.
function vfEnsureNiches(PDO $db):void{
    $existing=$db->query('SELECT id,label FROM vf_niche')->fetchAll(PDO::FETCH_KEY_PAIR);
    foreach(VF_SUBTOPICS as $id=>$_){
        if(!isset($existing[$id]))vfQuery($db,'INSERT INTO vf_niche(id,label) VALUES(?,?)',[$id,VF_NICHES[$id]]);
        elseif($existing[$id]!==VF_NICHES[$id])throw new DomainException('Identificativo di nicchia già in uso.');
    }
}
function vfTopicChoice(string $value):array{
    [$id,$sub]=array_pad(explode(':',$value,2),2,'');
    if(!array_key_exists($id,[0=>'']+VF_NICHES) || ($sub!==''&&!in_array($sub,VF_SUBTOPICS[$id]??[],true)))
        throw new DomainException('Sottonicchia non valida.');
    return [(int)$id,$sub];
}
function vfTopicOptions(int $selected=0,string $sub=''):void{
    foreach(VF_NICHES as $id=>$label){
        echo '<option value="'.$id.'" '.($selected===$id&&$sub===''?'selected':'').'>'.vfHtml($label).'</option>';
        if(!isset(VF_SUBTOPICS[$id]))continue;
        echo '<optgroup label="'.vfHtml($label).'">';
        foreach(VF_SUBTOPICS[$id] as $topic)
            echo '<option value="'.vfHtml($id.':'.$topic).'" '.($selected===$id&&$sub===$topic?'selected':'').'>'.vfHtml($topic).'</option>';
        echo '</optgroup>';
    }
}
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
    $where="niche IN (".vfNicheIds().") AND visible=1 AND $key IS NOT NULL";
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
function vfAction(PDO $db,string $action,array $ids,int $niche,string $sub=''):void {
    $db->beginTransaction();
    try {
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE');
        if(in_array($action,['Pausa','Riprendi'],true)){
            vfQuery($db,'UPDATE vf_control SET paused=? WHERE id=1',[(int)($action==='Pausa')]);
            vfQuery($db,'INSERT INTO vf_event(action) VALUES(?)',[$action]);
        }else{
            if($niche && !isset(VF_NICHES[$niche]))throw new DomainException("Nicchia non valida");
            if($action==='Classifica'&&!$niche)throw new DomainException('Scegli una nicchia o una sottonicchia.');
            if(isset(VF_SUBTOPICS[$niche]))vfEnsureNiches($db);
            if(!$ids || count($ids)>100)throw new DomainException('Seleziona da 1 a 100 profili.');
            foreach($ids as $id){
                $row=vfQuery($db,'SELECT * FROM vf_account WHERE niche IN ('.vfNicheIds().') AND id=? FOR UPDATE',[$id])->fetch();
                if(!$row)throw new DomainException('Profilo assente');
                $target=$niche ?: $row['niche'];
                $topic=$sub!==''?$sub:((int)$target===(int)$row['niche']?$row['subtopic']:'');
                if($action==='Classifica'){
                    vfQuery($db,'UPDATE vf_account SET niche=?,subtopic=? WHERE id=?',[$target,$topic,$id]);
                    vfQuery($db,'UPDATE vf_post SET niche=? WHERE account=?',[$target,$id]);
                }elseif(in_array($action,['Attiva','Archivia','Revisione'],true)){
                    $state=['Attiva'=>'active','Archivia'=>'archive','Revisione'=>'review'][$action];
                    if($state==='active' && (!$target || !$row['is_public']))throw new DomainException('Serve una nicchia e una fonte pubblica autorizzata.');
                    vfQuery($db,"UPDATE vf_account SET state=?,niche=?,subtopic=?,reason='Scelta admin' WHERE id=?",[$state,$target,$topic,$id]);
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
            if($db->query('SELECT COUNT(*) FROM vf_monitor WHERE account IN (SELECT id FROM vf_account WHERE niche IN ('.vfNicheIds().'))')->fetchColumn()>50)throw new DomainException('Limite pilota di 50 profili superato.');
        }
        $db->commit();
    }catch(Throwable $e){$db->rollBack();throw $e;}
}
function vfHtml($s):string{return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function vfV1Snapshot(PDO $db,bool $lock=false):array {
    $ids=$db->query('SELECT id FROM vf_account WHERE niche IS NULL OR niche NOT IN ('.vfNicheIds().') ORDER BY id'.($lock?' FOR UPDATE':''))->fetchAll(PDO::FETCH_COLUMN);
    return [count($ids),hash('sha256',implode(',',$ids))];
}
function vfApplyV1(PDO $db):void {
    $db->beginTransaction();
    try {
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE');
        [$count,$hash]=vfV1Snapshot($db,true);
        if(!hash_equals($hash,(string)($_POST['snapshot']??'')) || ($_POST['confirm']??'')!=="ELIMINA $count")
            throw new DomainException();
        vfEnsureNiches($db);
        foreach(['vf_follow','vf_monitor','vf_post'] as $table)
            $db->exec("DELETE t FROM $table t JOIN vf_account a ON a.id=t.account WHERE a.niche IS NULL OR a.niche NOT IN (".vfNicheIds().")");
        if($db->exec('DELETE FROM vf_account WHERE niche IS NULL OR niche NOT IN ('.vfNicheIds().')')!==$count)throw new DomainException();
        $db->exec('DELETE FROM vf_niche WHERE id NOT IN ('.vfNicheIds().')');
        foreach(VF_NICHES as $id=>$label)vfQuery($db,'UPDATE vf_niche SET label=? WHERE id=?',[$label,$id]);
        if($db->query('SELECT id,label FROM vf_niche')->fetchAll(PDO::FETCH_KEY_PAIR)!=VF_NICHES || vfV1Snapshot($db)[0])throw new DomainException();
        vfQuery($db,"INSERT INTO vf_event(action,detail) VALUES('V1',?)",["$count profili eliminati"]);
        $db->commit();
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        throw new DomainException('Aggiornamento V1 annullato. Verifica conferma e permessi.');
    }
}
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
// Validate a UTF-8 CSV in the authenticated admin session. Never publish the file
// as an asset or overwrite an editorial decision for an existing handle.
function vfLoadProfiles(PDO $db):array {
    $file=$_FILES['profiles']??null;
    if(!$file || ($file['error']??-1)!==UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name']) || $file['size']>900000)
        throw new DomainException('Carica un CSV UTF-8 fino a 900 KB.');
    $niches=array_flip(VF_NICHES);
    $fp=fopen($file['tmp_name'],'rb');
    $header=fgetcsv($fp,0,',','"','')?:[];
    if(isset($header[0]))$header[0]=preg_replace('/^\xEF\xBB\xBF/','',$header[0]);
    $columns=['handle','name','niche','subtopic','lang','source'];
    if($header!==$columns && $header!==[...$columns,'country'])
        throw new DomainException('Intestazione CSV non valida.');
    $unique=[];$total=0;
    while(($row=fgetcsv($fp,0,',','"',''))!==false){
        if($row===[null])continue;
        $line=++$total+1;
        if($total>5000)throw new DomainException('Massimo 5.000 righe per file.');
        if(count($row)!==count($header))throw new DomainException("Numero di campi errato alla riga $line.");
        [$handle,$name,$label,$sub,$lang,$source,$country]=array_pad(array_map('trim',$row),7,'');
        $country=strtoupper($country);
        $handle=strtolower(ltrim($handle,'@'));
        if(!preg_match('/^(?!\.)(?!.*\.\.)(?!.*\.$)[a-z0-9_.]{1,30}$/D',$handle)
            || !isset($niches[$label]) || !in_array($lang,['en','it','es','pt','fr','de'],true)
            || ($country!=='' && !preg_match('/^[A-Z]{2}$/D',$country))
            || $sub==='' || strlen($name)>180 || strlen($sub)>110
            || !preg_match('/^[a-zA-Z0-9][a-zA-Z0-9 ._-]{0,38}$/D',$source)
            || preg_match('/[\x00-\x1F\x7F<>]/u',$name.$sub)!==0)
            throw new DomainException("Dati non validi alla riga $line.");
        $unique[$handle]??=[$handle,$name,(int)$niches[$label],$sub,$lang,$source,$country?:null];
    }
    fclose($fp);
    if(!$total)throw new DomainException('Il file è vuoto.');
    foreach(array_chunk(array_keys($unique),250) as $batch){
        $where=implode(',',array_fill(0,count($batch),'?'));
        foreach(vfQuery($db,"SELECT handle FROM vf_account WHERE handle IN ($where)",$batch)->fetchAll(PDO::FETCH_COLUMN) as $old)
            unset($unique[strtolower($old)]);
    }
    return ['id'=>bin2hex(random_bytes(6)),'until'=>time()+1200,'skip'=>$total-count($unique),'rows'=>array_values($unique)];
}
function vfCommitProfiles(PDO $db,array $batch):void {
    if(!$batch || time()>$batch['until'] || !hash_equals($batch['id'],(string)($_POST['batch']??'')) || !$batch['rows'])
        throw new DomainException('Anteprima vuota o scaduta. Ricarica il file.');
    $db->beginTransaction();
    try{
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE');
        vfEnsureNiches($db);
        $counts=[];$total=0;
        foreach(array_chunk($batch['rows'],125) as $rows){
            $params=[];$slots=[];
            foreach($rows as $row){
                [$handle,$name,$niche,$sub,$lang,$source]=$row;
                if(!isset(VF_NICHES[$niche]))throw new DomainException('Nicchia non valida');
                $slots[]="(?,?,?,?,?,?,'c',1,?,'active',?)";
                array_push($params,$handle,$name,$sub,$sub,$lang,$row[6]??null,$niche,$source.' · '.strtoupper($lang).' indicativo · '.$batch['id']);
                $counts[$niche]=($counts[$niche]??0)+1;
            }
            $sql="INSERT INTO vf_account(handle,name,source_topic,subtopic,lang,country,kind,is_public,niche,state,reason) VALUES ";
            $total+=vfQuery($db,$sql.implode(',',$slots),$params)->rowCount();
        }
        if($total!==count($batch['rows']))throw new RuntimeException();
        vfQuery($db,'INSERT INTO vf_event(action,detail) VALUES(?,?)',['Importazione CSV',"$total profili · ".$batch['id']]);
        $db->commit();
        $_SESSION['vf_import_done']=['id'=>$batch['id'],'total'=>$total,'counts'=>$counts];
        unset($_SESSION['vf_import']);
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        throw new DomainException('Importazione annullata. Verifica i duplicati e i dati del file.');
    }
}
function vfImportProfilesPage(PDO $db,array $niches,string $csrf):void {
    $hidden='<input type="hidden" name="csrf" value="'.vfHtml($csrf).'">';
    echo '<h3>Importa profili</h3><p>Aggiungi profili pubblici agli attivi. I profili esistenti e la coda di monitoraggio restano invariati. Nessuna chiamata a Meta.</p>';
    $done=$_SESSION['vf_import_done']??null;
    if($done){
        $counts=vfQuery($db,"SELECT niche,COUNT(*) FROM vf_account WHERE reason LIKE ? AND state='active' GROUP BY niche",['% · '.$done['id']])->fetchAll(PDO::FETCH_KEY_PAIR);
        echo '<p><b>Importazione completata · '.$done['total'].' profili</b> · '.vfHtml($done['id']).'</p>';
        foreach($done['counts'] as $n=>$count)echo '<p>'.vfHtml($niches[$n]).' · '.(int)($counts[$n]??0).' su '.$count.' attivi nel database</p>';
    }
    echo '<form method="post" enctype="multipart/form-data">'.$hidden.'
      <input name="profiles" type="file" accept=".csv,text/csv" aria-label="File CSV" required>
      <button name="do" value="previewProfiles">Controlla CSV</button></form>
      <p><small>CSV UTF-8 · massimo 5.000 righe · 900 KB · intestazione <code>handle,name,niche,subtopic,lang,source</code> · colonna finale facoltativa <code>country</code> (due lettere, es. US)</small></p>';
    echo '<details><summary>Nicchie e sottonicchie per il CSV</summary>';
    foreach(vfTaxonomy() as $label=>$topics)
        echo '<p><b>'.vfHtml($label).'</b><br>'.vfHtml($topics?implode(' · ',$topics):'Sottonicchia libera').'</p>';
    echo '</details>';
    $batch=$_SESSION['vf_import']??null;
    if(!$batch || $batch['until']<time()){unset($_SESSION['vf_import']);return;}
    $count=count($batch['rows']);
    echo '<hr><h3>Anteprima · '.$count.' nuovi · '.$batch['skip'].' duplicati ignorati</h3>';
    if(!$count)return;
    echo '<table><tr><th>Nicchia</th><th>Lingua</th><th>Profili</th></tr>';
    $summary=[];
    foreach($batch['rows'] as $r){
        $key=$r[2].'-'.$r[4];$summary[$key]=($summary[$key]??0)+1;
    }
    foreach($summary as $key=>$amount){
        [$n,$lang]=explode('-',$key);
        echo '<tr><td>'.vfHtml($niches[$n]).'</td><td>'.strtoupper($lang).'</td><td>'.$amount.'</td></tr>';
    }
    echo '</table><p>La selezione editoriale precede la verifica tramite Instagram. La raccolta dei post resta manuale.</p>
      <form method="post">'.$hidden.'<input type="hidden" name="batch" value="'.vfHtml($batch['id']).'">
      <button class="on" name="do" value="commitProfiles">Importa '.$count.' profili attivi</button>
      <button name="do" value="cancelProfiles">Annulla</button></form>';
}
function vfAdmin(PDO $db):void {
    $token=$_SESSION['csrf']??=bin2hex(random_bytes(24));
    if(isset($_GET['manual']))vfManual($db,$token);
    if(($_GET['tab']??'')==='api_testing' && isset($_GET['test_api']))vfTestEndpoint($db,$token);
    if(($_GET['tab']??'')==='meta')vfMetaFlow($db,$token);
    $message='';
    if($_SERVER['REQUEST_METHOD']==='POST'){
        if(!hash_equals($token,(string)($_POST['csrf']??''))){http_response_code(403);exit;}
        try{
            if(($_GET['tab']??'')==='backfill')vfBatchAction($db,(string)($_POST['do']??''));
            elseif(($_GET['tab']??'')==='import'){
                switch($_POST['do']??''){
                    case 'previewProfiles':
                        unset($_SESSION['vf_import'],$_SESSION['vf_import_done']);
                        $_SESSION['vf_import']=vfLoadProfiles($db);
                        break;
                    case 'commitProfiles': vfCommitProfiles($db,$_SESSION['vf_import']??[]);break;
                    case 'cancelProfiles': unset($_SESSION['vf_import']);break;
                    default: throw new DomainException('Azione sconosciuta.');
                }
            }elseif(($_POST['do']??'')==='applyV1')vfApplyV1($db);
            elseif(($_POST['do']??'')==='purgeGroup')vfPurgeGroup($db,(string)($_GET['tab']??''));
            else vfAction($db,(string)$_POST['do'],array_map('intval',$_POST['ids']??[]),...vfTopicChoice((string)($_POST['target']??'0')));
            header('Location: ?admin&'.http_build_query(array_diff_key($_GET,['admin'=>1])),true,303);exit;
        }catch(DomainException $e){$message=$e->getMessage();}
    }
    $control=$db->query('SELECT * FROM vf_control')->fetch();
    $niches=VF_NICHES;
    $counts=$db->query('SELECT state,COUNT(*) FROM vf_account WHERE niche IN ('.vfNicheIds().') GROUP BY state')->fetchAll(PDO::FETCH_KEY_PAIR);
    $stats=$db->query('SELECT COUNT(*) monitored,COUNT(last_ok) synced,COUNT(error) errors,SUM(due<=NOW()) waiting FROM vf_monitor WHERE account IN (SELECT id FROM vf_account WHERE niche IN ('.vfNicheIds().'))')->fetch();
    $posts=$db->query('SELECT COUNT(*) FROM vf_post WHERE visible=1 AND niche IN ('.vfNicheIds().')')->fetchColumn();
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
    foreach(['pilot'=>'Pilota','active'=>'Attivi','review'=>'Revisione','archive'=>'Archivio','queue'=>'Coda','posts'=>'Post','logs'=>'Registro','meta'=>'Instagram API','api_testing'=>'API Testing','import'=>'Importa','backfill'=>'Raccolta'] as $k=>$label)
        echo '<a class="'.($tab===$k?'on':'').'" href="?admin&tab='.$k.'">'.$label.' '.($counts[$k]??'').'</a>';
    echo '</nav><main><b>'.vfHtml($message).'</b>';
    if($tab==='active'){
        [$outside,$hash]=vfV1Snapshot($db);
        $labels=$db->query('SELECT id,label FROM vf_niche')->fetchAll(PDO::FETCH_KEY_PAIR);
        if($outside || array_diff_assoc($labels,VF_NICHES))echo '<form method="post"><input type=hidden name=csrf value="'.$token.'"><input type=hidden name=snapshot value="'.$hash.'">V1 · Elimina definitivamente '.$outside.' profili fuori nicchia, i relativi post, monitoraggi, collegamenti e le vecchie nicchie. <input required name=confirm placeholder="ELIMINA '.$outside.'"><button name=do value=applyV1>Applica V1</button></form>';
        else echo '<p>'.count($niches).' nicchie · 0 profili fuori nicchia</p>';
        $totals=$db->query("SELECT niche,COUNT(*) FROM vf_account WHERE state='active' AND niche IN (".vfNicheIds().") GROUP BY niche")->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach($niches as $id=>$label)
            echo '<small>'.vfHtml($label).' · '.($totals[$id]??0).'</small> &nbsp; ';
    }
    if($tab==='import'){vfImportProfilesPage($db,$niches,$token);echo '</main></html>';return;}
    if($tab==='backfill'){vfBatchPage($db,$token);return;}
    if($tab==='meta'){vfMetaPage($token,$nonce);return;}
    if($tab==='api_testing'){vfTestPage($db,$nonce,$token);return;}
    if($tab==='posts'){
        echo '<h3>Ultimi 100 · UTC</h3><div class="scroll"><table><thead><tr><th>Post</th><th>Account</th><th>Data</th><th>Formato</th><th>Mi piace</th><th>Views</th><th>Commenti</th><th>Performance</th></tr></thead><tbody>';
        foreach($db->query('SELECT published,handle,format,likes,views,comments,score,thumbnail,permalink FROM vf_post p JOIN vf_account a ON p.account=a.id JOIN vf_content c ON c.post=p.id WHERE a.niche IN ('.vfNicheIds().') ORDER BY published DESC LIMIT 100') as $r){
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
        $sql='SELECT created,handle,action,detail FROM vf_event LEFT JOIN vf_account ON account=vf_account.id WHERE account IS NULL OR niche IN ('.vfNicheIds().') ORDER BY vf_event.id DESC LIMIT 100';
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
    $args=[];$q=trim((string)($_GET['q']??''));
    try{[$n,$sub]=vfTopicChoice((string)($_GET['n']??'0'));}
    catch(DomainException){$n=0;$sub='';}
    if($q!==''){$cond.=' AND (handle LIKE ? OR name LIKE ?)';$args[]='%'.$q.'%';$args[]='%'.$q.'%';}
    if($n){$cond.=' AND niche=?';$args[]=$n;}
    if($sub!==''){$cond.=' AND subtopic=?';$args[]=$sub;}
    $page=max(0,min(5000,(int)($_GET['p']??0)));
    $order=match($tab){'pilot'=>'pilot','queue'=>'due',default=>'handle'};
    $rows=vfQuery($db,"SELECT a.*,m.*,(SELECT COUNT(*) FROM vf_post WHERE account=a.id) num FROM vf_account a LEFT JOIN vf_monitor m ON a.id=m.account WHERE a.niche IN (".vfNicheIds().") AND $cond ORDER BY $order,a.id LIMIT 51 OFFSET ".($page*50),$args)->fetchAll();
    echo '<form><input type=hidden name=admin><input type=hidden name=tab value="'.vfHtml($tab).'"><input name=q placeholder="Nome o username" value="'.vfHtml($q).'"><select name=n aria-label="Filtra per nicchia o sottonicchia"><option value=0>Tutte le nicchie</option>';
    vfTopicOptions($n,$sub);
    echo '</select><button>Cerca</button></form><hr><form method=post><input type=hidden name=csrf value="'.$token.'"><select name=target aria-label="Assegna nicchia o sottonicchia"><option value=0>Mantieni nicchia</option>';
    vfTopicOptions();
    echo '</select><select name=do required><option value="">Azione sui selezionati</option>';
    foreach(['Classifica','Attiva','Revisione','Archivia','Rimuovi'] as $v)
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


const VF_META_URL='https://viralfeedy.com/?admin&tab=meta';
const VF_META_CALLBACK='https://viralfeedy.com/?admin&tab=meta&callback=1';
const VF_GRAPH='v27.0';

function vfVault(?array $write=null,bool|string $slot=false):array {
    $secret=getenv('VF_META_KEY') ?: getenv('VF_PASS');
    if(strlen((string)$secret)<32 || !function_exists('sodium_crypto_secretbox'))throw new RuntimeException();
    $key=hash_hkdf('sha256',$secret,32,'viralfeedy/meta/v1');
    $root=getenv('VF_META_DIR') ?: '/var/lib/php/sessions/viralfeedy-meta';
    if(!is_dir($root) && !@mkdir($root,0700) && !is_dir($root))throw new RuntimeException();
    if(is_link($root)|| (fileperms($root)&0077) || !is_writable($root))throw new RuntimeException();
    $file=$root.match($slot){true=>'/auth.v1','attempts'=>'/attempts.v1','apitest'=>'/apitest.v1','backfill'=>'/backfill.v1',default=>'/connection.v1'};
    if($slot)$key=hash_hkdf('sha256',$key,32,basename($file));
    if($write!==null){
        $nonce=random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        $data=$nonce.sodium_crypto_secretbox(json_encode($write,JSON_THROW_ON_ERROR),$nonce,$key);
        $tmp=$file.'.'.bin2hex(random_bytes(10));
        if(file_put_contents($tmp,$data,LOCK_EX)!==strlen($data)||!chmod($tmp,0600)||!rename($tmp,$file)){
            @unlink($tmp);throw new RuntimeException();
        }
        return $write;
    }
    if(!is_file($file))return [];
    $data=stream_get_contents(fopen($file,'rb'));
    $plain=sodium_crypto_secretbox_open(substr($data,24),substr($data,0,24),$key);
    if($plain===false)throw new RuntimeException();
    return json_decode($plain,true,32,JSON_THROW_ON_ERROR);
}
function vfRequest(string $path,array $query,string $bearer,array &$headersOut):array {
    $url='https://graph.facebook.com/'.VF_GRAPH.'/'.$path.'?'.http_build_query($query,'','&',PHP_QUERY_RFC3986);
    $headers=['Accept: application/json'];
    if($bearer!=='')$headers[]='Authorization: Bearer '.$bearer;
    $ctx=stream_context_create(['http'=>['header'=>$headers,'timeout'=>12,'ignore_errors'=>true,'follow_location'=>0]]);
    $stream=@fopen($url,'rb',false,$ctx);
    if(!$stream)throw new RuntimeException('Connessione Meta non disponibile');
    $meta=stream_get_meta_data($stream);$headersOut=$meta['wrapper_data'];
    $raw=stream_get_contents($stream,4000001);
    fclose($stream);
    $GLOBALS['vfRequestStats']=['bytes'=>strlen($raw),'http'=>(int)substr(strstr($headersOut[0]??'',' ')?:'',1,3)];
    if(strlen($raw)>4000000)throw new RuntimeException('Risposta Meta troppo grande');
    $body=json_decode($raw,true,64,JSON_BIGINT_AS_STRING);
    $quota=null;
    foreach($meta['wrapper_data'] as $line){
        if(stripos($line,'x-app-usage:')===0){
            $u=json_decode(substr($line,12),true);
            if(is_array($u)&&$u)$quota=min(100,max(array_map('intval',$u)));
        }
    }
    if(!is_array($body)||isset($body['error'])||!preg_match('~^HTTP/\S+ 200 ~',$meta['wrapper_data'][0])){
        $code=(int)($body['error']['code']??0);
        throw new RuntimeException('Meta '.$code,$code);
    }
    return [$body,$quota];
}
function vfDigits($id):string{
    if(!is_string($id)||!preg_match('/^[0-9]{4,40}$/D',$id))throw new DomainException('Controlla gli ID numerici.');
    return $id;
}
function vfCredential($v):string{
    if(!is_string($v)||!preg_match('/^[!-~]{12,4096}$/D',$v))throw new DomainException('Credenziale assente o non valida.');
    return $v;
}
function vfDiscover(array $cfg,string $handle,int $limit=25):array{
    if(!preg_match('/^(?!.*\.\.)(?!\.)[a-z0-9._]{1,30}(?<!\.)$/D',$handle))throw new DomainException('Username Instagram non valido.');
    $id=vfDigits($cfg['id']);
    $base="business_discovery.username($handle){id,username,followers_count,profile_picture_url,media.limit($limit){id,caption,media_type,permalink,media_url,thumbnail_url,timestamp,comments_count,like_count";
    try{
        [$result,$quota]=vfGraph($id,['fields'=>$base.',media_product_type,view_count}}'],$cfg['token']);
    }catch(RuntimeException $e){
        if($e->getCode()!==100)throw $e;
        [$result,$quota]=vfGraph($id,['fields'=>$base.'}}'],$cfg['token']);
    }
    $data=$result['business_discovery']??[];
    if(!isset($data['id'])||strtolower($data['username']??'')!==$handle)throw new DomainException('Profilo non disponibile. Verifica username e tipo di account.');
    return [$data,$quota];
}
function vfMetaMessage(Throwable $e):string{
    if($e instanceof DomainException)return $e->getMessage();
    return match((int)$e->getCode()){
        190=>'Token scaduto o revocato. Ricollega Meta.',
        10,200=>'Accesso negato. Verifica le autorizzazioni e gli asset condivisi.',
        4,17,32,613=>'Limite Meta raggiunto. Riprova più tardi.',
        100=>'Verifica ID, autorizzazioni, username e campi disponibili.',
        default=>'Richiesta non riuscita. Controlla configurazione e rete. Codice '.(int)$e->getCode()
    };
}
function vfMetaLaunch(array $p):void{
    $params=['client_id'=>$p['app'],'config_id'=>$p['config'],'redirect_uri'=>VF_META_CALLBACK,
        'response_type'=>'code','override_default_response_type'=>'true','prompt'=>'login','state'=>$p['state']];
    $href=vfHtml('https://www.facebook.com/dialog/oauth?'.http_build_query($params,'','&',PHP_QUERY_RFC3986));
    $nonce=base64_encode(random_bytes(18));
    header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; frame-ancestors 'none'; base-uri 'none'; form-action 'none'");
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="it"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <meta http-equiv="refresh" content="1;url='.$href.'"><title>Viralfeedy · Collegamento Meta</title>
    <style nonce="'.$nonce.'">body{background:#f5f7f8;color:#172b32;font:16px/1.6 system-ui;padding:5vw}
    main{max-width:440px;margin:8vh auto;padding:32px;background:white;border:1px solid #dee6e8;border-radius:18px}
    a{color:#08624f}a:first-of-type{display:block;text-align:center;background:#133932;color:white;padding:12px;border-radius:9px;text-decoration:none;margin:24px 0}</style>
    <main><b>viralfeedy / Instagram API</b><h2>Apertura di Meta…</h2>
    <p>Se la pagina non si apre automaticamente, usa il pulsante qui sotto. Dopo l’autorizzazione, torna su Viralfeedy e conferma il profilo.</p>
    <a href="'.$href.'">Apri Meta ↗</a><a href="?admin&amp;tab=meta">Torna alle impostazioni</a></main></html>';
    exit;
}
function vfMetaFlow(PDO $db,string $csrf):void{
    $op=$_POST['meta_op']??'';
    $callback=isset($_GET['callback']);
    foreach(['oauth','choice'] as $slot)if(($_SESSION[$slot]['until']??0)<time())unset($_SESSION[$slot]);
    if(isset($_GET['launch']) && !$callback && !$op){
        if(isset($_SESSION['oauth']))vfMetaLaunch($_SESSION['oauth']);
        $_SESSION['failure']='Sessione scaduta. Verifica che i cookie siano attivi e riprova.';
    }
    if(!$callback && !$op)return;
    if(!$callback && !hash_equals($csrf,(string)($_POST['csrf']??''))){http_response_code(403);exit;}
    try{
        $cfg=vfVault();
        unset($_SESSION['preview']);
        if($callback){
            $p=$_SESSION['oauth']??null;
            unset($_SESSION['oauth']);
            if(!$p||$p['until']<time()||!hash_equals($p['state'],(string)($_GET['state']??'')))throw new DomainException('Sessione scaduta. Riparti da Collega Meta.');
            if(empty($_GET['code']))throw new DomainException('Autorizzazione annullata.');
            [$auth]=vfGraph('oauth/access_token',['client_id'=>$p['app'],'client_secret'=>$p['secret'],'redirect_uri'=>VF_META_CALLBACK,'code'=>(string)$_GET['code']]);
            $access=vfCredential($auth['access_token']??'');
            [$me]=vfGraph('me',['fields'=>'client_business_id'],$access);
            [$accounts]=vfGraph('me/assigned_instagram_accounts',['fields'=>'id,username','limit'=>100],$access);
            if(empty($accounts['data']))throw new DomainException('Nessun profilo assegnato. Condividi un account Instagram professionale.');
            $_SESSION['choice']=['accounts'=>$accounts['data'],'until'=>time()+600,'cfg'=>[
                'token'=>$access,'app'=>$p['app'],'config'=>$p['config'],'method'=>'Unified Login',
                'business'=>vfDigits((string)($me['client_business_id']??'')),
                'expires'=>!empty($auth['expires_in'])?time()+(int)$auth['expires_in']:null]];
            $_SESSION['notice']='Autorizzazione ricevuta. Conferma il profilo da usare.';
        }elseif($op==='connect'){
            unset($_SESSION['choice']);
            $p=$_SESSION['oauth']=['app'=>vfDigits(trim($_POST['app'])),'config'=>vfDigits(trim($_POST['config'])),
                'secret'=>vfCredential(trim($_POST['secret'])),'until'=>time()+600,'state'=>bin2hex(random_bytes(32))];
            $_SESSION['meta_ids']=['app'=>$p['app'],'config'=>$p['config']];
            session_write_close();
            header('Location: '.VF_META_URL.'&launch=1',true,303);exit;
        }elseif($op==='disconnect'){
            $db->exec('UPDATE vf_control SET paused=1 WHERE id=1');
            vfVault([]);
            unset($_SESSION['choice'],$_SESSION['oauth'],$_SESSION['meta_ids']);
            $_SESSION['notice']='Credenziali locali eliminate. Per revocare l’accesso rimuovi anche l’integrazione su Meta.';
        }elseif($op==='select'||$op==='manual'){
            if($op==='select'){
                $c=$_SESSION['choice']??null;
                $a=$c['accounts'][(int)$_POST['account']]??null;
                if(!$a||$c['until']<time())throw new DomainException('Selezione scaduta. Ricollega Meta.');
                $new=$c['cfg']+['id'=>vfDigits((string)$a['id'])];
            }else{
                $new=['method'=>'Graph API Explorer','id'=>vfDigits(trim($_POST['id'])),'token'=>vfCredential(trim($_POST['access']))];
            }
            [$profile,$quota]=vfGraph($new['id'],['fields'=>'id,username,media_count'],$new['token']);
            if((string)($profile['id']??'')!==$new['id']||empty($profile['username']))throw new DomainException('Verifica l’ID del profilo Instagram professionale.');
            $db->exec('UPDATE vf_control SET paused=1 WHERE id=1');
            vfVault($new+['username'=>$profile['username'],'checked'=>time(),'quota'=>$quota]);
            unset($_SESSION['choice'],$_SESSION['oauth'],$_SESSION['meta_ids']);
            $_SESSION['notice']='Profilo verificato. Prova Business Discovery prima di avviare la raccolta.';
        }elseif($op==='test'&&!empty($cfg['id'])){
            $handle=strtolower(ltrim(trim($_POST['handle']),'@'));
            [$data,$quota]=vfDiscover($cfg,$handle,5);
            $_SESSION['preview']=$data;
            $_SESSION['last_test']=['id'=>$cfg['id'],'checked'=>time(),'quota'=>$quota];
            $_SESSION['notice']='Business Discovery verificato. Anteprima senza importazione.';
        }else throw new DomainException('Collega prima il profilo.');
    }catch(Throwable $e){
        $_SESSION['failure']=vfMetaMessage($e);
        if(in_array($e->getCode(),[4,17,32,613,190],true))$db->exec('UPDATE vf_control SET paused=1 WHERE id=1');
    }
    header('Location: '.VF_META_URL,true,303);exit;
}
function vfMetaPage(string $csrf,string $nonce):void{
    echo '<style nonce="'.$nonce.'">
    .meta{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:20px;align-items:start}
    .meta article{margin:0;min-width:0;padding:22px}.meta form,.meta label{display:grid;grid-template-columns:1fr;gap:8px}
    .meta input,.meta select{width:100%;min-width:0}.meta label{font-size:13px;font-weight:600}
    .meta button{margin-top:9px}.meta h2,.meta h3{margin:0 0 8px}.meta p{color:#51616a}
    .meta small{letter-spacing:.08em;font-weight:bold}.meta code{display:block;overflow-wrap:anywhere;background:#f0f5f4;padding:12px;border-radius:8px;user-select:all}
    summary{cursor:pointer;font-weight:600;padding:14px 0}details{margin-top:18px;border-top:1px solid #dce4e7}
    .notice,.warning{padding:14px;border-radius:10px;background:#ddf9ed}.warning{background:#fff0df;color:#873707}
    @media(max-width:780px){.meta{grid-template-columns:1fr}.meta article{padding:14px}main{padding:12px}}
    </style><h2>Instagram API</h2>';
    $form='<form method="post" action="?admin&amp;tab=meta" autocomplete="off"><input type="hidden" name="csrf" value="'.$csrf.'">';
    foreach(['notice','failure'] as $k)if(isset($_SESSION[$k])){
        echo '<p role="status" class="'.($k==='notice'?'notice':'warning').'">'.vfHtml($_SESSION[$k]).'</p>';
        unset($_SESSION[$k]);
    }
    try{$cfg=vfVault();}catch(Throwable $e){
        echo '<p class="warning">Archivio credenziali non disponibile. Verifica permessi, chiave e modulo Sodium.</p>';return;
    }
    $ids=$_SESSION['meta_ids']??$cfg;
    if(isset($_SESSION['oauth']))echo '<p class="notice">Autorizzazione in sospeso · <a href="?admin&amp;tab=meta&amp;launch=1">Riprendi su Meta ↗</a></p>';
    if(isset($_SESSION['choice'])&&$_SESSION['choice']['until']>=time()){
        echo '<article><h3>Conferma il profilo</h3>'.$form.'<select aria-label="Profilo" name="account">';
        foreach($_SESSION['choice']['accounts'] as $i=>$a)echo '<option value="'.(int)$i.'">'.vfHtml('@'.($a['username']??'').' · '.$a['id']).'</option>';
        echo '</select><button name="meta_op" value="select" class="on">Verifica e salva</button></form></article>';
    }
    echo '<section class="meta"><article><small>01  /  AUTORIZZAZIONE</small><h2>Collega Meta</h2>
    <p>Apri <a target="_blank" rel="noopener" href="https://developers.facebook.com/apps/">Meta for Developers ↗</a> e seleziona Viralfeedy. In Instagram scegli <b>API setup with Unified login</b>. Inserisci questo indirizzo come Redirect URL.</p>
    <code>'.vfHtml(VF_META_CALLBACK).'</code><p>Usa gli ID dell’app Meta e della configurazione. Trovi il secondo nel parametro config_id del Login URL.</p>'.
    $form.'<label>Meta App ID<input name="app" inputmode="numeric" pattern="[0-9]{4,40}" required value="'.vfHtml($ids['app']??'').'"></label>
    <label>Configuration ID<input name="config" inputmode="numeric" pattern="[0-9]{4,40}" required value="'.vfHtml($ids['config']??'').'"></label>
    <label>Meta App Secret<input type="password" name="secret" autocomplete="new-password" required maxlength="4096"></label>
    <span>Per sicurezza il campo App Secret si svuota. La connessione viene salvata solo dopo la conferma del profilo.</span>
    <button class="on" name="meta_op" value="connect">Continua su Meta ↗</button></form>
    <details><summary>Usa un token di Graph API Explorer</summary>
    <p>Per un test con <a href="https://developers.facebook.com/tools/explorer/" target="_blank" rel="noopener">Graph API Explorer ↗</a> usa un token valido su graph.facebook.com. Un token temporaneo può scadere rapidamente.</p>'.
    $form.'<label>ID Instagram professionale<input required name="id" inputmode="numeric" pattern="[0-9]{4,40}"></label>
    <label>Access token<input type="password" required name="access" autocomplete="new-password" maxlength="4096"></label>
    <button name="meta_op" value="manual">Verifica e salva token</button></form></details>
    <p>Il salvataggio sostituisce la connessione precedente e mette in pausa il monitoraggio periodico.</p></article>
    <article><small>02  /  CONNESSIONE · '.VF_GRAPH.'</small>';
    if($cfg){
        if(($_SESSION['last_test']['id']??null)===$cfg['id'] && $_SESSION['last_test']['checked']>$cfg['checked']){
            $cfg=array_replace($cfg,$_SESSION['last_test']);
        }
        echo '<h2>@'.vfHtml($cfg['username']).'</h2>'.vfHtml($cfg['method']).' · '.vfHtml($cfg['id']).
        '<p>Ultima verifica riuscita · '.gmdate('d/m/Y H:i',$cfg['checked']).' UTC<br>Scadenza · '.(!empty($cfg['expires'])?gmdate('d/m/Y H:i',$cfg['expires']).' UTC':'non comunicata').
        '<br>Quota app all’ultimo test · '.(isset($cfg['quota'])?(int)$cfg['quota'].'%':'non comunicata').'</p>
        <h3>Prova Business Discovery</h3><p>Leggi fino a 5 post di un altro account professionale. Il test non aggiunge profili alla coda.</p>'.
        $form.'<label>Username da analizzare<input required name="handle" maxlength="31" placeholder="@account"></label>
        <button class="on" name="meta_op" value="test">Verifica e mostra post</button></form>
        <details><summary>Scollega Instagram</summary>'.$form.'<label><input type="checkbox" required> Elimina le credenziali locali e sospendi la raccolta</label>
        <button name="meta_op" value="disconnect">Conferma disconnessione</button></form></details>';
    }else echo '<h2>Da collegare</h2><p>Completa l’autorizzazione oppure usa il token di prova. Poi verifica qui i dati restituiti per un altro profilo.</p><b>Storico dei post</b><p>Una <a href="?admin&tab=backfill">raccolta in attesa</a> parte automaticamente dopo il collegamento entro il termine indicato. Il monitoraggio periodico resta separato.</p>';
    echo '</article></section>';
    if($data=$_SESSION['preview']??null){
        unset($_SESSION['preview']);
        echo '<h3>@'.vfHtml($data['username']).' · '.vfHtml($data['followers_count']??'—').' follower</h3>';
        if(empty($data['media']['data']))echo '<p>Nessun post disponibile.</p>';
        else{
            echo '<div><table><tr><th>Formato</th><th>Data</th><th>Mi piace</th><th>Commenti</th><th>Views</th><th>Copertina</th><th>Post</th></tr>';
            foreach($data['media']['data'] as $m){
                $link=$m['permalink']??'';
                $cover=!empty($m['thumbnail_url'])||(($m['media_type']??'')!=='VIDEO'&&!empty($m['media_url']));
                echo '<tr>';
                foreach([($m['media_product_type']??'')==='REELS'?'REEL':($m['media_type']??'—'),substr($m['timestamp']??'',0,10),$m['like_count']??'—',$m['comments_count']??'—',$m['view_count']??'—',$cover?'Sì':'—'] as $v)echo '<td>'.vfHtml($v).'</td>';
                echo '<td>'.(preg_match('~^https://(www\\.)?instagram\\.com/~i',$link)?'<a rel="noopener" target="_blank" href="'.vfHtml($link).'">Apri ↗</a>':'—').'</td></tr>';
            }
            echo '</table></div><p>— indica un dato non restituito da Meta.</p>';
        }
    }
    echo '</main></html>';
}


const VF_CAP=80;
function vfBudget(PDO $db):array{
    $counts=$db->query("SELECT COUNT(*) calls,COALESCE(SUM(created>NOW()-INTERVAL 60 SECOND),0) minute,
        COALESCE(SUM(created>NOW()-INTERVAL 1 HOUR),0) hour_count,
        MIN(IF(created>NOW()-INTERVAL 1 HOUR,UNIX_TIMESTAMP(created)+3601,NULL)) reset_at
        FROM vf_event WHERE action='API' AND created>NOW()-INTERVAL 24 HOUR")->fetch();
    $stop=(int)$db->query("SELECT detail FROM vf_event WHERE action='API stop' ORDER BY id DESC LIMIT 1")->fetchColumn();
    if($counts['hour_count']>=VF_CAP)$stop=max($stop,(int)$counts['reset_at']);
    if($counts['minute']>=12)$stop=max($stop,time()+60);
    $last=$db->query("SELECT created,detail FROM vf_event WHERE action='API usage' ORDER BY id DESC LIMIT 1")->fetch();
    return ['calls'=>(int)$counts['calls'],'hour'=>(int)$counts['hour_count'],'cap'=>VF_CAP,
        'wait'=>max(0,$stop-time()),'stamp'=>$last['created']??null,'usage'=>$last?json_decode($last['detail'],true):[]];
}
function vfUsage(array $headers):array{
    $out=[];
    $visit=function($data)use(&$visit,&$out){
        foreach((array)$data as $key=>$v){
            if(is_array($v))$visit($v);
            elseif(in_array($key,['call_count','total_cputime','total_time','estimated_time_to_regain_access'],true)&&is_numeric($v))
                $out[$key]=max($out[$key]??0,(int)ceil($v));
        }
    };
    foreach($headers as $line){
        if(preg_match('/^x-(app|business-use-case|page)-usage:\s*(.+)/i',$line,$m))$visit(json_decode($m[2],true));
        if(preg_match('/^retry-after:\s*(.+)/i',$line,$m))$out['retry']=is_numeric($m[1])?(int)$m[1]:max(0,strtotime($m[1])-time());
    }
    return $out;
}
function vfGraph(string $path,array $query,string $bearer=''):array{
    $db=vfDb();
    if(!$db->query("SELECT GET_LOCK('vf_meta_call',0)")->fetchColumn())throw new DomainException('Altra richiesta Meta in corso. Riprova tra poco.');
    try{
        $budget=vfBudget($db);
        $policy=$GLOBALS['vfTestPolicy']??null;
        if($policy && ($budget['hour'] >= $policy['cap'] || (($budget['stamp']??null)&&strtotime($budget['stamp'].' UTC')>time()-3600&&vfTestPeak($budget['usage']??[]) >= $policy['threshold'])))throw new DomainException('Protezione API test attiva. Attendi prima di riprendere.');
        if($budget['wait'])throw new DomainException('Protezione API attiva. Attendi '.ceil($budget['wait']/60).' min.');
        $db->exec("INSERT INTO vf_event(action,detail) VALUES('API','In corso')");
        $GLOBALS['vfCalls']=($GLOBALS['vfCalls']??0)+1;
        $id=$db->lastInsertId();$start=microtime(true);$headers=[];$code=0;
        try{
            return vfRequest($path,$query,$bearer,$headers);
        }catch(Throwable $e){$code=(int)$e->getCode()?:-1;throw $e;}
        finally{
            $u=vfUsage($headers);
            $peak=max($u['call_count']??0,$u['total_time']??0,$u['total_cputime']??0);
            $http=(int)substr(strstr($headers[0]??'',' ')?:'',1,3);
            if($peak>=($policy['threshold']??70)||$http===429||in_array($code,[4,17,32,613,80000,80001,80002,80003,80004,80005,80006],true)||!empty($u['retry'])||!empty($u['estimated_time_to_regain_access'])){
                $until=time()+max(3600,$u['retry']??0,60*($u['estimated_time_to_regain_access']??0));
                vfQuery($db,"INSERT INTO vf_event(action,detail) VALUES('API stop',?)",[$until]);
            }
            if($u)vfQuery($db,"INSERT INTO vf_event(action,detail) VALUES('API usage',?)",[json_encode($u)]);
            vfQuery($db,'UPDATE vf_event SET detail=? WHERE id=?',[($code?"Errore $code":"OK").' · '.round(1000*(microtime(true)-$start)).' ms',$id]);
        }
    }finally{$db->query("SELECT RELEASE_LOCK('vf_meta_call')");}
}
function vfScores(PDO $db,int $id,?int $history=null):void{
    foreach(['image','carousel','reel','video'] as $format){
        $metric=$format==='reel'?'views':'likes';
        // Older pages can provide a baseline for the previous page's last 12 posts.
        $limit=$history===null?' LIMIT 37':'';
        $rows=vfQuery($db,"SELECT id,$metric val,score FROM vf_post WHERE account=? AND format=? ORDER BY published DESC,id DESC".$limit,[$id,$format])->fetchAll();
        foreach($rows as $i=>$p){
            if($history===null && $i>=25)break;
            if($history!==null && $p['score']!==null)continue;
            $values=array_values(array_filter(array_column(array_slice($rows,$i+1,12),'val'),fn($v)=>$v!==null));
            sort($values,SORT_NUMERIC);
            $n=count($values);$median=$n>=5?($values[intdiv($n-1,2)]+$values[intdiv($n,2)])/2:0;
            $score=$median>0&&$p['val']!==null?min(9999999999,round($p['val']/$median,4)):null;
            vfQuery($db,'UPDATE vf_post SET score=? WHERE id=?',[$score,$p['id']]);
        }
    }
}
function vfManual(PDO $db,string $token):void{
    header('Content-Type: application/json');
    if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals($token,(string)($_POST['csrf']??''))){http_response_code(403);exit;}
    session_write_close();
    $id=(int)($_POST['account']??0);$result=[];
    try{
        if($id){
            $limit=(int)($_POST['limit']??0);
            if(!in_array($limit,[5,10,25],true))throw new DomainException('Limite non valido.');
            if(empty(vfVault()['id']))throw new DomainException('Collega Instagram nella scheda Instagram API.');
            $result=vfRun($db,fn($handle)=>vfDiscover(vfVault(),$handle,$limit),$id);
        }
    }catch(Throwable $e){$result=['error'=>vfMetaMessage($e),'stop'=>true];}
    $stats=$db->query('SELECT COUNT(*) monitored,COUNT(last_ok) synced,COUNT(error) failed FROM vf_monitor WHERE account IN (SELECT id FROM vf_account WHERE niche IN ('.vfNicheIds().'))')->fetch();
    echo json_encode($result+$stats+['requests'=>$GLOBALS['vfCalls']??0]+['budget'=>vfBudget($db),'total'=>(int)$db->query('SELECT COUNT(*) FROM vf_post WHERE visible=1 AND niche IN ('.vfNicheIds().')')->fetchColumn()]);
    exit;
}
function vfPanel(PDO $db,string $nonce,string $csrf,bool $controls):void{
    $budget=json_encode(vfBudget($db),JSON_HEX_TAG);
    $last=$db->query("SELECT MAX(last_ok) FROM vf_monitor WHERE account IN (SELECT id FROM vf_account WHERE niche IN (".vfNicheIds()."))")->fetchColumn()?:'—';
    echo '<style nonce="'.$nonce.'">
    body{max-width:1440px;background:#f4f6f8;color:#17212c}header h2{letter-spacing:-1px}
    nav{gap:5px;padding:8px 0}nav a{border-color:transparent;background:transparent;font-weight:600}
    section article{padding:15px 19px}article strong{letter-spacing:-1px}
    .meters{display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin:14px 0}
    .meters strong{font-size:20px;letter-spacing:-.5px}.meters span{font-size:12px;color:#596976}
    progress{display:block;width:100%;height:7px;border:0;border-radius:9px;background:#e5edef;overflow:hidden;accent-color:#148369}
    progress::-webkit-progress-bar{background:#e5edef}progress::-webkit-progress-value{background:#16a580}
    #collect{border-top:1px solid #e1e8ee;padding-top:14px;overflow:visible}
    .line{display:flex;gap:8px;flex-wrap:wrap;align-items:center}.line strong{font-size:16px}.line small{margin-left:auto}
    #run{background:#123f36;color:white;font-weight:600}button:disabled{opacity:.48;cursor:default}
    #message{font-weight:600;margin:12px 0 7px}#log{max-height:90px;font-size:13px;line-height:1.8;color:#465967}
    #log:empty{display:none}#log p{margin:0}tr:has(input:checked){background:#effbf6}tr.working{background:#fff2cf}
    #guard{font-weight:600;color:#12765e}#guard.alert,.bad{color:#a63315}
    hr{border:0;margin:8px 0}tbody tr:hover{background:#f4f9fa}button,select,input{max-width:100%}
    @media(max-width:740px){.meters{grid-template-columns:1fr 1fr}main{padding:12px}article{flex-basis:90px}nav a{padding:6px}}
    </style><main><div class="line"><strong>Consumo API</strong><span id="guard"></span><small>Ultima raccolta · <span id="lastSync">'.$last.'</span> UTC</small></div>
    <div class="meters"><div>Richieste · 60 min<strong id="local"></strong><progress id="used"></progress><span id="day"></span></div>';
    foreach(['call_count'=>'Chiamate Meta','total_cputime'=>'Tempo CPU','total_time'=>'Tempo totale'] as $key=>$label)
        echo '<div>'.$label.'<strong id="'.$key.'"></strong><progress max="100" value="0" id="bar'.$key.'"></progress></div>';
    echo '</div><small id="usageInfo"></small>';
    if($controls)echo '<div id="collect"><div class="line"><strong>Raccolta manuale</strong><small>Una richiesta alla volta · mantieni aperta la scheda</small></div>
    <div class="line"><button id="five">Primi 5 da popolare</button><button id="all">Tutta la pagina</button>
    <select aria-label="Post per profilo" id="limit"><option value="25">25 post / profilo</option><option value="10">10 post / profilo</option><option value="5">5 post / profilo</option></select>
    <button id="run" disabled>Popola / aggiorna</button><button id="pause" disabled>Pausa</button><button id="stop" disabled>Interrompi</button></div>
    <div id="message" role="status"></div><progress id="progress" value="0" max="1"></progress>
    <p id="numbers">Seleziona i profili nella tabella. I post raccolti saranno visibili in Esplora.</p><div id="log"></div></div>';
    echo '</main><script nonce="'.$nonce.'">const initialBudget='.$budget.',csrf="'.vfHtml($csrf).'";';
    echo <<<'JS'
document.addEventListener('DOMContentLoaded',()=>{
 const el=id=>document.getElementById(id),set=(k,v)=>el(k).textContent=v;
 let until=0, busy=false,paused=false,stop=false,done=0,batch=[],active=false;
 const checks=[...document.querySelectorAll('input[data-fetch]')];
 const selected=()=>checks.filter(c=>c.checked);
 function buttons(){
   const wait=Math.max(0,Math.ceil((until-Date.now())/1000));
   set('guard',wait?'Blocco · '+Math.floor(wait/60)+'m '+wait%60+'s':'Protezione attiva');
   el('guard').classList.toggle('alert',!!wait);
   if(!el('run'))return;
   const n=selected().length;
   el('run').disabled=busy||!n||!!wait;
   set('run','Popola / aggiorna ('+n+')');
   for(const id of ['five','all','limit'])el(id).disabled=busy;
   for(const id of ['stop','pause'])el(id).disabled=!busy||stop;
   set('pause',paused?'Riprendi':'Pausa');
   if(!busy&&!done)set('message',n?n+' profili · fino a '+n*Number(el('limit').value)+' post':'Nessun profilo selezionato');
 }
 function meter(b){
   until=Date.now()+1000*b.wait;
   set('local',b.hour+' / '+b.cap);el('used').max=b.cap;el('used').value=b.hour;
   set('day',b.calls+' nelle ultime 24 ore');
   for(const k of ['call_count','total_cputime','total_time']){
     const v=b.usage[k];set(k,v==null?'—':v+'%'); el('bar'+k).value=v||0;
   }
   set('usageInfo','Limiti locali · 12/min e '+b.cap+'/ora. Stop al 70% su un indicatore Meta. '+(b.stamp?'Ultimo dato Meta · '+b.stamp+' UTC':'Meta non ha ancora inviato percentuali.'));
   buttons();
 }
 meter(initialBudget);setInterval(buttons,1000);
 if(!el('run'))return;
 function choose(items){for(const c of checks)c.checked=items.includes(c);done=0;buttons()}
 el('five').onclick=()=>choose(checks.filter(c=>!c.dataset.synced).slice(0,5));
 el('all').onclick=()=>choose(selected().length===checks.length?[]:checks);
 document.addEventListener('change',buttons);
 el('pause').onclick=()=>{paused=!paused;buttons();if(paused)set('message',active?'Pausa dopo il profilo corrente':'In pausa')};
 el('stop').onclick=()=>{stop=true;paused=false;buttons();set('message','Interruzione dopo la richiesta corrente')};
 const sleep=n=>new Promise(r=>setTimeout(r,n));
 el('run').onclick=async()=>{
   if(busy||until>Date.now())return;
   batch=selected();if(!batch.length)return;
   busy=true;stop=paused=false;done=0;buttons();
   const limit=el('limit').value,start=initialBudget.hour;
   let added=0,read=0,failed=0,calls=0,reason='';
   el('log').replaceChildren();el('progress').max=batch.length;el('progress').value=0;
   const lock=[...document.querySelectorAll('main form input,main form select,main form button')].filter(x=>!x.disabled);
   lock.forEach(x=>x.disabled=true);
   try{
     for(const c of batch){
        while(paused&&!stop){set('message','In pausa · '+done+' / '+batch.length);await sleep(250)}
        if(stop||until>Date.now())break;
        const row=c.closest('tr'),name='@'+c.dataset.fetch;
        active=true;row.classList.add('working');
        set('message',(done+1)+' / '+batch.length+' · '+name+' · richiesta a Meta e salvataggio');
        let r;
        try{
          const res=await fetch('?admin&manual=1',{method:'POST',body:new URLSearchParams({csrf,account:c.value,limit})});
          if(!res.ok)throw Error();
          r=await res.json();
        }finally{active=false;row.classList.remove('working')}
        meter(r.budget);calls+=r.requests||0;set('totalPosts',r.total);
        const line=document.createElement('p');line.textContent=name+' · ';
        if(r.error){
          failed++;line.className='bad';line.textContent+=r.error;
          row.querySelector('.err').textContent=r.error;
        }else{
          read+=r.read;added+=r.added;c.checked=false;c.dataset.synced=r.time;
          row.querySelector('.err').textContent='';row.querySelector('.when').textContent=r.time;row.querySelector('.num').textContent=r.posts;
          set('lastSync',r.time);set('synced',r.synced);set('monitored',r.monitored+' / 50');
          line.textContent+=r.read+' letti · '+r.added+' nuovi';
        }
        set('failed',r.failed);el('log').prepend(line);el('progress').value=++done;
        set('numbers',done+' / '+batch.length+' profili · '+read+' post letti · '+added+' nuovi · '+failed+' errori · '+calls+' chiamate API');
        if(r.stop||r.budget.wait){reason=r.error||'Soglia API raggiunta';break}
        if(done<batch.length)for(let i=6;i>0&&!stop&&!paused;i--){
          set('message','Prossimo profilo tra '+i+' s');await sleep(1000)
        }
     }
   }catch{reason='Connessione interrotta. Ricarica e verifica il registro prima di riprovare.'}
   finally{
     busy=paused=false;lock.forEach(x=>x.disabled=false);
     set('message',reason||(stop?'Interrotta':failed?'Completata con errori':'Raccolta completata'));
     buttons();
   }
 };
});
JS;
    echo '</script>';
}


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


function vfOtp(string $key,int $step):string{
    $mac=hash_hmac('sha1',pack('J',$step),$key,true);
    $offset=ord($mac[19])&15;
    $n=unpack('N',substr($mac,$offset,4))[1]&0x7fffffff;
    return sprintf('%06d',$n%1000000);
}
function vfBase32(string $key):string{
    $bits='';
    foreach(str_split($key) as $byte)$bits.=sprintf('%08b',ord($byte));
    $result='';
    foreach(str_split($bits,5) as $group)$result.='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec($group)];
    return $result;
}
function vfSecurityPage(string $title,string $body,int $status=200):never{
    http_response_code($status);
    $nonce=base64_encode(random_bytes(18));
    header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
    echo '<!doctype html><html lang="it"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Viralfeedy · Accesso</title><style nonce="'.$nonce.'">
    *{box-sizing:border-box}body{background:#11161e;color:#f8fafc;margin:0;padding:6vh 16px;font:16px/1.55 system-ui}main{max-width:455px;margin:auto}a,b{color:#79e1b3}h1{letter-spacing:-.04em}input,button,code{display:block;width:100%;border-radius:10px;padding:13px;margin:6px 0 18px;font:inherit;border:none}button{font-weight:700;background:#79e1b3;cursor:pointer;color:#102722}code{background:#27313b;overflow-wrap:anywhere;font-family:monospace}p{color:#c3cfd7}</style>
    <main><b>viralfeedy</b><h1>'.$title.'</h1>'.$body.'</main></html>';
    exit;
}
function vfAccess():bool{
    $admin=isset($_GET['admin']);
    $login=isset($_GET['login']);
    $security=isset($_GET['security']);
    $data=isset($_GET['saved_accounts'])||isset($_GET['posts'])||isset($_GET['directory'])||isset($_GET['asset']);
    $name='__Host-vfaccess';
    if(!isset($_COOKIE[$name])&&!$login&&!$admin&&!$security)return false;
    session_name($name);
    if(!session_start(['cookie_secure'=>true,'cookie_path'=>'/','cookie_httponly'=>true,'cookie_samesite'=>'Lax','use_only_cookies'=>1,'use_strict_mode'=>1,'gc_maxlifetime'=>28800]))throw new RuntimeException();
    $hash=getenv('VF_ADMIN_HASH');
    if(!$hash||!getenv('VF_DIRECTORY'))throw new RuntimeException();
    $now=time();
    $state=vfVault(null,true);
    $tag=hash_hmac('sha256',$state['key']??'off',$hash);
    $ok=($_SESSION['auth']??'')===$tag && ($_SESSION['last']??0)>$now-1800 && ($_SESSION['born']??0)>$now-28800;
    if(!$ok && isset($_SESSION['auth']))$_SESSION=[];
    $csrf=$_SESSION['csrf']??=bin2hex(random_bytes(24));
    $post=$_SERVER['REQUEST_METHOD']==='POST';
    $form='<form method="post"><input type="hidden" name="csrf" value="'.$csrf.'">';
    $password='<label>Password amministratore<input required type="password" name="password" autocomplete="current-password" maxlength="256"></label>';
    $otp='<label>Codice di verifica<input required name="otp" autocomplete="one-time-code" maxlength="32"></label>';
    if($ok){
        $_SESSION['last']=$now;
        if(!$security){
            if(!$admin)session_write_close();
            return true;
        }
        if($post && hash_equals($csrf,(string)($_POST['csrf']??'')) && isset($_POST['logout'])){
            $_SESSION=[];session_destroy();
            setcookie($name,'',['expires'=>1,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Lax']);
            header('Location: /',true,303);exit;
        }
    }elseif(!$login&&!$admin&&!$security || $data || ($post&&!$login)){
        session_write_close();return false;
    }
    $error='';
    if($post){
        if(!hash_equals($csrf,(string)($_POST['csrf']??''))){http_response_code(403);exit;}
        $root=getenv('VF_META_DIR') ?: '/var/lib/php/sessions/viralfeedy-meta';
        $lock=fopen($root.'/signin.lock','c');
        if(!$lock||!flock($lock,LOCK_EX))throw new RuntimeException();
        $state=vfVault(null,true);
        $ip=hash_hmac('sha256',$_SERVER['REMOTE_ADDR']??'unknown',$hash);
        $log=array_values(array_filter(vfVault(null,'attempts'),fn($row)=>$row[0]>$now-900));
        if(count($log)>=40||count(array_filter($log,fn($row)=>$row[1]===$ip))>=5){
            header('Retry-After: 900');
            vfSecurityPage('Troppi tentativi','<p>Riprova tra 15 minuti.</p>',429);
        }
        $valid=password_verify((string)($_POST['password']??''),$hash);
        $code=trim((string)($_POST['otp']??''));
        $enroll=$ok&&$security&&empty($state)&&isset($_SESSION['pending']);
        if($valid&&($state||$enroll)){
            $valid=false;
            $key=$enroll?$_SESSION['pending']:$state['key'];
            $step=intdiv($now,30);
            foreach([$step,$step-1,$step+1] as $s){
                if($s>($state['step']??0)&&hash_equals(vfOtp(hex2bin($key),$s),$code)){
                    if($enroll)$state=['key'=>$key,'backup'=>hash('sha256',$_SESSION['backup'])];
                    $state['step']=$s;$valid=true;break;
                }
            }
            if(!$valid&&!$enroll&&isset($state['backup'])&&hash_equals($state['backup'],hash('sha256',$code))){
                unset($state['backup']);$valid=true;
            }
            if($valid)vfVault($state,true);
        }
        if($valid&&(!$ok||$enroll)){
            if(!session_regenerate_id(true))throw new RuntimeException();
            $_SESSION=['auth'=>hash_hmac('sha256',$state['key']??'off',$hash),'last'=>$now,'born'=>$now];
            error_log('Viralfeedy access granted '.substr($ip,0,12));
            header('Location: '.($security?'?security':(isset($_GET['panel'])?'?admin':'/')),true,303);exit;
        }
        $log[]=[$now,$ip];vfVault($log,'attempts');
        error_log('Viralfeedy access denied '.substr($ip,0,12));
        flock($lock,LOCK_UN);
        $error='<p role="alert">Accesso non riuscito. Verifica i dati e usa un codice nuovo.</p>';
    }
    if(!$ok){
        $target=$admin?'?login&panel':($security?'?login&security':'?login');
        vfSecurityPage('Accesso riservato',$error.str_replace('<form ','<form action="'.$target.'" ',$form).'<label>Account<input readonly name="username" autocomplete="username" value="admin"></label>'.$password.($state?$otp.'<p>Usa il codice dell’app o il codice di recupero.</p>':'').'<button>Accedi</button></form>');
    }
    $body='<p><a href="/">Sito</a> · <a href="?admin">Admin</a></p>'.$form.'<button name="logout">Esci</button></form>';
    if($state)vfSecurityPage('Sicurezza',$body.'<p>Verifica in due passaggi attiva. '.(isset($state['backup'])?'Codice di recupero disponibile.':'Codice di recupero utilizzato. Conserva la chiave di configurazione.').'</p>');
    $_SESSION['pending']??=bin2hex(random_bytes(20));
    $_SESSION['backup']??=bin2hex(random_bytes(12));
    vfSecurityPage('Attiva la verifica in due passaggi',$body.$error.'<p>1. Aggiungi Viralfeedy nell’app di autenticazione con questa chiave temporale (TOTP, 6 cifre, 30 secondi).</p><code>'.vfBase32(hex2bin($_SESSION['pending'])).'</code><p>2. Salva questo codice di recupero monouso in un luogo sicuro.</p><code>'.$_SESSION['backup'].'</code><p>3. Conferma con password e codice dell’app.</p>'.$form.$password.$otp.'<button>Attiva 2FA</button></form>');
}


// Dedicated manual diagnostic: no worker enqueue, no media downloads.
const VF_TEST_BASE='id,media_type,timestamp';
const VF_TEST_FULL='id,media_type,timestamp,caption,permalink,like_count,comments_count,thumbnail_url,media_url';
function vfTestPeak(array $u):int{return max((int)($u['call_count']??0),(int)($u['total_time']??0),(int)($u['total_cputime']??0));}
function vfTestInt($v,int $default,int $min,int $max):int{return max($min,min($max,is_numeric($v)?(int)$v:$default));}
function vfTestFormat(array $m):string{
    return match($m['media_type']??''){'IMAGE'=>'image','CAROUSEL_ALBUM'=>'carousel','VIDEO'=>($m['media_product_type']??'')==='REELS'?'reel':'video',default=>'unknown'};
}
function vfTestPublic(array $s,PDO $db):array{
    $r=$s['run']??null;
    if($r){$r['stored']=count($r['metadata']??[]);unset($r['metadata'],$r['seen'],$r['cursors'],$r['cursor'],$r['plan']);}
    $history=$s['history']??[];
    foreach($history as &$item)if(($item['id']??null)===($s['archive']['id']??null)){$item['stored']=count($s['archive']['metadata']??[]);$item['retained']=$s['archive']['retained']??null;}unset($item);
    return ['run'=>$r,'history'=>$history,'budget'=>vfBudget($db)];
}
function vfTestStart(array $p):array{
    $h=strtolower(ltrim(trim((string)($p['handle']??'')),'@'));
    if(!preg_match('/^(?!.*\.\.)(?!\.)[a-z0-9._]{1,30}(?<!\.)$/D',$h))throw new DomainException('Username non valido.');
    $mode=(string)($p['mode']??'');
    if(!in_array($mode,['capacity','single','metrics','filter','history','all'],true))throw new DomainException('Test non valido.');
    $size=vfTestInt($p['size']??null,100,1,500);
    $plan=[['kind'=>'field','limit'=>10,'fields'=>VF_TEST_BASE.',media_product_type','field'=>'media_product_type']];
    if($mode==='history')$plan[]=['kind'=>'field','limit'=>10,'fields'=>VF_TEST_BASE.',view_count','field'=>'view_count'];
    if($mode==='single')$plan[]=['kind'=>'capacity','limit'=>$size,'fields'=>VF_TEST_BASE];
    if(in_array($mode,['capacity','all'],true)){
        foreach(array_unique([25,50,100,200,500,$size]) as $n)$plan[]=['kind'=>'capacity','limit'=>$n,'fields'=>VF_TEST_BASE];
        $plan[]=['kind'=>'full','limit'=>$size,'fields'=>VF_TEST_FULL];
    }
    if(in_array($mode,['metrics','all'],true)){
        $plan[]=['kind'=>'metrics','limit'=>10,'fields'=>VF_TEST_FULL];
        foreach(['view_count','plays'] as $f)$plan[]=['kind'=>'field','limit'=>10,'fields'=>VF_TEST_BASE.','.$f,'field'=>$f];
    }
    if(in_array($mode,['filter','all'],true))$plan[]=['kind'=>'filter','limit'=>$size,'fields'=>VF_TEST_BASE];
    if(in_array($mode,['history','all'],true))$plan[]=['kind'=>'history','limit'=>$size,'fields'=>VF_TEST_FULL];
    return ['id'=>bin2hex(random_bytes(8)),'handle'=>$h,'mode'=>$mode,'plan'=>$plan,'index'=>0,'status'=>'running','reason'=>'','started'=>time(),'deadline'=>time()+vfTestInt($p['seconds']??null,600,30,3600),
        'max_requests'=>vfTestInt($p['requests']??null,25,1,40),'max_posts'=>vfTestInt($p['posts']??null,5000,1,10000),
        'delay'=>vfTestInt($p['delay']??null,6,2,120),'hour_cap'=>vfTestInt($p['hour']??null,35,1,40),'threshold'=>vfTestInt($p['threshold']??null,55,10,60),
        'next_at'=>0,'requests'=>0,'results'=>[],'matrix'=>[],'seen'=>[],'metadata'=>[],'cursors'=>[],'cursor'=>null,'pages'=>0,'retrieved'=>0,'duplicates'=>0,
        'distribution'=>['reel'=>0,'carousel'=>0,'video'=>0,'image'=>0,'unknown'=>0],'oldest'=>null,'newest'=>null,'errors'=>0,'consecutive'=>0];
}
function vfTestStep(array &$r,PDO $db):void{
    if($r['status']!=='running')return;
    if($r['index']>=count($r['plan'])){$r['status']='complete';$r['reason']='Test terminati.';return;}
    if(time()<$r['next_at'])return;
    if(time()>=$r['deadline']||$r['requests'] >= $r['max_requests']){$r['status']='paused';$r['reason']='Limite durata o richieste raggiunto.';return;}
    $budget=vfBudget($db);
    if($budget['wait']||$budget['hour'] >= $r['hour_cap']||(($budget['stamp']??null)&&strtotime($budget['stamp'].' UTC')>time()-3600&&vfTestPeak($budget['usage']??[]) >= $r['threshold'])){
        $r['status']='paused';$r['reason']='Protezione quota attiva; attendi e riprendi manualmente.';return;
    }
    $job=$r['plan'][$r['index']];$history=$job['kind']==='history';
    $limit=$history?min($job['limit'],$r['max_posts']-$r['retrieved']):$job['limit'];
    if($limit<=0){$r['status']='paused';$r['reason']='Limite post raggiunto.';return;}
    $cfg=vfVault();
    if(empty($cfg['id'])||empty($cfg['token'])){$r['status']='failed';$r['reason']='Collega Instagram API.';return;}
    $cursor=$history?$r['cursor']:null;
    if($cursor!==null&&!preg_match('/^[A-Za-z0-9_\-+=\/.]{1,2048}$/D',$cursor)){$r['status']='failed';$r['reason']='Formato cursore inatteso; nessuna richiesta inviata.';return;}
    if(($job['field']??'')!=='media_product_type'&&($r['matrix']['media_product_type']['status']??null)==='returned')$job['fields'].=',media_product_type';
    if($history&&($r['matrix']['view_count']['status']??null)==='returned')$job['fields'].=',view_count';
    $fields='business_discovery.username('.$r['handle'].'){id,username,followers_count,media_count,media.limit('.$limit.')'.($cursor!==null?'.after('.$cursor.')':'').'{'.$job['fields'].'}}';
    $before=$GLOBALS['vfCalls']??0;$start=microtime(true);
    $entry=['test'=>$job['kind'],'field'=>$job['field']??null,'requested'=>$limit,'returned'=>0,'eligible'=>0,'usage_before'=>$budget['usage']??[],'error'=>null];
    $GLOBALS['vfTestPolicy']=['cap'=>$r['hour_cap'],'threshold'=>$r['threshold']];
    unset($GLOBALS['vfRequestStats']);
    try{
        [$raw,$quota]=vfGraph(vfDigits($cfg['id']),['fields'=>$fields],$cfg['token']);
        $d=$raw['business_discovery']??[];
        if(strtolower($d['username']??'')!==$r['handle']||!isset($d['id']))throw new DomainException('Profilo non accessibile tramite Business Discovery.');
        $r['account']=['id'=>(string)$d['id'],'followers'=>$d['followers_count']??null,'media_count'=>$d['media_count']??null];
        $media=$d['media']['data']??[];
        $entry['returned']=count($media);$entry['distribution']=['reel'=>0,'carousel'=>0,'video'=>0,'image'=>0,'unknown'=>0];
        $dates=[];$presence=[];$sample=[];
        $next=$d['media']['paging']['cursors']['after']??null;
        if(!is_string($next)||$next==='')$next=null;
        $entry['next']=isset($d['media']['paging']['next']);$entry['cursor_available']=$next!==null;
        $entry['paging_keys']=array_keys($d['media']['paging']??[]);$entry['cursor_keys']=array_keys($d['media']['paging']['cursors']??[]);
        foreach($media as $m){
            $fmt=vfTestFormat($m);$entry['distribution'][$fmt]++;
            if(isset($m['timestamp']))$dates[]=$m['timestamp'];
            if(in_array($fmt,['carousel','video','reel'],true))$entry['eligible']++;
            foreach(explode(',',$job['fields']) as $f){
                $presence[$f][$fmt]['present']=($presence[$f][$fmt]['present']??0)+(int)(isset($m[$f])&&$m[$f]!=='');
                $presence[$f][$fmt]['total']=($presence[$f][$fmt]['total']??0)+1;
            }
            if(count($sample)<2)$sample[]=array_intersect_key($m,array_flip(['id','media_type','media_product_type','timestamp','like_count','comments_count','view_count','plays']));
            if(!$history)continue;
            if(!isset($m['id']))continue;
            $id=(string)$m['id'];
            if(isset($r['seen'][$id])){$r['duplicates']++;continue;}
            if($r['retrieved'] >= $r['max_posts'])break;
            $r['seen'][$id]=true;$r['retrieved']++;$r['distribution'][$fmt]++;
            $date=$m['timestamp']??null;
            if($date!==null){$r['oldest']=$r['oldest']===null?$date:min($r['oldest'],$date);$r['newest']=$r['newest']===null?$date:max($r['newest'],$date);}
            if(in_array($fmt,['carousel','video','reel'],true))$r['metadata'][$id]=array_intersect_key($m,array_flip(['id','media_type','media_product_type','timestamp','caption','permalink','like_count','comments_count','view_count']));
        }
        $entry['oldest']=$dates?min($dates):null;$entry['newest']=$dates?max($dates):null;$entry['sample']=$sample;$entry['presence']=$presence;
        $r['consecutive']=0;
        if(in_array($job['kind'],['metrics','field'],true))foreach($presence as $f=>$v)$r['matrix'][$f]=['status'=>'returned','formats'=>$v];
        if(isset($job['field'])&&!isset($presence[$job['field']]))$r['matrix'][$job['field']]=['status'=>'accepted; no records','formats'=>[]];
        if($history){
            $r['pages']++;
            if($next!==null&&count($media)){
                if(isset($r['cursors'][$next])){$r['status']='failed';$r['reason']='Cursore ripetuto o pagina vuota con next; verifica la copertura.';}
                else{$r['cursors'][$next]=true;$r['cursor']=$next;}
            }elseif($entry['next']){$r['status']='failed';$r['reason']='Next presente senza cursore accessibile.';}
            else{$r['index']++;$r['reason']='Fine paginazione accessibile. Confronta con media_count; non prova accesso a post rimossi o privati.';}
        }else $r['index']++;
    }catch(Throwable $e){
        $code=(int)$e->getCode();$entry['error']=vfMetaMessage($e);$entry['code']=$code;$r['errors']++;$r['consecutive']++;
        if($code===100&&!$history){if($job['kind']==='metrics')foreach(explode(',',VF_TEST_FULL) as $f)$r['plan'][]=['kind'=>'field','limit'=>5,'fields'=>VF_TEST_BASE.','.$f,'field'=>$f];if(isset($job['field']))$r['matrix'][$job['field']]=['status'=>'rejected (Meta 100)','formats'=>[]];$r['index']++;}
        elseif($e instanceof DomainException&&str_contains($e->getMessage(),'Protezione')){$r['status']='paused';$r['reason']=$entry['error'];}
        elseif($code===0&&$history&&$e instanceof RuntimeException&&$e->getMessage()==='Connessione Meta non disponibile'){$r['status']='paused';$r['reason']='Timeout o rete Meta: riduci page size e riprendi dopo 30 s.';$r['next_at']=time()+30;}
        elseif(in_array($code,[1,2],true)&&$r['consecutive']<=2){$r['next_at']=time()+30*(2**$r['consecutive']);}
        else{$r['status']='failed';$r['reason']=$entry['error'];}
        if($r['consecutive']>=3){$r['status']='failed';$r['reason']='Tre errori consecutivi; arresto di sicurezza.';}
    }finally{
        unset($GLOBALS['vfTestPolicy']);
        $entry['ms']=round(1000*(microtime(true)-$start));$entry+=($GLOBALS['vfRequestStats']??[]);
        $r['requests']+=(($GLOBALS['vfCalls']??0)-$before);$after=vfBudget($db);$entry['usage_after']=$after['usage']??[];
        $r['results'][]=$entry;$r['next_at']=max($r['next_at'],time()+$r['delay']);
        if($r['status']==='running'&&$r['index']>=count($r['plan'])){$r['status']='complete';if(!$r['reason'])$r['reason']='Test terminati.';}
        if($r['status']==='running'&&($after['wait']||(($after['stamp']??null)&&strtotime($after['stamp'].' UTC')>time()-3600&&vfTestPeak($after['usage']??[]) >= $r['threshold']))){$r['status']='paused';$r['reason']=$after['wait']?'Pausa limite locale / Meta: '.(int)$after['wait'].' s.':'Soglia utilizzo raggiunta.';}
    }
}
function vfTestRetain(PDO $db,array $r):int{
    if(!in_array($r['status'],['complete','paused','stopped'],true))throw new DomainException('Termina o ferma prima il test.');
    $db->beginTransaction();
    try{
        $a=vfQuery($db,"SELECT id,ig_id FROM vf_account WHERE handle=? AND niche=6 AND state='active' AND is_public=1 FOR UPDATE",[$r['handle']])->fetch();
        if(!$a||($a['ig_id']!==null&&$a['ig_id']!==$r['account']['id']))throw new DomainException('Profilo Business & Marketing non verificato.');
        $n=0;
        foreach($r['metadata'] as $m){
            if(!preg_match('/^[0-9]{4,40}$/D',(string)($m['id']??''))||empty($m['permalink'])||!strtotime($m['timestamp']??''))continue;
            $ins=vfQuery($db,'INSERT IGNORE INTO vf_post(media_id,account,niche,format,published,observed,likes,views,comments,visible) VALUES(?,?,6,?,?,NOW(),?,?,?,0)',[$m['id'],$a['id'],vfTestFormat($m),gmdate('Y-m-d H:i:s',strtotime($m['timestamp'])),$m['like_count']??null,$m['view_count']??null,$m['comments_count']??null]);
            if(!$ins->rowCount())continue;
            vfQuery($db,'INSERT INTO vf_content(post,caption,permalink,thumbnail) VALUES(?,?,?,NULL)',[$db->lastInsertId(),$m['caption']??null,$m['permalink']]);$n++;
        }
        $db->commit();return $n;
    }catch(Throwable $e){if($db->inTransaction())$db->rollBack();throw $e;}
}
function vfTestEndpoint(PDO $db,string $csrf):never{
    header('Content-Type: application/json');header('Cache-Control: no-store');
    if($_SERVER['REQUEST_METHOD']!=='POST'||!hash_equals($csrf,(string)($_POST['csrf']??''))){http_response_code(403);exit;}
    session_write_close();
    if(!$db->query("SELECT GET_LOCK('vf_api_test',0)")->fetchColumn()){echo json_encode(['busy'=>true]);exit;}
    try{
        $s=vfVault(null,'apitest');$op=$_POST['op']??'status';
        if($op==='start'){
            if(($s['run']['status']??null)==='running')throw new DomainException('Test già in corso.');
            if(isset($s['run'])){$old=$s['run'];if(!empty($old['metadata'])){$s['archive']=array_intersect_key($old,array_flip(['id','handle','status','account','metadata','retained']));}unset($old['metadata'],$old['seen'],$old['cursors'],$old['cursor'],$old['plan']);$s['history']=array_slice(array_merge([$old],$s['history']??[]),0,19);}
            $s['run']=vfTestStart($_POST);
        }elseif($op==='stop'&&isset($s['run'])&&$s['run']['status']==='running'){$s['run']['status']='stopped';$s['run']['reason']='Stop manuale.';}
        elseif($op==='resume'&&(in_array($s['run']['status']??'',['stopped','paused','running'],true)||(($s['run']['status']??'')==='failed'&&($s['run']['results'][count($s['run']['results'])-1]['test']??null)==='history'&&($s['run']['results'][count($s['run']['results'])-1]['code']??-1)===0&&empty($s['run']['results'][count($s['run']['results'])-1]['http'])))){
            if($s['run']['status']!=='running'){$s['run']['status']='running';$s['run']['reason']='';$s['run']['deadline']=time()+vfTestInt($_POST['seconds']??null,600,30,3600);
            $s['run']['max_requests']=$s['run']['requests']+vfTestInt($_POST['requests']??null,25,1,40);
            $s['run']['max_posts']=min(10000,max($s['run']['max_posts'],vfTestInt($_POST['posts']??null,5000,1,10000)));$s['run']['delay']=vfTestInt($_POST['delay']??null,6,2,120);
            $i=$s['run']['index'];if(($s['run']['plan'][$i]['kind']??'')==='history')$s['run']['plan'][$i]['limit']=vfTestInt($_POST['size']??null,100,1,500);}
        }elseif($op==='step'&&isset($s['run']))vfTestStep($s['run'],$db);
        elseif($op==='retain'){
            $slot=isset($_POST['run_id'])?'archive':'run';
            if(($_POST['confirm']??'')!=='RETAIN'||empty($s[$slot]['metadata'])||($slot==='archive'&&($s[$slot]['id']??null)!==$_POST['run_id']))throw new DomainException('Conferma esplicita richiesta.');
            $s[$slot]['retained']=vfTestRetain($db,$s[$slot]);
        }
        if($op!=='status')vfVault($s,'apitest');
        echo json_encode(vfTestPublic($s,$db),JSON_INVALID_UTF8_SUBSTITUTE|JSON_THROW_ON_ERROR);
    }catch(Throwable $e){http_response_code(400);echo json_encode(['error'=>$e instanceof DomainException?$e->getMessage():'Errore interno del test. Nessuna credenziale esposta.']);}
    finally{$db->query("SELECT RELEASE_LOCK('vf_api_test')");}
    exit;
}
function vfTestPage(PDO $db,string $nonce,string $csrf):void{
    $cfg=vfVault();$connected=!empty($cfg['id'])&&!empty($cfg['token']);
    echo '<style nonce="'.$nonce.'">#vf-test input{max-width:100%}#vf-test label{display:grid;gap:3px;font-size:12px;color:#597078}#vf-test pre{white-space:pre-wrap;overflow-wrap:anywhere;background:#f4f6f8;padding:12px;border-radius:8px}#vf-test .stat{display:flex;gap:12px;flex-wrap:wrap}#vf-test table{font-size:12px}#vf-test button:disabled{opacity:.45}#vf-test .muted{color:#597078}</style><section id="vf-test"><div><h2>API Testing</h2><p>Business & Marketing · Graph '.VF_GRAPH.' · '.($connected?'Connesso':'Non connesso').'</p><p>Solo diagnostica. Nessun download di media, nessuna coda o pubblicazione. Limiti interni, non garanzie Meta.</p></div><form id="vt-form"><label>Account Business & Marketing<input name="handle" list="vt-accounts" required placeholder="@username" autocomplete="off"><datalist id="vt-accounts">';
    foreach($db->query("SELECT handle,name FROM vf_account WHERE niche=6 AND state='active' AND is_public=1 ORDER BY handle") as $a)echo '<option value="'.vfHtml($a['handle']).'">'.vfHtml($a['name']).'</option>';
    echo '</datalist></label><label>Page size / personalizzato<input type=number name=size min=1 max=500 value=100></label><label>Max richieste<input type=number name=requests min=1 max=40 value=25></label><label>Max post storici<input type=number name=posts min=1 max=10000 value=5000></label><label>Durata (s)<input type=number name=seconds min=30 max=3600 value=600></label><label>Delay (s)<input type=number name=delay min=2 max=120 value=6></label><label>Richieste/ora<input type=number name=hour min=1 max=40 value=35></label><label>Stop utilizzo %<input type=number name=threshold min=10 max=60 value=55></label></form><div id="vt-buttons">';
    foreach(['capacity'=>'Paginazione','single'=>'Test page size','filter'=>'Media filtering','metrics'=>'Metriche','history'=>'Full Account History','all'=>'Run All Tests'] as $k=>$v)echo '<button data-mode="'.$k.'">'.vfHtml($v).'</button> ';
    echo '<button id="vt-stop">Stop</button> <button id="vt-resume">Riprendi</button> <button id="vt-retain">Conserva metadata (nascosti)</button></div><div id="vt-status" role="status"></div><div id="vt-summary" class="stat"></div><div><h3>Risultati richieste</h3><table id="vt-rows"></table></div><div><h3>Metric availability · per tipo</h3><pre id="vt-matrix"></pre><h3>Risposta sanificata / errori</h3><pre id="vt-response"></pre><h3>Storico test</h3><div id="vt-history"></div><p class="muted">Business Discovery non documenta un filtro per tipo di media: le richieste leggono tutti i tipi e scartano le immagini localmente. Views mancanti ≠ zero. Permessi e App Review da verificare nella dashboard Meta; la risposta del test non prova che archiviazione e uso commerciale siano autorizzati.</p></div></section>';
    echo '<script nonce="'.$nonce.'">const vtCsrf='.json_encode($csrf,JSON_HEX_TAG).';';
    echo <<<'JS'
const $v=id=>document.getElementById(id), form=$v('vt-form');let drive=false,pending=false,stopping=false,timer;
const put=(el,t)=>el.textContent=String(t??'—'), val=v=>v==null?'—':v;
function row(table,values,tag='td'){let tr=table.insertRow();for(const x of values){let c=document.createElement(tag);put(c,x);tr.append(c)}}
function show(s){
 let r=s.run,b=s.budget||{};put($v('vt-status'), 'API: '+val(b.hour)+'/'+val(b.cap)+' nell’ultima ora · utilizzo '+JSON.stringify(b.usage||{})+' · attesa '+val(b.wait)+'s'+(r?' | @'+r.handle+' · '+r.status+' · '+r.reason:''));
 if(!r)return;
 const d=r.distribution||{},best=(r.results||[]).filter(x=>x.test==='capacity'&&!x.error).sort((a,b)=>b.eligible-a.eligible||a.ms-b.ms)[0];
 const cards=[['Followers',r.account?.followers],['Media totali',r.account?.media_count],['Richieste',r.requests],['Pagine storiche',r.pages],['Post unici',r.retrieved],['Reels / video / caroselli', [d.reel,d.video,d.carousel].join(' / ')],['Immagini escluse',d.image],['Duplicati',r.duplicates],['Più vecchio',r.oldest],['Più recente',r.newest],['Secondi trascorsi',Math.max(0,Math.floor(Date.now()/1000)-r.started)],['Richieste storiche stimate',r.pages && r.account?.media_count ? Math.ceil(Math.max(0,r.account.media_count-r.retrieved)/(r.retrieved/r.pages||1)):null],['Miglior capacità (eligible/call)',best?best.requested+' → '+best.eligible:null]];
 const summary=$v('vt-summary');summary.replaceChildren();for(const [k,v] of cards){let a=document.createElement('article'),l=document.createElement('small'),p=document.createElement('p');put(l,k);put(p,val(v));a.append(l,p);summary.append(a)}
 const t=$v('vt-rows');t.replaceChildren();row(t,['Test','Richiesti','Ricevuti','Idonei','R/V/C/I/?','ms','Bytes','HTTP','Next','Date','Quota prima → dopo','Chiamate/1000 eligible','Esito'],'th');
 for(const x of r.results){let d=x.distribution||{};row(t,[x.test+(x.field?' '+x.field:''),x.requested,x.returned,x.eligible,[d.reel,d.video,d.carousel,d.image,d.unknown].map(v=>v??'—').join('/'),x.ms,val(x.bytes),val(x.http),x.cursor_available?(x.next?'sì':'cursore (senza URL)'):(x.next?'senza cursore':'no'),(x.oldest??'—')+' → '+(x.newest??'—'),JSON.stringify(x.usage_before)+' → '+JSON.stringify(x.usage_after),x.eligible?Math.ceil(1000/x.eligible):'—',x.error||'OK'])}
 put($v('vt-matrix'),JSON.stringify(r.matrix,null,2));put($v('vt-response'),JSON.stringify(r.results.slice(-3),null,2));
 let h=$v('vt-history');h.replaceChildren();for(const old of s.history||[]){let el=document.createElement('details'),su=document.createElement('summary'),p=document.createElement('pre');put(su,'@'+old.handle+' · '+old.mode+' · '+old.status+' · '+old.requests+' calls');put(p,JSON.stringify(old.results,null,2));el.append(su);if(old.stored){let b=document.createElement('button');b.type='button';put(b,'Conserva '+old.stored+' metadata (nascosti)');b.disabled=r.status==='running';b.addEventListener('click',()=>{if(!pending&&confirm('Hai verificato i permessi Meta? I nuovi post saranno nascosti.'))ask('retain',{confirm:'RETAIN',run_id:old.id})});el.append(b)}el.append(p);h.append(el)}
 $v('vt-retain').disabled=!r.stored||r.status==='running';$v('vt-resume').disabled=!['paused','stopped','running'].includes(r.status)&&!(r.status==='failed'&&r.results.at(-1)?.test==='history'&&r.results.at(-1)?.code===0&&!r.results.at(-1)?.http);
 if(r.status!=='running')drive=false;
}
async function ask(op,extra={}){
 if(pending)return;pending=true;try{let data=new URLSearchParams(new FormData(form));data.set('csrf',vtCsrf);data.set('op',op);for(const [k,v] of Object.entries(extra))data.set(k,v);
 let res=await fetch('?admin&tab=api_testing&test_api=1',{method:'POST',body:data});let s=await res.json();if(s.error){put($v('vt-status'),s.error);drive=false}else if(!s.busy)show(s);else if(op==='start'){drive=false;put($v('vt-status'),'Test in corso in un’altra sessione.');}
 }catch(e){put($v('vt-status'),'Connessione interrotta; ricarica e riprendi dal checkpoint.');drive=false}finally{pending=false}
 if(stopping){stopping=false;await ask('stop');return}
 if(drive){clearTimeout(timer);timer=setTimeout(()=>ask('step'),1200)}
}
for(const b of document.querySelectorAll('[data-mode]'))b.addEventListener('click',()=>{if(pending||drive||!form.reportValidity())return;drive=true;ask('start',{mode:b.dataset.mode})});
$v('vt-stop').addEventListener('click',()=>{drive=false;clearTimeout(timer);if(pending)stopping=true;else ask('stop')});
$v('vt-resume').addEventListener('click',()=>{if(pending)return;drive=true;ask('resume')});
$v('vt-retain').addEventListener('click',()=>{if(!pending&&confirm('Hai verificato i permessi Meta per conservare questi metadata? I nuovi post saranno nascosti.'))ask('retain',{confirm:'RETAIN'})});
form.addEventListener('submit',e=>e.preventDefault());
ask('status');
JS;
    echo '</script></main></html>';
}


// One private, resumable import. It never enrolls an account in vf_monitor.
const VF_BATCH_TARGET="niche IN (9,10,11) AND state='active' AND is_public=1";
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
function vfBatchLock(PDO $db,callable $fn):mixed{
    if(!$db->query("SELECT GET_LOCK('vf_collect_history',18)")->fetchColumn())throw new DomainException('Raccolta occupata. Riprova.');
    try{return $fn();}
    finally{$db->query("SELECT RELEASE_LOCK('vf_collect_history')");}
}
function vfBatchPause(array &$s,string $reason):void{
    $s['status']='paused';$s['note']=$reason;
}
function vfBatchLaunch():bool{
    if(!function_exists('proc_open')||!is_executable('/usr/bin/php')||!is_executable('/usr/bin/setsid'))return false;
    $env=[];
    foreach(['VF_DSN','VF_USER','VF_PASS','VF_META_KEY','VF_META_DIR'] as $key){
        if(getenv($key)!==false)$env[$key]=getenv($key);
    }
    $null=['file','/dev/null','a'];
    // Only the single-file production release is executable. No input from the request.
    $job=@proc_open(['/usr/bin/setsid','-f','/usr/bin/php',__FILE__,'collect-history'],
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
function vfBatchMedia(array $data):array{
    $out=[];
    foreach($data['media']['data']??[] as $m){
        if(!in_array($m['media_type']??'', ['VIDEO','CAROUSEL_ALBUM'],true))continue;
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
        $fields=vfBatchFields($handle,$cursor,$limit);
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
        $raw=$d['media']['data']??[];
        if(!isset($d['media']['data']) && ($d['media_count']??1)>0){
            vfBatchAdvance($s,null,'Media non disponibili');return;
        }
        $next=$raw?($d['media']['paging']['cursors']['after']??null):null;
        $d['media']['data']=vfBatchMedia($d);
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
function vfBatchLoop():void{
    $db=vfDb();
    if(!$db->query("SELECT GET_LOCK('vf_history_runner',0)")->fetchColumn())return;
    while(true){
        clearstatcache();
        $delay=vfBatchLock($db,function()use($db){
            $s=vfVault(null,'backfill');
            if(($s['status']??'')!=='active')return 0;
            try{vfBatchStep($db,$s);}
            catch(Throwable $e){
                if($db->inTransaction())$db->rollBack();
                vfBatchPause($s,'Verifica necessaria · '.get_class($e).' '.(int)$e->getCode());
            }
            $s['beat']=time();
            vfVault($s,'backfill');
            return $s['status']!=='active'?0:(str_starts_with($s['note'],'Attesa')||!$s['source']?30:6);
        });
        if(!$delay)break;
        sleep($delay);
    }
}
function vfBatchPage(PDO $db,string $csrf):void{
    $s=vfVault(null,'backfill');
    $cfg=vfVault();$linked=!empty($cfg['token'])&&!empty($cfg['id']);
    $scope=($s['scope']??null)===9?'9':'9,10,11';
    $targets=$db->query("SELECT niche,COUNT(*) n FROM vf_account WHERE ".vfBatchTarget($s)." GROUP BY niche ORDER BY niche")->fetchAll(PDO::FETCH_KEY_PAIR);
    $coverage=$db->query("SELECT a.niche,COUNT(DISTINCT a.id) profiles,
        SUM(p.format IN ('reel','video')) videos,
        SUM(p.format IN ('reel','video') AND p.views IS NULL) missing_views,
        SUM(p.format IN ('reel','video') AND p.views>=1000000) million,
        SUM(p.format='carousel') carousels
        FROM vf_account a JOIN vf_post p ON p.account=a.id
        WHERE a.niche IN ($scope) AND a.state='active' AND a.is_public=1 AND p.visible=1
        GROUP BY a.niche")->fetchAll(PDO::FETCH_UNIQUE|PDO::FETCH_ASSOC);
    echo '<h2>Raccolta dello storico</h2><section>';
    foreach($targets as $id=>$count){
        $c=$coverage[$id]??[];
        echo '<article>'.vfHtml(VF_NICHES[$id]).'<strong>'.(int)($c['profiles']??0).' / '.(int)$count.'</strong>profili con post visibili
            <p>'.(int)($c['videos']??0).' reel e video · '.(int)($c['carousels']??0).' caroselli</p>
            <b>'.(int)($c['million']??0).' video con almeno 1 milione di visualizzazioni</b><br>
            <small>'.(int)($c['missing_views']??0).' video senza conteggio visualizzazioni</small></article>';
    }
    echo '</section><p>Prima fino a 200 contenuti recenti di ogni profilo, poi le pagine precedenti a rotazione. Salviamo dati, link e metriche di reel, video e caroselli. Nessun file multimediale scaricato. La coda dei monitorati resta invariata.</p>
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
    echo '<a href="?admin&tab=backfill">Aggiorna stato</a> <a href="/#esplora">Apri Esplora ↗</a></form>';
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


if(PHP_SAPI==='cli' && ($argv[1]??'')==='collect-history'){
    ini_set('display_errors','0');
    vfBatchLoop();
    exit;
}
header('Cache-Control: private, no-store');
header('Vary: Cookie');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Strict-Transport-Security: max-age=31536000');

// Private beta. Keep this before all handlers, including data and embedded files.
ini_set('display_errors','0');
try{$allowed=vfAccess();}catch(Throwable $e){http_response_code(503);exit('Accesso non disponibile');}
if(!$allowed){
    foreach(['login','admin','directory','posts','asset','saved_accounts'] as $route){
        if(isset($_GET[$route])){

            http_response_code(401);
            exit;
        }
    }
    $nonce=base64_encode(random_bytes(18));
    header("Content-Security-Policy: default-src 'none'; style-src 'nonce-$nonce'; base-uri 'none'; frame-ancestors 'none'; form-action 'none'");
    header('Content-Type: text/html; charset=utf-8');
    echo <<<HTML
<!doctype html>
<html lang="it"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Viralfeedy</title>
<style nonce="$nonce">
*{box-sizing:border-box}body{margin:0;min-height:100vh;min-height:100svh;display:grid;grid-template-rows:auto 1fr;background:radial-gradient(ellipse at 50% 105%,#16382f,transparent 62%),#11161e;color:#fafbff;font-family:system-ui,sans-serif}
header{display:flex;align-items:center;justify-content:space-between;padding:clamp(20px,4vw,56px) 6%}
strong{font-size:clamp(23px,3vw,32px);letter-spacing:-.055em;font-weight:900}span,small{color:#79e1b3}
a{color:inherit;text-decoration:none;border:1px solid #ffffff40;padding:10px 20px;border-radius:24px;font-weight:600;font-size:14px}a:hover,a:focus-visible{background:#79e1b3;color:#11161e}
main{align-self:center;text-align:center;padding:32px 6% 14vh}small{letter-spacing:.18em;font-weight:700;font-size:12px}
h1{font-size:clamp(42px,8vw,100px);letter-spacing:-.065em;line-height:1.05;margin:22px 0}
p{max-width:470px;margin:auto;font-size:clamp(17px,2vw,21px);line-height:1.55;color:#c1cbd2;text-wrap:balance}
</style></head><body>
<header><strong>viral<span>feed</span>y</strong><a href="?login">Accedi</a></header>
<main><small>PROSSIMAMENTE</small><h1>Arriviamo presto<span>.</span></h1>
<p>Scopri quali post funzionano su Instagram nel tuo settore e trova idee per i tuoi prossimi contenuti.</p></main>
</body></html>
HTML;
    exit;
}

// Run once inside the private directory after access has been verified.
function vfSeedCards(PDO $db):void {
    $action='Pokémon TCG 20261226';
    if(vfQuery($db,'SELECT id FROM vf_event WHERE action=? LIMIT 1',[$action])->fetchColumn())return;
    $db->beginTransaction();
    try {
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE')->fetchColumn();
        if(!vfQuery($db,'SELECT id FROM vf_event WHERE action=? LIMIT 1',[$action])->fetchColumn()){
            vfEnsureNiches($db);
            $data=<<<'CARDS'
0 en pokelytics tcg_science christyholds getcollectr pokebeardtcg tcg.tracker
1 en sellmeslabs cc_collectibles_sg retrorewinddd nxtlegaci pokemonpuller acetraineruk chumleecollects jdconsignments
2 en baejayrips pkmn2go aez_tcg blackbeltcollectibles mistcards thehoennbazaar pocketpalshub newarkcardshow jayswaycardshows bule_card_show
2 it mirmex.bergamo legapokemonbrotherscatania
3 en tcg_grading pg_grading tcg_trading_card_grading rocketcollect takemebacktopallettown revolutioncardgrading tgacards cgccards beckettcollect tcg.protection
3 it aigrading
4 en pokemonnewsuk tcg.metro peak.hobby parvytcg
4 it gccpokemon_it
5 en quicktcg bulbacards_tcg zardo_cards tcg_stadium cromatcg light_of_cards psydeck_shop bigpackhobbyshop cardlegacyuk totalcards airglowtcg luckbox_cardsandcollectables pokerand.co.uk secretcardsociety pokecollectcards dragonate_tcg lazy_trading_cards green_pokeverse
5 it mirmex.store draftmilano eclissi_fumetteria cicciogamer89tcg_milano top8comicsandgames manastore2025 federicstore dnacards.it pokevertu _card_em_all_ lolimpodelnerd
6 en japan_pokemon_.cards decked_out_collectibles_ pokemon_tcg_store_japanese poke_man_japan pokemon_tcgex_osaka_japan mintcardco pokatklog pokemongasky pokejapancollector pokeca_art_life
7 en pokerev leonhart unlistedleaf rogerrips brodieplayspokemon trainerxtre xdanireon savssavagerips
7 it federic95ita nick_e_ila poke__smash
8 en mbcollects_ poketens realkingpokemon 1eds.collectibles goldstar_salamence wotc_pokemon13 wotc251 joervintagepokemon gemmint10_ shadowlessabra giovannismew
9 en fullarttrainer deeppocketmonsterofficial viince pokechamp__ pokemomm_ pinky.pogo crezzelia jaredcollects collectingwithgules manewhell itsjoeysmall pokehoops eevee_douglas100 pokebaekc cleffangirl clodscards allycatastrophe badmeowth pokemonpattcg secretraresammi pokemonrobk
9 en pokemon_treasurefinder poke_buu charliecollects ashspidgeot pkmnflyingmaster ac_pokemart azul.ryu mthursty_ ceruleancitycards scarpokemon achromatic2313 oddse4 fiery_zb simensim1_collectibles tradenatural xzini_ ecruteak702 jyscards pokekuma13 pokemon_matt wheresmypokedex thetcgenius frosty.puppy quuador rybatony jonbo_pokemon rebursttt missing_no.000 kangspokemoncards neos_ex gymleadertaylor whale_ex twentyphosevencards
9 en kampes_cards iratepokemon hoaxpoke fireftw_tcg thadizz mcorey777 pokespinch sergios.collection _collectors_choice childhoodrecollected eacollectibles99 blueyespersian glennspokemoncards betapoketrader coops_collection spinner_pass_collectibles karmacutioner tealdawntcg nextlevelcollecting47 jaxwinston_collects seasidepokemon pokemon_jawsh pkmn.no kotoracollectibles pokefan_ty absolutepokemon_ cardstockpile vats_pkmn shinrutcg pjs_pokemon pwavycards
9 en cyberurchin_ mika.tcg deekboy33 johtogiraffe neverforget50in07 my_pokemon_collection_ amwolfmusic mrbubbles_tcg collectorsanctuary triple_tcg redsticktcg nppokemon poke_broe rockets_rares damskocards prereleaseray pkmnhawaii_collector moshibonkii fire.chicken.nest bl_pokemon.collection camrokthecollector mister.buddy ptcgsaver tcg.joseph dubsycollection rockabelltcg jopocollects pokellectibles
10 en 100charizards stephychu025 laprasdelivery lizardon_54 mega_shining_magikarp ken_kingler ptckarps zards_r_us pichucollector legendary_mewchu typhlosion_collector joyful_cubone hydreigon_chasm umbreonmagpie kabigon_cards tsunamisurskit dr.omanytetcg slowqueencollects doomrai491 thepikachucollector pikachu_icollectyou regigigagod nido_kingdom mr_magicarpe
CARDS;
            $rows=[];
            foreach(explode("\n",$data) as $line){
                [$index,$lang,$handles]=explode(' ',$line,3);
                $topic=VF_SUBTOPICS[12][$index];
                foreach(explode(' ',$handles) as $handle){
                    if(!preg_match('/^[a-z0-9_.]{1,30}$/D',$handle))throw new RuntimeException();
                    $rows[$handle]=[$handle,$handle,$topic,$topic,$lang,$action.' · lingua indicativa'];
                }
            }
            if(count($rows)!==240)throw new RuntimeException();
            $keys=implode(',',array_fill(0,count($rows),'?'));
            $old=vfQuery($db,"SELECT handle FROM vf_account WHERE handle IN ($keys)",array_keys($rows))->fetchAll(PDO::FETCH_COLUMN);
            foreach($old as $handle)unset($rows[strtolower($handle)]);
            $insert=$db->prepare("INSERT INTO vf_account(handle,name,source_topic,subtopic,lang,kind,is_public,niche,state,reason) VALUES(?,?,?,?,?,'c',1,12,'active',?)");
            foreach($rows as $row)$insert->execute($row);
            vfQuery($db,'INSERT INTO vf_event(action,detail) VALUES(?,?)',[$action,count($rows).' nuovi profili']);
        }
        $db->commit();
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        throw $e;
    }
}
// Italian-language astrology research: one-time, idempotent directory import.
// Country denotes the target market, not the nationality of the creator.
function vfSeedItalianAstro(PDO $db):void {
    $action='Astrologia Italia 20261228';
    if(vfQuery($db,'SELECT id FROM vf_event WHERE action=? LIMIT 1',[$action])->fetchColumn())return;
    $db->beginTransaction();
    try{
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE')->fetchColumn();
        if(!vfQuery($db,'SELECT id FROM vf_event WHERE action=? LIMIT 1',[$action])->fetchColumn()){
            vfEnsureNiches($db);
            // Source-backed handles, grouped by the existing taxonomy.
            $data=<<<'ITALIAN_ASTRO'
0 ilsegnozodiacale bianco_mat ivanadicosmo alessio.ballarini scorpione_nellanima rosa_scorpione ceciliasoleecc
1 simonandthestars unaparolabuonapertutti simonecarponi lumpa23 oroscopo_psycho oroscopodelmese.it oroscopostacce oroscopoletterario oroscocake astromostro_it astroscope_it _oroscopoday oroscopooggi2026 oroscopo.ufficiale il.mio.oroscopo.del.giorno oroscopo_luca francescoilprincipeastrologo oroscopolight oroscopo_luna oroscopodelgiorno oroscopo_branko alexandrasalinareal miooroscopodelgiorno labiondadelloroscopo astrologando_stefano_vighi matteopavesi
2 anna.maria.pignata jossastrology astromarco gabilussi ilcamminodellestelle astroflorarium coipiediincielo chiaravanni.astrologa la_rotta_di_ulisse i_racconti_del_cielo martimarchetti stella.astrologa astrologidellanuovaera astrieimpiastri galianoloredana ilmaestrodellestelle septimadomus astroaline__ astrobris laviadegliastri malapuella
3 auraluce_ francesca.tarologa ioverginetupesci
4 saturno_per_amico astrosaturno_ astrologiarivoluzionaria
5 fattidiluna iltempiodelsole
6 luigitorrescerciello ilmerdoscopo orosfumato astrimatti cosmicbbae laspocchiadicartesio luna.vega ilmariele
7 astrologiavedica.padma mukhya_dasi vivekriccardosardone
8 astrea.astrologiaevolutiva
9 astroguide.evo soleluna_astrocoach cristiana_ilcosmodentro ilsentierodellottavacasa chiediloachiara amsala_astrologia federica_reya roberta_pragma starsandthecity auroraastrologia
ITALIAN_ASTRO;
            $rows=[];
            foreach(explode("\n",$data) as $line){
                [$index,$handles]=explode(' ',$line,2);
                $topic=VF_SUBTOPICS[9][$index];
                foreach(explode(' ',$handles) as $handle){
                    if(!preg_match('/^[a-z0-9_.]{1,30}$/D',$handle)||isset($rows[$handle]))throw new RuntimeException('Invalid Italian astrology seed');
                    $rows[$handle]=[$handle,$handle,$topic,$topic,$action.' · fonte pubblica, mercato indicativo'];
                }
            }
            $find=$db->prepare('SELECT id,niche,state,is_public,country,lang FROM vf_account WHERE handle=? LIMIT 1');
            $insert=$db->prepare("INSERT INTO vf_account(handle,name,source_topic,subtopic,country,lang,kind,is_public,niche,state,reason) VALUES(?,?,?,?,'IT','it','c',1,9,'active',?)");
            // Preserve existing accounts' niche, visibility, engagement data and bookmarks.
            $update=$db->prepare("UPDATE vf_account SET country='IT',lang='it' WHERE id=? AND niche=9 AND state='active' AND is_public=1");
            $created=0;$updated=0;$skipped=0;
            foreach($rows as $handle=>$row){
                $find->execute([$handle]);$existing=$find->fetch(PDO::FETCH_ASSOC);
                if(!$existing){$insert->execute($row);$created++;continue;}
                if((int)$existing['niche']===9 && $existing['state']==='active' && (int)$existing['is_public']===1 && ($existing['country']!=='IT'||$existing['lang']!=='it')){
                    $update->execute([$existing['id']]);$updated+=$update->rowCount();
                }else{$skipped++;}
            }
            vfQuery($db,'INSERT INTO vf_event(action,detail) VALUES(?,?)',[$action,"$created nuovi profili · $updated aggiornati · $skipped già presenti/non modificati"]);
        }
        $db->commit();
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        throw $e;
    }
}
if(isset($_GET['directory']) || isset($_GET['admin'])){
    try{vfSeedCards(vfDb());}
    catch(Throwable $e){error_log('Viralfeedy: Pokémon TCG import pending. Check directory database configuration and grants.');}
    try{vfSeedItalianAstro(vfDb());}
    catch(Throwable $e){error_log('Viralfeedy: Italian astrology import pending. Check directory database configuration and grants.');}
}
// Apply filters before paging. Limit the wide caption/thumbnail fetch to one page.
// Reserved private-beta administrator ID (no registered users yet).
const VF_SAVED_ACCOUNT_OWNER=0;
function vfSavedAccounts(PDO $db):array{
    return vfQuery($db,"SELECT a.handle FROM vf_follow f JOIN vf_account a ON a.id=f.account WHERE f.user_id=? AND a.is_public=1 AND a.state='active' AND a.niche IN (".vfNicheIds().") ORDER BY a.handle",[VF_SAVED_ACCOUNT_OWNER])->fetchAll(PDO::FETCH_COLUMN);
}
if(isset($_GET['saved_accounts'])){
    header('Content-Type: application/json');
    try{
        $db=vfDb();
        if($_SERVER['REQUEST_METHOD']==='POST'){
            if(!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],(string)($_SERVER['HTTP_X_VF_CSRF']??''))){http_response_code(403);exit('{}');}
            $r=json_decode(file_get_contents('php://input',false,null,0,4096),true,8,JSON_THROW_ON_ERROR);
            $handle=$r['handle']??null;
            if(!is_string($handle)||!preg_match('/^[a-z0-9_.]{1,30}$/D',$handle)||!is_bool($r['saved']??null)){http_response_code(400);exit('{}');}
            if($r['saved']){
                vfQuery($db,"INSERT IGNORE INTO vf_follow(user_id,account) SELECT ?,id FROM vf_account WHERE handle=? AND is_public=1 AND state='active' AND niche IN (".vfNicheIds().")",[VF_SAVED_ACCOUNT_OWNER,$handle]);
            }else{
                vfQuery($db,"DELETE f FROM vf_follow f JOIN vf_account a ON a.id=f.account WHERE f.user_id=? AND a.handle=?",[VF_SAVED_ACCOUNT_OWNER,$handle]);
            }
        }elseif($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit('{}');}
        echo json_encode(['accounts'=>vfSavedAccounts($db),'csrf'=>$_SESSION['csrf']],JSON_THROW_ON_ERROR);
    }catch(Throwable $e){http_response_code(503);echo '{}';}
    exit;
}
function vfBrowse(PDO $db,array $r):array{
    $f=$r['filters']??[];
    $saved=!empty($r['restore']);
    $order=['recent'=>'published','likes'=>'likes','views'=>'views','comments'=>'comments','score'=>'score'][$f['sort']??'']??'published';
    $where="p.visible=1 AND a.is_public=1 AND a.state='active' AND a.niche IN (".vfNicheIds().")";
    $join=" FROM vf_post p JOIN vf_account a ON a.id=p.account";
    $args=[];
    if(!$saved){
        $profile=$r['profile']??null;
        if($profile!==null){
            if(!is_string($profile)||!preg_match('/^[a-z0-9_.]{1,30}$/D',$profile))return ['rows'=>[],'count'=>0,'page'=>0];
            $where.=' AND a.handle=?';$args[]=$profile;
        }
        $scope=$r['accountScope']??'all';
        if($scope==='saved'||$scope==='selected'){
            $where.=' AND EXISTS(SELECT 1 FROM vf_follow sa WHERE sa.account=a.id AND sa.user_id=?)';
            $args[]=VF_SAVED_ACCOUNT_OWNER;
            if($scope==='selected'){
                $handles=array_values(array_unique(array_filter(array_slice(is_array($r['accounts']??null)?$r['accounts']:[],0,5000),fn($h)=>is_string($h)&&preg_match('/^[a-z0-9_.]{1,30}$/D',$h))));
                if(!$handles)return ['rows'=>[],'count'=>0,'page'=>0];
                $where.=' AND a.handle IN ('.implode(',',array_fill(0,count($handles),'?')).')';
                array_push($args,...$handles);
            }
        }
        $where.=match($f['type']??'reel'){
            'carousel'=>" AND p.format='carousel'",
            'all'=>$profile!==null?'':" AND p.format IN ('reel','video')",
            default=>" AND p.format IN ('reel','video')"
        };
        if(!empty($f['niche'])){$where.=' AND a.niche=?';$args[]=array_search($f['niche'],VF_NICHES,true)?:0;}
        foreach(['sub'=>'subtopic','country'=>'country','language'=>'lang'] as $k=>$col){
            if(!empty($f[$k])){$where.=" AND a.$col=?";$args[]=$f[$k];}
        }
        foreach(['minLikes'=>'p.likes','minViews'=>'p.views','minFollowers'=>'a.followers'] as $k=>$col){
            if(is_numeric($f[$k]??'')){$where.=" AND $col>=?";$args[]=max(0,(int)$f[$k]);}
        }
        if(!empty($f['sample']))$where.=" AND a.pilot IS NOT NULL";
        if(!empty($f['measured']))$where.=" AND a.followers IS NOT NULL";
        $where.=match($f['kind']??''){'org'=>" AND a.kind='o'",'people'=>" AND COALESCE(a.kind,'c')<>'o'",default=>''};
        $days=(int)($f['days']??0);
        if(in_array($days,[1,7,30,90],true))$where.=" AND p.published>=CURDATE()-INTERVAL $days DAY";
    }
    $q=$saved?'':ltrim(trim((string)($r['query']??'')),'@');
    $codes=[];
    foreach(array_slice($r['saved']??[],0,5000) as $id){
        if(preg_match('/^ig:([A-Za-z0-9_-]{5,32})$/D',$id,$m))$codes[]=$m[1];
    }
    if($saved&&!$codes)return ['rows'=>[]];
    if($q!==''||$codes)$join.=' JOIN vf_content x ON x.post=p.id';
    if($codes){
        $where.=" AND BINARY SUBSTRING_INDEX(TRIM(TRAILING '/' FROM SUBSTRING_INDEX(x.permalink,'?',1)),'/',-1) ".($saved?'':'NOT ')."IN (".implode(',',array_fill(0,count($codes),'?')).")";
        array_push($args,...$codes);
    }
    if($q!==''){
        $join.=' JOIN vf_niche n ON n.id=a.niche';
        foreach(array_slice(preg_split('/\s+/u',$q,-1,PREG_SPLIT_NO_EMPTY),0,12) as $word){
            $where.=" AND LOCATE(?,CONCAT_WS(' ',CONVERT(a.handle USING utf8mb4),a.name,n.label,a.subtopic,a.country,a.lang,x.caption,x.permalink))>0";
            $args[]=$word;
        }
    }
    $sql=$join.' WHERE '.$where;
    $count=(int)vfQuery($db,'SELECT COUNT(*)'.$sql,$args)->fetchColumn();
    $page=max(0,min((int)($r['page']??0),intdiv(max(0,$count-1),24)));
    $offset=24*$page;
    $window=$saved?'LIMIT 250':"LIMIT 24 OFFSET $offset";
    $rows=vfQuery($db,"SELECT a.handle,p.format,UNIX_TIMESTAMP(p.published) posted,DATE(p.published) published,p.likes,p.views,p.comments,p.score,
        LEFT(c.caption,500) caption,c.permalink url,c.thumbnail
        FROM (SELECT p.id $sql ORDER BY p.$order DESC,p.id DESC $window) hits
        JOIN vf_post p ON p.id=hits.id JOIN vf_account a ON a.id=p.account JOIN vf_content c ON c.post=p.id
        ORDER BY p.$order DESC,p.id DESC",$args)->fetchAll();
    return ['rows'=>$rows,'count'=>$count,'page'=>$page];
}
if(isset($_GET['posts'])){
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    if(!getenv('VF_DIRECTORY'))exit('[]');
    try{
        if(isset($_GET['browse'])){
            if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit;}
            if(session_status()===PHP_SESSION_ACTIVE)session_write_close();
            $params=json_decode(file_get_contents('php://input',false,null,0,300001),true,8,JSON_THROW_ON_ERROR);
            echo json_encode(vfBrowse(vfDb(),$params),JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
            exit;
        }
        $rows=vfDb()->query("SELECT a.handle,p.format,UNIX_TIMESTAMP(p.published) posted,DATE(p.published) published,p.likes,p.views,p.comments,p.score,
            LEFT(c.caption,500) caption,c.permalink url,c.thumbnail
            FROM vf_post p JOIN vf_account a ON a.id=p.account JOIN vf_content c ON c.post=p.id
            WHERE a.niche IN (".vfNicheIds().") AND p.visible=1 AND a.is_public=1 AND a.state='active'
            ORDER BY p.published DESC,p.id DESC LIMIT 1250")->fetchAll();
        echo json_encode($rows,JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
    }catch(Throwable $e){http_response_code(503);echo '[]';}
    exit;
}
if(isset($_GET['admin'])||isset($_GET['directory'])){
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    try{
        if(isset($_GET['admin'])){
            vfAdmin(vfDb());
        }else{
            header('Content-Type: application/json');
            if(!getenv('VF_DIRECTORY'))exit('null');
            $rows=vfDb()->query("SELECT handle,name,avatar,niche,pilot AS sample,subtopic AS sub,
                COALESCE(country,'') AS country,COALESCE(lang,'') AS language,COALESCE(kind,'c') AS kind,
                followers,measured AS date FROM vf_account WHERE niche IN (".vfNicheIds().") AND state='active' AND is_public=1")->fetchAll();
            foreach($rows as &$row)$row['niche']=VF_NICHES[$row['niche']];
            unset($row);
            echo json_encode(isset($_GET['taxonomy'])?['items'=>$rows,'taxonomy'=>vfTaxonomy()]:$rows,JSON_THROW_ON_ERROR);
        }
    }catch(Throwable $e){http_response_code(503);exit('Servizio non disponibile');}
    exit;
}

if (isset($_GET['asset'])) {
    // Only static content embedded at build time is served here.
    $assets = [
        '5032c59bbc01dd93-app.js' => ['text/javascript; charset=utf-8', true, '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'],
        '5b9321a4298cfeb6-fonts-OFL.txt' => ['text/plain; charset=utf-8', true, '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'],
        '7d6c4fbde2a26c79-catalog-InfluenceHub-LICENSE.txt' => ['text/plain; charset=utf-8', true, 'H4sIAAAAAAACA11RwY7bIBS88xWjPbWSta166KE31iYxqgMWJpvmSGwSUzkQGdLV/n2Fk227PSHeezPzZt6GazSutz5aQspweZ3daUz40H/El89fvqJzwzDaOKI1fnCJkNbOZxejCx4uYrSzPbziNBuf7FDgOFuLcEQ/mvlkC6QA419xsXMMHuGQjPPOn2DQh8srCUek0UXEcEwvZrYwfoCJMfTOJDtgCP31bH0yKesd3WQjPqTR4qG7Ix4+LiKDNRNxHrn31sKLS2O4Jsw2ptn1maOA8/10HfIOb+3Jnd1dIcOXACJJAddoi2XPAucwuGN+7WLrcj1MLo4FBpepD9dkC8RcXJIsso9PYUa000T6cHE2YvH6d7tlJq9+yYGme0QxV17GcH7vxEVyvM7exdEumCEghkXxp+1TruTxY5im8JKt9SEfywUfvxGiRwtzCL/s4uV2Xx+S629xLwe4/L3qvRVHM0042HtgdoDzMP/YmbN8TMYnZyZcwrzo/W/zkRBdM3RypXdUMfAOrZLPvGIVHmgH3j0U2HFdy63GjipFhd5DrkDFHt+5qAqwH61iXQepCN+0DWdVAS7KZltxscbTVkNIjYZvuGYVtEQWvFNx1mWyDVNlTYWmT7zhel+QFdcic66kAkVLlebltqEK7Va1smOgooKQgouV4mLNNkzoR3ABIcGemdDoato0WYrQra6lyvuhlO1e8XWtUcumYqrDE0PD6VPDblJij7KhfFOgohu6ZgtK6popksdu22FXs1zKelSAlppLkW2UUmhFS11AS6X/QHe8YwWo4l0OZKXkpiA5TrnKI1xknGA3lhw13l1EquW/7dgfQlSMNlysuwzOFt+GH8lvqDBTrTAEAAA='],
        'a67810b61d942667-wordmark.svg' => ['image/svg+xml', true, 'H4sIAAAAAAACA3VUu27cSgzt8xWEXPPscGY4jwsrxa1cxFUAF+mUXe1qATkO1o7W119/wdE6sZGkkEiR0PA8KF0/Lgd6vp+/Pfbd9PT0/Z/N5nw+4xzwcDpsvHNu87gcOlqO4/nfh+e+c+TIi1KMHe2P89x3V/v9vqPTwzz23fH+0NFwOg48D1/Hue+W42mY9+O4+6/7+IHo+vvwNNGu724diZsK0hwhJBHySfJa0pkLMnl/U6Avtz4jrA1ZvJ+4QFpRUQfUiBrJMAkJomcUmRNUKaDEAVVR9dJ3JEj6yRdUqgj+3dssiIziX25DRXydF4eMSnatR2QEjohLgU7s4bcckMixGgeEFiPqUleY3eYX5+Ou74ZVMj79MK3GZfz2sNt1TY6UqCJtAwyPopJAKUMoQO/ETRll8f4mh4XDlgWefJsdoJzhW1QUclxROSK1KHaK44RCEWKPRu2Svdx7JEqoQ4RGardVJ0cVrtBvZbbyl7esDHqJqOSnAr8EZ8T9K/HD64bkMoZh3zbg7ZvVrBC3NYQ2KXJFIhGIJZNHWRLyxObblj2ykYlkBMmjTgpZklmhkLvgb2q9k/Yc7sRdQLzVf/y7/hIMgvcoE4tCtqYwMgkKBVRbJ22JFRx5FG4dZT9lpNWSiMLafDPpW8jkTOyizZM1E0H6LFKoQkm8LU2FbtO6qs2zaEZZIgI/cwMjL/cNGkeI2lDdMkTZm5/IHBA4oLQo7SwOiEoCp3zBH778VOXH40jTadz33dXY0XPf+Yikf2oPrS0uob7XtAmXq80yFYouIqgTW/q6A5vD+22RUi9fvs4RzgRoynlly+z715klmLrNDftHqFES5Hbotf2RPn74H1RN3G66BAAA'],
        'bd65c345cc27258d-site.css' => ['text/css; charset=utf-8', true, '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'],
        'be7d6eace0c939c4-favicon.svg' => ['image/svg+xml', true, 'H4sIAAAAAAACA12OzQ6CMBCE7z7FZj1Du6VYNJSDZ30Bb0R+SlKFQNMSnt406MVkDjOT+ZIpF9/D+rLvRaNxbrowFkJIQ5aOc88E55wtvkfwQxuu46qRAwcZhVU5t08HYWic0Sg5gmmH3rjdz6tGIoRusFbjkXKqBSGryql25teqos3qDqHReM+BMqNslkogcaPzHhMFVJhEPf7RrvtyoojLk4+z0xajtApkokBuEYr/q8MHLlrVtugAAAA='],
        'ec86b26c802a956e-fonts-inter.woff2' => ['font/woff2', false, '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'],
    ];
    $key = $_GET['asset'];
    if (!is_string($key) || !isset($assets[$key])) {
        http_response_code(404);
        exit;
    }
    [$type, $gzipped, $encoded] = $assets[$key];
    header('Content-Type: ' . $type);
    $body = base64_decode($encoded, true);
    if ($gzipped) {
        header('Vary: Cookie, Accept-Encoding');
        $accept = $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '';
        if (preg_match('/(?:^|,)\s*gzip\s*(?:,|$)/i', $accept)) {
            header('Content-Encoding: gzip');
        } else {
            $body = gzdecode($body);
        }
    }
    header('Content-Length: ' . strlen($body));
    echo $body;
    exit;
}

header('Content-Type: text/html; charset=utf-8');
?>
<!doctype html>
<html lang="it">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#151a21">
  <meta name="description" content="Esplora i profili Instagram per nicchia, paese e follower. Raccogli gli account, i reel e i post che ti ispirano.">
  <title>Viralfeedy</title>
  <link rel="icon" type="image/svg+xml" href="?asset=be7d6eace0c939c4-favicon.svg">
  <link rel="preload" href="?asset=ec86b26c802a956e-fonts-inter.woff2" as="font" type="font/woff2" crossorigin>
  <link rel="license" href="?asset=5b9321a4298cfeb6-fonts-OFL.txt">
  <link rel="stylesheet" href="?asset=bd65c345cc27258d-site.css">
  <script type="module" src="?asset=5032c59bbc01dd93-app.js"></script>
</head>
<body>
  <script>try {const s = JSON.parse(localStorage.getItem('vf.workspace.2.'+(location.hash.startsWith('#catalogo=')||sessionStorage.getItem('vf.catalog.session')?'full':'public'))); if(s?.dark)document.documentElement.dataset.theme='dark'; if(s?.compact)document.documentElement.classList.add('compact')} catch {}</script>
  <a class="jump" href="#main">Vai ai contenuti</a>
  <div class="mobile-top">
    <button type="button" class="icon-btn" data-action="menu" aria-controls="sidebar" aria-expanded="false" aria-label="Apri menu" data-icon="menu"></button>
    <a class="brand" href="#esplora"><img src="?asset=a67810b61d942667-wordmark.svg" width="209" height="44" alt="Viralfeedy"></a>
    <button class="icon-btn" data-action="account" aria-label="Il mio spazio"><span data-icon="user"></span></button>
  </div>
  <div id="shade" data-action="close-menu" hidden></div>
  <aside id="sidebar" aria-label="Menu principale">
    <div class="brand-row">
      <a class="brand" href="#esplora">
        <img src="?asset=a67810b61d942667-wordmark.svg" width="209" height="44" alt="Viralfeedy">
        <span>Per Instagram</span>
      </a>
      <a class="mini-brand" aria-label="Viralfeedy" href="#esplora"><img src="?asset=be7d6eace0c939c4-favicon.svg" width="46" height="46" alt=""></a>
      <button type="button" data-action="close-menu" data-icon="x" class="close-mobile icon-btn" aria-label="Chiudi menu"></button>
    </div>
    <nav class="sections" aria-label="Principale">
      <a href="#esplora" data-page="esplora" title="Esplora" aria-label="Esplora" aria-current="page"><span data-icon="grid9"></span><span class="navtext">Esplora</span></a>
      <a href="#account" data-page="account" title="Account" aria-label="Account"><span data-icon="user"></span><span class="navtext">Account</span></a>
      <a href="#salvati" data-page="salvati" title="Account salvati" aria-label="Account salvati"><span data-icon="bookmark"></span><span class="navtext">Account salvati</span><span class="counter" id="account-count"></span></a>
      <a href="#feed" data-page="feed" title="Il mio feed" aria-label="Il mio feed"><span data-icon="reel"></span><span class="navtext">Il mio feed</span></a>
      <a href="#collezione" data-page="collezione" title="Collezione" aria-label="Collezione"><span data-icon="bookmark"></span><span class="navtext">Collezione</span><span class="counter" id="saved-count"></span></a>
      <a href="#impostazioni" data-page="impostazioni" title="Impostazioni" aria-label="Impostazioni"><span data-icon="settings"></span><span class="navtext">Impostazioni</span></a>
    </nav>
    <div class="side-foot">
      <button type="button" data-action="theme" title="Tema scuro" aria-label="Tema scuro"><span data-icon="moon"></span><span class="navtext">Tema scuro</span><span class="toggle" aria-hidden="true"></span></button>
      <a href="?security" title="Sicurezza ed esci" aria-label="Sicurezza ed esci"><span data-icon="settings"></span><span class="navtext">Sicurezza · Esci</span></a>
      <button type="button" data-action="help" title="Supporto" aria-label="Supporto"><span data-icon="help"></span><span class="navtext">Supporto</span></button>
      <button type="button" data-action="sidebar" title="Riduci menu" aria-label="Riduci menu"><span data-icon="panel"></span><span class="navtext">Riduci menu</span></button>
      <div class="account-row">
        <button type="button" data-action="account" title="Il mio spazio" aria-label="Il mio spazio">
          <span class="self" data-icon="user"></span>
          <span class="navtext"><b id="my-name">Il mio spazio</b><small><span id="workspace-mode">Su questo dispositivo</span></small></span><span class="navtext" data-icon="chevrons"></span>
        </button>
      </div>
    </div>
  </aside>
  <main id="main" tabindex="-1">
    <div class="page">
      <header class="page-head">
        <div class="heading"><h1 id="title">Esplora</h1><span id="subtitle"></span></div>
        <div class="head-actions">
          <div class="search" id="search" role="search">
            <span data-icon="search"></span>
            <input id="query" type="search" maxlength="100" placeholder="Cerca @account, nome o nicchia" autocomplete="off" aria-label="Cerca @account, nome o nicchia">
            <kbd>/</kbd>
            <button type="button" class="icon-btn" aria-label="Cancella ricerca" data-action="clear" data-icon="x" hidden></button>
          </div>
          <div class="view-toggle" role="group" aria-label="Visualizzazione">
            <button class="icon-btn" type="button" data-action="grid" data-icon="grid" title="Griglia" aria-label="Griglia" aria-pressed="true"></button>
            <button class="icon-btn" type="button" data-action="list" data-icon="list" title="Elenco" aria-label="Elenco" aria-pressed="false"></button>
          </div>
        </div>
      </header>
      <section id="toolbar" aria-label="Filtri"></section>
      <div id="active" hidden></div>
      <p class="sr-only" role="status" id="status"></p>
      <section id="results" aria-label="Contenuti"><p class="loading">Caricamento dei profili…</p></section>
      <div id="end"></div>
      <footer id="credits"><button data-action="sources">Fonti e date</button> · Dati di <a href="https://fastsocial.co/most-followed-instagram-accounts" target="_blank" rel="noopener noreferrer">FastSocial</a> · <a href="https://creativecommons.org/licenses/by/4.0/" target="_blank" rel="noopener noreferrer">CC BY 4.0</a></footer>
      <noscript>Per esplorare il feed e salvare i contenuti, attiva JavaScript.</noscript>
    </div>
  </main>
  <dialog id="dialog" aria-labelledby="dialog-title"></dialog>
  <div id="popup" class="popup" hidden></div>
  <div id="toast" role="status" hidden></div>
</body>
</html>
