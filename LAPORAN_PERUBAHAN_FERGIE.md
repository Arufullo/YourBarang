# Laporan Progres Fergie Alpandi Pramadhani

Acuan pengerjaan adalah [PRD Kelompok 3](../PRD_Kelompok-3.pdf), terutama pembagian PIC B di halaman 12, layar L1–L2 dan L4–L5, serta aturan B1–B4 dan B8–B11.

| Bagian PRD | Progres |
| --- | --- |
| F1 · Pencarian laporan | Beranda tetap memakai satu grid dengan 18 hasil per halaman. Pencarian judul, deskripsi, dan lokasi bisa digabungkan dengan filter jenis, kategori, area, tanggal, dan status. Filter status dapat menampilkan laporan Selesai. Konten arsip atau tersembunyi tidak tampil di forum publik. Ada pesan untuk pemuatan, hasil kosong, dan kegagalan memuat daftar. |
| F3 · Pengelolaan laporan | Pemilik dapat mengubah laporan Aktif dengan jenis terkunci. Form menampilkan pratinjau foto dan kesalahan di kolom terkait. Pemilik atau admin dapat mengarsipkan laporan Aktif atau Selesai jika tidak memiliki klaim berjalan. Alasan arsip masuk ke riwayat status. |
| F4 · Diskusi dan tautan | Detail laporan menampilkan komentar publik dan balasan langsung. Pengguna yang sudah masuk dapat menautkan laporan miliknya dengan laporan jenis berbeda. Tautan tidak mengubah status kedua laporan. Komentar, balasan, dan tautan yang relevan memunculkan notifikasi. |
| F5 · Pesan privat | Percakapan dapat dimulai dari laporan atau klaim. Aktivitas Saya menampilkan pesan terakhir dan jumlah pesan belum dibaca per percakapan. Buka Chat dan notifikasi pesan mengarah ke percakapan tersebut. Chat dan daftar pesan diperbarui otomatis tiap 3 detik saat tab aktif. Server mengecek akses peserta dan visibilitas laporan. Referensi laporan arsip tidak membocorkan judul lewat daftar pesan. |
| F10 · Moderasi | Pengguna dapat mengadukan laporan atau komentar. Admin membuka antrean dan detail aduan, lalu menyembunyikan atau memulihkan konten dengan alasan. Waktu dan admin yang mengambil tindakan tercatat. Visibilitas diterapkan pada grid, detail, foto, diskusi, tautan, dan saran. Jumlah pengaduan terhubung ke statistik admin. |
| F14 · Antarmuka pencarian foto | Beranda menyediakan dialog yang bisa dipakai tanpa akun. Ada pratinjau, validasi JPG/PNG/WebP maksimal 5 MB, status proses, hasil di grid yang sama, dan opsi Hapus Foto. Filter area dan filter lain tetap berlaku. Kata kunci kembali dipakai saat foto dihapus. Sesi foto berakhir setelah 15 menit. Antarmuka memakai pencarian DINOv2 dari PR #3 Lutfi, dengan unggahan hingga tiga foto maksimal 5 MB per berkas. |

## Peta berkas

- [ReportController](app/Http/Controllers/ReportController.php) dan [ArchiveController](app/Http/Controllers/ArchiveController.php) menangani pencarian, ubah, dan arsip.
- [ReportDiscussionController](app/Http/Controllers/ReportDiscussionController.php) dan [MessageController](app/Http/Controllers/MessageController.php) menangani diskusi, tautan, dan pesan privat.
- [ModerationController](app/Http/Controllers/ModerationController.php) dan [migrasi forum](database/migrations/2026_12_04_103619_add_forum_moderation_tables.php) menangani aduan dan riwayat tindakan moderasi.
- [Antarmuka foto](resources/views/reports/photo-search.blade.php), [PhotoSearchController](app/Http/Controllers/PhotoSearchController.php), dan [PhotoSearch](app/Services/PhotoSearch.php) menghubungkan dialog dan grid dengan pemeringkatan dari branch Lutfi.
- [Tes forum](tests/Feature/FergieForumTest.php) dan [tes pencarian foto](tests/Feature/ForumPhotoSearchTest.php) memeriksa alur dan batas akses yang berubah.

## Menyiapkan pencarian foto di komputer lain

Dari folder yang berisi `artisan`, jalankan migrasi, lalu siapkan runtime foto. Contoh perintah PowerShell dengan Python yang sudah terpasang.

```powershell
php artisan migrate
python -m venv storage/app/private/photo-runtime
& .\storage\app\private\photo-runtime\Scripts\python.exe -m pip install -r scripts/matching/requirements.txt
& .\storage\app\private\photo-runtime\Scripts\python.exe scripts/matching/setup_models.py
```

Isi `YOURBARANG_MODEL_PYTHON` pada `.env` dengan path lengkap ke Python di lingkungan tersebut. Jalankan `php artisan yourbarang:index-matches` untuk memperbarui indeks foto dan teks. Untuk unggahan beberapa foto, atur upload_max_filesize=5M dan post_max_size=20M di PHP. Beranda masih bisa memakai pencarian teks ketika model belum dipasang.

## Sinkronisasi dengan PR #3 Luthfi

- Moderasi Fergie mengeluarkan laporan tersembunyi dari pencarian dan saran. Pemulihan laporan mengevaluasi ulang pasangannya dengan layanan Luthfi.
- Tombol **Hubungi pelapor** pada kartu saran membuka live chat. Riwayat pesan, notifikasi, dan batas akses percakapan tetap berlaku.
- Chat memakai warna YourBarang, header kontak dan konteks laporan, pemisah tanggal, gelembung pesan, serta area kirim di bawah riwayat. Tombol **Pesan baru** membantu kembali ke akhir ketika pengguna sedang membaca riwayat.

## Hasil verifikasi

- PHPUnit pada MariaDB menggunakan skema pengujian terpisah. 30 tes lulus dengan 552 asersi pada integrasi awal, termasuk dua tes dengan model DINOv2 dan E5 sungguhan.
- Dua sesi Edge pada lebar 360 px menguji pesan baru di Aktivitas Saya, tautan notifikasi ke chat, balasan, dan tanda dibaca tanpa muat ulang.
- Edge pada lebar 360 px menampilkan dialog dan pratinjau. Foto dompet contoh menghasilkan laporan yang benar di urutan pertama dengan model DINOv2 sungguhan. Kata kunci dan filter area tetap aktif saat Hapus Foto dipilih.
- Edge pada lebar 1280 px menampilkan enam kolom, aksi diskusi, tautan dan pesan, serta halaman antrean Moderasi.
- Migrasi lokal berhasil dan 10 dari 10 foto laporan demo terindeks. Server Laravel dimatikan setelah pengujian.

## Batas pengujian dan integrasi

- Bagian F10 di sini mencakup **moderasi konten**. Akun, kategori dan area, serta antrean sengketa tetap mengikuti pembagian PIC pada PRD.
- Balasan publik memiliki satu tingkat. Pesan privat menggunakan data pesan Ahid yang sudah ada dan mengelompokkannya melalui konteks laporan atau klaim dan pasangan peserta.
- Pembaruan chat memakai permintaan berkala ke Laravel tanpa layanan eksternal. Jeda normal hingga sekitar 3 detik saat tab aktif.
- Uji F14 dengan lima sudut foto, target performa 4G, dan pengukuran kontras belum dilakukan. Uji browser menggunakan foto contoh yang juga ada pada laporan.
