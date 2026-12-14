<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }

function prepareInitialAccounts(PDO $admin, ?string $reset=null): void {
    $accounts=$admin->query("SELECT id,username,role,initial_role,active,password_hash
        FROM users WHERE initial_role IS NOT NULL ORDER BY initial_role")->fetchAll(PDO::FETCH_ASSOC);
    $pending=$admin->prepare("UPDATE users SET password_hash=?,active=1,session_version=session_version+1
        WHERE id=? AND role=initial_role AND active=0 AND password_hash='!pending'");
    $rotate=$admin->prepare("UPDATE users SET password_hash=?,session_version=session_version+1
        WHERE id=? AND role=initial_role AND active=1 AND password_hash=?");
    foreach ($accounts as $account) {
        $role=$account['initial_role'];
        $username=$account['username'];
        if ($reset!==null && $reset!==$role) continue;
        if ($account['role']!==$role || (!$account['active'] && $account['password_hash']!=='!pending')) {
            echo "$username dilewati karena peran atau status sudah diubah.\n";
            continue;
        }
        if ($reset!==null) {
            if (!$account['active']) throw new RuntimeException('Aktifkan akun melalui install dahulu.');
            echo "Ganti kata sandi $username dan akhiri semua sesinya? Ketik YA: ";
            if (trim((string)fgets(STDIN))!=='YA') throw new RuntimeException('Dibatalkan.');
        } elseif ($account['password_hash']!=='!pending') {
            echo "$role | $username | sandi tetap\n";
            continue;
        }
        $plain=bin2hex(random_bytes(12));
        $params=[password_hash($plain,PASSWORD_DEFAULT),$account['id']];
        $stmt=$pending;
        if ($reset!==null) {
            $stmt=$rotate;
            $params[]=$account['password_hash'];
        }
        $stmt->execute($params);
        if ($stmt->rowCount()!==1) throw new RuntimeException("Status akun $username berubah. Periksa kembali.");
        echo "$role | $username | $plain\n";
        unset($plain);
        if ($reset!==null) return;
    }
    if ($reset!==null) throw new RuntimeException('Akun awal tidak aktif atau peran sudah berubah.');
}

// Public test fixture for local development. Never reuse a real account.
function prepareDemoAccounts(PDO $admin): void {
    if (getenv('APP_ENV') && getenv('APP_ENV')!=='local') return;
    if (!in_array(getenv('DB_HOST') ?: 'localhost',['localhost','127.0.0.1','::1'],true)) return;
    $find=$admin->prepare('SELECT id,role,active,password_hash FROM users WHERE username=? AND local_demo=1');
    $enable=$admin->prepare("UPDATE users SET password_hash=?,active=1 WHERE id=? AND local_demo=1 AND password_hash='!demo' AND active=0");
    echo "\nAKUN UJI LOCALHOST | Username | Password\n";
    foreach (['admin','pakar','mahasiswa'] as $role) {
        $name='demo_'.$role;
        $find->execute([$name]);
        $row=$find->fetch(PDO::FETCH_ASSOC);
        if (!$row || $row['role']!==$role) {
            echo "$name sudah dipakai atau peran berubah. Akun lama dipertahankan.\n";
            continue;
        }
        $password='Demo1234';
        if (!$row['active'] && $row['password_hash']==='!demo') {
            $enable->execute([password_hash($password,PASSWORD_DEFAULT),$row['id']]);
            if ($enable->rowCount()!==1) throw new RuntimeException("Gagal memasang $name.");
        } elseif (!$row['active'] || !password_verify($password,$row['password_hash'])) {
            echo "$name dinonaktifkan atau sandinya sudah diganti.\n";
            continue;
        }
        echo "$role | $name | $password\n";
    }
    echo "Khusus pengujian lokal. Gunakan data simulasi.\n";
}
