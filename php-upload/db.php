<?php
declare(strict_types=1);

function database(): PDO
{
    $databaseUrl = getenv('MYSQL_DATABASE_URL');
    if ($databaseUrl !== false && $databaseUrl !== '') {
        $parts = parse_url($databaseUrl);
        if ($parts === false || empty($parts['host']) || empty($parts['path'])) {
            throw new RuntimeException('MYSQL_DATABASE_URL is invalid.');
        }

        $host = $parts['host'];
        $port = $parts['port'] ?? 3306;
        $database = ltrim($parts['path'], '/');
        $username = rawurldecode($parts['user'] ?? '');
        $password = rawurldecode($parts['pass'] ?? '');
    } else {
        $host = getenv('MYSQL_HOST') ?: '';
        $port = getenv('MYSQL_PORT') ?: '3306';
        $database = getenv('MYSQL_DATABASE') ?: '';
        $username = getenv('MYSQL_USER') ?: '';
        $password = getenv('MYSQL_PASSWORD') ?: '';
    }

    if ($host === '' || $database === '' || $username === '') {
        throw new RuntimeException('MySQL connection settings are incomplete.');
    }

    $pdo = new PDO(
        "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    return $pdo;
}
