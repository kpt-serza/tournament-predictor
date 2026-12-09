<?php
declare(strict_types=1);
require __DIR__.'/../src/db.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); header('Allow: POST'); exit; }
require_csrf();
$action=post('action');
if ($action==='login') {
    if (!throttle($pdo,'login',10)) { http_response_code(429); exit('Příliš mnoho pokusů. Zkuste to později.'); }
    $login=trim(post('username')); $pass=post('password');
    if (!preg_match('/\A[a-zA-Z0-9_-]{3,32}\z/',$login)) redirect('index.php?error=login_failed');
    $q=$pdo->prepare('SELECT id,role,heslo FROM uzivatele WHERE prezdivka=?'); $q->execute([$login]); $u=$q->fetch();
    // A fixed non-account hash reduces user enumeration through timing.
    $hash=$u['heslo'] ?? '$2y$12$6BcatamlaD5XlCbObvoq1OmBuKZKgk2xYxBh43HTGIUnRT0Mg4/py';
    if (strlen($pass)<=72 && !str_contains($pass,"\0") && password_verify($pass,$hash) && $u) { establish_session($u); redirect('index.php'); }
    redirect('index.php?error=login_failed');
}
if (!isset($_SESSION['user_id'])) { http_response_code(401); exit('Přihlášení je vyžadováno.'); }
$uid=$_SESSION['user_id'];
if ($action==='change_password') {
    if (!throttle($pdo,'password',8)) { http_response_code(429); exit('Příliš mnoho pokusů.'); }
    $new=post('new_password'); $current=post('current_password');
    if (!valid_password($new) || $new!==post('confirm_password')) redirect('index.php?error=neplatne_heslo');
    $q=$pdo->prepare('SELECT heslo FROM uzivatele WHERE id=?'); $q->execute([$uid]); $old=$q->fetchColumn();
    if (!$old || strlen($current)>72 || str_contains($current,"\0") || !password_verify($current,$old)) redirect('index.php?error=spatne_stare_heslo');
    $hash=password_hash($new,PASSWORD_DEFAULT);
    $q=$pdo->prepare('UPDATE uzivatele SET heslo=? WHERE id=? AND heslo=?'); $q->execute([$hash,$uid,$old]);
    if ($q->rowCount()!==1) redirect('index.php?error=spatne_stare_heslo');
    session_regenerate_id(true); $_SESSION['auth_hash']=hash('sha256',$hash); $_SESSION['csrf']=bin2hex(random_bytes(32)); redirect('index.php?success=heslo_zmeneno');
}
if ($action==='tip') {
    $id=int_value(post('match_id')); $a=int_value(post('tip_a'),0,99); $b=int_value(post('tip_b'),0,99);
    if ($id===null || $a===null || $b===null) redirect('index.php?error=chyba_tipu');
    try {
        $pdo->beginTransaction();
        $q=$pdo->prepare('SELECT id FROM zapasy WHERE id=? AND datum>UTC_TIMESTAMP() AND skore_a IS NULL AND skore_b IS NULL FOR UPDATE'); $q->execute([$id]);
        if (!$q->fetch()) { $pdo->rollBack(); redirect('index.php?error=chyba_tipu'); }
        $q=$pdo->prepare('INSERT INTO tipy (id_uzivatele,id_zapasu,tip_a,tip_b) SELECT ?,id,?,? FROM zapasy WHERE id=? AND datum>UTC_TIMESTAMP() AND skore_a IS NULL AND skore_b IS NULL'); $q->execute([$uid,$a,$b,$id]);
        $ok=$q->rowCount()===1; $pdo->commit(); redirect('index.php?'.($ok?'success=tip_ulozen':'error=chyba_tipu'));
    } catch (PDOException $e) { if($pdo->inTransaction()) $pdo->rollBack(); if($e->getCode()!=='23000') throw $e; redirect('index.php?error=chyba_tipu'); }
}
if ($_SESSION['role']!=='admin') { http_response_code(403); exit('Nedostatečné oprávnění.'); }
if ($action==='add_match') {
    $a=trim(post('tym_a')); $b=trim(post('tym_b')); $m=trim(post('misto')); $d=match_date(post('datum'));
    if (!valid_text($a,100)||!valid_text($b,100)||$a===$b||($m!==''&&!valid_text($m,100))||!$d||strtotime($d)<=time()) redirect('index.php?error=neplatne_udaje');
    $pdo->prepare('INSERT INTO zapasy (tym_a,tym_b,datum,misto) VALUES (?,?,?,?)')->execute([$a,$b,$d,$m]); redirect('index.php?success=zapas_pridan');
}
if ($action==='update_score') {
    $id=int_value(post('m_id')); $a=int_value(post('s_a'),0,99); $b=int_value(post('s_b'),0,99);
    if ($id===null||$a===null||$b===null) redirect('index.php?error=neplatne_udaje');
    $q=$pdo->prepare('UPDATE zapasy SET skore_a=?,skore_b=? WHERE id=? AND datum<=UTC_TIMESTAMP() AND skore_a IS NULL AND skore_b IS NULL'); $q->execute([$a,$b,$id]); redirect('index.php?'.($q->rowCount()===1?'success=skore_aktualizovano':'error=neplatne_udaje'));
}
if ($action==='create_team') {
    $name=trim(post('nazev')); $raw=$_POST['hraci']??null;
    if (!valid_text($name,100)||!is_array($raw)||count($raw)<1||count($raw)>3) redirect('index.php?error=neplatne_udaje');
    $ids=array_map(fn($x)=>int_value($x),$raw);
    if (in_array(null,$ids,true)||count(array_unique($ids))!==count($ids)) redirect('index.php?error=neplatne_udaje');
    sort($ids); $pdo->beginTransaction();
    try {
        $pdo->prepare('INSERT INTO tymy (nazev) VALUES (?)')->execute([$name]); $team=$pdo->lastInsertId();
        $q=$pdo->prepare('UPDATE uzivatele SET id_tymu=? WHERE id=? AND id_tymu IS NULL');
        foreach($ids as $id){ $q->execute([$team,$id]); if($q->rowCount()!==1) { $pdo->rollBack(); redirect('index.php?error=neplatne_udaje'); } }
        $pdo->commit(); redirect('index.php?page=vysledky_tymu&success=tym_vytvoren');
    } catch(Throwable $e){ if($pdo->inTransaction()) $pdo->rollBack(); if($e instanceof PDOException && $e->getCode()==='23000') redirect('index.php?error=neplatne_udaje'); throw $e; }
}
http_response_code(400); exit('Neznámá akce.');
