<?php
declare(strict_types=1);
function post(string $key): string { return is_string($_POST[$key] ?? null) ? $_POST[$key] : ''; }
function h(string $s): string { return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $path): never { header('Location: '.$path, true, 303); exit; }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">'; }
function require_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals($_SESSION['csrf'], post('csrf'))) { http_response_code(403); exit('Neplatný požadavek. Obnovte stránku.'); }
}
function valid_password(string $password): bool { return strlen($password) >= 12 && strlen($password) <= 72 && !str_contains($password, "\0"); }
function int_value(mixed $value, int $min=1, int $max=2147483647): ?int {
    if (!is_string($value) && !is_int($value)) return null;
    $i=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
    return $i === false ? null : $i;
}
function valid_text(string $s,int $max): bool { return $s !== '' && strlen($s) <= $max && preg_match('//u',$s) === 1 && !preg_match('/[\x00-\x1F\x7F]/',$s); }
function match_date(string $s): ?string {
    $d=DateTimeImmutable::createFromFormat('!Y-m-d\TH:i',$s,new DateTimeZone('UTC'));
    return $d && $d->format('Y-m-d\TH:i') === $s ? $d->format('Y-m-d H:i:s') : null;
}
function throttle(PDO $pdo,string $scope,int $limit,int $window=900): bool {
    // Fixed time window; do not trust user-supplied forwarding headers.
    $bucket=(int)floor(time()/$window);
    $key=hash('sha256',$scope.'|'.($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $pdo->prepare('DELETE FROM rate_limits WHERE bucket < ?')->execute([$bucket-1]);
    $pdo->prepare('INSERT INTO rate_limits (scope_key,bucket,attempts) VALUES (?,?,1) ON DUPLICATE KEY UPDATE attempts=LEAST(attempts+1,1000000)')->execute([$key,$bucket]);
    $q=$pdo->prepare('SELECT attempts FROM rate_limits WHERE scope_key=? AND bucket=?'); $q->execute([$key,$bucket]);
    return (int)$q->fetchColumn() <= $limit;
}
function clear_session(): void {
    $_SESSION=[];
    if (session_status() === PHP_SESSION_ACTIVE) { session_regenerate_id(true); $_SESSION['csrf']=bin2hex(random_bytes(32)); }
}
function establish_session(array $u): void {
    session_regenerate_id(true);
    $_SESSION=['csrf'=>bin2hex(random_bytes(32)),'user_id'=>(int)$u['id'],'role'=>$u['role'],'auth_hash'=>hash('sha256',$u['heslo']),'last_seen'=>time(),'issued'=>time()];
}
