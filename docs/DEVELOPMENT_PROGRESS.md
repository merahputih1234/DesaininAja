# DEVELOPMENT PROGRESS

Terakhir diperbarui: 12 Desember 2026 — **117 tes lulus (862 assertions)** via `php artisan test`.

| Tahap | Isi | Status |
|---|---|---|
| 0 | Analisis, arsitektur, ERD, roadmap | Selesai |
| 1 | Lingkungan Windows + skeleton Laravel 13 | Selesai |
| 2 | Migration, seeder historis, login role | Selesai |
| 3 | Sanctum, API v1, Policies, ledger service, tes | Selesai |
| 4A | Website publik, form pemesanan, layout internal | Selesai |
| 4B | CMS layanan/harga, portofolio, testimoni, kontak | Selesai |
| 5A | Pelanggan dan pesanan, alur status | Selesai |
| 5B | Pembayaran, buku kas, pengeluaran, berkas, revisi | Selesai |
| 5C | Dashboard internal per peran (Admin, Bendahara, Karyawan) | Selesai |
| 5D | Fitur tambahan web: QRIS & konfirmasi DP, tracking publik, ekspor keuangan (`FinanceExcelExportService`), dan asisten draft Gemini AI (`GeminiService`) | Selesai |
| 6A | Backend API v1 untuk aplikasi Android (`routes/api_mobile.php`, endpoint dashboard, workflow pesanan, keuangan, pelanggan, & CMS admin + AI draft) | Selesai |
| 6B | Aplikasi Android (Kotlin/Compose) di Android Studio | Proyek terpisah di luar repo backend ini |

## Ringkasan Cakupan Tes Terbaru
- `PublicSiteTest`, `ContentCmsTest`, `OrdersTest`, `PaymentsTest`, `OrderFilesTest`
- `FinanceTest`, `FinanceWebTest`, `FinanceExportTest`
- `DashboardWebTest`, `QrisPaymentWebTest`, `QrisServiceTest`
- `GeminiDraftTest`
- `AuthApiTest`, `ApiAccessTest`, `AdminDashboardApiTest`, `MobileApiTest`, `MobileAdminApiTest`
