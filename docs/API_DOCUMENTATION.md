# API DOCUMENTATION (Tahap 3): /api/v1

Auth: `Authorization: Bearer <token>` (Laravel Sanctum). Semua respons JSON.
Error: 401 belum login/token tidak valid | 403 tidak berhak | 422 validasi | 429 terlalu banyak percobaan.
Uang selalu bilangan bulat Rupiah. Header opsional di POST transaksi: `Idempotency-Key` (anti dobel).

| Method | Path | Peran | Keterangan |
|---|---|---|---|
| POST | /auth/login | publik (5/menit) | body: email, password, device_name -> token (berlaku 30 hari) |
| POST | /auth/logout | login | cabut token saat ini |
| GET | /me | login | profil + peran |
| POST | /me/password | login (5/menit) | current_password, password, password_confirmation (min 10, huruf+angka); token perangkat lain dicabut |
| GET | /orders | login | admin/bendahara: semua; karyawan: hanya yang ditugaskan kepadanya (tanpa total_price) |
| GET | /orders/{id} | login | 403 bila bukan miliknya (karyawan) |
| GET | /finance/summary?from=&to= | admin, bendahara | revenue, expense, profit, cash (dihitung database) |
| GET | /finance/transactions | admin, bendahara | filter: from, to, category, status; paginasi |
| POST | /finance/transactions | semua peran | category: expense / capital_in / owner_withdrawal. Karyawan hanya expense (status pending). Bendahara hanya expense. Admin semua. |
| GET | /finance/my-submissions | login | pengajuan milik sendiri |
| POST | /finance/transactions/{id}/approve | admin | pending -> approved |
| POST | /finance/transactions/{id}/reject | admin | pending -> rejected |
| POST | /finance/transactions/{id}/reverse | admin | body: reason, date? -> membuat transaksi pembalik |

Contoh login:
POST /api/v1/auth/login {"email":"...","password":"...","device_name":"Android Fadila"}

Catatan: pemasukan pesanan (DP/pelunasan) dicatat lewat modul pembayaran pesanan (Tahap 5), bukan endpoint di atas.
