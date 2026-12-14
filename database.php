<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
if (PHP_VERSION_ID<80100 || !extension_loaded('pdo_mysql')) {
    fwrite(STDERR,"Gunakan PHP 8.1+ dengan pdo_mysql.\n");
    exit(1);
}
require __DIR__.'/local.php';
require __DIR__.'/db.php';
try {
    $socket=getenv('DB_SOCKET');
    $dsn=$socket ? "unix_socket=$socket" : 'host='.(getenv('DB_HOST') ?: '127.0.0.1').';port='.(getenv('DB_PORT') ?: '3306');
    $admin=new PDO("mysql:$dsn;charset=utf8mb4",getenv('DB_ADMIN_USER') ?: 'root',
        getenv('DB_ADMIN_PASSWORD')===false ? '' : getenv('DB_ADMIN_PASSWORD'),
        [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
    if (!$admin->query("SELECT GET_LOCK('ruang_pulih_setup',10)")->fetchColumn()) {
        throw new RuntimeException('Proses pemasangan lain masih berjalan. Coba lagi.');
    }
    migrateDatabase($admin,true);
    if (!$socket && !getenv('DB_HOST') && !getenv('DB_PORT') && !getenv('DB_USER')
        && !getenv('DB_PASSWORD') && !file_exists(__DIR__.'/config.local.php')) {
        createLocalAccount($admin);
        echo "Akun aplikasi lokal dibuat. Simpan config.local.php secara pribadi.\n";
    }
    $db=connect();
    $db->query('SELECT 1 FROM users LIMIT 0');
    require __DIR__.'/inference.php';
    knowledge();
    echo "Aturan siap. 21 gejala, 4 bobot, 3 kelompok dan 15 tingkat dengan saran khusus.\n";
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
        $change=$admin->prepare("UPDATE users SET role=? WHERE id=? AND active=1 AND role='mahasiswa'");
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
