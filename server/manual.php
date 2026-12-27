<?php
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
