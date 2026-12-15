# DEVELOPMENT PROGRESS

Terakhir diperbarui: 15 Desember 2026

Dokumen ini mencatat perkembangan lengkap aplikasi DesaininAja dari tahap analisis awal sampai revisi, migrasi database, deployment hosting, pengembangan Android, pengujian, dan perbaikan terbaru. Dokumen ini tidak hanya berisi status ringkas, tetapi juga tujuan setiap tahap, fitur yang tersedia, masalah yang pernah terjadi, dan cara verifikasinya.

## Ringkasan Produk

DesaininAja adalah aplikasi berbasis Laravel untuk mengelola layanan desain, pelanggan, pesanan, pembayaran, keuangan, bukti pembayaran, revisi, portofolio, konten publik, dan notifikasi internal. Aplikasi terdiri dari:

1. Website publik untuk informasi layanan dan pembuatan pesanan.
2. Panel internal untuk Admin, Bendahara, Tim, Sekretaris, dan peran lain sesuai kebutuhan.
3. REST API dengan autentikasi Sanctum untuk aplikasi Android.
4. Aplikasi Android terpisah berbasis Kotlin/Compose.
5. Database PostgreSQL melalui Neon dan hosting Alwaysdata.

## Tahap 0 - Analisis dan Perancangan

Status: Selesai

Dilakukan analisis kebutuhan bisnis DesaininAja dan perancangan struktur aplikasi. Dokumen teknis mencakup arsitektur Laravel, alur pesanan, role pengguna, relasi database, entitas utama, dan roadmap pengembangan.

Ruang lingkup yang ditentukan meliputi:

- Manajemen akun dan otorisasi role.
- Layanan dan harga.
- Pesanan pelanggan.
- Pembayaran dan konfirmasi.
- QRIS.
- Tracking pesanan.
- Keuangan, buku kas, pengeluaran, dan laporan.
- Berkas pesanan dan revisi.
- Konten website publik.
- Dashboard berbeda menurut peran.
- API mobile.
- Aplikasi Android.

## Tahap 1 - Lingkungan dan Skeleton Laravel

Status: Selesai

Di lingkungan Windows Laragon dibuat aplikasi Laravel 13 sebagai dasar pengembangan. Struktur aplikasi mengikuti pola Laravel dengan controller, model, migration, seeder, route, view Blade, middleware, policy, service, dan test.

Komponen awal meliputi konfigurasi database, autentikasi dasar, struktur folder, aset frontend, dan konfigurasi pengembangan lokal.

## Tahap 2 - Database, Migration, dan Seeder

Status: Selesai

Database aplikasi dibuat melalui migration Laravel dan data awal dimasukkan melalui seeder. Migration mencakup akun pengguna, role, layanan, pesanan, pembayaran, pengeluaran, portofolio, konten, revisi, dan tabel pendukung fitur baru.

Seeder historis digunakan untuk menjaga data awal dan data contoh tetap dapat dipahami saat pengujian atau instalasi ulang. Sistem login membedakan hak akses berdasarkan role dan middleware.

## Tahap 3 - API dan Keamanan Backend

Status: Selesai

Bagian backend menggunakan autentikasi Laravel Sanctum untuk API. Policy dan pemeriksaan otorisasi digunakan untuk membatasi akses admin, bendahara, tim, sekretaris, dan pengguna lain.

Ledger keuangan dibangun sebagai layer service agar transaksi pemasukan dan pengeluaran mencatat perubahan secara konsisten. API diuji melalui test fitur untuk memastikan endpoint benar-benar memeriksa autentikasi dan role.

## Tahap 4A - Website Publik

Status: Selesai

Website publik berisi layout utama aplikasi, halaman layanan, form pemesanan, informasi kontak, portofolio, testimoni, dan informasi profil tim.

Pengunjung dapat melihat layanan, memilih atau mengisi kebutuhan pesanan, mengakses tracking pesanan, serta melihat status pemesanan sesuai data yang tersedia.

## Tahap 4B - CMS Website

Status: Selesai

CMS internal mendukung pengelolaan:

- Layanan.
- Harga dan paket.
- Portofolio.
- Testimoni.
- Kontak.
- Konten website.

Perubahan melalui panel CMS dapat muncul pada halaman publik sesuai controller dan view yang terpasang.

## Tahap 5A - Pelanggan dan Pesanan

