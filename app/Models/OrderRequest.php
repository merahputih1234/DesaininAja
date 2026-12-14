<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Permintaan pesanan dari form website. Diubah menjadi pesanan resmi (orders) di Tahap 5. */
class OrderRequest extends Model
{
    public const STATUSES = [
        'baru'              => 'Baru',
        'dihubungi'         => 'Sudah dihubungi',
        'dijadikan_pesanan' => 'Dijadikan pesanan',
        'ditolak'           => 'Ditolak',
    ];

    public const CUSTOMER_TYPES = [
        'umkm'       => 'UMKM / usaha',
        'mahasiswa'  => 'Mahasiswa',
        'organisasi' => 'Organisasi',
        'event'      => 'Panitia acara',
        'umum'       => 'Umum',
    ];

    protected $fillable = [
        'request_no', 'name', 'whatsapp', 'email', 'customer_type', 'service_id', 'service_name',
        'is_express', 'deadline', 'brief', 'reference_link', 'status', 'admin_note',
        'handled_by', 'handled_at', 'ip_address', 'order_id',
    ];

    protected function casts(): array
    {
        return ['is_express' => 'boolean', 'deadline' => 'date', 'handled_at' => 'datetime'];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
