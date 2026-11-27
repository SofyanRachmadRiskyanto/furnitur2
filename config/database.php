<?php
declare(strict_types=1);

function databaseConnection(): PDO
{
    $host = getenv('FURNITUR_DB_HOST') ?: '127.0.0.1';
    $port = getenv('FURNITUR_DB_PORT') ?: '3306';
    $database = getenv('FURNITUR_DB_NAME') ?: 'furnitur';
    $username = getenv('FURNITUR_DB_USER') ?: 'root';
    $password = getenv('FURNITUR_DB_PASSWORD');
    $password = $password === false ? '' : $password;

    if (!ctype_digit($port) || !preg_match('/^[a-zA-Z0-9_]+$/', $database)) {
        throw new RuntimeException('Konfigurasi database tidak valid.');
    }

    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

    return new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
