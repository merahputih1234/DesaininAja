<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\AuditLogger;
use App\Services\QrisService;
use App\Support\QrisSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QrisSettingsController extends Controller
{
    public function __construct(private QrisService $qris) {}

    public function show(): JsonResponse
    {
        $settings = QrisSettings::all();
        $validation = $this->qris->validateQRIS($settings['qris_static_string']);
        $parsed = $validation['valid'] ? $this->qris->parseQRIS($settings['qris_static_string']) : null;

        return response()->json([
            'qris_enabled' => $settings['qris_enabled'] === '1',
            'qris_static_string' => $settings['qris_static_string'],
            'qris_fee_type' => $settings['qris_fee_type'],
            'qris_fee_value' => (float) $settings['qris_fee_value'],
            'qris_dp_percent' => (int) $settings['qris_dp_percent'],
            'qris_instructions' => $settings['qris_instructions'],
            'is_ready' => QrisSettings::isReady($this->qris),
            'merchant_name' => $parsed['merchantName'] ?? null,
            'merchant_city' => $parsed['merchantCity'] ?? null,
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'qris_enabled' => ['required', 'boolean'],
            'qris_static_string' => ['required', 'string', 'max:2000'],
            'qris_fee_type' => ['required', Rule::in(['none', 'fixed', 'percentage'])],
            'qris_fee_value' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'qris_dp_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'qris_instructions' => ['nullable', 'string', 'max:1000'],
        ]);

        $staticString = trim(str_replace(["\r", "\n", "\t"], '', $data['qris_static_string']));
        $validation = $this->qris->validateQRIS($staticString);
        if (! $validation['valid']) {
            throw ValidationException::withMessages([
                'qris_static_string' => 'Format QRIS tidak valid: '.implode(' ', $validation['errors']),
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
            'qris_enabled' => $request->boolean('qris_enabled') ? '1' : '0',
            'qris_static_string' => $staticString,
            'qris_fee_type' => $data['qris_fee_type'],
            'qris_fee_value' => $feeValue === '' ? '0' : $feeValue,
            'qris_dp_percent' => (string) (int) $data['qris_dp_percent'],
            'qris_instructions' => trim((string) ($data['qris_instructions'] ?? '')) ?: QrisSettings::DEFAULT_INSTRUCTIONS,
        ];

        QrisSettings::setMany($after);
        AuditLogger::log('qris_settings.updated', null, $before, [...$after, 'via' => 'api'], $request->user()->id);

        return $this->show();
    }

    public function preview(Request $request): JsonResponse
    {
        $data = $request->validate([
            'static_string' => ['required', 'string', 'max:2000'],
            'amount' => ['required', 'integer', 'min:1', 'max:100000000'],
            'fee_type' => ['required', Rule::in(['none', 'fixed', 'percentage'])],
            'fee_value' => ['nullable', 'numeric', 'min:0', 'max:10000000'],
        ]);

        $staticString = trim(str_replace(["\r", "\n", "\t"], '', $data['static_string']));
        $validation = $this->qris->validateQRIS($staticString);
        if (! $validation['valid']) {
            return response()->json([
                'valid' => false,
                'message' => implode(' ', $validation['errors']),
            ], 422);
        }

        $amount = (int) $data['amount'];
        $feeType = $data['fee_type'];
        $feeValue = (float) ($data['fee_value'] ?? 0);
        $fee = $feeType === 'none' || $feeValue <= 0
            ? null
            : ['type' => $feeType, 'value' => $feeValue];

        return response()->json([
            'valid' => true,
            'parsed' => $this->qris->parseQRIS($staticString),
            'dynamic_payload' => $this->qris->convertQRIS($staticString, $amount, $fee),
            'totals' => $this->qris->calculateTotals($amount, $feeType, $feeValue),
        ]);
    }
}
