# Pembagian modul KosLink

Dua bagian kode membentuk satu aplikasi. Tabel ini menjabarkan tanggung jawab dari dokumen perencanaan. Gunakan akun Git masing-masing untuk meninjau, menguji, dan mengirim perubahan.

## Labao Leandro Farei · L200240260

| Tugas | Berkas utama |
| --- | --- |
| Registrasi, login, profil, aktivasi owner dan CRUD pengguna | `AccountController.php`, `User.php`, halaman `auth`, `account`, `manage/users` |
| Hak akses mahasiswa, owner dan admin | `app/Http/Middleware/Access.php`, `bootstrap/app.php` |
| CRUD fasilitas, diskon dan komisi | `SettingsController.php`, `Facility.php`, `Rate.php`, halaman `manage/settings` |
| Tes fitur akun dan fasilitas | `tests/Feature/AkunFasilitasTest.php` |

Coba daftarkan owner lalu aktifkan melalui akun admin. Pastikan mahasiswa tidak dapat masuk ke halaman pengelolaan. Tambah dan ubah fasilitas dari menu Pengaturan.

## Panji Romadoni · L200240272

| Tugas | Berkas utama |
| --- | --- |
| CRUD kos, kamar, ketersediaan dan verifikasi | `ManagementController.php`, `Property.php`, `Room.php`, halaman `manage/properties`, `manage/property` dan `manage/room` |
| Pencarian, detail dan favorit | `CatalogController.php`, halaman `catalog`, `property`, `favorite` dan gambar contoh |
| Pesanan, periode sewa dan pembayaran | `BookingController.php`, `Booking.php`, `app/Services/Payments.php`, `routes/console.php`, halaman `orders` dan `order` |
| Tes fitur kos dan pemesanan | `tests/Feature/KosPemesananTest.php` |

Coba tambahkan kos beserta kamar, setujui pengajuan melalui akun admin, simpan favorit dan pesan kamar. Periksa bahwa kamar yang sudah dipesan tidak dapat dipesan dua kali.

## Tanggung jawab bersama

Berkas bersama dikirim melalui cabang Labao satu kali untuk menghindari duplikasi. Keduanya meninjau migrasi dan seeder, rute web, tampilan utama, dashboard, laporan, konfigurasi Composer serta dokumentasi. Panji menghubungkan data fasilitas ke kos dan transaksi ke laporan.

- Controller ada di `app/Http/Controllers`, model di `app/Models`, dan halaman di `resources/views`.
- Coba transaksi simulasi. Cocokkan total bayar mahasiswa, komisi admin, dan pendapatan pemilik pada CSV.
- Jalankan `composer test` setelah instalasi pada cabang lengkap. Tes menggunakan SQLite dalam memori sesuai `phpunit.xml`.
- Simpan data pribadi dan kredensial di luar Git. Gunakan `.env.example` sebagai contoh konfigurasi.
