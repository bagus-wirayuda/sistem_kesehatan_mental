-- Akun simulasi terkunci sampai instalasi PHP lokal.
INSERT INTO users(username,name,role,password_hash,active,local_demo)
SELECT CONCAT('demo_',r.code),CONCAT('Demo ',r.label),r.code,'!demo',0,1
FROM roles r
WHERE r.code IN ('admin','pakar','mahasiswa')
AND NOT EXISTS (SELECT 1 FROM users u WHERE u.username=CONCAT('demo_',r.code));