Status: Selesai

Fitur pelanggan mencakup pencatatan identitas, riwayat pesanan, data kontak, dan hubungan dengan pesanan. Pesanan mendukung status alur kerja dari pembuatan sampai penyelesaian.

Controller, view, dan test disusun agar perubahan status hanya dapat dilakukan oleh peran yang berwenang.

## Tahap 5B - Pembayaran, Keuangan, dan Revisi

Status: Selesai

Fitur yang tersedia meliputi:

- Pencatatan pembayaran.
- Konfirmasi pembayaran.
- Konfirmasi DP.
- Penunjukan status pembayaran.
- Pencatatan pengeluaran.
- Buku kas.
- Berkas pesanan.
- Revisi pesanan.
- Riwayat perubahan pesanan.

Bukti dan berkas disimpan melalui storage Laravel. Perubahan yang berkaitan dengan pembayaran atau keuangan juga memiliki validasi dan test regresi.

## Tahap 5C - Dashboard Internal

Status: Selesai

Dashboard internal disesuaikan dengan peran:

- Admin atau Owner memiliki akses pengelolaan tertinggi.
- Bendahara mengelola dan memantau aspek keuangan.
- Tim menangani pekerjaan pesanan dan revisi.
- Sekretaris menerima mekanisme persetujuan untuk perubahan tertentu.

Peran lama bernama Karyawan diganti menjadi Tim sesuai kebutuhan aplikasi. Sekretaris ditambahkan sebagai peran tersendiri dan diperkuat dengan sistem permintaan persetujuan.

## Tahap 5D - QRIS, Tracking, Ekspor, dan AI

Status: Selesai

Fitur tambahan meliputi QRIS, konfirmasi DP, tracking publik, ekspor keuangan, dan draft konten dengan Gemini AI.

QRIS tidak lagi dibatasi sebagai string yang hanya dapat disimpan sebagai teks. Sistem mendukung konfigurasi dan aksi penggunaan gambar QRIS melalui upload file.

Ekspor keuangan menggunakan `FinanceExcelExportService`. Layanan draft Gemini berada pada `GeminiService` dan memiliki test khusus untuk memverifikasi perilaku dan respons AI.

## Tahap 5E - Pengelolaan Akun dan Profil

Status: Selesai

Pengelolaan akun diperluas untuk Admin, Owner, Tim, dan Sekretaris:

- Pengaturan akun dapat dilakukan oleh akun masing-masing.
- Panel Admin dapat mengubah akun Tim dan Admin.
- Form akun mendukung nama, role, nomor WhatsApp, foto profil, dan pengaturan lain yang tersedia.
- Label peran Karyawan diganti menjadi Tim.
- Peran Sekretaris ditambahkan.
- Perubahan tertentu oleh Sekretaris dapat memerlukan persetujuan Owner atau Admin.
- Pemilik akun dapat mengganti foto profil melalui pengaturan akun.
- Panel Admin juga dapat mengganti foto profil akun Tim atau Admin.
- Panel Admin dapat menghapus foto profil.
- Saat validasi gagal, foto lama tidak boleh terhapus atau tergantikan.
- Saat update berhasil dan opsi hapus foto dipilih, `avatar_path` dikosongkan dan file lama dihapus dari storage.
- Jika foto baru diunggah bersamaan dengan pilihan hapus foto, foto baru menjadi foto akhir.

Form pengeditan admin menampilkan checkbox **Hapus foto profil saat menyimpan** hanya untuk akun yang memiliki foto lama.

Permintaan dari website yang berstatus Ditolak dapat dihapus melalui halaman daftar atau halaman detail permintaan. Tombol hapus hanya muncul setelah permintaan ditolak, tindakan mengharuskan konfirmasi browser, dan proses penghapusan mencatat audit `order_request.deleted`. Permintaan yang belum ditolak tidak dapat dihapus.

## Halaman Tentang dan Roster Tim

Status: Selesai

Masalah pernah ditemukan bahwa Admin atau Owner hilang dari halaman Tentang. Penyebabnya adalah query roster yang tidak menyertakan role `admin`.

Query dibetulkan agar menyertakan semua akun aktif yang memiliki relasi role, bukan hanya role yang dianggap sebagai Tim. Akibatnya, Owner dan Admin juga dapat tampil di roster publik sesuai status aktif akun.

