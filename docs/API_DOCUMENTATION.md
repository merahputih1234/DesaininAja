# API DesaininAja v1 (untuk aplikasi Android)

Basis: `/api/v1`. Semua endpoint kecuali `auth/login` memakai header `Authorization: Bearer <token>` dan `Accept: application/json`.
Galat: 401 (token tidak ada/cabut), 403 (peran tidak boleh), 404 (tidak ada atau milik orang lain), 422 (validasi: `{"message":..., "errors":{field:[...]}}`).
Uang selalu bilangan bulat Rupiah. Tanggal `YYYY-MM-DD`. Kirim `Idempotency-Key` (UUID baru per aksi pengguna, dipakai ulang saat retry) pada POST yang membuat uang.

## Dari Tahap 3 (terdokumentasi lengkap setelah isi controller dikirim)
POST auth/login, POST auth/logout, GET me, POST me/password, GET orders, GET orders/{id},
GET finance/summary, GET finance/transactions, POST finance/transactions, GET finance/my-submissions,
POST finance/transactions/{id}/approve|reject|reverse

## Tahap 6A
| Metode | Path | Peran | Keterangan |
|---|---|---|---|
| GET | dashboard | semua | role, orders{open, by_status, next_deadline, next_order_id}, finance (admin/bendahara, selain itu null), web_requests_new (admin), my_submissions_pending (karyawan) |
| GET | lookups | semua | status pesanan, jenis/metode pembayaran, jenis transaksi yang boleh, kategori pengeluaran, max_revisions |
| GET | orders/{id}/workflow | pemilik pesanan, admin, bendahara | order{status, allowed_next[]}, revisions[], files[], upload_types[], payments (null untuk karyawan) |
| POST | orders/{id}/status | sesuai alur | status, reason (wajib bila dibatalkan), notes (catatan revisi) |
| POST | orders/{id}/files | admin, desainer pemilik | multipart: type (brief/design/final; desainer hanya design), file (JPG/PNG/WEBP/PDF/ZIP, maks 20 MB) |
| GET | orders/{id}/files/{fileId} | yang boleh melihat pesanan | unduh berkas |
| POST | orders/{id}/payments | admin, bendahara | type (dp/pelunasan), amount, received_at, method, proof (opsional, maks 5 MB). 201 baru, 200 + duplicate=true bila Idempotency-Key sama |
| POST | payments/{id}/reverse | admin | reason |
| GET | payments/{id}/proof | admin, bendahara | bukti |
| POST | finance/expenses | semua | multipart: category (expense/capital_in/owner_withdrawal; hanya admin untuk dua terakhir), transaction_date, amount, expense_category_id, method, counterparty, description, proof. Karyawan = status pending |
| GET | finance/transactions/{id}/proof | admin, bendahara, pembuat | bukti |
