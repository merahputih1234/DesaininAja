<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class AdminNotification extends Model
{
    protected $fillable = [
        'type',
        'title',
        'message',
        'entity_type',
        'entity_id',
        'order_id',
        'order_request_id',
        'actor_name',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'entity_id'        => 'integer',
            'order_id'         => 'integer',
            'order_request_id' => 'integer',
            'read_at'          => 'datetime',
        ];
    }

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    public function targetUrl(): string
    {
        if ($this->order_id) {
            return route('orders.show', $this->order_id);
        }
        if ($this->order_request_id) {
            return route('admin.requests.show', $this->order_request_id);
        }

        return route('admin.notifications.index');
    }

    public function categoryLabel(): string
    {
        return match ($this->type) {
            'order_request', 'order_created' => 'Pesanan masuk',
            'payment_confirmation', 'payment_recorded' => 'Pembayaran masuk',
            'process_updated' => 'Update proses',
            default => 'Notifikasi',
        };
    }

    public function toApiArray(): array
    {
        return [
            'id'               => $this->id,
            'type'             => $this->type,
            'category_label'   => $this->categoryLabel(),
            'title'            => $this->title,
            'message'          => $this->message,
            'entity_type'      => $this->entity_type,
            'entity_id'        => $this->entity_id,
            'order_id'         => $this->order_id,
            'order_request_id' => $this->order_request_id,
            'actor_name'       => $this->actor_name,
            'target_url'       => $this->targetUrl(),
            'is_read'          => $this->read_at !== null,
            'read_at'          => $this->read_at?->toIso8601String(),
            'created_at'       => $this->created_at?->toIso8601String(),
            'time_ago'         => $this->created_at?->diffForHumans(),
        ];
    }
}
