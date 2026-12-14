<?php
function localInstallAllowed(): bool {
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1','::1'], true)
        && preg_match('/^(localhost|127\.0\.0\.1|\[::1\])(:[0-9]+)?$/iD', $_SERVER['HTTP_HOST'] ?? '')
        && !isset($_SERVER['HTTP_X_FORWARDED_FOR']) && !isset($_SERVER['HTTP_FORWARDED'])
        && !getenv('DB_HOST') && !getenv('DB_USER') && !getenv('DB_SOCKET')
        && !getenv('DB_PASSWORD') && !getenv('DB_PORT')
        && !file_exists(__DIR__.'/config.local.php');
}

// Only an explicit local setup request can use the default XAMPP administrator.
function installLocal(): void {
    $admin = new PDO('mysql:host=127.0.0.1;charset=utf8mb4','root','',[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION
    ]);
    $lock = $admin->query("SELECT GET_LOCK('ruang_pulih_setup',5)")->fetchColumn();
    if (!$lock || !localInstallAllowed()) throw new RuntimeException();
    $count = $admin->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='ruang_pulih'")->fetchColumn();
    if (!$count) {
        $admin->exec(file_get_contents(__DIR__.'/schema.sql'));
    }
    // Skip imports for existing installations. Reject incomplete schemas.
    $admin->exec('USE ruang_pulih');
    foreach (['users','posts','categories','symptoms','frequencies','levels','thresholds','screenings','faculties','revisions'] as $table) {
        $admin->query("SELECT 1 FROM `$table` LIMIT 0")->closeCursor();
    }
    $user='rp_'.bin2hex(random_bytes(6));
    $password=bin2hex(random_bytes(24));
    $admin->exec("CREATE USER '$user'@'localhost' IDENTIFIED BY '$password'");
    try {
        $admin->exec("GRANT SELECT, INSERT, UPDATE ON ruang_pulih.* TO '$user'@'localhost'");
        $test=new PDO('mysql:host=127.0.0.1;dbname=ruang_pulih',$user,$password);
        $test->query('SELECT 1 FROM users LIMIT 0');
        $config="<?php\nreturn ".var_export([$user,$password],true).";\n";
        $path=__DIR__.'/config.local.php';
        $file=fopen($path,'x');
        if (!$file) throw new RuntimeException();
        chmod($path,0600);
        $written=fwrite($file,$config);
        fclose($file);
        if ($written!==strlen($config)) {
            unlink($path);
            throw new RuntimeException();
        }
    } catch (Throwable $e) {
        $admin->exec("DROP USER '$user'@'localhost'");
        throw $e;
    }
}
