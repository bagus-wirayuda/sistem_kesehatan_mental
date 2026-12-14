## Perubahan database Ruang Pulih

- Gunakan database.cmd dan mesin migrasi di migrations.php untuk setiap pembaruan basis data. Pertahankan schema.sql sebagai skema awal agar instalasi lama dan baru mengikuti urutan migrasi yang sama.
- Tambahkan berkas baru migrations/NNNN_nama.sql untuk setiap perubahan struktur atau data acuan. Lanjutkan nomor terbesar tanpa celah. Jangan mengubah, menghapus atau menomori ulang migrasi yang sudah dipublikasikan.
- Gunakan satu pernyataan SQL per berkas. Pertahankan data akun, skrining, konten, dan perubahan pakar. Jangan mengimpor ulang schema.sql untuk memperbarui instalasi.
- Uji instalasi baru, upgrade dari versi sebelumnya, pemanggilan kedua tanpa perubahan, serta tests/inference.php pada basis data uji. Jangan commit konfigurasi lokal, kredensial atau dump pengguna.
