# Tahap 4A: Website publik + permintaan pesanan

## Rute publik
/, /tentang, /layanan, /harga, /portofolio, /testimoni, /cara-pemesanan, /kontak, /pesan (GET, POST throttle 5/menit), /pesan/terkirim

## Rute admin (auth + role:admin)
GET /admin/permintaan, GET /admin/permintaan/{id}, PATCH /admin/permintaan/{id}

## Tabel baru
- order_requests: permintaan dari form website (nomor WEB-YYYY-NNNNN, status baru/dihubungi/dijadikan_pesanan/ditolak).
  Bukan tabel orders. Konversi ke pesanan resmi di Tahap 5.
- portfolio_items, testimonials: konten publik; CRUD admin di Tahap 4B.

## Konfigurasi .env
DESAININAJA_WHATSAPP=62xxxxxxxxxx   (kosong = tombol WhatsApp disembunyikan)
DESAININAJA_INSTAGRAM=desainin_.aja

## Belum ada (Tahap 4B)
CMS harga/portofolio/testimoni/kontak, unggah gambar portofolio, audit log untuk perubahan status permintaan.
