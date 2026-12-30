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
