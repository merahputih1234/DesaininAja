# Tahap 5A: Pelanggan dan pesanan

## Rute (auth; hak akses di controller dan Order::visibleTo)
/pesanan (semua peran, karyawan hanya miliknya), /pesanan/baru (admin), /pesanan/{id} (lihat), /pesanan/{id}/ubah (admin),
POST /pesanan/{id}/status, /pelanggan (admin, bendahara lihat), /pelanggan/baru dan /ubah (admin)

## Alur status
calon_pesanan > menunggu_konfirmasi > menunggu_dp > menunggu_pengerjaan > sedang_dikerjakan > menunggu_qc >
(menunggu_revisi, maks 3x) > menunggu_pelunasan > selesai. dibatalkan dari status mana pun yang belum akhir, wajib beralasan.
Karyawan (pesanan sendiri): mulai kerjakan, kirim ke QC, lanjut setelah revisi. Selebihnya admin.

## Aturan
- Nomor pesanan DA-YYYY-NNNN dari id (unik, tanpa balapan). Data historis DA-H-xx tidak disentuh.
- Total = jumlah subtotal item; Express menambah baris dari layanan tambahan (is_addon).
- Layanan/harga dikunci setelah pengerjaan dimulai atau ada pembayaran.
- Permintaan website dikonversi sekali (order_requests.order_id).
- Token _once mencegah pesanan ganda karena klik dua kali.
- Belum ada: unggah file desain (order_files), catatan revisi (order_revisions), pembayaran (Tahap 5B).
