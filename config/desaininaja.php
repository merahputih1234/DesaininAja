<?php

// Info kontak publik. Diisi lewat .env. Di Tahap 4B dipindahkan ke CMS (bisa diubah dari dashboard).
return [
    'whatsapp'    => env('DESAININAJA_WHATSAPP', ''),            // contoh: 6281234567890
    'instagram'   => env('DESAININAJA_INSTAGRAM', 'desainin_.aja'),
    'email'       => env('DESAININAJA_EMAIL', ''),
    'city'        => env('DESAININAJA_CITY', 'Purwokerto'),
    'express_fee' => (int) env('DESAININAJA_EXPRESS_FEE', 10000), // cadangan bila tidak ada di tabel services
];
