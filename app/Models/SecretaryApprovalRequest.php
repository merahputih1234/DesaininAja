<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecretaryApprovalRequest extends Model
{
    protected $fillable = [
        'actor_id',
        'reviewed_by',
        'route_name',
        'method',
        'uri',
        'payload',
        'files',
        'status',
        'review_note',
        'applied_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'encrypted:array',
            'files' => 'array',
            'applied_at' => 'datetime',
        ];
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    /** @return array<string, string> */
    public function reviewFields(): array
    {
        $fields = [];

        foreach ($this->payload ?? [] as $key => $value) {
            if (in_array($key, ['_token', '_method'], true)) {
                continue;
            }

            $fields[$key] = in_array($key, ['password', 'password_confirmation', 'current_password'], true)
                ? '(disembunyikan)'
                : (is_array($value) ? (string) json_encode($value, JSON_UNESCAPED_UNICODE) : (string) $value);
        }

        foreach ($this->fileNames($this->files ?? []) as $key => $name) {
            $fields[$key] = "Berkas: {$name}";
        }

        return $fields;
    }

    /** @param array<string|int, mixed> $files
     * @return array<string, string>
     */
    private function fileNames(array $files, string $prefix = ''): array
    {
        $names = [];

        foreach ($files as $key => $file) {
            $field = $prefix === '' ? (string) $key : $prefix.'.'.$key;
            if (is_array($file) && isset($file['name'])) {
                $names[$field] = basename((string) $file['name']);
            } elseif (is_array($file)) {
                $names += $this->fileNames($file, $field);
            }
        }

        return $names;
    }
}
