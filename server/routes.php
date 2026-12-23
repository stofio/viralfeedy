<?php
if(isset($_GET['admin'])||isset($_GET['directory'])){
    header('Cache-Control: private, no-store');
    header('X-Robots-Tag: noindex');
    try{
        if(isset($_GET['admin'])){
            $hash=getenv('VF_ADMIN_HASH');
            if(!$hash||!getenv("VF_DIRECTORY")){http_response_code(503);exit('Admin disabilitato');}
            if(($_SERVER['PHP_AUTH_USER']??'')!=='admin'||!password_verify($_SERVER['PHP_AUTH_PW']??'',$hash)){
                header('WWW-Authenticate: Basic realm="Viralfeedy"');
                http_response_code(401);exit;
            }
            vfAdmin(vfDb());
        }else{
            header('Content-Type: application/json');
            if(!getenv('VF_DIRECTORY'))exit('null');
            echo json_encode(vfDb()->query("SELECT handle,label AS niche,pilot AS sample FROM vf_account JOIN vf_niche ON vf_niche.id=niche WHERE state='active' AND is_public=1")->fetchAll(),JSON_THROW_ON_ERROR);
        }
    }catch(Throwable $e){http_response_code(503);exit('Servizio non disponibile');}
    exit;
}