Pemeriksaan live berhasil menemukan nama Fakhriza Alwi sebagai Owner beserta anggota aktif lain. Jika browser masih menampilkan daftar lama, pengguna disarankan melakukan refresh paksa untuk mengambil cache baru.

## Pemisahan Halaman Layanan dan Harga

Status: Selesai

Halaman `/layanan` menampilkan deskripsi layanan dan tindakan pemesanan tanpa menampilkan harga. Halaman `/harga` tetap menjadi daftar harga yang menampilkan rentang biaya serta biaya tambahan Express. Halaman layanan menyediakan tautan ke daftar harga agar kedua halaman memiliki fungsi yang jelas dan tidak menampilkan isi yang sama.

## Edit dan Hapus Riwayat Transaksi

Status: Selesai

Admin dapat mengubah dan menghapus baris transaksi yang ditandai sebagai riwayat historis (`is_historical=true`) dari halaman Keuangan. Form edit mendukung tanggal, jenis transaksi, kategori pengeluaran, nominal, metode, pihak terkait, dan keterangan. Perubahan dan penghapusan dicatat dalam audit log.

Transaksi live tetap permanen. Admin tidak dapat mengubah atau menghapus transaksi live dari halaman riwayat; koreksi transaksi live tetap dilakukan melalui transaksi pembalik. Database juga dibatasi agar hanya riwayat historis yang boleh dihapus.

## Tahap 6A - Backend API Android

Status: Selesai

API mobile tersedia melalui `routes/api_mobile.php`. Endpoint mencakup autentikasi, dashboard, pesanan, pelanggan, keuangan, CMS admin, workflow pesanan, dan AI draft.

API dilindungi autentikasi Sanctum dan pengecekan akses. Endpoint diuji melalui test API dan memastikan pengguna tidak berwenang tidak dapat melewati batas akses.

## Tahap 6B - Aplikasi Android

Status: Proyek terpisah di luar repository backend

Aplikasi Android dikembangkan menggunakan Kotlin dan Jetpack Compose. Pengembangan dilakukan sebagai proyek Android Studio terpisah dan menggunakan API Laravel sebagai backend.

Tujuan integrasi Android meliputi:

- Login akun.
- Dashboard sesuai role.
- Pesanan dan workflow.
- Pelanggan.
- Keuangan.
- CMS admin.
- Pengaturan akun.
- Pengaturan QRIS.
- Penggunaan foto profil.
- Penanganan akun Tim dan Sekretaris.

Beberapa build debug Android pernah memiliki versi lama atau konfigurasi API yang salah. Untuk memastikan aplikasi menggunakan backend terbaru, build harus dibuat ulang setelah konfigurasi API dan URL hosting diperbarui, kemudian dipasang sebagai APK debug baru.

## Migrasi Database Hosting dan Neon

Status: Selesai untuk migrasi profil dan persetujuan terbaru

Pengguna sebelumnya mengalami data tampak hilang setelah hosting dipindahkan ke Back4App dan tidak dapat masuk akun. Setelah ditelusuri, aplikasi telah dipindahkan ke Neon sebagai database PostgreSQL.

Pada pemeriksaan tabel Neon, tabel memang kosong atau salah database konfigurasi. Risiko utama adalah aplikasi tidak memiliki koneksi database yang konsisten antara lokal, hosting, dan migrasi.

Migrasi hosting berikutnya diunggah ke server Alwaysdata:

- `2026_12_15_075904_add_profile_settings_to_users_table.php`
- `2026_12_15_075905_create_secretary_approval_requests_table.php`

Migrasi dijalankan dengan `php artisan migrate --force` pada aplikasi Alwaysdata. Kolom profil dan WhatsApp pada tabel pengguna serta tabel permintaan persetujuan Sekretaris diverifikasi sudah tersedia.

Pemeriksaan read-only pada database hosting memastikan akun Admin aktif masih ada dan akun tidak soft-deleted. Masalah hilangnya akun tidak disebabkan oleh database Admin yang kemudian dihapus, melainkan perlu diverifikasi lagi koneksi dan lingkungan aplikasi yang digunakan.

## Deployment ke Alwaysdata

Status: Selesai untuk rilis terbaru

Root aplikasi production adalah `/home/desaininaja/www/desaininaja`.

Urutan deployment meliputi:

