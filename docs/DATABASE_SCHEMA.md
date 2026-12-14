# DATABASE SCHEMA (Tahap 2)

Semua uang = BIGINT Rupiah (tanpa desimal). DB: PostgreSQL.

| Tabel | Isi utama |
|---|---|
| roles | admin, bendahara, karyawan |
| users | role_id FK, email unik, is_active, soft delete |
| employees | user_id FK (unik), position |
| customers | name, segment (umkm/mahasiswa/event/umum), soft delete |
| services | price_min/max, is_addon (Express), is_active |
| orders | order_no unik, customer_id, designer_id (employees), status, revision_count (CHECK <= 3), is_historical |
| order_items | order_id, service_id, qty, unit_price, is_express, subtotal |
| order_files | brief/draft/final |
| order_revisions | nomor revisi per pesanan (unik) |
| payments | order_id, type dp/pelunasan (maksimal satu pembayaran aktif per jenis/pesanan; pembayaran reversed boleh diganti), amount > 0, received_at, status |
| expense_categories | 8 kategori pengeluaran |
| transaction_categories | code, default_direction, is_revenue, is_expense |
| financial_transactions | BUKU BESAR KAS (lihat di bawah) |
| notifications, ai_chat_sessions, ai_chat_messages | notifikasi dan chat AI (draft_status) |
| audit_logs | siapa, aksi, entitas, before/after, ip |
| business_settings | opening_balance, max_major_revisions, dp_percent, dll. |
| portfolio_items, testimonials, site_contents | CMS website |
| sessions, password_reset_tokens, cache, jobs | bawaan Laravel |

## financial_transactions
direction `in`/`out`, amount > 0 (CHECK). payment_id unik (satu pembayaran = satu baris kas).
reverses_id unik (satu transaksi hanya bisa dibalik sekali). idempotency_key unik (anti klik ganda).
transaction_date boleh NULL + date_verified=0 untuk data historis yang tanggalnya tidak diketahui.
Aplikasi tidak boleh UPDATE/DELETE baris ledger; koreksi = baris pembalik.

## Rumus (dari tabel, bukan dari AI)
- Pendapatan = SUM(in) - SUM(out) pada kategori is_revenue (income_dp, income_payment, refund)
- Beban = SUM(out) - SUM(in) pada kategori is_expense (expense)
- Saldo kas = SUM(in) - SUM(out) semua baris berstatus approved
- Laba bersih = Pendapatan - Beban. capital_in dan owner_withdrawal tidak memengaruhi laba.

## Perubahan dari rancangan Tahap 0
Kategori income_forfeited_dp dihapus: DP sudah tercatat sebagai pendapatan saat diterima (income_dp),
jadi DP hangus cukup mengubah status pesanan menjadi dibatalkan tanpa baris kas baru.
