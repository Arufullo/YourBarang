# YourBarang

Forum barang hilang dan temuan kampus berbasis Laravel, Blade, dan Bootstrap. Tampilan, ikon, dan data contoh diadaptasi dari [demo YourBarang](https://github.com/Arufullo/YourBarang/tree/583470fb829b70c1101518aecfccca98a650dcfa).

## Jalankan secara lokal

Jalankan perintah dari folder yang berisi `artisan`. Gunakan MySQL dan PHP 8.5 dengan ekstensi `pdo_mysql`, `mbstring`, `fileinfo`, serta ekstensi yang diminta Composer. Pastikan PHP dan Composer tersedia di PATH. Aset CSS sudah tersedia di `public/assets`.

Jika `vendor` belum ada, jalankan `composer install`. Jika `.env` belum ada, salin `.env.example` ke `.env` dan jalankan `php artisan key:generate`.

Nyalakan MySQL. Buat database aplikasi dari klien MySQL dengan akun yang memiliki izin membuat database.

```sql
CREATE DATABASE IF NOT EXISTS yourbarang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Atur `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` di `.env`. Gunakan akun MySQL yang punya izin membuat dan mengelola tabel pada database aplikasi.

```sh
php artisan migrate
php artisan serve
```

Buka `http://localhost:8000`. Beranda dan Barang Ketemu dapat dibuka tanpa akun.

## Coba serah terima

1. Daftarkan dua akun. Dengan akun penemu, buat laporan **Temuan**. Opsional, jalankan `php artisan yourbarang:demo penemu@example.test` untuk menambahkan 10 laporan **Hilang** dan 10 laporan **Temuan** ke akun penemu yang sudah terdaftar.
2. Dengan akun pencari, buka laporan **Temuan**, kirim klaim, dan bila ada pilih laporan **Hilang** milik sendiri sebagai pasangan.
3. Masuk sebagai penemu, lalu setujui klaim melalui **Dashboard**. Ajukan jadwal dan setujui usul tersebut dari akun pihak lain.
4. Konfirmasikan serah terima dari masing-masing akun pada jadwal yang sama. Kedua laporan terkait muncul di **Barang Ketemu** setelah konfirmasi kedua. Dashboard menyimpan riwayat dan notifikasi.
5. Untuk menguji arsip, buat akun admin melalui pendaftaran biasa, lalu jalankan `php artisan yourbarang:admin admin@example.test`. Masuk sebagai admin, buka **Dashboard → Kelola Barang Ketemu**, isi alasan pengarsipan, dan pilih **Arsipkan**.

Pengarsipan otomatis nonaktif dengan `YOURBARANG_ARCHIVE_AFTER_DAYS=0`. Untuk menerapkan masa tayang, tetapkan durasi dalam hari di `.env` dan jalankan scheduler Laravel dengan `php artisan schedule:work`.

## Data contoh

Setelah migrasi, jalankan `php artisan db:seed` untuk menambahkan 20 laporan aktif ke akun Pelapor Demo. Menjalankan seeder lagi dengan akun yang sama tidak menggandakan laporan contoh.

## Pengujian

Siapkan database MySQL khusus pengujian dan berikan akun MySQL yang dipakai oleh pengujian izin mengelola tabel di sana. Pengujian membuat ulang tabel dalam database ini.

```sql
CREATE DATABASE IF NOT EXISTS yourbarang_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```sh
php artisan test
```
