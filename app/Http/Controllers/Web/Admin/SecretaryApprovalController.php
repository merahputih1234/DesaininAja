<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Models\SecretaryApprovalRequest;
use App\Services\SecretaryApprovalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class SecretaryApprovalController extends Controller
{
    public function index(): View
    {
        $requests = SecretaryApprovalRequest::query()
            ->with(['actor', 'reviewer'])
            ->whereIn('status', ['pending', 'failed'])
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(20);

        return view('admin.approvals.index', ['requests' => $requests]);
    }

    public function show(SecretaryApprovalRequest $approval): View
    {
        $approval->load(['actor', 'reviewer']);

        return view('admin.approvals.show', ['approval' => $approval]);
    }

    public function approve(
        Request $request,
        SecretaryApprovalRequest $approval,
        SecretaryApprovalService $service
    ): RedirectResponse {
        try {
            $service->apply($request, $approval);
        } catch (ValidationException $exception) {
            return back()->withErrors($exception->errors());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['approval' => $exception->getMessage()]);
        }

        $service->deleteFiles($approval);

        return redirect()->route('admin.approvals.index')->with('status', "Permintaan #{$approval->id} disetujui dan diterapkan.");
    }

    public function reject(
        Request $request,
        SecretaryApprovalRequest $approval,
        SecretaryApprovalService $service
    ): RedirectResponse {
        $data = $request->validate([
            'review_note' => ['required', 'string', 'max:500'],
        ]);

        DB::transaction(function () use ($approval, $request, $data): void {
            $locked = SecretaryApprovalRequest::query()->lockForUpdate()->findOrFail($approval->id);
            abort_unless(in_array($locked->status, ['pending', 'failed'], true), 409, 'Permintaan ini sudah ditinjau.');

            $locked->forceFill([
                'status' => 'rejected',
                'reviewed_by' => $request->user()->id,
                'review_note' => trim($data['review_note']),
            ])->save();
        });

        $service->deleteFiles($approval);

        return redirect()->route('admin.approvals.index')->with('status', "Permintaan #{$approval->id} ditolak.");
    }
}
