<?php
function connect(): PDO {
    $socket = getenv('DB_SOCKET');
    $host = $socket ? "unix_socket=$socket" : 'host='.(getenv('DB_HOST') ?: '127.0.0.1').';port='.(getenv('DB_PORT') ?: '3306');
    return new PDO("mysql:$host;dbname=ruang_pulih;charset=utf8mb4", getenv('DB_USER') ?: 'ruang_pulih',
        getenv('DB_PASSWORD') ?: '', [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
}
function queryDb(string $sql, array $args=[]): PDOStatement {
    global $db;
    $stmt = $db->prepare($sql);
    $stmt->execute($args);
    return $stmt;
}
function rows(string $sql, array $args=[]): array {
    return queryDb($sql,$args)->fetchAll(PDO::FETCH_NUM);
}
