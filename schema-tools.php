<?php
const SNAPSHOT_MARKER = '-- Migrasi otomatis di bawah ini. Jalankan php database.php schema untuk memperbarui.';

function readSql(string $path): string {
    $text=file_get_contents($path);
    if ($text===false || trim($text)==='') throw new RuntimeException('SQL tidak tersedia: '.basename($path));
    return str_replace("\r\n","\n",$text);
}

function baseline(): string {
    return rtrim(explode(SNAPSHOT_MARKER,readSql(__DIR__.'/schema.sql'),2)[0])."\n";
}

function buildSchema(): string {
    $sql=baseline()."\n".SNAPSHOT_MARKER."\n";
    $sql.=migrationTableSql().";\n";
    foreach (migrationFiles() as $path) {
        $name=basename($path);
        $body=readSql($path);
        $hash=hash('sha256',$body);
        $sql.="\n-- $name\n".rtrim(rtrim($body),';').";\n";
        $sql.="INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('$name','$hash',UTC_TIMESTAMP());\n";
    }
    // Literal SQL di berkas PHP dapat membawa CRLF di Windows. schema.sql selalu LF.
    return str_replace("\r\n","\n",$sql);
}

// Only replay the original reference inserts, never user records or arbitrary DDL.
function restoreReference(PDO $db, bool $additional): int {
    // Gejala, bobot, dan konten dikelola pakar atau admin dan tidak dipulihkan otomatis.
    $keys=['categories'=>'code','levels'=>'id','thresholds'=>'category','guidance'=>'category'];
    $source=$additional ? readSql(__DIR__.'/migrations/0003_guidance_data.sql') : baseline();
    preg_match_all('/^INSERT INTO ([a-z_]+)\b.*?;[ \t]*$/ms',$source,$matches,PREG_SET_ORDER);
    $db->beginTransaction();
    try {
        $count=0;
        foreach ($matches as [$statement,$table]) {
            if (!isset($keys[$table])) continue;
            $key=$keys[$table];
            $query=rtrim($statement,"; \t")." ON DUPLICATE KEY UPDATE `$key`=`$key`";
            $count+=$db->exec($query);
        }
        if ($additional) $count+=$db->exec(readSql(__DIR__.'/migrations/0004_faculty_options.sql'));
        $db->commit();
        return $count;
    } catch (Throwable $error) {
        if ($db->inTransaction()) $db->rollBack();
        throw $error;
    }
}
