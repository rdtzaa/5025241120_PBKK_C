<?php

namespace App\Services;

use App\Models\ActivityLogModel;

/**
 * Audit log (NFR-015): aktivitas penting pengguna, admin, dan transaksi.
 */
class ActivityLogger
{
    public function log(string $activity, ?string $description = null, ?int $userId = null): void
    {
        $request = service('request');
        $ip      = method_exists($request, 'getIPAddress') ? $request->getIPAddress() : null;
        $agent   = null;
        if (method_exists($request, 'getUserAgent')) {
            $ua    = $request->getUserAgent();
            $agent = $ua->getBrowser() ? trim($ua->getBrowser() . ' · ' . $ua->getPlatform()) : mb_substr((string) $ua, 0, 255);
        }

        try {
            model(ActivityLogModel::class)->insert([
                'user_id'     => $userId ?? user_id(),
                'activity'    => mb_substr($activity, 0, 60),
                'description' => $description ? mb_substr($description, 0, 255) : null,
                'ip_address'  => $ip,
                'user_agent'  => $agent,
            ]);
        } catch (\Throwable $e) {
            log_message('error', 'Gagal mencatat activity log: ' . $e->getMessage());
        }
    }
}
