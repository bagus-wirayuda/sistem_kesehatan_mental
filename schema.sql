-- Ruang Pulih | MySQL 8 / MariaDB | Untuk instalasi kosong.
-- Database aktif: gunakan php database.php install agar data tetap terjaga.
-- Jalankan php database.php install setelah impor untuk mengaktifkan 3 akun awal.
SET NAMES utf8mb4;
CREATE DATABASE IF NOT EXISTS ruang_pulih CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ruang_pulih;
CREATE TABLE users (
 id INT PRIMARY KEY AUTO_INCREMENT, username VARCHAR(60) UNIQUE NOT NULL,
 name VARCHAR(60) NOT NULL, password_hash VARCHAR(255) NOT NULL,
 role ENUM('mahasiswa','pakar','admin') NOT NULL DEFAULT 'mahasiswa',
 active BOOLEAN NOT NULL DEFAULT TRUE
);
CREATE TABLE categories (code CHAR(2) PRIMARY KEY, label VARCHAR(60) NOT NULL);
INSERT INTO categories VALUES ('P1','Stres'),('P2','Depresi'),('P3','Gangguan kecemasan');
CREATE TABLE symptoms (code CHAR(4) PRIMARY KEY, statement VARCHAR(250) NOT NULL,
 category CHAR(2) NOT NULL, FOREIGN KEY(category) REFERENCES categories(code));
INSERT INTO symptoms VALUES
('G001','Saya sulit tidur atau beristirahat.','P1'),
('G002','Mulut saya terasa kering saat cemas atau gugup.','P3'),
('G003','Saya sulit mengambil inisiatif untuk melakukan sesuatu.','P2'),
('G004','Saya merasa sulit bernapas.','P3'),
('G005','Saya merasa pesimis tentang masa depan.','P2'),
('G006','Saya bereaksi berlebihan terhadap situasi yang saya hadapi.','P1'),
('G007','Tubuh atau tangan saya gemetar.','P3'),
('G008','Saya merasa banyak energi terkuras saat cemas.','P1'),
('G009','Saya khawatir akan panik di tempat umum.','P3'),
('G010','Saya merasa sedih dan putus asa karena perkuliahan.','P2'),
('G011','Saya merasa gelisah memikirkan urusan kuliah.','P1'),
('G012','Saya sulit bersantai karena tekanan tugas.','P1'),
('G013','Saya kehilangan minat pada hal yang biasanya saya nikmati.','P2'),
('G014','Saya sulit bersabar saat menghadapi hambatan.','P1'),
('G015','Saya merasa hampir panik saat mengikuti perkuliahan.','P3'),
('G016','Saya merasa diri saya tidak berharga.','P2'),
('G017','Saya merasa hidup saya tidak berarti.','P2'),
('G018','Saya mudah tersinggung.','P1'),
('G019','Saya merasa takut tanpa alasan yang jelas.','P3'),
('G020','Saya merasakan perubahan detak jantung saat tidak beraktivitas fisik.','P3'),
('G021','Saya sulit merasakan emosi positif.','P2');
CREATE TABLE frequencies (weight TINYINT PRIMARY KEY, label VARCHAR(40) NOT NULL);
INSERT INTO frequencies VALUES (0,'Tidak Pernah'),(1,'Kadang-Kadang'),(2,'Cukup Sering'),(3,'Sering Sekali');
CREATE TABLE levels (id TINYINT PRIMARY KEY, label VARCHAR(32) NOT NULL, advice VARCHAR(500) NOT NULL);
INSERT INTO levels VALUES
(1,'Normal','Pertahankan rutinitas tidur dan aktivitas yang mendukungmu. Jika keluhan mengganggu, kamu tetap bisa meminta bantuan.'),
(2,'Ringan','Catat kapan keluhan muncul dan ceritakan kepada orang tepercaya. Hubungi konselor jika keluhan berlanjut.'),
(3,'Sedang','Jadwalkan sesi dengan konselor kampus untuk membahas keluhan dan dampaknya pada kegiatan sehari-hari.'),
(4,'Berat','Segera hubungi psikolog atau dokter untuk asesmen lebih lanjut. Minta seseorang yang kamu percaya untuk mendampingi.'),
(5,'Sangat Berat','Cari bantuan profesional secepatnya melalui dokter, psikolog, atau layanan kesehatan terdekat. Minta pendampingan hari ini.');
CREATE TABLE thresholds (category CHAR(2), tier TINYINT, minimum TINYINT NOT NULL,
 PRIMARY KEY(category,tier), FOREIGN KEY(category) REFERENCES categories(code), FOREIGN KEY(tier) REFERENCES levels(id));
