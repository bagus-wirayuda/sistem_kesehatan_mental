INSERT INTO faculties(code,label,status)
SELECT 'UMUM','Fakultas lain / belum terdaftar','Aktif'
WHERE NOT EXISTS (SELECT 1 FROM faculties WHERE code='UMUM');
