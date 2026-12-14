## Perubahan database Ruang Pulih

- Gunakan php database.php install dan mesin migrasi di migrations.php. Pertahankan bagian awal schema.sql sebelum penanda migrasi otomatis. Setelah menambahkan migrasi, jalankan php database.php schema dan sertakan hasil schema.sql lengkap dalam commit. Uji dengan php tests/schema.php.
- Tambahkan berkas baru migrations/NNNN_nama.sql untuk setiap perubahan struktur atau data acuan. Lanjutkan nomor terbesar tanpa celah. Jangan mengubah, menghapus atau menomori ulang migrasi yang sudah dipublikasikan.
- Gunakan satu pernyataan SQL per berkas. Pertahankan data akun, skrining, konten, dan perubahan pakar. Jangan mengimpor ulang schema.sql untuk memperbarui instalasi.
- Uji instalasi baru, upgrade dari versi sebelumnya, pemanggilan kedua tanpa perubahan, serta tests/inference.php pada basis data uji. Jangan commit konfigurasi lokal, kredensial atau dump pengguna.
