# INSTALLATION GUIDE (Windows)
1. Instal Laragon Full; Start All.
2. Pakai PHP 8.3; aktifkan mbstring, openssl, pdo_mysql, fileinfo, curl, zip, gd.
3. Buat DB: CREATE DATABASE desaininaja CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
4. cd C:\laragon\www ; composer create-project laravel/laravel desaininaja "^13.0"
5. Atur .env (DB_*, APP_TIMEZONE=Asia/Jakarta). Tes: php artisan db:show
6. npm install ; npm run build ; php artisan serve