<?php
require 'server/meta.php';
require 'server/backend.php';
$dir=sys_get_temp_dir().'/vf-test-'.bin2hex(random_bytes(8));
putenv('VF_META_DIR='.$dir);
putenv('VF_META_KEY='.bin2hex(random_bytes(32)));
try{
    assert(vfVault()===[]);
    $test=['id'=>'123456','token'=>'test-secret-123','method'=>'test','username'=>'test','checked'=>time()];
    vfVault($test);
    assert(vfVault()===$test);
    assert(!str_contains(file_get_contents($dir.'/connection.v1'),$test['token']));
    try{vfDiscover($test,'bad){');assert(false);}catch(DomainException $e){}
    $_SESSION=['preview'=>['username'=>'<test>','media'=>['data'=>[['like_count'=>0,'permalink'=>'javascript:123']]]]];
    ob_start();vfMetaPage('csrf','test');$page=ob_get_clean();
    assert(!str_contains($page,$test['token'])&&!str_contains($page,'javascript:123'));
    assert(str_contains($page,'&lt;test&gt;')&&str_contains($page,'<td>0</td>'));
    vfVault([]);assert(vfVault()===[]);
    echo "Meta storage and preview passed\n";
}finally{@unlink($dir.'/connection.v1');@rmdir($dir);}

$_SESSION=['meta_ids'=>['app'=>'12345','config'=>'67890'],'oauth'=>['secret'=>'never-show-this']];
ob_start();vfMetaPage('csrf','nonce');$pending=ob_get_clean();
assert(str_contains($pending,'value="12345"') && str_contains($pending,'value="67890"'));
assert(str_contains($pending,'Riprendi su Meta') && !str_contains($pending,'never-show-this'));
