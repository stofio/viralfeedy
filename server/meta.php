<?php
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
