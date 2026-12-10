# Tahap 5B: Pembayaran, pengeluaran, berkas, revisi

## Pembayaran pesanan (admin dan bendahara)
- /pesanan/{id}: bagian Pembayaran. Jenis dp atau pelunasan. Satu pembayaran aktif per jenis per pesanan (indeks unik pada kolom turunan payments.active_key).
- Setiap pembayaran menghasilkan tepat satu baris kas (financial_transactions.payment_id unik), kategori income_dp atau income_payment, tanggal = tanggal diterima.
- DP maksimal sisa tagihan; pelunasan harus sama dengan sisa tagihan. Pesanan dibatalkan tidak menerima pembayaran.
- DP yang masuk memindahkan pesanan dari menunggu_dp ke menunggu_pengerjaan.
- "Selesai" hanya bisa jika uang yang diterima (dari buku kas) sudah sama dengan total.
- Pembatalan tanpa refund: uang tetap pendapatan (DP hangus). Refund = admin membalik pembayaran (baris kas pembalik, status payment = reversed).
- Bukti disimpan di disk privat (storage/app/private/proofs), maksimal 5 MB, hanya admin dan bendahara yang bisa membuka.

## Keuangan
- /keuangan (admin, bendahara): ringkasan dan buku kas. Admin: setujui/tolak pengajuan, balik transaksi.
- /keuangan/catat: bendahara catat pengeluaran (langsung approved); admin juga modal dan penarikan pemilik; karyawan = pengajuan pending.
- /pengajuan: daftar pengajuan karyawan sendiri.
- Perlindungan klik ganda: idempotency_key (ledger) dan token _once (pembayaran).

## Berkas dan revisi
- Berkas pesanan di disk privat storage/app/private/order-files/{id}, maksimal 20 MB (JPG, PNG, WEBP, PDF, ZIP). Desainer hanya jenis "design" pada pesanannya; admin semua jenis.
- Catatan revisi masuk order_revisions saat status menunggu_revisi, ditutup saat kembali ke sedang_dikerjakan.

## Perubahan pada kode Tahap 3
LedgerService: metode baru recordOrderPayment(), record() menyimpan proof_path dan memakai forceCreate. Logika lain tidak berubah.

## Catatan server
Batas unggah PHP (upload_max_filesize, post_max_size) harus minimal 20M untuk berkas desain.