1. Komit dan push perubahan web ke GitHub `main`.
2. Menyimpan migrasi yang belum ada dengan stash saat pull bila diperlukan.
3. Pull source terbaru ke server Alwaysdata.
4. Mengunggah atau memulihkan migration bila belum masuk repository server.
5. Menjalankan migration dengan `--force`.
6. Memastikan dependensi tersedia.
7. Membuat aset frontend.
8. Membersihkan cache Laravel.
9. Membuat ulang view cache.
10. Memeriksa HTTP halaman publik dan halaman login.

Aset frontend telah dibangun dan halaman live serta aset berhasil merespons HTTP 200. Perintah cache dan kompilasi view berhasil dijalankan.

## Riwayat Commit Rilis

- Commit `78f638b`: rilis tahap web untuk akun Tim/Sekretaris/Admin, pengaturan QRIS, migrasi profil, dan persetujuan Sekretaris.
- Commit `e80de30`: pembetulan roster agar Admin/Owner tampil dan penambahan aksi hapus foto profil pada edit akun.

Pada pemeriksaan terakhir, `main` lokal dan `origin/main` sama-sama menunjuk commit `e80de30`.

## Perbaikan dan Insiden yang Pernah Ditangani

### Akun tidak dapat masuk setelah hosting

Masalah ini ditelusuri dari sisi konfigurasi database dan migrasi. Konfigurasi Neon diperiksa, username/host database dipastikan sesuai, dan status akun pada database hosting diperiksa. Data tidak boleh direplikasi atau dibuat ulang secara sembarangan karena dapat menimpa akun atau pesanan lama.

### Tabel database terlihat kosong

Pemeriksaan Neon perlu memastikan database, host, schema, dan environment variable yang dipakai adalah database yang sama dengan aplikasi. Tabel kosong dapat berasal dari koneksi ke database berbeda, bukan selalu berarti semua data terhapus.

### Fitur admin baru masih error pada Android

Android dikaji ulang dari fitur admin web yang tersedia. Masalah terjadi ketika aplikasi debug masih menggunakan versi lama atau endpoint yang tidak sesuai. Perbaikan meliputi sinkronisasi API, build ulang, instalasi APK baru, dan verifikasi konfigurasi base URL.

### QRIS hanya berupa string

Pengaturan QRIS diperluas agar mendukung upload gambar, penyimpanan file, dan penggunaan gambar pada tampilan pembayaran. String QRIS lama tetap dapat menjadi kompatibilitas data lama, tetapi aksi utama harus memakai file gambar.

### Roster Tentang kehilangan Owner

Query diperbaiki agar semua akun aktif yang memiliki role, termasuk `admin` dan `owner`, dapat muncul pada roster.

### Hapus foto profil belum tersedia

UI dan backend diperbarui untuk mendukung penghapusan foto di form edit Admin dan Tim. Validasi, penyimpanan file, penghapusan storage lama, dan perilaku saat update gagal diuji.

## Pengujian dan Verifikasi

Pengujian memakai PHPUnit melalui Laravel. PHP yang digunakan untuk pengujian lokal adalah PHP Laragon `C:\laragon\bin\php\php-8.3.37-Win32-vs16-x64\php.exe` karena PHP default pada lingkungan tersebut tidak memuat `pdo_pgsql`.

Verifikasi sebelum perubahan terbaru mencatat:

- Seluruh suite lama: **117 tes lulus dengan 862 assertion**.
- Setelah tahap fitur profil dan tim: seluruh suite mencatat **141 tes lulus dengan 1.193 assertion**.
- Pint berhasil dijalankan untuk format PHP.
- Build Vite berhasil dijalankan.
- Setelah pembetulan roster dan hapus foto: **15 tes lulus dengan 128 assertion**.
- Migration database hosting berhasil dijalankan.
- HTTP halaman publik dan aset live berhasil merespons 200.
- Halaman admin live masih dapat meminta autentikasi login.

Test yang membahas perubahan akhir meliputi `PublicSiteTest` dan `AdminStaffAccountTest`, termasuk:

- Pemilik/Owner tampil pada halaman Tentang.
- Admin dapat menghapus foto akun.
- Admin dapat mengubah foto akun.
- Hapus foto gagal jika validasi akun gagal.
- Foto lama tetap aman bila update tidak valid.
