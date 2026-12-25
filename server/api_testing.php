<?php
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
