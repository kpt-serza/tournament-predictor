<?php
declare(strict_types=1);
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/../src/connection.php';
require __DIR__.'/../src/security.php';
$name=$argv[1]??'';
if (!preg_match('/\A[a-zA-Z0-9_-]{3,32}\z/',$name)) { fwrite(STDERR,"Usage: php scripts/create-admin.php NICKNAME (password via stdin)\n"); exit(1); }
$password=rtrim((string)fgets(STDIN),"\r\n");
if (!valid_password($password)) { fwrite(STDERR,"Password must be 12–72 bytes.\n"); exit(1); }
try { $pdo=connect_db(); $pdo->prepare("INSERT INTO uzivatele (prezdivka,heslo,role) VALUES (?,?,'admin')")->execute([$name,password_hash($password,PASSWORD_DEFAULT)]); echo "Admin created.\n"; }
catch(Throwable $e){ fwrite(STDERR,"Could not create admin; verify config and nickname availability.\n"); exit(1); }
