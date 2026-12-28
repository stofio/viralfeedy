<?php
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