INSERT INTO thresholds VALUES
('P1',1,0),('P1',2,10),('P1',3,14),('P1',4,21),('P1',5,28),
('P2',1,0),('P2',2,8),('P2',3,10),('P2',4,15),('P2',5,20),
('P3',1,0),('P3',2,15),('P3',3,19),('P3',4,26),('P3',5,34);
CREATE TABLE screenings (id INT PRIMARY KEY AUTO_INCREMENT, user_id INT NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, snapshot JSON NOT NULL,
 FOREIGN KEY(user_id) REFERENCES users(id), INDEX(created_at));
CREATE TABLE faculties (code VARCHAR(16) PRIMARY KEY, label VARCHAR(120) NOT NULL, status VARCHAR(16) NOT NULL);
CREATE TABLE revisions (id INT PRIMARY KEY AUTO_INCREMENT, actor INT NOT NULL, area VARCHAR(32) NOT NULL,
 entry_code VARCHAR(80) NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(actor) REFERENCES users(id));

CREATE TABLE posts (
 slug VARCHAR(80) PRIMARY KEY, title VARCHAR(120) NOT NULL, intro VARCHAR(220) NOT NULL,
 body TEXT NOT NULL, section ENUM('pengetahuan','berita') NOT NULL
);
INSERT INTO posts VALUES ('stres-akademik', 'Mengenali stres akademik', 'Kenali perubahan yang muncul saat tuntutan kuliah terasa berat.', 'Perubahan pada pola tidur, konsentrasi, atau energi bisa menjadi tanda bahwa kamu membutuhkan waktu untuk beristirahat atau berbicara dengan seseorang. Catat situasi yang terasa berat dan bawa catatan itu bila kamu ingin berdiskusi dengan konselor.', 'pengetahuan');
INSERT INTO posts VALUES ('rutinitas-tidur', 'Menjaga rutinitas tidur', 'Coba langkah kecil agar waktu istirahat lebih teratur.', 'Mulai dengan jam bangun yang konsisten. Jika memungkinkan, sisihkan waktu untuk beralih dari aktivitas kuliah ke rutinitas yang menenangkan sebelum tidur.', 'pengetahuan');
INSERT INTO posts VALUES ('konseling-kampus', 'Memulai percakapan dengan konselor', 'Apa yang bisa kamu siapkan sebelum konseling pertama.', 'Kamu bisa menulis hal yang ingin dibahas atau pertanyaan tentang kerahasiaan layanan. Hubungi bagian kemahasiswaan untuk menanyakan cara membuat janji dengan konselor kampus.', 'pengetahuan');
INSERT INTO posts VALUES ('pekan-kesejahteraan', 'Pekan Kesejahteraan Mahasiswa', 'Kesejahteraan mahasiswa', 'Lokakarya manajemen stres dan sesi pengenalan konseling adalah dua jenis kegiatan yang bisa kamu cari melalui kanal kemahasiswaan. Periksa pengumuman resmi kampus untuk mengetahui jadwal yang tersedia.', 'berita');
INSERT INTO posts VALUES ('ruang-cerita', 'Ruang cerita mahasiswa', 'Kehidupan kampus', 'Ruang cerita memberi mahasiswa kesempatan berbagi pengalaman beradaptasi dengan perkuliahan dalam kelompok kecil. Tanyakan pada organisasi mahasiswa atau bagian kemahasiswaan tentang kegiatan sejenis di kampusmu.', 'berita');

