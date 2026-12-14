<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AdminNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $afterId = $request->integer('after_id');
        $unreadOnly = $request->boolean('unread_only', false);
        $limit = max(1, min(50, $request->integer('limit', 30)));

        $items = AdminNotification::query()
            ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
            ->when($unreadOnly, fn ($q) => $q->unread())
            ->orderByDesc('id')
            ->limit($limit)
            ->get();

        return response()->json([
            'unread_count' => AdminNotification::unread()->count(),
            'latest_id'    => (int) (AdminNotification::max('id') ?? 0),
            'items'        => $items->map(fn (AdminNotification $n) => $n->toApiArray())->values(),
        ]);
    }

    public function read(AdminNotification $notification): JsonResponse
    {
        if ($notification->read_at === null) {
            $notification->update(['read_at' => now()]);
        }

        return response()->json([
            'message'      => 'Notifikasi ditandai sudah dibaca.',
            'unread_count' => AdminNotification::unread()->count(),
        ]);
    }

    public function readAll(): JsonResponse
    {
        AdminNotification::unread()->update(['read_at' => now()]);

        return response()->json([
            'message'      => 'Semua notifikasi ditandai sudah dibaca.',
            'unread_count' => 0,
        ]);
    }
}
