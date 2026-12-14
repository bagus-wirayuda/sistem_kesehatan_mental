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
