<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(Request $request): View
    {
        $type = trim((string) $request->query('type', ''));
        $query = AdminNotification::query()->orderByDesc('id');

        if ($type !== '') {
            match ($type) {
                'order'   => $query->whereIn('type', ['order_request', 'order_created']),
                'payment' => $query->whereIn('type', ['payment_confirmation', 'payment_recorded']),
                'process' => $query->where('type', 'process_updated'),
                default   => null,
            };
        }

        return view('admin.notifications.index', [
            'notifications' => $query->paginate(25)->withQueryString(),
            'unreadCount'   => AdminNotification::unread()->count(),
            'type'          => $type,
        ]);
    }

    public function feed(Request $request): JsonResponse
    {
        $afterId = $request->integer('after_id');
        $limit = max(1, min(40, $request->integer('limit', 15)));

        $items = AdminNotification::query()
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return response()->json([
            'unread_count' => AdminNotification::unread()->count(),
            'latest_id'    => (int) (AdminNotification::max('id') ?? 0),
            'items'        => $items->map(fn (AdminNotification $n) => $n->toApiArray())->values(),
        ]);
    }

    public function read(Request $request, AdminNotification $notification): JsonResponse|RedirectResponse
    {
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'ok'           => true,
                'unread_count' => AdminNotification::unread()->count(),
                'target_url'   => $notification->targetUrl(),
            ]);
        }

        return redirect()->to($notification->targetUrl());
    }

    public function readAll(Request $request): JsonResponse|RedirectResponse
    {
        AdminNotification::unread()->update(['read_at' => now()]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok'           => true,
                'unread_count' => 0,
            ]);
        }

        return redirect()->back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
