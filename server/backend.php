<?php
declare(strict_types=1);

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
function vfAccountFolderChange(array &$state,array $r):void{
    $folders=$state['folders']??[];
    $op=$r['folder_action']??'';
    $key=$r['key']??'';
    $idx=array_search($key,array_column($folders,'key'),true);
    if(in_array($op,['create','rename'],true)){
        $name=is_string($r['name']??null)?trim($r['name']):'';
        if(!preg_match('/^.{1,35}$/uD',$name))throw new DomainException('Inserisci un nome (massimo 35 caratteri).');
        foreach($folders as $f)if(strcasecmp($f['name'],$name)===0&&($op==='create'||$f['key']!==$key))throw new DomainException('Esiste già una raccolta con questo nome.');
        if($op==='create'){
            if(count($folders)>=200)throw new DomainException('Limite di 200 raccolte.');
            $folders[]=['key'=>'a'.bin2hex(random_bytes(8)),'name'=>$name,'ids'=>[]];
        }else{
            if($idx===false)throw new DomainException('Raccolta non disponibile.');
            $folders[$idx]['name']=$name;
        }
    }elseif($op==='delete'){
        if($idx===false)throw new DomainException('Raccolta non disponibile.');
        array_splice($folders,$idx,1);
    }elseif(in_array($op,['move','add','remove'],true)){
        if($idx===false&& !($op==='move'&&$key==='none'))throw new DomainException('Raccolta non disponibile.');
        $handles=$r['handles']??null;
        if(!is_array($handles)||!$handles||count($handles)>5000)throw new DomainException('Seleziona account validi.');
        foreach($handles as $h)if(!is_string($h)||!in_array($h,$state['accounts'],true))throw new DomainException('Account non salvato. Aggiorna la pagina.');
        $handles=array_values(array_unique($handles));
        if($op==='move')foreach($folders as &$f)$f['ids']=array_values(array_diff($f['ids'],$handles));
        unset($f);
        if($op==='remove')$folders[$idx]['ids']=array_values(array_diff($folders[$idx]['ids'],$handles));
        elseif($idx!==false)$folders[$idx]['ids']=array_values(array_unique([...$folders[$idx]['ids'],...$handles]));
    }else throw new DomainException('Azione raccolta sconosciuta.');
    $state['folders']=$folders;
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
