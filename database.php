<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
if (PHP_VERSION_ID<80100 || !extension_loaded('pdo_mysql')) {
    fwrite(STDERR,"Gunakan PHP 8.1+ dengan pdo_mysql.\n");
    exit(1);
}
require __DIR__.'/local.php';
require __DIR__.'/db.php';
try {
    $command=$argv[1]??'install';
    if (!in_array($command,['install','update','akun','schema','reset'],true)) {
        throw new RuntimeException('Gunakan php database.php install, update, akun, reset atau schema.');
    }
    if ($command==='reset' && !in_array($argv[2]??'', ['admin','pakar','mahasiswa'],true)) {
        throw new RuntimeException('Gunakan php database.php reset admin, pakar atau mahasiswa.');
    }
    if ($command==='schema') {
        $snapshot=buildSchema();
        if (file_put_contents(__DIR__.'/schema.sql',$snapshot,LOCK_EX)!==strlen($snapshot)) {
            throw new RuntimeException('Gagal menulis schema.sql.');
        }
        echo "schema.sql lengkap sudah dibuat.\n";
        exit(0);
    }
    if ($command==='update') {
        chdir(__DIR__);
        if (trim((string)shell_exec('git branch --show-current'))!=='main') {
            throw new RuntimeException('Update memerlukan Git dan branch main.');
        }
        passthru('git pull --ff-only origin main',$status);
        if ($status!==0) throw new RuntimeException('Git gagal. Database belum diubah.');
        $process=proc_open([PHP_BINARY,__FILE__,'install'],[STDIN,STDOUT,STDERR],$pipes);
        if (!is_resource($process)) throw new RuntimeException('Jalankan php database.php install.');
        exit(proc_close($process));
    }
    $socket=getenv('DB_SOCKET');
    $dsn=$socket ? "unix_socket=$socket" : 'host='.(getenv('DB_HOST') ?: '127.0.0.1').';port='.(getenv('DB_PORT') ?: '3306');
    $admin=new PDO("mysql:$dsn;charset=utf8mb4",getenv('DB_ADMIN_USER') ?: 'root',
        getenv('DB_ADMIN_PASSWORD')===false ? '' : getenv('DB_ADMIN_PASSWORD'),
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    if (!$admin->query("SELECT GET_LOCK('ruang_pulih_setup',10)")->fetchColumn()) {
        throw new RuntimeException('Proses pemasangan lain masih berjalan. Coba lagi.');
    }
    migrateDatabase($admin,true,$command==='install');
    if (!$socket && !getenv('DB_HOST') && !getenv('DB_PORT') && !getenv('DB_USER')
        && !getenv('DB_PASSWORD') && !file_exists(__DIR__.'/config.local.php')) {
        createLocalAccount($admin);
        echo "Akun aplikasi lokal dibuat. Simpan config.local.php secara pribadi.\n";
    }
    // Akun aplikasi lama mungkin belum punya hak DELETE untuk fitur hapus.
    if (is_file(__DIR__.'/config.local.php')) {
        [$appUser]=require __DIR__.'/config.local.php';
        if (preg_match('/^rp_[a-f0-9]+$/D',$appUser)) {
            try {
                $admin->exec("GRANT SELECT, INSERT, UPDATE, DELETE ON ruang_pulih.* TO '$appUser'@'localhost'");
            } catch (PDOException $e) {
                echo "Peringatan: hak DELETE untuk akun aplikasi belum dapat ditambahkan. Fitur hapus memerlukan hak tersebut.\n";
            }
        }
    }
    $db=connect();
    $db->query('SELECT 1 FROM users LIMIT 0');
    require __DIR__.'/inference.php';
    knowledge();
    echo "Server ".$db->query('SELECT VERSION()')->fetchColumn()." | PHP ".PHP_VERSION.PHP_EOL;
    if (in_array($command,['install','reset'],true)) {
        require __DIR__.'/initial-accounts.php';
        echo "Peran | Username | Kata sandi baru (simpan sekarang, hanya tampil sekali)\n";
        prepareInitialAccounts($admin,$command==='reset'?$argv[2]:null);
    }
    foreach (['roles','role_permissions','categories','symptoms','frequencies','levels','thresholds','guidance','faculties','posts','users','screenings','revisions','schema_migrations'] as $table) {
        echo $table.' = '.$db->query("SELECT COUNT(*) FROM `$table`")->fetchColumn().PHP_EOL;
    }
    $kb=knowledge();
    echo "Aturan siap. ".count($kb['questions'])." gejala, ".count($kb['options'])." bobot, 3 kelompok dan 15 tingkat dengan saran khusus.\n";
    if (($argv[1]??'')==='akun') {
        echo "Username mahasiswa yang sudah terdaftar: ";
        $username=trim((string)fgets(STDIN));
        $account=queryDb("SELECT id,username,name FROM users WHERE username=? AND active=1 AND role='mahasiswa'",[$username])->fetch(PDO::FETCH_ASSOC);
        if (!$account) throw new RuntimeException('Akun mahasiswa aktif tidak ditemukan.');
        echo "Peran tujuan (admin/pakar): ";
        $role=trim((string)fgets(STDIN));
        if (!in_array($role,['admin','pakar'],true)) throw new RuntimeException('Peran tidak valid.');
        $display=json_encode([$account['username'],$account['name']],JSON_UNESCAPED_UNICODE);
        echo "Pastikan identitas $display. Ketik YA untuk memberi akses $role: ";
        if (trim((string)fgets(STDIN))!=='YA') throw new RuntimeException('Perubahan dibatalkan.');
        $admin->beginTransaction();
        $change=$admin->prepare("UPDATE users SET role=?,session_version=session_version+1 WHERE id=? AND active=1 AND role='mahasiswa'");
        $change->execute([$role,$account['id']]);
        if (!$change->rowCount()) throw new RuntimeException('Akun sudah berubah.');
        $admin->commit();
        echo "Akses $role aktif. Silakan masuk ulang.\n";
    }
    echo "Database ruang_pulih siap. Koneksi aplikasi berhasil.\n";
} catch (Throwable $e) {
    $message=$e->getMessage();
    if ($e instanceof PDOException) {
        $code=$e->errorInfo[1]??0;
        $message=match ($code) {
            2002,2003=>'Aktifkan MySQL di XAMPP dan periksa port.',
            1044,1045,1142=>'Periksa DB_ADMIN_USER, DB_ADMIN_PASSWORD, hak akses dan akun aplikasi.',
            1146=>'Skema lama tidak lengkap. Periksa tabel dan cadangan sebelum melanjutkan.',
            default=>"Kesalahan MySQL $code. Periksa migrasi terakhir dan kondisi database."
        };
    }
    fwrite(STDERR,"Gagal. $message\n");
    exit(1);
}