-- Migrasi otomatis di bawah ini. Jalankan php database.php schema untuk memperbarui.
CREATE TABLE IF NOT EXISTS schema_migrations (
        filename VARCHAR(180) PRIMARY KEY,
        checksum CHAR(64) NOT NULL,
        applied_at DATETIME NULL
    ) ENGINE=InnoDB;

-- 0001_users_role_active.sql
CREATE INDEX idx_users_role_active ON users (role, active);
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0001_users_role_active.sql','fb2fca2613e45c6faf7ad66059468410915ae32c3f1b3266d177e206d0114042',UTC_TIMESTAMP());

-- 0002_group_guidance.sql
CREATE TABLE guidance (
 category CHAR(2) NOT NULL,
 tier TINYINT NOT NULL,
 tip VARCHAR(500) NOT NULL,
 PRIMARY KEY (category,tier),
 FOREIGN KEY (category,tier) REFERENCES thresholds(category,tier)
);
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0002_group_guidance.sql','1af1c7b9741c05930f8a5a2bc902469f27b4d9be3e6283779506e27ff46ce801',UTC_TIMESTAMP());

-- 0003_guidance_data.sql
INSERT INTO guidance (category,tier,tip) VALUES
('P1',1,'Sisakan waktu istirahat di antara kegiatan kuliah, termasuk saat jadwal terasa ringan.'),
('P1',2,'Pilih satu tugas yang paling mendesak. Pecah menjadi langkah kecil dan ambil jeda setelah menyelesaikan satu langkah.'),
('P1',3,'Catat tekanan yang paling mengganggu tidur atau belajar. Bahas pilihan penyesuaian beban kuliah dengan dosen wali.'),
('P1',4,'Minta bantuan orang tepercaya untuk mengatur tenggat dan menghubungi layanan konseling hari ini.'),
('P1',5,'Tunda dulu kegiatan yang bisa ditunda. Mintalah pendamping untuk menghubungi layanan kesehatan hari ini.'),
('P2',1,'Luangkan waktu untuk kegiatan yang kamu sukai dan jaga hubungan dengan orang terdekat.'),
('P2',2,'Coba satu kegiatan ringan yang biasanya menyenangkan, seperti berjalan sebentar bersama teman.'),
('P2',3,'Bila sulit memulai aktivitas, pilih satu kebutuhan dasar dahulu, seperti makan atau mandi. Ceritakan perubahan minat dan energi saat konseling.'),
('P2',4,'Beri tahu seseorang yang kamu percaya tentang perubahan suasana hati dan minta bantuan untuk membuat janji hari ini.'),
('P2',5,'Mintalah seseorang menemanimu untuk mendapatkan penilaian langsung hari ini. Jika kamu merasa tidak aman, segera menuju IGD.'),
('P3',1,'Perhatikan situasi yang membuatmu tegang dan kegiatan yang membantumu kembali tenang.'),
('P3',2,'Saat khawatir, rasakan telapak kaki di lantai dan sebutkan tiga benda yang terlihat di sekitarmu.'),
('P3',3,'Catat kapan rasa panik muncul dan apa yang kamu hindari karenanya. Bawa catatan itu saat konseling.'),
('P3',4,'Cari tempat yang aman dan minta seseorang menemani saat kamu menghubungi tenaga kesehatan. Keluhan fisik juga perlu diperiksa.'),
('P3',5,'Jika saat ini ada sesak berat, nyeri dada, atau hampir pingsan, segera cari pertolongan darurat. Jangan menganggap penyebabnya pasti kecemasan.');
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0003_guidance_data.sql','255e058e0d4bcce4766c60465e227e04b69b8dafce8e10fdf1d7318e0220998a',UTC_TIMESTAMP());

-- 0004_faculty_options.sql
INSERT INTO faculties(code,label,status)
SELECT 'UMUM','Fakultas lain / belum terdaftar','Aktif'
WHERE NOT EXISTS (SELECT 1 FROM faculties WHERE code='UMUM');
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0004_faculty_options.sql','6a8ab8f54f9af68acb695c632bf2a7309927c45cb171fba875c78e14778ee86e',UTC_TIMESTAMP());

