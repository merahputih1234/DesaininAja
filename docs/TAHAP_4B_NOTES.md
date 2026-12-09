# Tahap 4B: CMS website (admin)

## Rute admin (auth + role:admin)
- /admin/layanan (CRUD, soft delete; Express = is_addon)
- /admin/portofolio (CRUD, unggah gambar JPG/PNG/WEBP maks 2 MB ke storage/app/public/portfolio)
- /admin/testimoni (CRUD, tanpa rating)
- /admin/konten (WhatsApp, Instagram, email, kota, teks Tentang; disimpan di site_contents, di-cache)

## Aturan
- Karya portofolio tidak boleh ditampilkan tanpa gambar.
- Nilai kontak kosong dari admin menang atas .env; .env hanya cadangan sebelum admin pernah menyimpan.
- Setiap perubahan dicatat lewat App\Services\AuditLogger (service.*, portfolio.*, testimonial.*, site_contents.updated).
- Perlu `php artisan storage:link` agar gambar tampil.
