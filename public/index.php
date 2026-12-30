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
    12=>'Pokémon TCG',13=>'Gambling'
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
         'Collezioni per Pokémon'],
    13=>['Meme e comicità gambling',
         'Casinò e intrattenimento',
         'Slot machine e jackpot',
         'Blackjack',
         'Baccarat',
         'Roulette',
         'Craps e giochi da tavolo',
         'Poker - cash game',
         'Poker - tornei',
         'Poker - vlog e streaming',
         'Poker - strategia e studio',
         'Poker - media e cultura',
         'Poker - mindset e psicologia',
         'Scommesse sportive - generali',
         'Scommesse sportive - NFL e football',
         'Scommesse sportive - NBA e basket',
         'Scommesse sportive - MLB e baseball',
         'Scommesse sportive - NHL e hockey',
         'Scommesse sportive - MMA e boxe',
         'Scommesse sportive - calcio',
         'Fantasy sports e DFS',
         'Ippica',
         'Lotterie e gratta e vinci',
         'Casinò online e streaming',
         'Las Vegas e cultura casinò',
         'Notizie e industria gaming',
         'Matematica e probabilità',
         'Gioco responsabile e recupero',
         'Mercati predittivi',
         'Bingo e altri giochi',
         'Esports betting',
         'Video poker']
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
// Existing accounts are round 1; new imports record provenance in the existing
// event table so the private deployment does not require DDL privileges.
function vfNextRound(PDO $db):int{
    return max(2,1+(int)$db->query("SELECT COALESCE(MAX(CAST(detail AS UNSIGNED)),1) FROM vf_event WHERE action IN ('Import round','Research round')")->fetchColumn());
}
function vfRegisterImport(PDO $db,array $accounts,int $round,bool $manual):void{
    $record=$db->prepare('INSERT INTO vf_event(action,account,detail) VALUES(?,?,?)');
    foreach($accounts as $a)$record->execute([$manual?'Import round':'Research round',$a['id'],(string)$round]);
}
function vfCommitProfiles(PDO $db,array $batch):void {
    if(!$batch || time()>$batch['until'] || !hash_equals($batch['id'],(string)($_POST['batch']??'')) || !$batch['rows'])
        throw new DomainException('Anteprima vuota o scaduta. Ricarica il file.');
    $db->beginTransaction();
    try{
        $db->query('SELECT id FROM vf_control WHERE id=1 FOR UPDATE');
        vfEnsureNiches($db);
        $counts=[];$total=0;$accounts=[];
        $round=(int)($_POST['round']??vfNextRound($db));
        if($round<2||$round>vfNextRound($db))throw new DomainException('Round non valido.');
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
            $marks=implode(',',array_fill(0,count($rows),'?'));
            $accounts=array_merge($accounts,vfQuery($db,"SELECT id,handle,niche FROM vf_account WHERE handle IN ($marks)",array_column($rows,0))->fetchAll());
        }
        if($total!==count($batch['rows']))throw new RuntimeException();
        vfRegisterImport($db,$accounts,$round,true);
        vfQuery($db,'INSERT INTO vf_event(action,detail) VALUES(?,?)',['Importazione CSV',"$total profili · ".$batch['id']]);
        $db->commit();
        $_SESSION['vf_import_done']=['id'=>$batch['id'],'total'=>$total,'counts'=>$counts];
        unset($_SESSION['vf_import']);
        try{vfQueueProfiles($db,$accounts);}catch(Throwable $e){error_log('Viralfeedy profile queue: '.get_class($e).' '.(int)$e->getCode());}
    }catch(Throwable $e){
        if($db->inTransaction())$db->rollBack();
        throw new DomainException('Importazione annullata. Verifica i duplicati e i dati del file.');
    }
}
function vfImportProfilesPage(PDO $db,array $niches,string $csrf):void {
    $hidden='<input type="hidden" name="csrf" value="'.vfHtml($csrf).'">';
    echo '<h3>Importa profili</h3><p>Aggiungi profili pubblici agli attivi. I profili esistenti e la coda di monitoraggio restano invariati. I dettagli dei nuovi profili vengono raccolti tramite Meta in coda, senza importare i post.</p>';
    $job=vfVault(null,'profiles');
    if($job){echo '<p><b>Dettagli profili:</b> '.(int)$job['complete'].' / '.(int)$job['total'].' · '.count($job['errors']).' non disponibili · '.vfHtml($job['note']).'</p>';
        if(!empty($job['todo'])&&(($job['status']??'')!=='active'||($job['beat']??0)<time()-105))echo '<form method="post">'.$hidden.'<button name="do" value="resumeProfiles">Riprendi dettagli profili</button></form>';
    }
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
    echo '</table><p>I dettagli dei profili vengono raccolti subito in coda, nel rispetto dei limiti Meta. La raccolta dei post resta separata.</p>
      <form method="post">'.$hidden.'<input type="hidden" name="batch" value="'.vfHtml($batch['id']).'">
      <label>Round <input type="number" name="round" min="2" max="'.vfNextRound($db).'" value="'.vfNextRound($db).'" required></label>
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
            if(($_GET['tab']??'')==='backfill'){
                if(($_GET['scope']??'')==='gambling')vfGamblingHistoryAction($db,(string)($_POST['do']??''));
                else vfBatchAction($db,(string)($_POST['do']??''));
            }
            elseif(($_GET['tab']??'')==='import'){
                switch($_POST['do']??''){
                    case 'previewProfiles':
                        unset($_SESSION['vf_import'],$_SESSION['vf_import_done']);
                        $_SESSION['vf_import']=vfLoadProfiles($db);
                        break;
                    case 'commitProfiles': vfCommitProfiles($db,$_SESSION['vf_import']??[]);break;
                    case 'cancelProfiles': unset($_SESSION['vf_import']);break;
                    case 'resumeProfiles': vfBatchLock($db,function(){ $s=vfVault(null,'profiles'); if(empty($s['todo']))throw new DomainException('Nessun profilo in coda.'); vfQueueActivate($s,'profiles'); },'profiles');break;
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
    if($tab==='backfill'){vfBatchPage($db,$token,($_GET['scope']??'')==='gambling');return;}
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
    $file=$root.match($slot){true=>'/auth.v1','attempts'=>'/attempts.v1','apitest'=>'/apitest.v1','backfill'=>'/backfill.v1','saved-history'=>'/saved-history.v1','gambling-history'=>'/gambling-history.v1','profiles'=>'/profiles.v1','bookmarks'=>'/bookmarks.v1',default=>'/connection.v1'};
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
    $data=isset($_GET['saved_accounts'])||isset($_GET['saved_history'])||isset($_GET['posts'])||isset($_GET['directory'])||isset($_GET['asset']);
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


if(PHP_SAPI==='cli' && in_array($argv[1]??'', ['collect-history','collect-saved','collect-profiles','collect-gambling'],true)){
    ini_set('display_errors','0');
    vfBatchLoop(match($argv[1]){'collect-saved'=>'saved-history','collect-profiles'=>'profiles','collect-gambling'=>'gambling-history',default=>'backfill'});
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
    foreach(['login','admin','directory','posts','asset','saved_accounts','saved_history'] as $route){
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
    try{
        $db=vfDb();$action='Astrologia Italia dettagli 20261228';
        if(!vfQuery($db,'SELECT id FROM vf_event WHERE action=? LIMIT 1',[$action])->fetchColumn()){
            $accounts=vfQuery($db,"SELECT id,handle,niche FROM vf_account WHERE niche=9 AND state='active' AND is_public=1 AND measured IS NULL AND reason LIKE ?",['Astrologia Italia 20261228%'])->fetchAll();
            vfQueueProfiles($db,$accounts);
            vfQuery($db,'INSERT INTO vf_event(action,detail) VALUES(?,?)',[$action,count($accounts).' profili in coda']);
        }
    }catch(Throwable $e){error_log('Viralfeedy: Italian profile metadata pending.');}

}
// Apply filters before paging. Limit the wide caption/thumbnail fetch to one page.
// Reserved private-beta administrator ID (no registered users yet).
const VF_SAVED_ACCOUNT_OWNER=0;
function vfSavedAccounts(PDO $db,?array $change=null):array{
    // The private beta has one administrator. Use its encrypted server vault,
    // independent of whether the optional registration table has been installed.
    if(!$db->query("SELECT GET_LOCK('vf_bookmarks',5)")->fetchColumn())throw new DomainException('Salvataggi occupati.');
    try{
        $state=vfVault(null,'bookmarks');
        if(!isset($state['accounts'])){
            try{
                $old=vfQuery($db,"SELECT a.handle FROM vf_follow f JOIN vf_account a ON a.id=f.account WHERE f.user_id=?",[VF_SAVED_ACCOUNT_OWNER])->fetchAll(PDO::FETCH_COLUMN);
            }catch(PDOException $e){
                if(!in_array((int)($e->errorInfo[1]??0),[1146,1142],true))throw $e;
                $old=[];
            }
            $state=['accounts'=>$old];vfVault($state,'bookmarks');
        }
        if($change!==null){
            $handle=$change['handle'];
            if($change['saved']){
                if(!vfQuery($db,"SELECT id FROM vf_account WHERE handle=? AND is_public=1 AND state='active' AND niche IN (".vfNicheIds().")",[$handle])->fetchColumn())throw new DomainException('Account non disponibile.');
                $state['accounts']=array_values(array_unique([...$state['accounts'],$handle]));
            }else $state['accounts']=array_values(array_filter($state['accounts'],fn($h)=>$h!==$handle));
            vfVault($state,'bookmarks');
        }
        $active=[];
        foreach(array_chunk($state['accounts'],500) as $chunk){
            $marks=implode(',',array_fill(0,count($chunk),'?'));
            $active=array_merge($active,vfQuery($db,"SELECT handle FROM vf_account WHERE handle IN ($marks) AND is_public=1 AND state='active' AND niche IN (".vfNicheIds().")",$chunk)->fetchAll(PDO::FETCH_COLUMN));
        }
        sort($active);return $active;
    }finally{$db->query("SELECT RELEASE_LOCK('vf_bookmarks')");}
}
function vfAccountCsrf():void{
    if(!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'],(string)($_SERVER['HTTP_X_VF_CSRF']??''))){http_response_code(403);exit('{"error":"Sessione scaduta. Ricarica la pagina."}');}
}
if(isset($_GET['saved_accounts'])||isset($_GET['saved_history'])){
    header('Content-Type: application/json');
    try{
        $db=vfDb();$r=null;
        if($_SERVER['REQUEST_METHOD']==='POST'){
            vfAccountCsrf();
            $r=json_decode(file_get_contents('php://input',false,null,0,300001),true,8,JSON_THROW_ON_ERROR);
        }elseif($_SERVER['REQUEST_METHOD']!=='GET'){http_response_code(405);exit('{}');}
        if(isset($_GET['saved_history'])){
            if($r!==null)vfSavedHistoryAction($db,$r);
            $s=vfVault(null,'saved-history');
            echo json_encode(['status'=>$s['status']??'idle','total'=>$s['total']??0,'complete'=>$s['complete']??0,
                'queued'=>count($s['todo']??[]),'added'=>$s['added']??0,'errors'=>count($s['errors']??[]),
                'note'=>$s['note']??'','stale'=>($s['status']??'')==='active'&&($s['beat']??0)<time()-105],JSON_THROW_ON_ERROR);
        }else{
            if($r!==null && (!is_array($r)||!is_string($r['handle']??null)||!preg_match('/^[a-z0-9_.]{1,30}$/D',$r['handle'])||!is_bool($r['saved']??null))){http_response_code(400);exit('{}');}
            echo json_encode(['accounts'=>vfSavedAccounts($db,$r),'csrf'=>$_SESSION['csrf']],JSON_THROW_ON_ERROR);
        }
    }catch(DomainException $e){http_response_code(409);echo json_encode(['error'=>$e->getMessage()]);}
    catch(Throwable $e){error_log('Viralfeedy bookmarks/history: '.get_class($e).' '.(int)$e->getCode());http_response_code(503);echo '{"error":"Servizio non disponibile."}';}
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
            $handles=vfSavedAccounts($db);
            if($scope==='selected')$handles=array_values(array_intersect($handles,is_array($r['accounts']??null)?array_filter($r['accounts'],'is_string'):[]));
            if(!$handles)return ['rows'=>[],'count'=>0,'page'=>0];
            $where.=' AND a.handle IN ('.implode(',',array_fill(0,count($handles),'?')).')';
            array_push($args,...$handles);
        }
        $where.=match($f['type']??'reel'){
            'carousel'=>" AND p.format='carousel'",
            'all'=>'',
            'image'=>" AND p.format='image'",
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
            $rows=vfDb()->query("SELECT a.handle,a.name,a.avatar,a.niche,a.pilot AS sample,a.subtopic AS sub,
                COALESCE(country,'') AS country,COALESCE(lang,'') AS language,COALESCE(kind,'c') AS kind,
                followers,measured AS date,COALESCE(CAST(r.detail AS UNSIGNED),1) AS round,
                IF(r.id IS NOT NULL,r.action='Import round',IF(a.reason REGEXP ' · [0-9a-f]{12}$',1,0)) AS manual,
                (SELECT detail FROM vf_event WHERE account=a.id AND action='Profile biography' ORDER BY id DESC LIMIT 1) AS biography,
                (SELECT detail FROM vf_event WHERE account=a.id AND action='Profile website' ORDER BY id DESC LIMIT 1) AS website,
                (SELECT detail FROM vf_event WHERE account=a.id AND action='Profile follows_count' ORDER BY id DESC LIMIT 1) AS follows_count,
                (SELECT detail FROM vf_event WHERE account=a.id AND action='Profile media_count' ORDER BY id DESC LIMIT 1) AS media_count
                FROM vf_account a LEFT JOIN vf_event r ON r.id=(SELECT MAX(e.id) FROM vf_event e WHERE e.account=a.id AND e.action IN ('Import round','Research round'))
                WHERE a.niche IN (".vfNicheIds().") AND a.state='active' AND a.is_public=1")->fetchAll();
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
        '5b9321a4298cfeb6-fonts-OFL.txt' => ['text/plain; charset=utf-8', true, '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'],
        '7d6c4fbde2a26c79-catalog-InfluenceHub-LICENSE.txt' => ['text/plain; charset=utf-8', true, 'H4sIAAAAAAACA11RwY7bIBS88xWjPbWSta166KE31iYxqgMWJpvmSGwSUzkQGdLV/n2Fk227PSHeezPzZt6GazSutz5aQspweZ3daUz40H/El89fvqJzwzDaOKI1fnCJkNbOZxejCx4uYrSzPbziNBuf7FDgOFuLcEQ/mvlkC6QA419xsXMMHuGQjPPOn2DQh8srCUek0UXEcEwvZrYwfoCJMfTOJDtgCP31bH0yKesd3WQjPqTR4qG7Ix4+LiKDNRNxHrn31sKLS2O4Jsw2ptn1maOA8/10HfIOb+3Jnd1dIcOXACJJAddoi2XPAucwuGN+7WLrcj1MLo4FBpepD9dkC8RcXJIsso9PYUa000T6cHE2YvH6d7tlJq9+yYGme0QxV17GcH7vxEVyvM7exdEumCEghkXxp+1TruTxY5im8JKt9SEfywUfvxGiRwtzCL/s4uV2Xx+S629xLwe4/L3qvRVHM0042HtgdoDzMP/YmbN8TMYnZyZcwrzo/W/zkRBdM3RypXdUMfAOrZLPvGIVHmgH3j0U2HFdy63GjipFhd5DrkDFHt+5qAqwH61iXQepCN+0DWdVAS7KZltxscbTVkNIjYZvuGYVtEQWvFNx1mWyDVNlTYWmT7zhel+QFdcic66kAkVLlebltqEK7Va1smOgooKQgouV4mLNNkzoR3ABIcGemdDoato0WYrQra6lyvuhlO1e8XWtUcumYqrDE0PD6VPDblJij7KhfFOgohu6ZgtK6popksdu22FXs1zKelSAlppLkW2UUmhFS11AS6X/QHe8YwWo4l0OZKXkpiA5TrnKI1xknGA3lhw13l1EquW/7dgfQlSMNlysuwzOFt+GH8lvqDBTrTAEAAA='],
        'a67810b61d942667-wordmark.svg' => ['image/svg+xml', true, 'H4sIAAAAAAACA3VUu27cSgzt8xWEXPPscGY4jwsrxa1cxFUAF+mUXe1qATkO1o7W119/wdE6sZGkkEiR0PA8KF0/Lgd6vp+/Pfbd9PT0/Z/N5nw+4xzwcDpsvHNu87gcOlqO4/nfh+e+c+TIi1KMHe2P89x3V/v9vqPTwzz23fH+0NFwOg48D1/Hue+W42mY9+O4+6/7+IHo+vvwNNGu724diZsK0hwhJBHySfJa0pkLMnl/U6Avtz4jrA1ZvJ+4QFpRUQfUiBrJMAkJomcUmRNUKaDEAVVR9dJ3JEj6yRdUqgj+3dssiIziX25DRXydF4eMSnatR2QEjohLgU7s4bcckMixGgeEFiPqUleY3eYX5+Ou74ZVMj79MK3GZfz2sNt1TY6UqCJtAwyPopJAKUMoQO/ETRll8f4mh4XDlgWefJsdoJzhW1QUclxROSK1KHaK44RCEWKPRu2Svdx7JEqoQ4RGardVJ0cVrtBvZbbyl7esDHqJqOSnAr8EZ8T9K/HD64bkMoZh3zbg7ZvVrBC3NYQ2KXJFIhGIJZNHWRLyxObblj2ykYlkBMmjTgpZklmhkLvgb2q9k/Yc7sRdQLzVf/y7/hIMgvcoE4tCtqYwMgkKBVRbJ22JFRx5FG4dZT9lpNWSiMLafDPpW8jkTOyizZM1E0H6LFKoQkm8LU2FbtO6qs2zaEZZIgI/cwMjL/cNGkeI2lDdMkTZm5/IHBA4oLQo7SwOiEoCp3zBH778VOXH40jTadz33dXY0XPf+Yikf2oPrS0uob7XtAmXq80yFYouIqgTW/q6A5vD+22RUi9fvs4RzgRoynlly+z715klmLrNDftHqFES5Hbotf2RPn74H1RN3G66BAAA'],
        'be7d6eace0c939c4-favicon.svg' => ['image/svg+xml', true, 'H4sIAAAAAAACA12OzQ6CMBCE7z7FZj1Du6VYNJSDZ30Bb0R+SlKFQNMSnt406MVkDjOT+ZIpF9/D+rLvRaNxbrowFkJIQ5aOc88E55wtvkfwQxuu46qRAwcZhVU5t08HYWic0Sg5gmmH3rjdz6tGIoRusFbjkXKqBSGryql25teqos3qDqHReM+BMqNslkogcaPzHhMFVJhEPf7RrvtyoojLk4+z0xajtApkokBuEYr/q8MHLlrVtugAAAA='],
        'e2bf78731a8e2b1f-app.js' => ['text/javascript; charset=utf-8', true, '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'],
        'e6f686567f1e3d10-site.css' => ['text/css; charset=utf-8', true, 'H4sIAAAAAAACA6V9aY/rRpLg9/oVnFd46JJbpMnkpQPu6cEAA/S3BXYXmIXxPqTIZIn9KJJLUqoqC7W/fRF5MS9KKrcN2FIpz8jIuCPy71XXTn6FC3Lln05187H7RzuRYT8Oxe48NC9/+Xc8jmT6jRSb7ICyYhMivE0z4kOX0a+hcfDWVRX6y8qruuGEp5e/8O97OuwbqV+P0y4KQ28bhuxv4/TRkF0LzRv2l7Ie+wZ/7MY33H8+7Yaum65Pnld0TTf4Y3EkJ7JrYKC97491SQ542BUNPvUvCCX9+zrKg/TytkZZ2L+v9r4/4LrZPUdphFG09/0CD6X8+uR5vn+q22n3nG8JwtXe93FREPhDFOZxUsIk5wFAs3uuKvj98Lp7rnB1qIq970/kHZom0RaFfLTzRMrdc5ZkZb7d+35Tt2T3TEKSkA0M1lXT7rmKqrhK977/inu++IiuPUB07TEsnQ7X45I3iFH/vo6DDBrkcm9lfR53Uda/Q3Pr8NbjxziRk3+u1z7u+4b47A/rb/+TvHbE+9//+LYecTv6IxnqisG/Ing6D8QfyTTV7eu4+1ZcougbP66PdjqSsR53bdcSusQ3cvhZTz77+dR107FuX3e4nWrc1Hgk5f6JH+PvJZ6wP8EJ/lbi4ecP61zhrxzEYRGFUaqCP9pGFcolSOMo3iaJBClCaBvzE2WnUqVVXuG9PBJMDnkRzyd8wcMLO/3VjBcFQujw9Pn0y/XQvftj/Qds5tANJRn8Q/f++XScTs11LIauaQ548F/P00SG3TjhQ0M+nw5d+bE+RusjWh/jdb8um3VZXk94eK3bXch+vx5w8fN16M5tyddweF3tKRz4d1j/ag/b9I/8zgTp/lS38msYjpfj59PhPE1du67b/jytoRceCF6PpCHFdGUj1u2RDPVEj098kR0x78p6yBGu4lAn3PvH+vVI75vPBpwG3I49HkirjHOdunNx9HEx1V27O+G27s8Nhi+ijbprijsMqLtw3+OyBCiHe3H165buvWrI+x439Wvr1xM5jTs4NjLs/3kep7r68IuuneAg+Z/hLm37931xHsZu2PUdJUka6cnCcE/XX9N1zktie/OCKBvXykeKA0dcdm/sO+0LtM0LonQUW9vBti9AxaaXoB/IpSZvq6tsuxsL3JCXYJuvPp/wFYDsl6ToBgofBgztrOS4VVecR/9Sj/WhIWtsfB/PpxMePvS/XrvzRO9H3L97Y9fUpfccb4t4s93zX/yuqkYyQYPPJ3r8bASOBPyLQAX2VY4Ki/18Gi+v6/r0ehXndWi64ucejos3COqia6/8BHxyIe008p8YEYDff1yhhz8eh7r9CZfj92NdlqT9IceFHv9Wn/pumDBgWzAOftc2H+vgn+dTT+HN1re69h0/U3wYu+Y8kf1bXU7HXdS/78Wl6d/33YUMVdO97dhU+6Kpe7/H03FXtyOZXtLw+2r/dqwn4o89UJ22exuAD7EZGTDkXFX9Tsr91PW7Tf++b0g17SLUv0uMjsL+3YvgN+vKc6q22v/h121J3uFKc7j5h6m98jUnYf/Od0I/ckrE6T5guwFDOcLuCHu1aQ1Qy9XnU9APNWDPOhhJ0bUl/Vji9pUMTAYY6z/ILthGAznpVygLjVXALudL7EV5/67SqgQgotMyNM9vL5ARZHYhnkOCkqiYm9u7et5mBB8A5+RGrsvQ5kQnkpeD/Q7Lc5BgddB78JQN5zOcCZsJDn6iCK6ggLq6p6qqoioSQDjkKI/Tz6eAMrKrukz6Fy5esRPb5OlATtC4O9QN8aeuXwdF043EZ39ZB6e6rf3DgNtSu2mfTwG+4AkPV/180/D7vjv8kxSTX9XTrgA4qAj9HMcxTqLPp2cujgFbN+4IvV270MPnqfNCL5RoH4ccGByabITVfFGhx37mt6yxED7E8imnoDehrAfCmFDRNedTa988kAclflXbCleFib1Pn08BhY8/dG+Ce4P85W37d2/mU19jUGJQg2xKSA0EOOZFUq4w/L4/4Xe+5WirUBb/0E1Td9plFIHoqB4QZKUnRzcAn2wy9rh1UEo+WLgf2P2Mv2s3Pk1CBcGYMBrkyUBO62Czubytgw18We0bArIQJZwATD8I45ScOKgpUdXpALs1sJZRwuR1qEvJyTnk2ZRp2L+vt5fjOgqT/n3lhV7M7o8Yw8PrAPDHr7pu8rjUce+oYCoqPisokFmENpovLQWuecDjhIfptmSBpGCBRm3RgtSnCVBzCWdKeG2IotSkx1EokJlsyKEKtcE9xonZ0kGtEHiBYgN2jL7ZEHRQ3Ir+E5bqyWpj/Y6HGvvFeQAh8YfWl6lZUaERW0by1V3lKLwxosdpbNf9POHh57Wqm2bHf/xPGPfzKSi6Mxwwv70+Zc6Ulii0Mt9Y3A2Fe3urERIgLrPyQBCl5xymiYUsQEGokEfRTSCawC+gIgmDvYC0WCMIEnSJxi2n52ZdEKQPIhCeL7RAxbZE+j1G6j3mrF3lTLAVeh8SKs2YqBcB6ikbA5A6VqChXLRV5K8tXfHUvb425C4RtM9NFXT4ZYwTBaNt+Qiluuj1nKYpyQ7ui8ovJlve7kCqbiBXccG/fTPRYm/TUTi/WAiC8UwxlEVGNroAe1UWpKgYsB6G+P1AxpGUv03DmfzwBAjdotPNPmJfs3JCPzV4Iv9NTRArbZ8RRhXKQTAo6H1S+CHFVsotBbbSPyi0k36ftRB+lQrl8oT6yAKFKQ5GCk3egBgdUuxRmwctvgA+XpURDUkzNmcw8E6IAVWlk4FEvyoIroqpO9CrIP9Imqbux3p0aw/qGsYTbhpTd1KIEhXgxMq40UKBeWLBgd874O67Bo+TXxzrprQo3+fTCdet9mdT6NK0vKDHr0QKsVT8Ye17XK48qo4o4kkWhTPHZoIeH8I/Elw+zohNimTxWoCsfyDTGyGtAIyglFQgOkZX9TA3oS2/wIGuUZBQa1uQMfFFw5wod5DAZAOi9REpKlIUxPS8DLzTuVkSLghHn08BQIcbTsZ1ALYDn91VUM3wUBzvgc4Y4ypIOGWgMIA26vWmCiQAH9NrLIwfIBT17x5gwHMURRuUh6lDQpITXhVhCjqGXhQL3gJY4tBgllU2hl/cBhqCEIiSy9s63lIbKDf2wF2U0+scaKNQ342ySI/aPjTaQS0Y0WyZUhalWL3cR821ry3gwqz4LXBR29g3G/a+Gyvc7foGF+TYNSUZBHvPySbfJlZLYbdjf/UL3Bak8Q1RmN9uFVaqyQFtJOeiH/kNY7qBr+IVtzy91WDyFUojX2BaFJttruMQ/Atmqee8KAtM4vDz6eehpHdpl4ahF4A49msUpB43Xs+WaUXgipzilQulbiG6wYPprtRbIo5QyETIacThur/SUfAwffwZpHE2o2McO++Cc0AHT7/aWHTL8GFc5oReZuoGiSrnlFzyd1lF1Ma3Ltt+nIbuJxFHZ/R0yikUHUHIdUn1z8zSqlNEOB6Y6wFFXOcdltXEhUWco0UppWM+VZv4MnSRm/VivgXdIpPRsXX5FRad2mN540Vq8akCS9aUtOX1hmaxoUsMnSgFfbnkoS6Nmor+fiJljV/mO5ZnUf++AjNOUHSnHhfTdfa1bSgJmH/ypNlHofrxQhsps60dP1EjxfyDUOGUv8y6hqlGMKKmzOiyclFZS2+lGg8c0/ATXvA4yA3rY1IU7nFLGtMJ8N8vfrT6fFoEuQdWmhdFqoqAX9KTYI5Q5RiAkTL/IFVzmC8x4ofjOhOk/zQfheMEOOAteM9tmR2fyRy/8T/+sI/j5inctNzch/kMRgmwPFuC1wwuSpg4uDL6UcgwArNn0+n1q6Y+ncLo0Be3OXMyE90uWVXGSjhanUh7FuYchUCg1Fo6P03FCs1xirIghwL4f15Q/75yTysdCrotedE4FKUM1Y64JFe3LViagNFG0zlDHFbRFjPpqxy63q/qBnysh+Y8vMRiieoyrg7HoXYL2M5PdfuCtuBn34aXt9XeqQT7IIKt9tSdVjf19CHVvQUdfT03ZSo7wI+0Z7/rSTsvwTlZqE3EXXgwAviJ51GuhupJ57AM1GCKomw9vI2Vem+BJhw5cpNKPHjPVV2Rqqkgp8EvQhnjytKGeSd4D6YaKhoftfToOh0T2j3PVnLED1zpELci1f7MxXzdsAq/g+ipb8NBT9KtoCfKem1jFeXtoOrv4D97lRLryxYT8oMZ7fVT+zKTXGP6qyqVCsEx52M7BE8uZirkBm35kXLhSeX/DBhy4/1AKjKM/kDKc0FK/9TxfcLX1fWX9S87bkGCT7gCA6tyL3R/7R639Qm7fmDuHP9AjvhSdwM9dcXPyxXaun213QJM/hrPh6meGnLPF7ZxG9EjBLuWo+zIqZ8+TP1IwU/dxoDYEgTPHElT6euk+prOJvipKBSbfrZUFE4+UemwQofEYTm0zOjq0tzGMhmMcrvhbVOSu+/zWzf8ZMTm1JVE66dZ1LiT8rkYSFlP4/Uhhc4QXFWjWEwNP2I46c2Qf9A0GjMC49yWZADGMSsYQuoHfx+1YAicVY2f0l6eWh7uJDVpgrp4vnku+Qc8kOOqadqMEirGCcED2Ji4/Xg7koEq8qy7B7pW+6qZvrI4dHm1Df3FJghyaQx+oDP/XLxrs3vB3dGhR3ItSYUBPvUNcWm5i6fFrADyq4hroXT3md5eYLfr+aPX4ANprn/Oezt7RhzOdmsOaJzrC+GMiB1ntrnpJMoZJ79jwrgT5aBGidimAtz3BA9gIKLGs6omTbn3T90fvusXeyM8Fkaz+piHa3aR9qm6bSlFBqrKcFCZlNFfpTO/vGU9QpBdee2Akk8fuyAR5j9ubW46xjWEQITozb1NSaht36GQpVuXQpaHUh7QpY4oFXKTYE0qtdvaQo8UYG5KHXeGsyQHlc9Lc6tJs+z7LjuJi/j/tJtvSnvL9EMuzcJ7UwBzbDsG0c0UtsQupCzFDlj0KXBTvMDOPd+jUFs+hJgvzZBIs5iv5ylgisZ4pQK4eoWEhgZfVrPBBcK7ePTuhkbv0uDcmBqm71GZJ89Tgn8z2j2duyuOKeueQ6gqhKxy6vAcF0mSVDRqpeqa8spmA7lkN04DmYqjtJGJSIEDqapEeu4Yx+FLielSmGckow5BDgoRRGeIKgmflkWXGEIU/YGpkGX31ipa0NBNeCIv0SYsyeuKNyWld6OLMqaDp3DpJ2Ch56NtI2TuZ/4zx9110NfFz3Vw6gbii+NfoLrszyuXZJbJ88qqTVU4AuSsma/ucCVuF9S8HmDTWCfB9vK23oCKLu0IG+Mym9EM6Ta05l02JD9HMcr1+Ac1PMNB6e24jSy3Z6Rxmo5pV8KioAJf/I1/9ej5CDOD5mHIi022BZNycezqgoxX7r3RVYahLv2JnHrQt30G43EXVYMXVYN0SDH3lO6XhnnvigpqlKYjhEGR3vSgZD6+J+JkzUgCR+Tsfg7s2JQRDzZlQTzzUOzGzDET/M4i2Uxz2ayD4kgAunh8UXi6CCVeyahfNF/6LC63ODJjiekEPOzcjkGjn/mlolsxmP2Sn80I5J6NaXHCnIomM9suqHuZcS+SbbjgvRfQHC+vf+X7EUSSQjUJTYgDflz1QCj6a9fDkWqmseiAIrQ1oqYYovtEmmA4GQZDzDoCTydKKBl2UPUHwh9v2yfpBVAjlhlgQ3qryAMXYHbpOoLuVSVcI0uh0zGaUHc4nZfLDCaeGJMITVYYNnPFYZJbcTaqPB2kM0ZjcsiKyHDP3NHn9XXu6GdSXr9IOd2jcLOKEnnE9zQ7EZWt8E1EGUqiSszEiQ512DMZ2Gnu9amEyxlxknI+DHlCH9SuuMBBNV7pisqi0QMWOTR6egcH3eNOZmCAIK36uX7BmZPuZsS4akufCUZqYQOLnJV79WQ8OuciahRKrK9im5oI7Y7viFh8B5NrJBmh3g9BuYXMw1nYehaCZqrgkKiEmHRlOIA04moFzs1gQHp4DTOa6IKXJsRZsUlMuld63JJohu6NIwRdhph0owfbCiOKKcts3FPdDu2wVIoIpVJhEygrTTYyTUOYUylMhQSmC8fSoynES6Hhm0AQstkc/ycN0kJQkVfJ82zyH2ViJkVCYNw+sn5w8/ut2m6Jk8XcPm38xjwodC4PxH+H3YruBJiD+lOcLml12437BLREmVQDx8hSqdjZr/i5LMvLmX1a4SJ4U6QfpG43T/WO4wxEtiQJ9JXDBXIL3HJFM3mVNiLqcFNoKteGl6wDGxBChGXC5bOXa6dws/PsPq2zUDN4IgNAbsC7QGjnLOWb3hJMhu5N68wwXA0amW/3HR9voHEh2//ibczTBIisb2GZoKiKtMVFHQd1U8muTmUFWlrEWCW/G4XsPER4PU07rs4thBio0NK36jqceAbwHFWt74rjpem81iJa5uU8QpY9lcPNN5J7uVjYHQSHCQuW2sghdDrWPDu5OeSNu8a5uikNk7bUG85ygMJDEuV6CAK5lfsyKSHkwuzVu61KtILGKxDK7hoBJZrLK5os9IktWqtwHacqfKrbE35/CdfBNqqGlSe/R0G4rYaVhlM8Tdgmjk6St7HIMg3Rd1kfjREV3sY6cvYgYjpoFAfSEf6q0i8vCu9chxm5t/y6pjbLcJEVtHjwYi8uZJrJdMqO7s6xDKQneHpB6/k8qmGlmLe4X/6CmzP57R//SwTOVQ1+vRrJxAvkjhlW8PjCNFWpflBrDRv327cfqxVLs4WGv7f4RH4bu2H6sWafS/wx/litTMsMzfHBB1CFu3FyJHcxKf0V9yvNOA1i1014AMkCNtkIuEBIB1CNNQJhdiWhBCZSLQ3RaZR5wFSkwd+LI1ZoAfYQUg+NSp5YFtifTD590OYMsirNUPNCPaYTsD5WArRjLctFOR9nZvsTh5nL0sYqNJzq95e69cbh9bBWfSleGn5fKxsxQk1hpdRO/hzlKIrzcEuTebuKZqKWZMJ140O0i3dEXw+2ogCX0qSRm7S/kRaSulLrIqpx8MWpdiwrmJfqsm13lSnvQvNVCDv9fC8uwHboq66JcCEJMDGTAHOIpQ6mriV+qJmcirJKy0pmU1dZnuSiZaTHbRVlWciWmyzOIYaLtURay7IiSSVbJmGy2RSiZayPmRFUHUTLPIq3c8tEHzMkpEpFy6hID1klWqb6mJiURSzHxMk2LEXLTG+5LQnJRcttgsoUiZa5saMqLKSFNT6kBYLEobdjt4b/cM86/wwxtOtg6vq6kD/wb7YIp6KgnRi0lEJkhXspqzAcaToaRKFoa0X6LqBSZKJSkofLYdA+T3GbrwkjGJ4GJgoN/gNftNM/TCkOeBwv4rap+Xw0TNGxEpukc6sR0l2dPs9wxRdXWME6gMxRI5vetbJ7gfci4FvBp0WCCXYqDyFBLwVjWC0vE4QrsVQuZLuSXSnE18E44Wlc08WzxFLK0xgr20W/+pHh46DdribZNDB4loPVzGduhwb6K2JlWPh5hFzBMA7Eiym1Ve/R1bLlG4Un5vZw09TWaCl8X0NtOgIHEv0fHUgBmPIRYpKZl+MnJGnfz8GiA6qxjDRTxSFCJlw+tTORH8gWcgXeRHJbDDB8EvPolgOIZNddVQ8i6IvJfVBuhX1f2fFJel8QEblPpFbsI0xhUhaTbL67aOFj6ZW3plQWe9X3LnvJxubyLmSY6gI3/CKoxITtl1MTOsrhalBdR3zNI2GIG+bxkNdVSA4bI2hDJs8tZteqkqRiuqD6rYrTKn5StVZYO2+5kSEp3rH6XF+9CLq7QVF5KgE9AzyAXi5DeXJh9WG+SrM15Kctc6XZvGJHv9IkKz2HLXNOASY4Ec3DFgFeUr/tJnJ1OTPkr7bDxp0aDmBmK0hc8f+CkfAAMSVdwJUyDtFO9ThdFx3cisMGGnpMJbqn5AQo1a0A2rcgz+E7LeJCwS1N6Q5hXbXteszEzlfCuRX7wsnxvEabcylB4ZRt8Y4gNqjNUqbCDd0b+G/M5tYto6MK46jdzMMKg2FmpVBNQ0wN0Nq4bThunE0VqzLg30ogYKjXNZg3PamhLXbuOPeaKI1v0mYni1coD1KdKnLvEUqdyUqK9Ynq/QFN47up0CeWgcPzaDeOr6ZbQgTVsyZCVVMdKuwXqp0t1NBSzaqJMNqwbk4xW4QIylbsEAQrd/ko7zlCvnIjY/tC6heQyhPIsOB7ElRsLgkqVSJULsyvsdKYyYVqU6Q0VRrq6Mj8xO5eyOx1Ey+lT+UWWYiXlm9RhsRuWRFScofLQ54OR3PTsq64PdIbbg/XSJr5PHvY77G4cjkZa3dz+cYV25jmUL2r6X2wvWDU4qdKL2hhP1n6Z+6DwH/pNH4A69cKYqy/yoRoFUQm7cpxKXmZ3XSab9vpMF26V9Gv8XKk6AGPhAqnwiOjx/mqg0rdW/uboSXNccPq7VXLimrAU+AgfISa9kfaUr/trr66yBkjbYaHJHkjbdSBSMlMWG1ZWpj3kTTcOzm86ty2Zc+1aqpwsxXZ9SEMjrMHPDg3Lq3N8+/ddkZizIS34FL5tKCfI6nNVMjqsWMlXXfsE9njsYeqgDQxY5f8mu4te8OiETVCarUYHgeiBcvlKItlCUSCqpxUynppuTtbzha5pQtBiFYZw4WkzmRUpuKWLJjQrOkaQUG2lbqsw3r+TE5XtyZA75K22TDaIlRqFdUkYctY3UFHlTEVCzKmY8pQA20ZVkRo6NJAtMqbUYgwSpaKdAvVNw3VmTQDqHT2aJRDUxHcFglFHt1KRcebMdWQq+HOBd1Qv9Ytbq53onC7dsI15J5MHz0R6cIAwf0t58tCBL4Soz+7E/N7lXMK3TEzu2EQrT+mbUe6YwyPCs1LA6zZoDA6mL0g/3ga6oKbAu2/K2Yv5UfDCqb8cvgAOD1gA3NPJygmr+FDUyWy4v/WaxbYqofpzUkR0C6BZhFtRvHuAibSdvLb84kMdbGb8OHc4AG+j4vz61YxcWpxlVYbR2HLHEpDpUEKMwfbmJaG0sxtqcsagjbk5C79dWNNqrntaq1kS1eSB4guJQqQvZY8WyosJZJl946kQsVoQu1cas2BpeVqUTpKxfos2NDVbeCIlLgSjTVEeh2YKNg+DhfnzGn/vs7ZEYGVdWUPd6nHs5Mc3ONiafhrmugVCVARJ7HND3WKQRORNLLh+XBXHWvjJcKXSiA+ysx4NPQfXXfy63ZxGnd9cBG579sFCefAAfeAC5Vmv8Jgk2z0ivOhLvwD+aMmw0uA0DrINusgXkfLEHvE0iaAphwg7BdK9cP+SDvxnKP1cxiGWy/8Tj9EHkq+r5XsAy8J9e9pDC3TcBuFKPQy+i0O87AkMQ1cWklp7jhLDavr0lZuChVxvvq0ocDJsIgts0lXxkhXxEjXUlFe8LyYBbnTBd+6kTWxtCZn7nEWPl4i0eHydE6kexW/mhocS8OvDdUFm+13JlOl33WpRBPU6GQavwceDViVLQJMVSF5SUKaeBcFOZxenCh5Xi6CahVWiwIa/cES0spKp/vItfECsxSVxYLQaSC3D594KBZ8tFBvQ3lVFqAN51WIIt9SeU1kBWQgF08FRHWlQtkAT5cBzrfp9QxdqKh5wA1klUjVW+QlH7r3vfLZ74aavhTCnUPyN7p4uvVdfB91xQr0wp8u8dWlwMYP1sDchZ6/cM62L8Vhu0gVSQBVabW9P5LqMlEeWmClX+51Ju+9UnfGrhN8fxfL1Yc2N/tTLd7GeobpswGcC0i0WBO7EP4sP7Kbb93CRBZJZSqCofRGLrWLteSWBCUAIknuwAH24YABKuI0ru72vJUIilAWkf1SfeGvD+x+tqEsIsi61hU4XShSIqxv3RV5mGBRqpV6/lqINvXh2MNQdLDlYyD/4R36rSrgg6iOzRHCueapPpGrg/1p9hyW+GKYeFkEphL0+a3AQ3ceSfPtx0qYhdR0AGc+TIqoeelfHT1URX07MtoyTHyKgLm7VibecC4r0x+7qfvXLT0iFpW6cJi1URzKikpUivwOcaneX4GnrDx3pKqW9D9nyn/R1fUIiaP+QcDQlVK4ZwEnKXLNoJdy/JIn6hZEbu0kNney7Kz4s1OgB6bgAfJfnoLazz+f/i6NQaoTU+aLLdky7DwP5im5aXtQ74PMD0B3+y3YB2g2CDOt3R3CSK+Jmdl5rh8+Fl1PNHeNXmf9T4bAPcov1Gns+CLt7ae5Fy9koBam+ybJBSDDtx9X9bkzK7jFZad5+vUX778IKb2SgML64dWjB/UJe9KWoP51lTcdifcfbJ7RY862bvjwGvzRnafA++VXlcZktxE8MxBcRjF7VskWFm+sjGwcuB4IJx51UCoZLPbUVMrYTnIxAoNy5i2/OaC4JsLaZoyI7uzlxr1B2r15eIylO8T9PTfHkRrSbIm3Wdu9IZaEb6SIvHF4M3v1cbRKH6CbUfjVUZM/RfCzf52LpNEXB3XwDb1YNfWN8SvufG/uVgc97E97VkDkxC3CZTngQEaHfn4+0QciKRsra9x0r79D+c8fK7sAKPtZKWyaJGAUFeWQLm+eT99HWq00EVh94cERtKiWkn64vhgSL0FwZN6G5eVoJKdABsiWpoGEWXiINvHBeOELvpllITmDFpvd7URFWE2RCA9RFB1w5q4Xm1ILrArM61yWktWX8IIoHz2CR+J3ZxCXfpKPasAnMnqswbUaupMMVVwopkBNvVMnm0XuZiGgJFsOZLxI1Z0+r8EKlsnfeY1bftRL1RIiUS2BfpBFdW+XnFwsIbn0GgOvdK+u6EZ9eFozDoKs+RuyDqcg42qs4d/0wnyykeHjtEPC6ZuJbAxeRINmr4Fz7zeaz3bo3n+s5pdRRVu9ug9TNRVFQoaURCK0yq6o9+Ajrka2xs0UMM3YmipbcxQjmjVcJd1o7sHzMVXg5Sb0kiw02TMVQPizaurcXIp0vlXA29n1bgyisYwnN47O/Rqp8dQEOhQbvPDURBYWm20G6VHycduBUIhIo572ri7b+2FqjbA20wJHKTdEwCwVxTGyUaiSwO7N3/q/sgnUQMtkLsUx+HT/rkuDlCdMrTB+rbO7pq3WhJeqdN91B8brBQL4WO46a/ulrO2Z1ymLqXu1TL1NpMxkCftR0nRrGpSR9ebm3WAD5lT70psay5dZ35/IGBAWntRByfZzLHym93YlZZqXcG7t0ta+WtJN5guiTVTOZ+0pb6zaJYEDhnLLVU35O460sFV4eVtHtNShF1phQ2IsTna0R6XYC51OILA+vSzeG9KEJISW2vddf+7N6vSCgSapGoDDuQMgC6cAe7sGJRW6qIHt0YdYIJkXjPAeSDEbtEGHr7xaQ2OmVCIh9rT0hAIr1jQnzapvrDFel9zhuGnkTAWRnE3PkVUXIwr7aX/TXdNLUsfz1OFx0kupwTvt2LDFL9TS3ppgi9VtJzycZm/gATf5gy4Bsf5r0l5eRlwRGg/qU+sjrwi+Ws2uA/eTAvRVaYFYabp/qKpaZAYSbThv9p7DKCwiEme3jyp2ppy6S6eCwC8hTZMO+UfHEzeizLjWQCUHLNejPZ8OKn/Q48Ek/Dc8lZ2eEC+O5cR9hUhrvIDr8Xw6r6wv6/nLJHPMzQr89yraqUNObslH/l4uvDI6F8V0eTfpso3VaSlr+m9miTJYAOQmLfBvCeDYKb6qmNEPxNec8LdZpMmJ6XtgXM5XqhSFDIiwtP7Pvsj9UBVeNM/jGU/zRXOZeH6BmG/Rqm7njn7QiMRGrfZugkPcuWzhpK3aBPaJLMp1kLZw5/Fx9rSl+djrncLX3Jq39CTlvWRaFBqZQg5rCAz+N8UK11U08HLG4CNpeo/huV7eZqYJy4mO6mb4fHQ8UU/fVZNyjkAQrXvT+u0UFm5lYzAUl6vPuNIo6zXdkJxYLS4GABN5kShYLUmpUeyM3m3P/RBSKguVC/OBcl08UZaJc1adTdAoX1ve0WocpeozhzLzQit7ZFC25Z84C5HkzdRJQ14xh/VSTV6pavKSbEw3Y3kolXkhar2R61eLv8gMXH0c3YoTioqbspEW6ZMq7n3zve8AcWKqDr5Q+IHhxt5xbotUxB7VKhGx0TiplY2vc0T7ObtcZ5raU3XUVHV3cfIVVJF471YuLU3SZJTyrinplYepXSkZ/TYzVZL9b7wAkavnf3dCNy7rZ0EpjF1IKhgn0t8xQuhhQEvCTPJI0rj6dNNWOlioCnz9gqwAJkL+pItDTJDPszjdh1+N5uPBTnzM/q86IWcXdVYJZbJQls6WGX4sqv6qC7TgFfNSzR7mKIzsKEjnDI8Xxrkb/GlJmN8q5kDOL5k52zNejxGvZrFXigCjfTIMnXw59pCjPE7NIvZRFdka3EzgQ1stdOVhzQl9nFbrTCdXGaNKiimaxtoPGtmkMXDuaryygtwjVDPcLLd2FszRuK/pZlV/NCli5OBzCllTixTOdEchT+J1gkVCoxdfVbixksepD7+cmm5zZCtQkKergZP8f7CcSo8HMo8eHohXU4JUdy1umg+vHPBb64HXhPrMyXs9gnrgNV2BG+pVp1XUPMjyoy14OZvmw6OP5v2jHSf8OuAT1G+bPHjWZfRw65H3iQzgVqXuGeZxZysXmZ6+JSTkEOviEBI+565A6Kx+ab7YT8wl4vi/RFzlG+eKg14fz/FeulFF5svvUIpcWReNcE7vHWMp1Vi3zd1DGoRlPxkcY3WghQEeEMAWXMV782mb2xuCA9ZnUyPZZk+KqaPdTvjYfv19JqqYu/wg5oqXUjK1IPD412T/J9+ysna2pFg6F/aVBBDHGMz5vRBwn8siKbn+LIFu69NzJ9PocAidT3qbc4vwlEesQGqJ8NwukSNEJHI6kFIFhx19w9p4NSVby25HDkdKtcCMvM7T8nJcKe/R224Rg4/rE3LZUhGLNhpUoPPVrui1rE66L7K454vQNsNkBVRZJwtARxFgUV6On59P/x/gRXRPnpYAAA=='],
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
  <link rel="stylesheet" href="?asset=e6f686567f1e3d10-site.css">
  <script type="module" src="?asset=e2bf78731a8e2b1f-app.js"></script>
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
            <button class="icon-btn feed-density" type="button" data-action="grid6" title="Griglia 6 colonne" aria-label="Griglia 6 colonne" aria-pressed="false" hidden>6</button>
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
