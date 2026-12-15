<?php

namespace App\Http\Middleware;

use App\Models\SecretaryApprovalRequest;
use App\Services\SecretaryApprovalService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SecretaryApprovalMiddleware
{
    private const DIRECT_ACTIONS = [
        'logout',
        'profile.photo',
        'profile.whatsapp',
        'admin.qris.preview',
        'admin.requests.ai-draft',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $approvalId = $request->attributes->get('secretary_approval_id');
        if ($approvalId !== null) {
            $approval = SecretaryApprovalRequest::query()
                ->with('actor')
                ->whereKey($approvalId)
                ->where('status', 'applying')
                ->whereNotNull('reviewed_by')
                ->first();

            abort_unless(
                $approval
                    && $approval->actor?->is_active
                    && $approval->actor->hasRole('sekretaris')
                    && $approval->route_name === $request->route()?->getName(),
                403,
                'Permintaan perubahan ini belum disetujui Admin.'
            );

            Auth::guard('web')->setUser($approval->actor);
            $request->setUserResolver(fn () => $approval->actor);

            return $next($request);
        }

        $user = $request->user();
        if (! $user?->hasRole('sekretaris') || in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        if (in_array($request->route()?->getName(), self::DIRECT_ACTIONS, true)) {
            return $next($request);
        }

        $approval = app(SecretaryApprovalService::class)->queue($request);
        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Perubahan menunggu persetujuan Admin/Owner.',
                'approval_id' => $approval->id,
            ], 202);
        }

        return back()->with('status', "Permintaan perubahan #{$approval->id} dikirim. Data belum berubah sampai disetujui Admin/Owner.");
    }
}