-- 0005_user_faculty.sql
ALTER TABLE users ADD COLUMN faculty_code VARCHAR(16) NULL,
ADD FOREIGN KEY (faculty_code) REFERENCES faculties(code);
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0005_user_faculty.sql','d516cc5e432c1897752f7f6597fb8fe953dc59e3c8d064bb0b313b831842d736',UTC_TIMESTAMP());

-- 0006_roles.sql
CREATE TABLE roles (
    code VARCHAR(20) PRIMARY KEY,
    label VARCHAR(60) NOT NULL,
    description VARCHAR(255) NOT NULL
) ENGINE=InnoDB;
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0006_roles.sql','67f9eac144b812e791a83e6b24826fbb235900b7197a730431cf474e7e425223',UTC_TIMESTAMP());

-- 0007_role_data.sql
INSERT INTO roles (code,label,description) VALUES
('admin','Admin','Mengelola pengguna, fakultas, publikasi dan laporan agregat.'),
('pakar','Pakar','Meninjau gejala, aturan, ambang skor dan saran penanganan.'),
('mahasiswa','Mahasiswa','Menjalankan skrining dan melihat riwayat pribadi.');
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0007_role_data.sql','25d54f37030ab24ffe19f2051eeb428e6b08f380accb76b24743aa230aa1b815',UTC_TIMESTAMP());

-- 0008_user_roles.sql
ALTER TABLE users
    MODIFY role VARCHAR(20) NOT NULL DEFAULT 'mahasiswa',
    ADD CONSTRAINT fk_users_role FOREIGN KEY (role) REFERENCES roles(code),
    ADD COLUMN initial_role VARCHAR(20) NULL UNIQUE,
    ADD CONSTRAINT fk_initial_role FOREIGN KEY (initial_role) REFERENCES roles(code),
    ADD COLUMN session_version INT UNSIGNED NOT NULL DEFAULT 1,
    ADD COLUMN last_login_at DATETIME NULL;
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0008_user_roles.sql','be97c3d4c29370847793da8fb0d1c095ec67eb4ce452cd87f9cd0ae45b2817b1',UTC_TIMESTAMP());

-- 0009_role_permissions.sql
CREATE TABLE role_permissions (
    role_code VARCHAR(20) NOT NULL,
    permission_code VARCHAR(45) NOT NULL,
    PRIMARY KEY(role_code, permission_code),
    FOREIGN KEY (role_code) REFERENCES roles(code)
) ENGINE=InnoDB;
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0009_role_permissions.sql','b541dfd96bed9433c5b7634de3dafdf3e0aa07c41d549d041b361642579159fd',UTC_TIMESTAMP());

-- 0010_permission_data.sql
INSERT INTO role_permissions(role_code,permission_code) VALUES
('admin','profile'),('admin','reports'),('admin','edit.pengguna'),
('admin','edit.konten'),('admin','edit.data-master'),
('pakar','profile'),('pakar','knowledge'),('pakar','edit.gejala'),
('pakar','edit.solusi'),('pakar','edit.umum'),('pakar','edit.diagnosis'),
('mahasiswa','profile'),('mahasiswa','screen'),('mahasiswa','history');
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0010_permission_data.sql','63bc1258a0f4d46ac463083d09b11de3b669f794b307faf071dbf17ffcdd6397',UTC_TIMESTAMP());

-- 0011_initial_accounts.sql
-- Tidak ada kata sandi publik. Aktifkan akun awal melalui php database.php install.
INSERT INTO users (username,name,password_hash,role,active,initial_role)
SELECT CASE WHEN existing.id IS NULL THEN r.code
            ELSE CONCAT('rp_',r.code,'_',LEFT(REPLACE(UUID(),'-',''),10)) END,
       CONCAT(r.label,' Ruang Pulih'),'!pending',r.code,0,r.code
FROM roles r LEFT JOIN users existing ON existing.username=r.code
WHERE r.code IN ('admin','pakar','mahasiswa');
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0011_initial_accounts.sql','979fcdaa0bd075e127f7cc2979d87d895e6202facfc8b4dbf1793760026e74aa',UTC_TIMESTAMP());

