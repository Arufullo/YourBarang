# Laporan Progres Muhammad Gyan Kaushal (103032400118)

Acuan pengerjaan adalah PRD Kelompok 3 (bagian **PIC D: F6–F8**, layar **L5–L6**, serta aturan **B4–B7**) beserta kebutuhan tambahan: **3 Dashboard Status (Hilang, Temuan, Barang Ketemu)**, **verifikasi selesai otomatis 2 pihak (termasuk lewat Saran Pasangan)** vs **verifikasi admin untuk 1 pihak**, **auto-hapus 3 hari di Barang Ketemu**, dan **Dashboard Profil Akun**.

| Bagian | Ringkasan Implementasi |
| --- | --- |
| F6 · Pengajuan Klaim & Bukti Privat | Pencari mengajukan klaim pada laporan `Temuan` aktif dengan bukti teks, lampiran opsional, dan opsi menautkan laporan `Hilang` miliknya. Akses bukti dibatasi untuk pengaju, penemu terkait, dan admin penangan sengketa (`view-claim` gate). |
| F7 · Keputusan Klaim & Sengketa | Penemu menyetujui atau menolak klaim (penolakan wajib alasan). Pengaju/pihak berhak dapat mengajukan **Peninjauan / Sengketa** (`Dalam Peninjauan`) sesuai aturan B6, yang otomatis membatalkan jadwal aktif dan masuk ke **Antrean Sengketa Admin** untuk diputuskan (`Kembalikan ke Pemeriksaan` atau `Tolak Klaim`). |
| F8 · Jadwal & Serah Terima | Kedua pihak dapat mengusulkan, menyetujui, mengubah, dan membatalkan jadwal pengambilan (WIB). Dua konfirmasi serah terima pada jadwal yang sama menutup laporan terkait menjadi `Selesai` dan menolak klaim pesaing. |
| 3 Dashboard Status (Hilang, Temuan, Barang Ketemu) | Tab dashboard **Semua**, **Hilang** (`/dashboard-hilang`), **Temuan** (`/dashboard-temuan`), dan **Barang Ketemu** (`/barang-ketemu`) ditempatkan tepat di bawah area pencarian & filter dan di atas jumlah laporan, menghilangkan duplikasi menu Selesai vs Barang Ketemu. |
| Tag Selesai & Auto-Hapus 3 Hari (Barang Ketemu) | Postingan di **Barang Ketemu** menampilkan tag `Sudah Ketemu` & `Selesai` serta hitung mundur penghapusan otomatis. Laporan berstatus `Selesai` yang melewati 3 hari (`status_updated_at <= now()->subDays(3)`) otomatis dihapus beserta relasinya melalui `Report::purgeExpiredCompleted()` (dijalankan saat Barang Ketemu dibuka dan lewat command terjadwal `yourbarang:purge-completed`). |
| Verifikasi Selesai 2 Pihak (Klaim, Tautan, & Saran Pasangan) vs 1 Pihak | Jika pasangan laporan `Temuan` & `Hilang` yang terhubung lewat **Klaim**, **Tautan Laporan**, atau **Saran Pasangan** sama-sama diverifikasi ketemu/selesai oleh kedua pihak (melalui tombol **Verifikasi Ketemu** di Saran Pasangan, **Tandai Selesai** di detail laporan, atau konfirmasi serah terima dua pihak), keduanya otomatis masuk ke **Barang Ketemu**. Jika baru **1 pihak**, laporan masuk ke antrean **Panel Admin → Verifikasi Selesai** agar admin memeriksa dan menekan **Masukkan ke Barang Ketemu**. |
| Dashboard Profil Akun | Halaman **Profil Akun** (`/profil`) menampilkan identitas akun, peran (`Pengguna` / `Admin`), ringkasan statistik laporan & klaim pribadi, daftar laporan terbaru, serta form **Ubah Nama Akun** dan **Ubah Kata Sandi**. |

## Peta Berkas

- [Report.php](app/Models/Report.php) & [ReportMatches.php](app/Services/ReportMatches.php) — `pairedReports()` mencakup klaim, tautan, dan kandidat Saran Pasangan; `deleteWithRelations()` & `purgeExpiredCompleted()` untuk auto-hapus 3 hari.
- [Claim.php](app/Models/Claim.php) & [AppServiceProvider.php](app/Providers/AppServiceProvider.php) — relasi sengketa dan hak akses bukti klaim untuk admin penangan sengketa.
- [2026_12_04_150000_add_completion_verification_and_disputes.php](database/migrations/2026_12_04_150000_add_completion_verification_and_disputes.php) — kolom `completion_requested_at`, `completion_requested_by`, `completion_note` pada `reports`, serta kolom sengketa/peninjauan pada `claims`.
- [ReportController.php](app/Http/Controllers/ReportController.php) — routing dashboard (`all`, `lost`, `found`, `ketemu` dengan auto-purge 3 hari) dan aksi `markComplete()` (termasuk verifikasi langsung dari Saran Pasangan).
- [ProfileController.php](app/Http/Controllers/ProfileController.php) — menampilkan Dashboard Profil Akun serta pembaruan nama dan kata sandi.
- [HandoverController.php](app/Http/Controllers/HandoverController.php) — menandai verifikasi 1 pihak saat konfirmasi serah terima pertama dan otomatis menyelesaikan saat kedua pihak mengonfirmasi.
- [ArchiveController.php](app/Http/Controllers/ArchiveController.php) — `pendingCompletions()` dan `approveCompletion()` untuk verifikasi admin masuk ke Barang Ketemu.
- [ClaimController.php](app/Http/Controllers/ClaimController.php) — `dispute()`, `disputeIndex()`, dan `resolveDispute()` untuk alur sengketa F7.
- [web.php](routes/web.php) & [console.php](routes/console.php) — route dashboard status, profil akun, verifikasi selesai, sengketa, dan scheduler `yourbarang:purge-completed`.
- View & gaya yang diperbarui/ditambahkan:
  - [layout.blade.php](resources/views/layout.blade.php), [index.blade.php](resources/views/reports/index.blade.php), [matches.blade.php](resources/views/reports/matches.blade.php)
  - [profile.blade.php](resources/views/profile.blade.php), [dashboard.blade.php](resources/views/dashboard.blade.php)
  - [show.blade.php (Report)](resources/views/reports/show.blade.php) & [show.blade.php (Claim)](resources/views/claims/show.blade.php)
  - [completions.blade.php](resources/views/admin/completions.blade.php), [disputes.blade.php](resources/views/admin/disputes.blade.php), [admin.blade.php](resources/views/reports/admin.blade.php)
  - [yourbarang.css](public/assets/yourbarang.css)
- [GyanCompletionAndDashboardTest.php](tests/Feature/GyanCompletionAndDashboardTest.php) — pengujian posisi & filter 3 dashboard, auto-hapus 3 hari di Barang Ketemu, verifikasi otomatis 2 pihak lewat Saran Pasangan, verifikasi 1 pihak + tombol admin, sengketa klaim, dan Dashboard Profil Akun.

## Hasil Verifikasi

- Migrasi `2026_12_04_150000_add_completion_verification_and_disputes` berhasil diterapkan.
- Pengujian `php artisan test`: **41 tes** (`39` lulus, `2` dilewati untuk model ONNX opsional), **714 asersi** berhasil, termasuk 7 skenario pengujian di `GyanCompletionAndDashboardTest`.
