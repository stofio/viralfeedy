<?php
require 'server/backend.php';
require 'server/manual.php';
$db=vfDb();
if($db->query('SELECT DATABASE()')->fetchColumn()!=='vf_test')exit(2);
$u=vfUsage(['X-App-Usage: {"call_count":10}','X-Business-Use-Case-Usage: {"123":[{"call_count":71,"total_time":15}]}','Retry-After: 3900']);
assert($u['call_count']===71 && $u['total_time']===15 && $u['retry']===3900);
$db->beginTransaction();
try{
    $db->exec("DELETE FROM vf_event");
    assert(vfBudget($db)['wait']===0);
    for($i=1;$i<=80;$i++){
        $db->exec("INSERT INTO vf_event(action,detail) VALUES('API','test')");
        if($i===12){
            assert(vfBudget($db)['wait']>0);
            $db->exec("UPDATE vf_event SET created=NOW()-INTERVAL 5 MINUTE");
            assert(vfBudget($db)['wait']===0);
        }
    }
    $db->exec("UPDATE vf_event SET created=NOW()-INTERVAL 5 MINUTE");
    assert(vfBudget($db)['wait']>3200);
}finally{$db->rollBack();}
