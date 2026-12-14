# PROJECT CONTEXT: DesaininAja Business Management System

## Ringkasan
Android (Kotlin/Compose) + website Laravel 13 (Blade/Tailwind), satu backend, satu database PostgreSQL.
AI: Gemini via backend. Excel: PhpSpreadsheet. Role: admin (Fakhriza Alwi), bendahara (Ifan Nur F.),
karyawan (Fadila Syifa A., Della Agnesica P., Ronggo Nur M.).

## Keputusan teknis
- Modular monolith; Service layer dipakai bersama web dan API.
- Uang = BIGINT Rupiah. Ledger `financial_transactions` tidak boleh diedit/dihapus, koreksi via transaksi pembalik.
- AI hanya membuat DRAFT; backend yang menghitung; simpan hanya setelah konfirmasi user.
- Lokal: Laragon (PHP 8.3) + PostgreSQL. Cloud: Aiven for PostgreSQL; API di-host sebagai web service terpisah.
- Pembatasan akses: Laravel Policies + query scopes; akses basis data melalui backend.

## Lokasi
- Backend: C:\laragon\www\desaininaja
- Database lokal: desaininaja (PostgreSQL)

## Status
Lihat DEVELOPMENT_PROGRESS.md
