<?php
require_once __DIR__.'/scoring.php';
$zebricek=[];
foreach($pdo->query('SELECT id,prezdivka FROM uzivatele') as $u) {
    $zebricek[$u['id']]=['name'=>$u['prezdivka'],'body'=>0,'id_uzivatele'=>$u['id']];
}
foreach($pdo->query('SELECT t.id_uzivatele,t.tip_a,t.tip_b,z.skore_a,z.skore_b FROM tipy t JOIN zapasy z ON z.id=t.id_zapasu WHERE z.skore_a IS NOT NULL AND z.skore_b IS NOT NULL AND z.datum<=UTC_TIMESTAMP()') as $r) {
    if(isset($zebricek[$r['id_uzivatele']])) $zebricek[$r['id_uzivatele']]['body']+=spoctiBody($r['tip_a'],$r['tip_b'],$r['skore_a'],$r['skore_b']);
}
uasort($zebricek,fn($a,$b)=>($b['body']<=>$a['body']) ?: strcmp($a['name'],$b['name']));