-- 0012_local_demo.sql
ALTER TABLE users ADD COLUMN local_demo BOOLEAN NOT NULL DEFAULT FALSE;
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0012_local_demo.sql','6bc4b40b6df6477cebd3f4a3f4a885fb99af9f96aa1c46a24759f187577e7d86',UTC_TIMESTAMP());

-- 0013_demo_accounts.sql
-- Akun simulasi terkunci sampai instalasi PHP lokal.
INSERT INTO users(username,name,role,password_hash,active,local_demo)
SELECT CONCAT('demo_',r.code),CONCAT('Demo ',r.label),r.code,'!demo',0,1
FROM roles r
WHERE r.code IN ('admin','pakar','mahasiswa')
AND NOT EXISTS (SELECT 1 FROM users u WHERE u.username=CONCAT('demo_',r.code));
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0013_demo_accounts.sql','195d85ad8e30c83fb82f397d5904d2774ca23008dfdd717833415df313bf0979',UTC_TIMESTAMP());

-- 0014_hapus_akun_demo.sql
DELETE FROM users WHERE local_demo=1 AND id NOT IN (SELECT user_id FROM screenings) AND id NOT IN (SELECT actor FROM revisions);
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0014_hapus_akun_demo.sql','84e390b110cbc67340c1d2c01dd6e84c6c0d44f794a54d9a215980e12ef8a7c8',UTC_TIMESTAMP());

-- 0015_arsipkan_akun_demo.sql
UPDATE users SET username=CONCAT('arsip_',id),name='Akun arsip',active=0,password_hash='!arsip',session_version=session_version+1 WHERE local_demo=1;
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0015_arsipkan_akun_demo.sql','f584381235af03515fd380e570319d6d7189372e7d30e1940d8911b9f899df05',UTC_TIMESTAMP());

-- 0016_hapus_kolom_akun_demo.sql
ALTER TABLE users DROP COLUMN local_demo;
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0016_hapus_kolom_akun_demo.sql','679d3f374a13217dccbd314e882f093260323ed04302c355b6fc59286162358a',UTC_TIMESTAMP());

-- 0017_pakar_konten.sql
INSERT INTO role_permissions(role_code,permission_code) VALUES ('pakar','edit.konten');
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0017_pakar_konten.sql','a19f105769c131ba3f500857bdf2e4956f6c85b13eac05078d5266309bc82828',UTC_TIMESTAMP());

-- 0018_revisi_aksi.sql
ALTER TABLE revisions ADD COLUMN action VARCHAR(12) NOT NULL DEFAULT 'ubah';
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0018_revisi_aksi.sql','27ce55a107e8e34e4b115c5bc7e3997a3efea2b0f507cd7e81cb7b6576519f66',UTC_TIMESTAMP());

-- 0019_hapus_izin_konten_pakar.sql
DELETE FROM role_permissions WHERE role_code='pakar' AND permission_code='edit.konten';
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0019_hapus_izin_konten_pakar.sql','e6cdc722d4e7956d8ec9845993bb4c245f72934a7a531a72895b3ba3671d1afa',UTC_TIMESTAMP());

-- 0020_hapus_konten_contoh.sql
DELETE FROM posts WHERE slug IN ('stres-akademik','rutinitas-tidur','konseling-kampus','pekan-kesejahteraan','ruang-cerita');
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0020_hapus_konten_contoh.sql','eb3d1090dbd248206ed7f981a90528e3578be2ace0faff5c3232a08f0d289e64',UTC_TIMESTAMP());

-- 0021_izin_bobot_pakar.sql
INSERT INTO role_permissions(role_code,permission_code) VALUES ('pakar','edit.bobot');
INSERT INTO schema_migrations(filename,checksum,applied_at) VALUES ('0021_izin_bobot_pakar.sql','279caea708b8fe6287ecc3f62099c5f5d89f6e94368cbd38e60cb942cede7a0f',UTC_TIMESTAMP());
