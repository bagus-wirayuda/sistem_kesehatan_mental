<?php
function connect(): PDO {
    $socket = getenv('DB_SOCKET');
    $host = $socket ? "unix_socket=$socket" : 'host='.(getenv('DB_HOST') ?: '127.0.0.1').';port='.(getenv('DB_PORT') ?: '3306');
    $user=getenv('DB_USER') ?: 'ruang_pulih';
    $password=getenv('DB_PASSWORD') ?: '';
    if (!$socket && !getenv('DB_USER') && !getenv('DB_HOST') && !getenv('DB_PORT') && !getenv('DB_PASSWORD') && is_file(__DIR__.'/config.local.php')) {
        [$user,$password]=require __DIR__.'/config.local.php';
    }
    return new PDO("mysql:$host;dbname=ruang_pulih;charset=utf8mb4", $user, $password, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_EMULATE_PREPARES=>false]);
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
