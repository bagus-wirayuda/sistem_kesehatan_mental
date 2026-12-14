# Ruang Pulih

Prototipe edukasi untuk mengaudit aturan dalam makalah RBR kesehatan mental mahasiswa yang merujuk Wahyuni dan Winarso (2022). PHP native 8.1+, PDO MySQL, MySQL 8 dan JavaScript tanpa framework. Gunakan data simulasi. Aplikasi ini belum divalidasi untuk layanan klinis.

## Akses langsung melalui XAMPP lokal

1. Simpan proyek lengkap termasuk file `.htaccess` di `htdocs/sistem_kesehatan_mental`. Jika sudah dikloning, jalankan `git pull --ff-only origin main` di folder tersebut.
2. Aktifkan Apache dan MySQL di XAMPP (PHP 8.1 atau lebih baru, AllowOverride All). Buka http://localhost/sistem_kesehatan_mental/ untuk masuk langsung ke beranda Ruang Pulih.
3. Klik **Daftar**. Jika diminta, klik **Siapkan database lokal** sekali. Fitur ini khusus localhost, port database 3306, konfigurasi awal XAMPP dengan root tanpa kata sandi, dan folder proyek yang dapat ditulis Apache. Proses hanya mengimpor schema.sql jika database kosong. Aplikasi kemudian memakai akun MySQL khusus yang kredensialnya disimpan di `config.local.php`. Jangan bagikan file tersebut.
4. Jika MySQL memakai kata sandi khusus atau port berbeda, gunakan konfigurasi manual. Untuk instalasi yang sudah memiliki tabel, lewati impor skema. Jika Apache melarang .htaccess, gunakan DocumentRoot public seperti di bawah.

Gunakan cara ini hanya untuk pengembangan di komputer sendiri. Hindari membuka akses jaringan ke XAMPP. Untuk hosting gunakan DocumentRoot public serta akun MySQL terbatas.

## Konfigurasi manual

1. Aktifkan ekstensi PHP `pdo_mysql` dan pastikan PHP bisa menyimpan sesi. Jalankan MySQL. Dari folder proyek, impor skema sekali ke basis data baru dengan `mysql -u root -p < schema.sql` atau gunakan menu Import phpMyAdmin.
2. Buat akun khusus aplikasi di MySQL. Ganti kata sandi contoh sebelum menjalankan perintah ini.

```sql
CREATE USER 'ruang_pulih'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_RAHASIA_UNIK';
GRANT SELECT, INSERT, UPDATE ON ruang_pulih.* TO 'ruang_pulih'@'localhost';
```

3. Atur variabel lingkungan proses PHP. Contoh untuk Bash berikut membaca kata sandi tanpa menampilkannya.

```bash
export DB_HOST=127.0.0.1 DB_PORT=3306 DB_USER=ruang_pulih
read -rs -p 'Password MySQL ' DB_PASSWORD
export DB_PASSWORD
php tests/inference.php
php -S 127.0.0.1:8000 -t public
```

Buka http://127.0.0.1:8000/ di browser. Untuk Apache atau XAMPP, arahkan DocumentRoot hanya ke folder `public` dan atur variabel di konfigurasi server. Jangan publikasikan direktori induk. Bila menggunakan soket Unix, isi DB_SOCKET dengan lokasi soket sebagai pengganti host dan port.

## Akses

Semua pendaftaran menghasilkan akun mahasiswa. Untuk inisialisasi, daftarkan akun yang dikuasai pengelola, pastikan identitasnya, lalu jalankan SQL berikut dengan mengganti username sesuai akun tersebut.

```sql
UPDATE ruang_pulih.users SET role='admin' WHERE username='username_pengelola';
```

Muat ulang halaman. Admin dapat menetapkan peran pakar lewat Pengguna, menonaktifkan akun lain, mengelola daftar fakultas, artikel dan berita, serta mengunduh rekap mingguan CSV. Tanggal laporan menggunakan UTC. Pakar dapat meninjau pemetaan, mengedit pernyataan, ambang, dan saran. Pemetaan serta bobot dibuat tetap mengikuti makalah. Mahasiswa dapat melihat riwayatnya sendiri. Peran admin dan rincian izin mengikuti desain proyek dan merupakan keputusan implementasi.

## Cara memeriksa inferensi

Uji dengan `php tests/inference.php` pada basis data yang baru diimpor sebelum ambang diedit. Masukkan bobot berikut dari G001 hingga G021 untuk mereplikasi audit Tabel 7. Delapan gejala yang tidak disebut pada contoh diberi nol hanya dalam kasus uji. Formulir mengharuskan semua jawaban terisi.

```text
1 1 0 0 0 1 0 1 1 1 2 2 1 2 3 0 0 2 1 0 0
```

Setiap gejala dengan bobot positif memenuhi salah satu kondisi OR kelompoknya. Kelompok tanpa kecocokan tetap ditampilkan dengan skor nol. Skor setiap kelompok adalah dua kali jumlah tujuh bobot. Mesin memilih ambang minimum tertinggi yang terpenuhi. Hasil awal adalah stres 22 (Berat), depresi 4 (Normal), kecemasan 12 (Normal). Mengubah G002 menjadi 3 menghasilkan kecemasan 16 (Ringan). Skor bukan persentase. Perubahan aturan tidak menghitung ulang riwayat.

## Batas penggunaan

Redaksi pertanyaan dikembangkan dari ringkasan gejala. Periode dua minggu mengikuti desain lama. Saran per tingkat disusun untuk edukasi karena daftar solusi lengkap tidak tersedia. Minta pakar memeriksa instrumen, ambang dan saran sebelum penggunaan nyata. UAT dan angka validasi dalam makalah hanya berlaku untuk penelitian asal.

Data jawaban dan salinan aturan tersimpan di MySQL tanpa enkripsi tingkat aplikasi dan tanpa penghapusan otomatis. Sebelum memakai data nyata, tetapkan persetujuan dan retensi, amankan akses serta cadangan, aktifkan HTTPS, tambahkan pembatasan percobaan login dan lakukan uji keamanan. Server bawaan PHP hanya untuk pengembangan lokal.
