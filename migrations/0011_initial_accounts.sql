-- Tidak ada kata sandi publik. Aktifkan akun awal melalui php database.php install.
INSERT INTO users (username,name,password_hash,role,active,initial_role)
SELECT CASE WHEN existing.id IS NULL THEN r.code
            ELSE CONCAT('rp_',r.code,'_',LEFT(REPLACE(UUID(),'-',''),10)) END,
       CONCAT(r.label,' Ruang Pulih'),'!pending',r.code,0,r.code
FROM roles r LEFT JOIN users existing ON existing.username=r.code
WHERE r.code IN ('admin','pakar','mahasiswa');
