<?php

namespace App\Services;

use App\Models\SecretaryApprovalRequest;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class SecretaryApprovalService
{
    public function queue(Request $request): SecretaryApprovalRequest
    {
        $routeName = $request->route()?->getName();
        if (! $routeName) {
            throw new RuntimeException('Perubahan Sekretaris tidak dapat diajukan karena rute tidak memiliki nama.');
        }

        $approval = SecretaryApprovalRequest::create([
            'actor_id' => $request->user()->id,
            'route_name' => $routeName,
            'method' => $request->method(),
            'uri' => $request->getRequestUri(),
            'payload' => Arr::except($request->input(), ['_token', '_method']),
            'status' => 'pending',
        ]);

        try {
            $approval->files = $this->storeFiles($request->allFiles(), $approval->id);
            $approval->save();
        } catch (Throwable $exception) {
            Storage::disk('local')->deleteDirectory("secretary-approvals/{$approval->id}");
            $approval->delete();

            throw $exception;
        }

        return $approval;
    }

    public function apply(Request $reviewRequest, SecretaryApprovalRequest $approval): Response
    {
        $approval->loadMissing('actor');
        $actor = $approval->actor;
        if (! $actor || ! $actor->is_active) {
            throw new RuntimeException('Akun Sekretaris yang mengajukan perubahan sudah tidak aktif.');
        }

        $reviewerId = $reviewRequest->user()->id;
        $payload = $approval->payload ?? [];
        $payload['_token'] = $reviewRequest->session()->token();
        $session = $reviewRequest->session();
        $sessionCookie = (string) config('session.cookie');
        $encryptedSessionId = app('encrypter')->encrypt(
            CookieValuePrefix::create($sessionCookie, app('encrypter')->getKey()).$session->getId(),
            EncryptCookies::serialized($sessionCookie)
        );
        $replayRequest = Request::create(
            $approval->uri,
            $approval->method,
            $payload,
            [$sessionCookie => $encryptedSessionId],
            $this->restoreFiles($approval->files ?? [])
        );
        $replayRequest->setLaravelSession($session);
        $replayRequest->attributes->set('secretary_approval_id', $approval->id);

        $originalRequest = app('request');
        $originalUser = Auth::guard('web')->user();
        app()->instance('request', $replayRequest);
        Auth::guard('web')->setUser($actor);

        try {
            return DB::transaction(function () use ($approval, $reviewerId, $replayRequest): Response {
                $locked = SecretaryApprovalRequest::query()->lockForUpdate()->findOrFail($approval->id);
                if ($locked->status !== 'pending') {
                    throw new RuntimeException('Permintaan ini sudah ditinjau sebelumnya.');
                }

                $locked->forceFill([
                    'status' => 'applying',
                    'reviewed_by' => $reviewerId,
                    'review_note' => null,
                ])->save();

                $session = $replayRequest->session();
                $previousErrors = $session->get('errors');
                $session->forget('errors');
                $validationMessages = [];
                try {
                    $response = app('router')->dispatch($replayRequest);
                    $validationErrors = $session->get('errors');
                    if ($validationErrors instanceof ViewErrorBag && $validationErrors->any()) {
                        $validationMessages = $validationErrors->getBag('default')->all();
                    } elseif (is_array($validationErrors)) {
                        foreach ($validationErrors as $errorBag) {
                            if (! is_array($errorBag)) {
                                continue;
                            }

                            foreach ($errorBag['messages'] ?? [] as $messages) {
                                $validationMessages = array_merge($validationMessages, (array) $messages);
                            }
                        }
                    }
                } finally {
                    if ($previousErrors !== null) {
                        $session->put('errors', $previousErrors);
                    } else {
                        $session->forget('errors');
                    }
                }

                if ($validationMessages !== []) {
                    throw new RuntimeException(implode(' ', $validationMessages));
                }

                if ($response->getStatusCode() >= 400) {
                    throw new RuntimeException("Aksi yang disetujui gagal saat diterapkan (HTTP {$response->getStatusCode()}).");
                }

                $locked->forceFill([
                    'status' => 'approved',
                    'applied_at' => now(),
                ])->save();

                return $response;
            });
        } catch (Throwable $exception) {
            SecretaryApprovalRequest::query()
                ->whereKey($approval->id)
                ->where('status', 'pending')
                ->whereNull('reviewed_by')
                ->update([
                    'status' => 'failed',
                    'reviewed_by' => $reviewerId,
                    'review_note' => $exception instanceof ValidationException
                    ? implode(' ', $exception->validator->errors()->all())
                    : $exception->getMessage(),
                ]);

            throw $exception;
        } finally {
            Auth::guard('web')->setUser($originalUser);
            app()->instance('request', $originalRequest);
        }
    }

    public function deleteFiles(SecretaryApprovalRequest $approval): void
    {
        Storage::disk('local')->deleteDirectory("secretary-approvals/{$approval->id}");
    }

    /** @param array<string|int, mixed> $files
     * @return array<string|int, mixed>
     */
    private function storeFiles(array $files, int $approvalId): array
    {
        $storedFiles = [];

        foreach ($files as $key => $file) {
            if (is_array($file)) {
                $storedFiles[$key] = $this->storeFiles($file, $approvalId);

                continue;
            }

            if (! $file instanceof UploadedFile) {
                continue;
            }

            $path = $file->store("secretary-approvals/{$approvalId}", 'local');
            if (! is_string($path)) {
                throw new RuntimeException('Berkas permintaan Sekretaris gagal disimpan dengan aman.');
            }

            $storedFiles[$key] = [
                'path' => $path,
                'name' => basename($file->getClientOriginalName()),
                'mime' => $file->getMimeType(),
            ];
        }

        return $storedFiles;
    }

    /** @param array<string|int, mixed> $files
     * @return array<string|int, mixed>
     */
    private function restoreFiles(array $files): array
    {
        $restoredFiles = [];

        foreach ($files as $key => $file) {
            if (is_array($file) && isset($file['path'], $file['name'])) {
                $path = Storage::disk('local')->path($file['path']);
                if (! is_file($path)) {
                    throw new RuntimeException('Berkas permintaan tidak ditemukan; Admin dapat menolak permintaan ini.');
                }

                $restoredFiles[$key] = new UploadedFile($path, $file['name'], $file['mime'] ?? null, UPLOAD_ERR_OK, true);

                continue;
            }

            if (is_array($file)) {
                $restoredFiles[$key] = $this->restoreFiles($file);
            }
        }

        return $restoredFiles;
    }
}
