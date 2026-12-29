# KosLink

KosLink membantu mahasiswa memilih dan menyewa kamar di sekitar Universitas Muhammadiyah Surakarta. Proyek ini menggunakan Laravel 13, PHP, Blade, Tailwind CSS 4 dan JavaScript, dengan dukungan MySQL serta SQLite. Zona waktu aplikasi adalah Asia/Jakarta.

![Beranda KosLink](docs/beranda.jpg)

## Menjalankan salinan lokal di Windows

Gunakan versi lengkap yang sudah menggabungkan modul akun dan pemesanan. Buka **Jalankan-KosLink.cmd** di Windows. Buka [KosLink](http://127.0.0.1:8787) jika peramban belum tampil. Biarkan jendela server tetap terbuka. Tekan Ctrl+C untuk berhenti.

Jika mengunduh arsip, ekstrak semua berkas terlebih dahulu. Instal PHP 8.4.1 atau lebih baru yang kompatibel dengan composer.lock, beserta Composer 2. Pastikan ekstensi **PDO, pdo_sqlite, pdo_mysql, intl, mbstring, openssl, curl, fileinfo, DOM, XML, zip dan gd** aktif. Untuk demo SQLite di Windows, jalankan **Jalankan-KosLink.cmd**. Saat berkas `.env` belum ada, skrip membuat konfigurasi SQLite, kunci aplikasi, tabel dan data contoh. Instalasi pertama dari ZIP memerlukan internet untuk Composer.

## Akun demo lokal

Semua akun berikut menggunakan kata sandi `KosLink123!`. Data, harga, alamat, nomor telepon, nama dan foto merupakan contoh untuk pengujian. Jangan memakai data sungguhan di lingkungan demo.

| Peran | Email | Alur yang dapat dicoba |
| --- | --- | --- |
| Mahasiswa | mahasiswa@koslink.test | Cari kos, gunakan filter, simpan favorit, pesan dan periksa bukti pembayaran |
| Pemilik | owner@koslink.test | Kelola kos dan kamar, kirim perubahan, lihat penyewa dan pendapatan |
| Admin | admin@koslink.test | Aktifkan akun, periksa pengajuan, kelola fasilitas, atur promo dan unduh laporan |

Data awal mencakup sembilan kos dan 27 kamar. Gunakan menu profil untuk keluar sebelum mencoba peran lain. Jika mendaftar sebagai pemilik, masuk sebagai admin, buka **Pengguna**, pilih **Edit & aktifkan**, centang **Akun aktif**, lalu simpan.

## Instalasi dengan MySQL

1. Siapkan PHP dan Composer. Buat basis data kosong bernama `koslink` pada MySQL, misalnya lewat phpMyAdmin. Siapkan pengguna yang mempunyai hak untuk mengelola tabel di basis data itu.
2. Dari folder yang berisi `artisan`, jalankan perintah berikut untuk salinan baru.

```sh
composer install
php -r "if (!file_exists('.env')) copy('.env.example', '.env');"
php artisan key:generate
```

3. Atur `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE=koslink`, `DB_USERNAME` dan `DB_PASSWORD` dalam `.env`. Saat beralih dari salinan SQLite, tambahkan juga variabel MySQL yang belum ada. Pertahankan kunci aplikasi saat beralih di instalasi lama. Perubahan koneksi tidak memindahkan data lama.
4. Jalankan perintah berikut dan buka [http://127.0.0.1:8787](http://127.0.0.1:8787).

```sh
php artisan config:clear
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8787
```

CSS siap pakai sudah disertakan di `public/css/app.css`. Untuk mengubah tampilan, sunting `resources/css/app.css` atau templat di `resources/views`, lalu gunakan Node.js dan jalankan `npm ci` serta `npm run build`. Font dan ikon dimuat dari folder public.

## Pemesanan dan pembayaran

- Hanya kos yang disetujui dengan pemilik aktif dan kamar tersedia yang masuk pencarian. Data lama tetap tayang selama usulan perubahan ditinjau admin. Kamar dan tarif dapat dikelola tersendiri oleh pemilik.
- Pilih kamar, tanggal masuk hingga 90 hari ke depan dan durasi 1–12 bulan. Kamar ditahan selama 60 menit setelah pesanan dibuat. Setiap kamar menerima satu sewa sampai akhir masa sewa, termasuk jika masa sewa baru dimulai pada tanggal mendatang. Pesanan gagal, batal atau kedaluwarsa melepaskan kamar.
- Total dihitung dari tarif bulanan dikali durasi, dikurangi diskon. Komisi dihitung dari total setelah diskon. Tarif awal diskon 0% dan komisi 5%. Pengaturan baru hanya berlaku untuk pesanan berikutnya. Pendapatan dan komisi dihitung dari transaksi lunas.
- `PAYMENT_DRIVER=local` menyediakan simulasi berhasil atau gagal untuk lingkungan lokal dan pengujian. Tidak ada pemindahan uang. Periksa status melalui **Pesanan Saya** dan ikon lonceng. Pemilik serta admin dapat melihat transaksi dan mengunduh CSV berdasarkan tanggal pemesanan dan status.
- Untuk mencoba [Midtrans Snap Sandbox](https://docs.midtrans.com/docs/snap-snap-integration-guide), isi `PAYMENT_DRIVER=midtrans` dan `MIDTRANS_SERVER_KEY` dengan Server Key sandbox dari akun pengembang. Atur `APP_URL` sesuai alamat aplikasi, jalankan `php artisan config:clear` dan buat **pesanan baru**. Koneksi internet dan sertifikat CA yang valid diperlukan. Halaman pembayaran dibuka melalui pengalihan Snap. Tombol **Periksa status pembayaran** meminta [status langsung dari Midtrans](https://docs.midtrans.com/reference/get-transaction-status). Konfirmasi memeriksa kode pesanan, nominal dan status dari server.
- Jalankan `php artisan schedule:work` di terminal kedua selama menguji agar status diperiksa tiap menit. Untuk pemeriksaan sekali pakai, jalankan `php artisan koslink:sync`. Mode ini memakai permintaan status berkala. Integrasi transaksi nyata dan pengembalian dana belum disediakan.

## Pengujian dan struktur

Jalankan `composer test` untuk pengujian fitur menggunakan SQLite dalam memori. Gunakan terminal tanpa variabel DB eksternal agar phpunit.xml dapat memilih database pengujian. Pengujian menggunakan migrasi ulang. Gunakan hanya basis data khusus uji jika mengganti koneksi PHPUnit. Sebanyak 12 skenario dengan 133 pemeriksaan telah dijalankan di SQLite dan MySQL 8.4. API Midtrans diuji dengan respons tiruan.

| Lokasi | Isi |
| --- | --- |
| `routes/web.php` | Halaman, aksi dan pembatasan peran |
| `app/Http/Controllers` | Akun, katalog, transaksi dan pengelolaan |
| `app/Models` | Relasi, tarif, ketersediaan dan status sewa |
| `app/Services/Payments.php` | Pembayaran lokal serta Midtrans Sandbox |
| `database/migrations` dan `database/seeders` | Struktur basis data dan contoh lokal |
| `resources/views` | Halaman Blade |
| `tests/Feature/` | Pengujian fitur dan hak akses |

## Pengembangan bersama

Lihat [pembagian modul dan panduan pengujian](docs/PEMBAGIAN.md).

Kerangka awal berasal dari [repositori KosLink](https://github.com/Protec273/Koslink) pada revisi `fb05680`. Versi ini memakai Blade sesuai dokumen perencanaan. Pembagian modul dalam panduan mencakup autentikasi, pengguna, pemilik dan fasilitas untuk Labao Leandro Farei, serta kos, kamar, pencarian, favorit, pemesanan dan pembayaran untuk Panji Romadoni. Dashboard, basis data, integrasi dan pengujian menjadi tanggung jawab bersama dalam rencana tersebut.

Simpan `.env`, kunci Midtrans, berkas SQLite, unggahan dan log di luar Git. Sertakan `.env.example`, kode sumber dan berkas lock. Jangan membuka server demo ke internet. Sebelum memakai layanan publik, ganti akun contoh, gunakan konfigurasi produksi dengan HTTPS, batasi document root ke folder `public`, dan lakukan pengujian integrasi dengan kredensial resmi.

Ilustrasi dan gambar kamar dibuat untuk demonstrasi. Lisensi Plus Jakarta Sans dan Lucide tersedia di `public/fonts/OFL.txt` dan `public/images/lucide-license.txt`.
