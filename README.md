# Ruang Pulih

![Beranda Ruang Pulih](docs/beranda.webp)

Prototipe edukasi untuk mengaudit aturan dalam makalah RBR kesehatan mental mahasiswa yang merujuk Wahyuni dan Winarso (2022). PHP native 8.1+, PDO MySQL, MySQL 8 dan JavaScript tanpa framework. Gunakan data simulasi. Aplikasi ini belum divalidasi untuk layanan klinis.

## Langsung uji di XAMPP

Aktifkan Apache dan MySQL. Dari folder proyek di CMD jalankan:

```bat
git pull --ff-only origin main
php database.php install
```

Jika PHP belum ada di PATH, gunakan `C:\xampp\php\php.exe database.php install`. Buka [halaman login](http://localhost/sistem_kesehatan_mental/public/#/masuk).

| Peran | Username | Password uji |
|---|---|---|
| Admin | demo_admin | Demo1234 |
| Pakar | demo_pakar | Demo1234 |
| Mahasiswa | demo_mahasiswa | Demo1234 |

Akun demo terpisah dari akun pribadi. Gunakan hanya pada localhost dengan data simulasi. Akun uji memiliki akses sesuai perannya ke database yang sama. Jangan gunakan pada server berisi data nyata. Atur APP_ENV=production pada PHP CLI dan server web untuk menolak akses demo saat deployment. Akun yang dinonaktifkan, diubah, atau memiliki nama yang sama tidak ditimpa.

## Instalasi langsung dengan PHP 8.1 atau lebih baru

Aktifkan MySQL di XAMPP. Cadangkan database lama sebelum pembaruan. Buka terminal di folder proyek yang berisi database.php. PHP CLI memerlukan ekstensi pdo_mysql.

```bat
cd /d C:\xampp\htdocs\sistem_kesehatan_mental
C:\xampp\php\php.exe database.php install
```

Jika PHP ada di PATH, cukup gunakan `php database.php install`. Perintah ini membuat ruang_pulih jika belum ada, memasang migrasi, memulihkan baris acuan yang hilang berdasarkan kunci tanpa mengganti nilai lama, lalu menampilkan versi PHP, server, dan jumlah baris setiap tabel. Tiga akun awal tersedia setelah perintah install. Tabel screenings dan revisions baru terisi saat aplikasi digunakan.

Gunakan `php database.php update` untuk mengambil kode terbaru dari GitHub dan menjalankan instalasi kembali. Perintah ini membutuhkan Git pada branch main dan berhenti jika git pull --ff-only gagal. Untuk versi lama yang belum mendukung update lewat PHP, jalankan `git pull --ff-only origin main` terlebih dahulu. Untuk ZIP, perbarui sumber secara manual dan pertahankan config.local.php.

Alternatif untuk database **kosong** adalah impor tunggal `mysql -u root -p < schema.sql`. File ini sudah mencakup seluruh struktur, data acuan, dan riwayat migrasi. Jangan impor ulang ke database aktif. Untuk mengatur koneksi aplikasi XAMPP sesudah impor, jalankan `php database.php install`. Perintah database.cmd yang lama tetap tersedia.

Pada XAMPP standar, program memakai root lokal tanpa kata sandi hanya untuk pemasangan dan migrasi. Akun terbatas untuk aplikasi disimpan di config.local.php saat pertama kali diperlukan. Jika PHP tidak ditemukan, gunakan `set "PHP_EXE=D:\xampp\php\php.exe"`. Untuk akun administrator khusus, atur DB_ADMIN_USER dan DB_ADMIN_PASSWORD di lingkungan proses CMD. Jangan simpan rahasia dalam repositori. Untuk server atau port khusus atur juga DB_HOST, DB_PORT, DB_USER, DB_PASSWORD sesuai konfigurasi aplikasi di bawah.

### Cara kerja pembaruan

- Cadangkan database sebelum pembaruan. Program tidak membuat cadangan otomatis.
- Hanya basis data kosong yang diisi dari schema.sql. Database lama diperiksa sebelum migrasi. Akun dan riwayat tidak perlu diimpor ulang.
- Tabel schema_migrations mencatat nama berkas, checksum SHA-256 dan waktu selesai UTC. Pemanggilan berikutnya hanya memproses migrasi baru. Kunci MySQL menghindari dua pemasangan bersamaan.
- Pengembang menambah satu file SQL per perubahan di migrations, misalnya `0014_nama_perubahan.sql` setelah 0013. Gunakan satu pernyataan SQL tanpa DELIMITER. Jalankan `php database.php schema` untuk menyusun ulang schema.sql dari berkas migrasi lalu `php tests/schema.php` untuk memverifikasi hasilnya. Perintah schema hanya memperbarui file SQL.
- Jika checksum berbeda, pulihkan file asli dari Git. Jika applied_at kosong, hentikan pembaruan dan periksa hasil SQL karena MySQL dapat menyimpan perubahan struktur meskipun proses terputus. Pulihkan cadangan yang terverifikasi sebelum mengulang bila diperlukan. Jangan mengosongkan riwayat migrasi.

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
php database.php
php tests/inference.php
php -S 127.0.0.1:8000 -t public
```

Buka http://127.0.0.1:8000/ di browser. Untuk Apache atau XAMPP, arahkan DocumentRoot hanya ke folder `public` dan atur variabel di konfigurasi server. Jangan publikasikan direktori induk. Bila menggunakan soket Unix, isi DB_SOCKET dengan lokasi soket sebagai pengganti host dan port.

## Akses akun pribadi

Gunakan `php database.php install` untuk instalasi lokal pertama atau `php database.php update` untuk pembaruan dari GitHub. Keduanya mengaktifkan akun awal dan menampilkan kata sandi acak **sekali** di terminal. Simpan di pengelola kata sandi. Jangan bagikan tangkapan layar terminal. Login di [Ruang Pulih](http://localhost/sistem_kesehatan_mental/public/#/masuk).

| Peran | Username awal | Fungsi |
|---|---|---|
| Admin | admin | Kelola akun, fakultas, publikasi dan laporan agregat |
| Pakar | pakar | Tinjau aturan, kelola gejala, ambang dan saran |
| Mahasiswa | mahasiswa | Skrining dan riwayat pribadi |

Impor SQL atau pemasangan melalui web membuat akun awal dalam status terkunci. Jalankan perintah install di terminal untuk mengaktifkannya. Jika username sudah dipakai, akun lama tidak disentuh dan username alternatif ditampilkan di terminal. Instalasi berulang tidak mengganti kata sandi atau mengaktifkan kembali akun yang dinonaktifkan.

Untuk mengganti kata sandi akun awal, jalankan `php database.php reset admin`, `php database.php reset pakar` atau `php database.php reset mahasiswa`. Periksa username lalu ketik YA. Sesi lama akun itu berakhir. Perintah ini hanya berlaku untuk akun awal aktif dengan peran asli. Jangan gunakan akun bersama untuk data pribadi. Nonaktifkan akun awal yang tidak diperlukan setelah menyiapkan akun pengelola pribadi.

Pendaftaran publik selalu membuat akun mahasiswa. Untuk memberikan akses khusus kepada pengguna lain, jalankan `php database.php akun` dari terminal atau gunakan menu Pengguna. Verifikasi identitas pengguna terlebih dahulu. Batasi akses ke terminal dan server database.

Muat ulang halaman. Admin dapat menetapkan peran pakar lewat Pengguna, menonaktifkan akun lain, mengelola daftar fakultas, artikel dan berita, serta mengunduh rekap mingguan CSV. Tanggal laporan menggunakan UTC. Pakar dapat meninjau pemetaan, mengedit pernyataan, ambang, dan saran. Pemetaan serta bobot dibuat tetap mengikuti makalah. Mahasiswa dapat melihat riwayatnya sendiri. Peran admin dan rincian izin mengikuti desain proyek dan merupakan keputusan implementasi.

## Data dan aturan versi 13

Instalasi baru dan pembaruan memakai migrasi yang sama. Isi awal mencakup 21 gejala, 4 bobot frekuensi, 3 kelompok, 15 interval, 5 saran umum, dan 15 saran khusus. Menu Basis pengetahuan memperlihatkan hubungan gejala, interval dan kode saran. Saran dan isi artikel bersifat edukatif. Pakar harus meninjau redaksi dan ambang sebelum penerapan di kampus.

Pilihan suasana hati di beranda ditangani di browser, tidak disimpan dan tidak memengaruhi perhitungan. Riwayat lama menampilkan saran yang tersedia saat skrining tersebut dilakukan. Admin dapat memasukkan daftar fakultas kampus yang benar di Data master. Pilihan fakultas saat registrasi bersifat opsional. Tidak ada hasil skrining fiktif.

## Cara memeriksa inferensi

Uji dengan `php database.php
php tests/inference.php` pada basis data yang baru diimpor sebelum ambang diedit. Masukkan bobot berikut dari G001 hingga G021 untuk mereplikasi audit Tabel 7. Delapan gejala yang tidak disebut pada contoh diberi nol hanya dalam kasus uji. Formulir mengharuskan semua jawaban terisi.

```text
1 1 0 0 0 1 0 1 1 1 2 2 1 2 3 0 0 2 1 0 0
```

Setiap gejala dengan bobot positif memenuhi salah satu kondisi OR kelompoknya. Kelompok tanpa kecocokan tetap ditampilkan dengan skor nol. Skor setiap kelompok adalah dua kali jumlah tujuh bobot. Mesin memilih ambang minimum tertinggi yang terpenuhi. Hasil awal adalah stres 22 (Berat), depresi 4 (Normal), kecemasan 12 (Normal). Mengubah G002 menjadi 3 menghasilkan kecemasan 16 (Ringan). Skor bukan persentase. Perubahan aturan tidak menghitung ulang riwayat.

## Batas penggunaan

Redaksi pertanyaan dikembangkan dari ringkasan gejala. Periode dua minggu mengikuti desain lama. Saran per tingkat disusun untuk edukasi karena daftar solusi lengkap tidak tersedia. Minta pakar memeriksa instrumen, ambang dan saran sebelum penggunaan nyata. UAT dan angka validasi dalam makalah hanya berlaku untuk penelitian asal.

Data jawaban dan salinan aturan tersimpan di MySQL tanpa enkripsi tingkat aplikasi dan tanpa penghapusan otomatis. Sebelum memakai data nyata, tetapkan persetujuan dan retensi, amankan akses serta cadangan, aktifkan HTTPS, tambahkan pembatasan percobaan login dan lakukan uji keamanan. Server bawaan PHP hanya untuk pengembangan lokal.
