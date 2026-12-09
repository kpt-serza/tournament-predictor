<?php
declare(strict_types=1);
require_once __DIR__.'/connection.php';
require_once __DIR__.'/security.php';
set_exception_handler(function(Throwable $e): void { error_log('Application error: '.get_class($e)); http_response_code(500); exit('Služba je dočasně nedostupná.'); });
// TLS is the default. Disable Secure cookies only for local HTTP development.
$secure = getenv('APP_LOCAL_HTTP') !== '1';
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Lax']);
session_start();
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
if ($secure) header('Strict-Transport-Security: max-age=31536000');
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
$pdo=connect_db();
if (isset($_SESSION['user_id'])) {
    $q=$pdo->prepare('SELECT id, role, heslo FROM uzivatele WHERE id=?'); $q->execute([$_SESSION['user_id']]); $u=$q->fetch();
    if (!$u || !hash_equals($_SESSION['auth_hash'] ?? '',hash('sha256',$u['heslo'])) || time()-($_SESSION['last_seen'] ?? 0)>1800 || time()-($_SESSION['issued'] ?? 0)>28800) clear_session();
    else { $_SESSION['role']=$u['role']; $_SESSION['last_seen']=time(); $pdo->prepare('UPDATE uzivatele SET posledni_aktivita=UTC_TIMESTAMP() WHERE id=?')->execute([$u['id']]); }
}
