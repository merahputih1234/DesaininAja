# Panduan Instalasi Lokal (Windows)

1. Instal Laragon dan PostgreSQL, lalu jalankan keduanya.
2. Gunakan PHP 8.3 dan aktifkan ekstensi `pdo_pgsql`, `mbstring`, `openssl`, `fileinfo`, `curl`, `zip`, dan `gd`.
3. Gunakan PostgreSQL 17 lokal yang mendengarkan pada port `5432`, lalu buat database kosong `desaininaja`.
4. Salin `.env.example` menjadi `.env`; atur `DB_HOST`, `DB_PORT=5432`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai PostgreSQL lokal. Gunakan `DB_SSLMODE=prefer` untuk lokal.
5. Jalankan `composer install`, `php artisan key:generate`, `php artisan migrate --seed`, `npm install`, dan `npm run build`.
6. Jalankan `php artisan serve` untuk mengakses website/API lokal.

## Menjalankan tes

Tes diarahkan ke database terpisah bernama `desaininaja_test` dan hanya menerima driver MySQL atau PostgreSQL. Buat database tersebut terlebih dahulu dan pastikan konfigurasi pengguna/kata sandi PostgreSQL tersedia melalui `.env.testing` atau environment variables. Jangan arahkan tes ke database produksi: `RefreshDatabase` menghapus tabel.
