<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\QrisService;
use App\Support\QrisSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QrisController extends Controller
{
    public function __construct(private QrisService $qris) {}

    public function edit(): View
    {
        $settings = QrisSettings::all();
        $staticString = $settings['qris_static_string'];
        $validation = $staticString !== '' ? $this->qris->validateQRIS($staticString) : ['valid' => false, 'errors' => ['Belum diisi.']];
        $parsed = $validation['valid'] ? $this->qris->parseQRIS($staticString) : null;

        return view('admin.qris.edit', [
            'settings'      => $settings,
            'validation'    => $validation,
            'parsed'        => $parsed,
            'defaultStatic' => QrisService::DEFAULT_STATIC_QRIS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'qris_enabled'       => ['nullable', 'boolean'],
            'qris_static_string' => ['required', 'string', 'max:2000'],
            'qris_fee_type'      => ['required', Rule::in(['none', 'fixed', 'percentage'])],
            'qris_fee_value'     => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'qris_dp_percent'    => ['required', 'integer', 'min:1', 'max:100'],
            'qris_instructions'  => ['nullable', 'string', 'max:1000'],
        ], [
            'qris_static_string.required' => 'String QRIS statis wajib diisi (atau unggah gambar QRIS).',
            'qris_dp_percent.min'         => 'Persentase DP minimal 1%.',
            'qris_dp_percent.max'         => 'Persentase DP maksimal 100%.',
        ]);

        $staticString = preg_replace('/\s+/', '', trim($data['qris_static_string'])) ?? '';
        // Jika merchant name memiliki spasi, jangan hapus spasi di dalam string! Trim saja newline/tab di ujung.
        $staticString = trim(str_replace(["\r", "\n", "\t"], '', $data['qris_static_string']));

        $validation = $this->qris->validateQRIS($staticString);
        if (! $validation['valid']) {
            throw ValidationException::withMessages([
                'qris_static_string' => 'Format QRIS tidak valid: ' . implode(' ', $validation['errors']),
            ]);
        }

        if ($data['qris_fee_type'] === 'percentage' && (float) ($data['qris_fee_value'] ?? 0) > 50) {
            throw ValidationException::withMessages([
                'qris_fee_value' => 'Biaya persentase maksimal 50%.',
            ]);
        }

        $feeValue = $data['qris_fee_type'] === 'none'
            ? '0'
            : rtrim(rtrim(number_format((float) ($data['qris_fee_value'] ?? 0), 2, '.', ''), '0'), '.');

        $before = QrisSettings::all();
        $after = [
            'qris_enabled'       => $request->boolean('qris_enabled') ? '1' : '0',
            'qris_static_string' => $staticString,
            'qris_fee_type'      => $data['qris_fee_type'],
            'qris_fee_value'     => $feeValue === '' ? '0' : $feeValue,
            'qris_dp_percent'    => (string) (int) $data['qris_dp_percent'],
            'qris_instructions'  => trim((string) ($data['qris_instructions'] ?? '')) ?: QrisSettings::DEFAULT_INSTRUCTIONS,
        ];

        QrisSettings::setMany($after);
        AuditLogger::log('qris_settings.updated', null, $before, $after, $request->user()->id);

        return redirect()->route('admin.qris.edit')->with('status', 'Pengaturan QRIS dinamis berhasil disimpan.');
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'static_string' => ['required', 'string', 'max:2000'],
            'amount'        => ['required', 'integer', 'min:1', 'max:100000000'],
            'fee_type'      => ['required', Rule::in(['none', 'fixed', 'percentage'])],
            'fee_value'     => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $static = trim(str_replace(["\r", "\n", "\t"], '', $data['static_string']));
        $validation = $this->qris->validateQRIS($static);
        if (! $validation['valid']) {
            return response()->json([
                'valid'   => false,
                'message' => implode(' ', $validation['errors']),
            ], 422);
        }

        $fee = $data['fee_type'] === 'none' || (float) ($data['fee_value'] ?? 0) <= 0
            ? null
            : ['type' => $data['fee_type'], 'value' => (float) $data['fee_value']];

        $dynamicPayload = $this->qris->convertQRIS($static, (int) $data['amount'], $fee);
        $parsed = $this->qris->parseQRIS($static);
        $totals = $this->qris->calculateTotals((int) $data['amount'], $data['fee_type'], (float) ($data['fee_value'] ?? 0));

        return response()->json([
            'valid'           => true,
            'parsed'          => $parsed,
            'dynamic_payload' => $dynamicPayload,
            'totals'          => $totals,
        ]);
    }
}
