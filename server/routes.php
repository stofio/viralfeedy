<?php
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
    foreach(['login','admin','directory','posts','asset'] as $route){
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
if(isset($_GET['posts'])){
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    if(!getenv('VF_DIRECTORY'))exit('[]');
    try{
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
