# Ruang Pulih

![Beranda Ruang Pulih](docs/beranda.webp)

Aplikasi skrining kesehatan mental mahasiswa berbasis aturan (rule-based) dari makalah Wahyuni dan Winarso (2022). Dibangun dengan PHP native 8.1+, PDO MySQL, MySQL 8 atau MariaDB, dan JavaScript tanpa framework.

Hasil skrining bukan diagnosis medis. Sebelum dipakai di kampus, pakar perlu meninjau instrumen, ambang, dan saran.

## Pasang di XAMPP

Aktifkan Apache dan MySQL. Dari folder proyek di CMD jalankan:

```bat
git pull --ff-only origin main
php database.php install
```

Jika PHP belum ada di PATH, gunakan `C:\xampp\php\php.exe database.php install`. Setelah perintah selesai, buka [halaman masuk](http://localhost/sistem_kesehatan_mental/public/#/masuk).

Perintah install menampilkan kata sandi acak untuk tiga akun awal **sekali**, lalu tidak dapat ditampilkan lagi. Simpan di pengelola kata sandi.

| Peran | Username awal | Fungsi |
|---|---|---|
| Admin | admin | Kelola pengguna, data master fakultas, artikel dan berita, serta laporan agregat |
| Pakar | pakar | Tinjau gejala, ambang, saran khusus dan umum, serta artikel pengetahuan |
| Mahasiswa | mahasiswa | Skrining mandiri dan riwayat pribadi |

Pendaftaran publik selalu membuat akun mahasiswa. Jika username awal sudah dipakai, akun lama tidak diubah dan username alternatif ditampilkan di terminal.

## Instalasi dengan PHP 8.1 atau lebih baru

Aktifkan MySQL. Cadangkan database lama sebelum pembaruan. PHP CLI memerlukan ekstensi `pdo_mysql`.

```bat
cd /d C:\xampp\htdocs\sistem_kesehatan_mental
C:\xampp\php\php.exe database.php install
```

Jika PHP ada di PATH, cukup gunakan `php database.php install`. Perintah ini membuat database `ruang_pulih` jika belum ada, memasang semua migrasi, memulihkan baris acuan yang hilang tanpa mengganti nilai lama, mengaktifkan tiga akun awal, lalu menampilkan versi PHP, server, dan jumlah baris setiap tabel.

Gunakan `php database.php update` untuk mengambil kode terbaru dari GitHub lalu menjalankan instalasi ulang. Perintah ini membutuhkan Git pada branch main dan berhenti jika `git pull --ff-only` gagal. Untuk ZIP, perbarui sumber secara manual dan pertahankan `config.local.php`.

Alternatif untuk database **kosong** adalah impor tunggal `mysql -u root -p < schema.sql`. File ini memuat seluruh struktur, data acuan, dan riwayat migrasi. Setelah impor, jalankan `php database.php install` untuk mengaktifkan akun awal dan mengatur koneksi aplikasi. Jangan impor ulang ke database yang sudah berisi data.

Pada XAMPP standar, program memakai root lokal tanpa kata sandi hanya untuk pemasangan dan migrasi. Akun terbatas untuk aplikasi disimpan di `config.local.php` saat pertama kali diperlukan. Jika PHP tidak ditemukan, gunakan `set "PHP_EXE=D:\xampp\php\php.exe"`. Untuk akun administrator database khusus, atur `DB_ADMIN_USER` dan `DB_ADMIN_PASSWORD` di lingkungan proses. Jangan simpan rahasia dalam repositori. Untuk server atau port khusus atur `DB_HOST`, `DB_PORT`, `DB_USER`, `DB_PASSWORD`, atau `DB_SOCKET`.

### Cara kerja pembaruan

- Cadangkan database sebelum pembaruan. Program tidak membuat cadangan otomatis.
- Hanya basis data kosong yang diisi dari `schema.sql`. Database yang sudah ada tidak pernah diimpor ulang. Akun, skrining, konten, dan perubahan pakar tetap dipertahankan.
- Install ulang juga memberi hak DELETE kepada akun aplikasi di `config.local.php`, karena fitur hapus membutuhkannya.
- Tabel `schema_migrations` mencatat nama berkas, checksum SHA-256, dan waktu selesai (UTC). Pemanggilan berikutnya hanya memproses migrasi baru. Kunci MySQL mencegah dua pemasangan berjalan bersamaan.
- Setiap perubahan struktur atau data acuan ditambahkan sebagai satu berkas di `migrations`, misalnya `0019_nama_perubahan.sql`, dengan satu pernyataan SQL. Jalankan `php database.php schema` untuk menyusun ulang `schema.sql`, lalu `php tests/schema.php` untuk memverifikasi.
- Jika checksum berbeda, pulihkan berkas asli dari Git. Jika `applied_at` kosong, hentikan pembaruan dan periksa hasil SQL, karena MySQL dapat menyimpan perubahan struktur meskipun proses terputus.

## Akses melalui XAMPP lokal

1. Simpan proyek lengkap termasuk `.htaccess` di `htdocs/sistem_kesehatan_mental`.
2. Aktifkan Apache dan MySQL di XAMPP (PHP 8.1 atau lebih baru, AllowOverride All). Buka http://localhost/sistem_kesehatan_mental/.
3. Jika aplikasi meminta penyiapan database, klik **Siapkan database lokal** sekali. Fitur ini hanya tersedia dari localhost, port 3306, dengan konfigurasi awal XAMPP, dan saat folder proyek dapat ditulis Apache. Proses hanya memasang `schema.sql` jika database belum ada, lalu membuat akun MySQL khusus aplikasi yang kredensialnya disimpan di `config.local.php`. Jangan bagikan file tersebut.
4. Jika MySQL memakai kata sandi khusus atau port berbeda, gunakan konfigurasi manual di bawah.

Gunakan cara ini hanya di komputer sendiri. Jangan membuka akses jaringan ke XAMPP.

## Konfigurasi manual

1. Aktifkan ekstensi PHP `pdo_mysql` dan pastikan PHP dapat menyimpan sesi. Impor `schema.sql` ke database baru dengan `mysql -u root -p < schema.sql`, lalu jalankan `php database.php install` untuk mengaktifkan akun awal.
2. Buat akun khusus aplikasi di MySQL. Ganti kata sandi contoh sebelum menjalankan perintah ini.

```sql
CREATE USER 'ruang_pulih'@'localhost' IDENTIFIED BY 'GANTI_DENGAN_RAHASIA_UNIK';
GRANT SELECT, INSERT, UPDATE, DELETE ON ruang_pulih.* TO 'ruang_pulih'@'localhost';
```

3. Atur variabel lingkungan proses PHP, lalu jalankan server. Contoh untuk Bash:

```bash
export DB_HOST=127.0.0.1 DB_PORT=3306 DB_USER=ruang_pulih
read -rs -p 'Password MySQL ' DB_PASSWORD
export DB_PASSWORD
php tests/inference.php
php -S 127.0.0.1:8000 -t public
```

Buka http://127.0.0.1:8000/. Untuk Apache atau XAMPP, arahkan DocumentRoot hanya ke folder `public`. Jangan publikasikan direktori induk.

## Peran dan wewenang

- **Mahasiswa** mendaftar sendiri, mengisi skrining, melihat riwayat pribadi, dan mengubah nama serta kata sandinya.
- **Pakar** meninjau dan mengubah pernyataan gejala, ambang diagnosis per kelompok, saran khusus per kelompok dan tingkat, serta saran umum per tingkat. Pakar juga dapat menambah, mengubah, dan menghapus artikel rubrik pengetahuan.
- **Admin** mengelola akun (peran dan status aktif), data master fakultas, artikel pengetahuan dan berita, serta mengunduh rekap mingguan CSV.

Perubahan pakar dan admin tercatat di Riwayat revisi atau Riwayat aktivitas beserta jenis aksinya (tambah, ubah, hapus).

Peran pakar dapat diberikan kepada akun mahasiswa melalui menu Pengguna oleh admin, atau dari terminal dengan `php database.php akun`. Verifikasi identitas pengguna terlebih dahulu.

Untuk mengganti kata sandi akun awal dari terminal, jalankan `php database.php reset admin`, `php database.php reset pakar`, atau `php database.php reset mahasiswa`. Perintah ini meminta konfirmasi YA dan mengakhiri semua sesi akun tersebut.

## Data dan aturan

Isi awal mencakup 21 gejala, 4 bobot frekuensi, 3 kelompok (Stres, Depresi, Gangguan kecemasan), 15 interval ambang, 5 saran umum, dan 15 saran khusus. Menu Basis pengetahuan memperlihatkan hubungan gejala, interval, dan kode saran.

Instrumen tetap 21 butir dengan 7 butir per kelompok sesuai makalah. Karena itu gejala tidak dapat ditambah atau dihapus dari antarmuka; pakar hanya mengubah pernyataannya. Skor kelompok adalah dua kali jumlah bobot tujuh butirnya. Skor bukan persentase. Perubahan ambang hanya berlaku untuk skrining baru; riwayat lama tetap menampilkan hasil yang dihitung saat skrining dilakukan.

Pilihan suasana hati di beranda hanya ditampilkan di browser. Pilihan itu tidak disimpan dan tidak memengaruhi perhitungan. Admin dapat memasukkan daftar fakultas kampus yang benar di Data master. Pilihan fakultas saat registrasi bersifat opsional.

## Cara memeriksa inferensi

Jalankan `php tests/inference.php` pada database yang baru dipasang sebelum mengubah ambang. Masukkan bobot berikut dari G001 hingga G021 untuk mereproduksi contoh Tabel 7 makalah:

```text
1 1 0 0 0 1 0 1 1 1 2 2 1 2 3 0 0 2 1 0 0
```

Hasil yang diharapkan: stres 22 (Berat), depresi 4 (Normal), kecemasan 12 (Normal). Mengubah G002 menjadi 3 menghasilkan kecemasan 16 (Ringan).

## Batas penggunaan

Redaksi pertanyaan disusun dari ringkasan gejala, dan periode dua minggu mengikuti desain makalah. Saran per tingkat bersifat edukatif. Pakar perlu memeriksa instrumen, ambang, dan saran sebelum penggunaan nyata.

Jawaban dan salinan aturan tersimpan di MySQL tanpa enkripsi tingkat aplikasi dan tanpa penghapusan otomatis. Sebelum menyimpan data mahasiswa sungguhan, tetapkan persetujuan dan masa simpan data, batasi akses dan cadangan, aktifkan HTTPS, tambahkan pembatasan percobaan masuk, dan lakukan uji keamanan. Server bawaan PHP hanya untuk pengembangan lokal.
