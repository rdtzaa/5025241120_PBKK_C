<?php

namespace App\Services;

use App\Models\SettingModel;

/**
 * Konfigurasi aplikasi yang bisa diubah admin (tabel settings), dengan nilai default.
 */
class SettingsService
{
    public const DEFAULTS = [
        'app_name'                => 'TIKETIN',
        'admin_fee'               => '5000',
        'payment_timeout_minutes' => '15',
        'support_email'           => 'bantuan@tiketin.local',
        'max_tickets_per_order'   => '10',
    ];

    private ?array $cache = null;

    public function all(): array
    {
        if ($this->cache === null) {
            $this->cache = self::DEFAULTS;
            try {
                foreach (model(SettingModel::class)->findAll() as $row) {
                    $this->cache[$row['setting_key']] = $row['setting_value'];
                }
            } catch (\Throwable) {
                // tabel belum dimigrasi: pakai default
            }
        }

        return $this->cache;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function int(string $key): int
    {
        return (int) $this->get($key, self::DEFAULTS[$key] ?? 0);
    }

    public function set(string $key, string $value): void
    {
        $model = model(SettingModel::class);
        $row   = $model->where('setting_key', $key)->first();
        $row ? $model->update($row['id'], ['setting_value' => $value])
             : $model->insert(['setting_key' => $key, 'setting_value' => $value]);
        $this->cache = null;
    }
}
