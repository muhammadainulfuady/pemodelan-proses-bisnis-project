<?php

declare(strict_types=1);

define('DB_HOST', getenv('APP_DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('APP_DB_PORT') ?: '3306');
define('DB_NAME', getenv('APP_DB_NAME') ?: 'db_layanan_cuti_tobe');
define('DB_USER', getenv('APP_DB_USER') ?: 'root');
define('DB_PASS', getenv('APP_DB_PASS') ?: '');

function getDb(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];

    try {
        $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        return $pdo;
    } catch (PDOException $e) {
        // Bootstrap database automatically on fresh Laragon setup if DB does not exist yet (code 1049).
        if ((int) ($e->errorInfo[1] ?? 0) === 1049) {
            $rootDsn = sprintf('mysql:host=%s;port=%s;charset=utf8mb4', DB_HOST, DB_PORT);
            $bootstrapPdo = new PDO($rootDsn, DB_USER, DB_PASS, $options);
            $sqlFile = __DIR__ . '/../database/schema_and_seed.sql';
            if (!is_file($sqlFile)) {
                throw new RuntimeException('Berkas schema_and_seed.sql tidak ditemukan.');
            }
            $sql = file_get_contents($sqlFile);
            if ($sql === false) {
                throw new RuntimeException('Gagal membaca berkas schema_and_seed.sql.');
            }
            $bootstrapPdo->exec($sql);
            $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_PORT, DB_NAME);
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            return $pdo;
        }
        throw $e;
    }
}
