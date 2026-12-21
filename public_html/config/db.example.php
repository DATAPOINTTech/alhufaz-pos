<?php

declare(strict_types=1);

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $host = getenv('DB_HOST') ?: 'localhost';
    $port = getenv('DB_PORT') ?: '3306';
    $name = getenv('DB_NAME') ?: 'cpanel_account_database';
    $user = getenv('DB_USER') ?: 'cpanel_account_user';
    $pass = getenv('DB_PASS') ?: 'CHANGE_ME';

    if ($name === 'cpanel_account_database' || $user === 'cpanel_account_user' || $pass === 'CHANGE_ME') {
        throw new RuntimeException('Configure DB_NAME, DB_USER and DB_PASS in config/db.php or environment variables.');
    }

    $dsn = "mysql:host={$host};port={$port};dbname={$name};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    return $pdo;
}
