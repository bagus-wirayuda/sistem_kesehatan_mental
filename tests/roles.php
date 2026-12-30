<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/../db.php';
$db=connect();
$expected=[
    'admin'=>['profile','reports','edit.pengguna','edit.konten','edit.data-master'],
    'pakar'=>['profile','knowledge','edit.gejala','edit.solusi','edit.umum','edit.diagnosis','edit.konten'],
    'mahasiswa'=>['profile','screen','history']
];
foreach ($expected as $role=>$permissions) {
    $actual=array_column(rows('SELECT permission_code FROM role_permissions WHERE role_code=?',[$role]),0);
    sort($permissions);
    sort($actual);
    if ($actual!==$permissions) throw new RuntimeException("Periksa izin $role.");
    $accounts=rows('SELECT role,active,password_hash FROM users WHERE initial_role=?',[$role]);
    if (count($accounts)!==1 || $accounts[0][0]!==$role || !$accounts[0][1] ||
        !password_get_info($accounts[0][2])['algo']) {
        throw new RuntimeException("Periksa akun awal $role pada instalasi uji.");
    }
}
echo "Tiga akun awal dan ".array_sum(array_map('count',$expected))." izin sesuai.\n";
