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

## Login Google

Buat OAuth Client ID bertipe **Web application** di [Google Auth Platform](https://console.cloud.google.com/auth/clients). Tambahkan URI callback aplikasi ke **Authorized redirect URIs**, misalnya `http://localhost:8000/auth/google/callback` untuk lokal atau `https://domain-aplikasi/auth/google/callback` untuk server. Saat aplikasi Google berstatus **Testing**, tambahkan akun penguji ke daftar **Test users**.

Isi `GOOGLE_CLIENT_ID` dan `GOOGLE_CLIENT_SECRET` di `.env` server. Setel `GOOGLE_REDIRECT_URI` ke URI yang persis sama dengan yang terdaftar, atau kosongkan untuk memakai `APP_URL` diikuti `/auth/google/callback`. Jalankan `php artisan migrate` lalu perbarui cache konfigurasi jika dipakai. Jaga rahasia OAuth di konfigurasi server.

Tombol **Lanjutkan dengan Google** tampil di Masuk dan Daftar setelah konfigurasi terisi. Pemilik akun lama dapat masuk dengan kata sandi, membuka **Aktivitas Saya → Akun Google**, lalu menghubungkan akun Google yang memakai email sama. Akun Google baru mendapat peran pengguna biasa. Akun yang dihubungkan tetap memakai peran dan data sebelumnya.

## Coba serah terima

1. Daftarkan dua akun. Dengan akun penemu, buat laporan **Temuan**. Opsional, jalankan `php artisan yourbarang:demo penemu@example.test` untuk menambahkan 10 laporan **Hilang** dan 10 laporan **Temuan** ke akun penemu yang sudah terdaftar.
2. Dengan akun pencari, buka laporan **Temuan**, kirim klaim, dan bila ada pilih laporan **Hilang** milik sendiri sebagai pasangan.
3. Masuk sebagai penemu, lalu setujui klaim melalui **Dashboard**. Ajukan jadwal dan setujui usul tersebut dari akun pihak lain.
4. Konfirmasikan serah terima dari masing-masing akun pada jadwal yang sama. Kedua laporan terkait muncul di **Barang Ketemu** setelah konfirmasi kedua. Dashboard menyimpan riwayat dan notifikasi.
5. Untuk menguji arsip, buat akun admin melalui pendaftaran biasa, lalu jalankan `php artisan yourbarang:admin admin@example.test`. Masuk sebagai admin, buka **Dashboard → Kelola Barang Ketemu**, isi alasan pengarsipan, dan pilih **Arsipkan**.

Pengarsipan otomatis nonaktif dengan `YOURBARANG_ARCHIVE_AFTER_DAYS=0`. Untuk menerapkan masa tayang, tetapkan durasi dalam hari di `.env` dan jalankan scheduler Laravel dengan `php artisan schedule:work`.

## Data contoh

Setelah migrasi, jalankan `php artisan db:seed` untuk menambahkan 20 laporan aktif ke akun Pelapor Demo. Menjalankan seeder lagi dengan akun yang sama tidak menggandakan laporan contoh.

## Saran pasangan dan pencarian foto

Migrasi terbaru menyiapkan indeks pencocokan. **Saran Pasangan** di Aktivitas Saya langsung mencocokkan laporan aktif berdasarkan jenis, kategori, area, dan tanggal, termasuk laporan tanpa foto. Pasangan berarea sama menghasilkan satu notifikasi per pemilik. Gunakan **Kemiripan** untuk mengurutkan ulang dengan teks, foto jika tersedia, dan data kejadian. Kartu menampilkan area, selisih tanggal, serta kata yang sama dan kemiripan foto bila ada. Pemilik tetap memeriksa barang dan mengikuti proses klaim.

Pencarian menerima satu foto utama dan maksimal dua foto tambahan dari barang yang sama. Peringkat beberapa foto menggabungkan kemiripan tertinggi (65%) dan rata-rata kemiripan seluruh foto (35%). Foto pencarian diproses sementara. Selama 15 menit, sesi menyimpan vektor pencarian dan pratinjau kecil foto utama.

Pasang Python 3.11+ dan jalankan perintah berikut dari direktori aplikasi. Gunakan instalasi PHP yang dapat menjalankan proses lokal. Untuk menerima tiga foto hingga 5 MB per berkas, atur `upload_max_filesize` minimal `5M` dan `post_max_size` minimal `20M`. Jika menggunakan reverse proxy, samakan batas ukuran badan permintaan.

```sh
php artisan migrate
python -m pip install -r scripts/matching/requirements.txt
python scripts/matching/setup_models.py
php artisan yourbarang:index-matches
```

Unduhan satu kali memasang [DINOv2 Small](https://huggingface.co/Xenova/dinov2-small) untuk foto dan [multilingual E5 Small](https://huggingface.co/Xenova/multilingual-e5-small) untuk teks. Skrip memverifikasi checksum setiap berkas. Pilih `--photo-only` untuk memasang model foto saja. Pencarian dan pengindeksan berjalan lokal, dan pemeringkatan masih menggunakan kemiripan kata saat vektor teks belum tersedia.

Jika perlu, arahkan `YOURBARANG_MODEL_PYTHON` ke executable Python yang berisi dependensi. Untuk lokasi model khusus, samakan `YOURBARANG_MODEL_DIRECTORY` dan argumen `--directory` pada skrip setup. Gunakan `php artisan schedule:work` untuk menyelaraskan indeks dan notifikasi secara berkala.

### Uji pencocokan

Pull request menjalankan pengujian pada PHP 8.5 dan MySQL melalui GitHub Actions, termasuk alur dengan kedua model ONNX, dialog di Chromium dan WebKit, serta pencarian beberapa foto dengan JavaScript dinonaktifkan. Benchmark [COIL-20](https://www.cs.columbia.edu/CAVE/software/softlib/coil-20.php) memakai dua galeri untuk memilih ambang, lalu mengukurnya pada galeri ketiga dengan objek pencarian yang berbeda. Tiap galeri berisi 15 foto dan diuji dengan lima sudut baru untuk masing-masing dari tiga objek, ditambah pencarian dari objek di luar galeri. Uji data kampus mengikuti prosedur di bawah.

- Jalankan `php artisan test --filter=MatchingTest` untuk menguji aturan saran, notifikasi, filter foto, urutan hasil, pagination, validasi, dan batas waktu 15 menit dengan vektor yang dikendalikan oleh tes.
- Untuk uji foto PRD, siapkan minimal enam foto galeri termasuk barang sejenis yang berbeda, lima foto objek yang sama dari sudut berbeda, dan satu foto tanpa pasangan. Simpan manifest JSON dengan `gallery` berupa pemetaan ID ke nama berkas foto, serta `queries` berupa daftar objek dengan kolom `photo` dan `expected`. Isi `expected` dengan ID di galeri atau `null` untuk foto tanpa pasangan. Jalankan `python scripts/matching/evaluate_photos.py manifest.json`. Target PRD adalah minimal empat dari lima foto menampilkan laporan yang benar di lima teratas.
- Untuk membandingkan satu dan beberapa foto, tambahkan daftar `additional_photos` berisi hingga dua nama berkas berbeda untuk sudut atau ciri khas barang yang sama. Jalankan `python scripts/matching/evaluate_photos.py manifest.json --compare-views`. Bandingkan Top 1, Top 5, jumlah kandidat keliru, dan pencarian tanpa pasangan yang memunculkan hasil. Pakai `--threshold` atau `--multi-threshold` untuk menguji ambang pada data kalibrasi, lalu ukur kembali memakai barang lain yang belum ikut kalibrasi.
- Untuk memeriksa pengaruh F13, isi judul dan deskripsi berbahasa Indonesia untuk pasangan barang sama, mirip, dan berbeda dalam kategori yang sama. Sertakan laporan tanpa foto. Bandingkan posisi kandidat benar pada **Area & waktu** dan **Kemiripan**, lalu catat berapa yang muncul di lima teratas dan berapa yang terlewat.

Ambang awal adalah `0.58` untuk satu foto dan `0.71` untuk beberapa foto. Sesuaikan `YOURBARANG_PHOTO_THRESHOLD` dan `YOURBARANG_MULTI_PHOTO_THRESHOLD` setelah evaluasi dengan foto kampus. Urutan saran memakai skor gabungan. Notifikasi mengikuti B9 dan dikirim untuk pasangan baru di area yang sama.

## Pengujian

Siapkan database MySQL khusus pengujian dan berikan akun MySQL yang dipakai oleh pengujian izin mengelola tabel di sana. Pengujian membuat ulang tabel dalam database ini.

```sql
CREATE DATABASE IF NOT EXISTS yourbarang_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```sh
php artisan test
```
