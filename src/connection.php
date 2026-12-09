<?php
declare(strict_types=1);
date_default_timezone_set('UTC');
ini_set('display_errors','0');
ini_set('log_errors','1');
function required_env(string $key): string {
    $v=getenv($key); if ($v===false || $v==='') throw new RuntimeException('Missing required configuration: '.$key); return $v;
}
function connect_db(): PDO {
    $host=getenv('DB_HOST') ?: '127.0.0.1';
    $port=getenv('DB_PORT') ?: '3306';
    $name=required_env('DB_NAME');
    if (!preg_match('/\A[a-zA-Z0-9_.-]+\z/',$host) || !preg_match('/\A\d{1,5}\z/',$port) || !preg_match('/\A[a-zA-Z0-9_]+\z/',$name)) throw new RuntimeException('Invalid database configuration');
    $pdo=new PDO("mysql:host=$host;port=$port;dbname=$name;charset=utf8mb4",required_env('DB_USER'),required_env('DB_PASSWORD'),[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,PDO::ATTR_EMULATE_PREPARES=>false]);
    $pdo->exec("SET time_zone = '+00:00'"); return $pdo;
}
