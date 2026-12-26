<?php

declare(strict_types=1);

$dbHost = getenv('FORSATI_DB_HOST') ?: 'sql210.infinityfree.com';
$dbPort = getenv('FORSATI_DB_PORT') ?: null;
$dbName = getenv('FORSATI_DB_NAME') ?: 'if0_43744809_forsati';
$dbUser = getenv('FORSATI_DB_USER') ?: 'if0_43744809';
$dbPassword = getenv('FORSATI_DB_PASSWORD') ?: '7iiJGl39E8upu';

$ports = $dbPort !== null && $dbPort !== ''
    ? [$dbPort]
    : ['3308', '3306'];
$pdo = null;
$connectionException = null;

foreach ($ports as $port) {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $dbHost,
        (string) $port,
        $dbName
    );

    try {
        $pdo = new PDO($dsn, $dbUser, $dbPassword, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        break;
    } catch (PDOException $exception) {
        $connectionException = $exception;
    }
}

if ($pdo === null) {
    throw $connectionException;
}
