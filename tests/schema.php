<?php
if (PHP_SAPI!=='cli') { http_response_code(404); exit; }
require __DIR__.'/../migrations.php';
if (buildSchema()!==readSql(__DIR__.'/../schema.sql')) {
    throw new RuntimeException('Jalankan php database.php schema dan commit hasilnya.');
}
echo "schema.sql sesuai dengan seluruh migrasi.\n";
