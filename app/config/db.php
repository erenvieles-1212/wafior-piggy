<?php
function db(): PDO {
    static $conn;
    if ($conn instanceof PDO) { return $conn; }
    $url=parse_url(getenv('DATABASE_URL') ?: '');
    if (!$url || empty($url['host']) || empty($url['path']) || !isset($url['user'],$url['pass'])) {
        throw new RuntimeException('DATABASE_URL belum lengkap.');
    }
    $dsn=sprintf('pgsql:host=%s;port=%d;dbname=%s;sslmode=require', $url['host'], $url['port'] ?? 5432, rawurldecode(substr($url['path'],1)));
    $conn = new PDO($dsn,rawurldecode($url['user']),rawurldecode($url['pass']), [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]);
    $conn->exec("SET search_path TO wafior_piggy, pg_catalog");
    $conn->exec("SET TIME ZONE 'Asia/Jakarta'");
    return $conn;
}
function query(string $sql, array $args = []): PDOStatement {
    $stmt = db()->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}
