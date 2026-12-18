# Kedai Kopi Senja — Sistem Informasi Kasir

**Demo online:** https://agum-tugas.infinityfree.io/kedai_kopi_senja/

Repository tugas Pertemuan 14 — Pemrograman Berbasis Web.

Project PHP Native + MySQL untuk tugas Pertemuan 14.

## Cara paling praktis menjalankan (XAMPP)
1. Ekstrak folder `kedai_kopi_senja` ke `C:\xampp\htdocs\pbw2\kedai_kopi_senja`.
2. Jalankan Apache dan MySQL di XAMPP.
3. Buka `http://localhost/pbw2/kedai_kopi_senja/install.php`.
4. Tunggu sampai muncul pesan **Instalasi berhasil!**. Installer otomatis membuat database `kedai_kopi_senja`, seluruh tabel, akun demo, dan menu awal. Tidak perlu import SQL melalui phpMyAdmin.
5. Klik tombol **Buka halaman login**.
6. Setelah berhasil login, hapus file `install.php` dari folder project.

## Akun demo
Semua password: `password`.

| Role | Username | Password |
|---|---|---|
| Owner | owner | password |
| Admin | admin | password |
| Kasir | kasir | password |

## Fitur
- Login dan pembatasan hak akses Owner, Admin, Kasir.
- CRUD menu, harga, stok, dan upload gambar.
- Transaksi multi-item dengan subtotal dan total otomatis.
- Validasi stok di server, transaksi database dengan commit/rollback, dan row lock.
- Stok otomatis berkurang dan perubahan tercatat di `stock_logs`.
- Riwayat transaksi, detail nota, dan cetak struk (`window.print()`).
- Laporan penjualan berdasarkan rentang tanggal.
- Manajemen akun pengguna (Owner).

## Struktur folder
- `install.php` — instalasi otomatis database dan akun demo.
- `index.php` — aplikasi utama.
- `config.php` — koneksi PDO MySQL.
- `database.sql` — skema database untuk instalasi manual (opsional).
- `assets/app.js` — kalkulasi transaksi multi-item.
- `assets/style.css` — tampilan responsif.
- `uploads/` — penyimpanan gambar menu.

## Konfigurasi MySQL
Default XAMPP: host `localhost`, user `root`, password kosong. Jika konfigurasi MySQL kamu berbeda, sesuaikan nilai `$dbUser` dan `$dbPass` pada `install.php`, serta `$user` dan `$pass` pada `config.php`.

Catatan: project ini dibuat untuk pembelajaran/lokal. Hapus `install.php` setelah instalasi dan ganti password demo sebelum digunakan lebih lanjut.


## Tampilan kasir (POS)
Halaman `Transaksi Kasir` menggunakan pola POS dua panel:
- Katalog menu bergambar di sebelah kiri.
- Pencarian nama menu dan filter kategori.
- Klik kartu menu untuk menambahkan item ke keranjang.
- Keranjang di sebelah kanan dengan kontrol tambah, kurang, dan hapus.
- Total dihitung otomatis di browser.
- Server tetap memvalidasi stok dan menyimpan transaksi secara atomik.

Foto menu contoh dimuat dari sumber gambar eksternal sehingga perlu koneksi internet. Untuk penggunaan lokal/offline, unggah foto menu sendiri dari halaman Manajemen Menu; foto tersebut disimpan di folder `uploads/`. Jika foto eksternal tidak dapat dimuat, aplikasi menampilkan gambar pengganti.


## Navigasi dan tampilan responsif
- Navigasi utama menggunakan navbar horizontal di bagian atas.
- Pada layar kecil, navigasi berubah menjadi tombol menu hamburger.
- Logo aplikasi tersedia di `assets/logo.svg`.
- Layout dashboard, tabel, formulir, dan halaman POS menyesuaikan ukuran layar desktop, tablet, dan ponsel.


## Menambahkan gambar menu menggunakan link
Pada halaman Manajemen Menu, isi kolom **Link Gambar (URL)** dengan alamat langsung ke file gambar, misalnya URL yang berakhiran `.jpg`, `.png`, atau `.webp`. URL harus menggunakan `http://` atau `https://` dan maksimal 255 karakter. Alternatifnya, gambar tetap bisa diunggah dari komputer seperti sebelumnya. Jika kedua pilihan diisi, URL yang dipakai. Gambar dari URL eksternal membutuhkan koneksi internet dan dapat gagal tampil jika situs sumber memblokir hotlink atau menghapus gambarnya.


## Repository GitHub
File `config.php` sengaja tidak disertakan karena berisi kredensial database. Gunakan `config.example.php` sebagai contoh, salin menjadi `config.php`, lalu isi kredensial database milik sendiri. Jangan commit atau membagikan `config.php`.

## Teknologi
- PHP Native
- MySQL
- HTML, CSS, JavaScript
- PDO untuk koneksi database

## Catatan keamanan
Akun demo pada project ini ditujukan untuk pengujian tugas. Ganti password akun sebelum penggunaan nyata. Jangan menyimpan password database, token, atau kredensial hosting di repository publik.
