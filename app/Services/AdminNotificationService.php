<?php

namespace App\Services;

use App\Models\AdminNotification;
use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\Payment;
use App\Models\PaymentConfirmation;
use App\Models\User;
use App\Support\Site;

class AdminNotificationService
{
    public const TYPE_ORDER_REQUEST = 'order_request';
    public const TYPE_ORDER_CREATED = 'order_created';
    public const TYPE_PAYMENT_CONFIRMATION = 'payment_confirmation';
    public const TYPE_PAYMENT_RECORDED = 'payment_recorded';
    public const TYPE_PROCESS_UPDATED = 'process_updated';

    public static function orderRequestReceived(OrderRequest $req): AdminNotification
    {
        $service = $req->service_name ?: 'Konsultasi layanan';
        $express = $req->is_express ? ' (Express)' : '';

        return AdminNotification::create([
            'type'             => self::TYPE_ORDER_REQUEST,
            'title'            => "Pesanan masuk: {$req->request_no}",
            'message'          => mb_substr("{$req->name} mengirim permintaan {$service}{$express}.", 0, 490),
            'entity_type'      => 'OrderRequest',
            'entity_id'        => $req->id,
            'order_request_id' => $req->id,
            'actor_name'       => $req->name,
        ]);
    }

    public static function orderCreated(Order $order, ?User $by = null): AdminNotification
    {
        $customerName = $order->customer?->name ?? 'Pelanggan';
        $actor = $by?->name ?? 'Sistem';

        return AdminNotification::create([
            'type'        => self::TYPE_ORDER_CREATED,
            'title'       => "Pesanan baru: {$order->order_no}",
            'message'     => mb_substr("Pesanan untuk {$customerName} senilai " . Site::rupiah((int) $order->total_price) . " dibuat oleh {$actor}.", 0, 490),
            'entity_type' => 'Order',
            'entity_id'   => $order->id,
            'order_id'    => $order->id,
            'actor_name'  => $actor,
        ]);
    }

    public static function paymentConfirmationReceived(PaymentConfirmation $conf, Order $order): AdminNotification
    {
        $typeLabel = PaymentService::TYPES[$conf->type] ?? strtoupper($conf->type);
        $payer = $conf->payer_name ?: ($order->customer?->name ?? 'Pelanggan');
        $amount = Site::rupiah((int) $conf->amount);

        return AdminNotification::create([
            'type'        => self::TYPE_PAYMENT_CONFIRMATION,
            'title'       => "Pembayaran QRIS masuk: {$order->order_no}",
            'message'     => mb_substr("{$payer} mengirim bukti {$typeLabel} {$amount}. Menunggu verifikasi admin.", 0, 490),
            'entity_type' => 'PaymentConfirmation',
            'entity_id'   => $conf->id,
            'order_id'    => $order->id,
            'actor_name'  => $payer,
        ]);
    }

    public static function paymentRecorded(Payment $payment, Order $order, ?User $by = null): AdminNotification
    {
        $typeLabel = PaymentService::TYPES[$payment->type] ?? strtoupper($payment->type);
        $methodLabel = PaymentService::METHODS[$payment->method] ?? ($payment->method ?: 'Pembayaran');
        $amount = Site::rupiah((int) $payment->amount);
        $actor = $by?->name ?? 'Sistem';

        return AdminNotification::create([
            'type'        => self::TYPE_PAYMENT_RECORDED,
            'title'       => "Pembayaran masuk: {$order->order_no}",
            'message'     => mb_substr("{$typeLabel} {$amount} ({$methodLabel}) dicatat oleh {$actor}.", 0, 490),
            'entity_type' => 'Payment',
            'entity_id'   => $payment->id,
            'order_id'    => $order->id,
            'actor_name'  => $actor,
        ]);
    }

    public static function processUpdated(Order $order, string $fromStatus, string $toStatus, ?User $by = null, ?string $note = null): AdminNotification
    {
        $fromLabel = OrderService::STATUSES[$fromStatus] ?? $fromStatus;
        $toLabel = OrderService::STATUSES[$toStatus] ?? $toStatus;
        $actor = $by?->name ?? 'Sistem';
        $detail = "Status {$order->order_no}: {$fromLabel} → {$toLabel} oleh {$actor}.";
        if ($note !== null && trim($note) !== '') {
            $detail .= ' Catatan: ' . trim($note);
        }

        return AdminNotification::create([
            'type'        => self::TYPE_PROCESS_UPDATED,
            'title'       => "Update proses: {$order->order_no}",
            'message'     => mb_substr($detail, 0, 490),
            'entity_type' => 'Order',
            'entity_id'   => $order->id,
            'order_id'    => $order->id,
            'actor_name'  => $actor,
        ]);
    }

    public static function fileUploaded(Order $order, string $fileType, string $fileName, ?User $by = null): AdminNotification
    {
        $typeLabel = match ($fileType) {
            'brief'  => 'brief',
            'design' => 'desain',
            'final'  => 'file final',
            default  => $fileType,
        };
        $actor = $by?->name ?? 'Sistem';

        return AdminNotification::create([
            'type'        => self::TYPE_PROCESS_UPDATED,
            'title'       => "Update berkas: {$order->order_no}",
            'message'     => mb_substr("{$actor} mengunggah {$typeLabel} ({$fileName}).", 0, 490),
            'entity_type' => 'Order',
            'entity_id'   => $order->id,
            'order_id'    => $order->id,
            'actor_name'  => $actor,
        ]);
    }
}
