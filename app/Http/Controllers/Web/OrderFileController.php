<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\AdminNotificationService;
use App\Services\AuditLogger;
use App\Services\OrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderFileController extends Controller
{
    public const TYPES = ['brief' => 'Brief', 'design' => 'Desain', 'final' => 'File final'];

    public function __construct(private OrderService $orders) {}

    private function find(Request $request, int $id): Order
    {
        return Order::visibleTo($request->user())->findOrFail($id); // pesanan orang lain = 404
    }

    public function store(Request $request, int $order): RedirectResponse
    {
        $user = $request->user();
        $order = $this->find($request, $order);
        abort_if($this->orders->isTerminal($order->status), 403, 'Pesanan sudah selesai atau dibatalkan.');

        $isAdmin = $user->hasRole('admin', 'sekretaris');
        $ownDesigner = $user->hasRole('karyawan') && (int) $order->designer_id === (int) $user->employee?->id;
        abort_unless($isAdmin || $ownDesigner, 403);

        $allowed = $isAdmin ? array_keys(self::TYPES) : ['design'];
        $data = $request->validate([
            'type' => ['required', Rule::in($allowed)],
            // Tipe dicek dari isi file. Maksimal 20 MB.
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf,zip', 'max:20480'],
        ], [
            'file.max' => 'Ukuran berkas maksimal 20 MB.',
            'file.mimes' => 'Berkas harus berupa JPG, PNG, WEBP, PDF, atau ZIP.',
            'file.uploaded' => 'Berkas gagal diunggah. Ukurannya mungkin melebihi batas server (upload_max_filesize).',
        ]);

        $file = $request->file('file');
        $path = $file->store("order-files/{$order->id}", 'local'); // disk privat, di luar folder publik
        $id = DB::table('order_files')->insertGetId([
            'order_id' => $order->id, 'uploaded_by' => $user->id, 'type' => $data['type'], 'path' => $path,
            'original_name' => mb_substr(basename($file->getClientOriginalName()), 0, 255),
            'mime' => $file->getMimeType(), 'size' => $file->getSize(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        AuditLogger::log('order_file.uploaded', $order, null, ['file_id' => $id, 'type' => $data['type'], 'name' => $file->getClientOriginalName()], $user->id);
        AdminNotificationService::fileUploaded($order, $data['type'], $file->getClientOriginalName(), $user);

        return redirect()->route('orders.show', $order->id)->with('status', 'Berkas diunggah.');
    }

    public function download(Request $request, int $order, int $file): StreamedResponse
    {
        $order = $this->find($request, $order);
        $row = DB::table('order_files')->where('order_id', $order->id)->where('id', $file)->first();
        abort_unless($row && Storage::disk('local')->exists($row->path), 404);

        return Storage::disk('local')->download($row->path, $row->original_name, ['X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Request $request, int $order, int $file): RedirectResponse
    {
        $user = $request->user();
        $order = $this->find($request, $order);
        $row = DB::table('order_files')->where('order_id', $order->id)->where('id', $file)->first();
        abort_unless($row, 404);
        abort_unless($user->hasRole('admin', 'sekretaris') || (int) $row->uploaded_by === (int) $user->id, 403);
        abort_if($this->orders->isTerminal($order->status), 403, 'Pesanan sudah selesai atau dibatalkan.');

        Storage::disk('local')->delete($row->path);
        DB::table('order_files')->where('id', $row->id)->delete();
        AuditLogger::log('order_file.deleted', $order, ['file_id' => $row->id, 'type' => $row->type, 'name' => $row->original_name], null, $user->id);

        return redirect()->route('orders.show', $order->id)->with('status', 'Berkas dihapus.');
    }
}
