<?php
// Keep this baseline identical for new databases and pre-migration installations.
function migrateDatabase(PDO $admin, bool $verbose=false): void {
    $count=$admin->query("SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='ruang_pulih'")->fetchColumn();
    if (!$count) {
        if ($verbose) echo "Memasang database ruang_pulih...\n";
        $sql=file_get_contents(__DIR__.'/schema.sql');
        if (!$sql) throw new RuntimeException('schema.sql tidak tersedia.');
        $admin->exec($sql);
    }
    $admin->exec('USE ruang_pulih');
    foreach (['users','posts','categories','symptoms','frequencies','levels','thresholds','screenings','faculties','revisions'] as $table) {
        $admin->query("SELECT 1 FROM `$table` LIMIT 0")->closeCursor();
    }
    $admin->exec("CREATE TABLE IF NOT EXISTS schema_migrations (
        filename VARCHAR(180) PRIMARY KEY,
        checksum CHAR(64) NOT NULL,
        applied_at DATETIME NULL
    ) ENGINE=InnoDB");
    $history=$admin->query('SELECT filename,checksum,applied_at FROM schema_migrations ORDER BY filename')->fetchAll(PDO::FETCH_NUM);
    $files=glob(__DIR__.'/migrations/*.sql');
    if (!$files) throw new RuntimeException('Folder migrations tidak lengkap.');
    sort($files,SORT_STRING);
    $pending=[];
    foreach ($files as $i=>$file) {
        $name=basename($file);
        if (!preg_match('/^([0-9]{4})_[a-z0-9_]+\.sql$/D',$name,$match) || (int)$match[1]!==$i+1 || strlen($name)>180) {
            throw new RuntimeException("Nomor migrasi harus berurutan mulai 0001. Periksa $name.");
        }
        $sql=str_replace("\r\n","\n",file_get_contents($file));
        if (trim($sql)==='') throw new RuntimeException("Migrasi kosong: $name");
        $hash=hash('sha256',$sql);
        if (isset($history[$i])) {
            [$old,$checksum,$date]=$history[$i];
            if ($old!==$name || $checksum!==$hash) throw new RuntimeException("Riwayat berbeda. Pulihkan berkas asli $old.");
            if (!$date) throw new RuntimeException("Migrasi $name belum selesai. Periksa dampak SQL sebelum melanjutkan.");
        } else {
            $pending[]=[$name,$hash,$sql];
        }
    }
    if (count($history)>count($files)) throw new RuntimeException('Versi kode lebih lama dari database. Perbarui proyek.');
    // MySQL DDL can commit implicitly. Leave an unfinished marker after interruption.
    foreach ($pending as [$name,$hash,$sql]) {
        if ($verbose) echo "Menerapkan $name...\n";
        $admin->prepare('INSERT INTO schema_migrations(filename,checksum) VALUES(?,?)')->execute([$name,$hash]);
        $admin->exec($sql);
        $admin->prepare('UPDATE schema_migrations SET applied_at=UTC_TIMESTAMP() WHERE filename=?')->execute([$name]);
    }
    if ($verbose) echo count($pending)." migrasi baru. Versi database ".count($files).".\n";
}
