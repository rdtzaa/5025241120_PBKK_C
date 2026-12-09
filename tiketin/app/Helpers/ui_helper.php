<?php

/**
 * Helper tampilan TIKETIN: format angka/tanggal dan komponen kecil design system.
 */

if (! function_exists('rupiah')) {
    function rupiah(float|int|string|null $amount): string
    {
        return 'Rp' . number_format((float) $amount, 0, ',', '.');
    }
}

if (! function_exists('rupiah_short')) {
    /** Rp148,6 jt / Rp1,2 M — untuk kartu KPI. */
    function rupiah_short(float|int|string|null $amount): string
    {
        $n = (float) $amount;
        if ($n >= 1_000_000_000) {
            return 'Rp' . number_format($n / 1_000_000_000, 1, ',', '.') . ' M';
        }
        if ($n >= 1_000_000) {
            return 'Rp' . number_format($n / 1_000_000, 1, ',', '.') . ' jt';
        }

        return rupiah($n);
    }
}

if (! function_exists('nf')) {
    function nf(float|int|string|null $n, int $dec = 0): string
    {
        return number_format((float) $n, $dec, ',', '.');
    }
}

if (! function_exists('tgl')) {
    /**
     * Format tanggal Indonesia.
     *  short : 20 Des 2026      day  : Sab, 20 Des 2026
     *  long  : Sabtu, 20 Des 2026   full : 20 Desember 2026
     *  dt    : 20 Des 2026, 19.00   time : 19.00
     */
    function tgl(?string $value, string $format = 'short'): string
    {
        if (! $value) {
            return '-';
        }
        $ts = strtotime($value);
        if ($ts === false) {
            return '-';
        }
        $hari      = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $hariPdk   = ['Min', 'Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab'];
        $bulan     = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $bulanFull = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $d         = (int) date('j', $ts);
        $m         = (int) date('n', $ts);
        $y         = date('Y', $ts);
        $w         = (int) date('w', $ts);
        $time      = date('H.i', $ts);

        return match ($format) {
            'day'   => "{$hariPdk[$w]}, {$d} {$bulan[$m]} {$y}",
            'long'  => "{$hari[$w]}, {$d} {$bulan[$m]} {$y}",
            'full'  => "{$d} {$bulanFull[$m]} {$y}",
            'dm'    => "{$d} {$bulan[$m]}",
            'dt'    => "{$d} {$bulan[$m]} {$y}, {$time}",
            'dmt'   => "{$d} {$bulan[$m]}, {$time}",
            'time'  => $time,
            default => "{$d} {$bulan[$m]} {$y}",
        };
    }
}

if (! function_exists('jam')) {
    /** '19:00:00' -> '19.00' */
    function jam(?string $time): string
    {
        return $time ? str_replace(':', '.', substr($time, 0, 5)) : '-';
    }
}

if (! function_exists('icon')) {
    /** Bootstrap Icons (PRD 7.2). */
    function icon(string $name, string $class = ''): string
    {
        return '<i class="bi bi-' . esc($name, 'attr') . ($class ? ' ' . esc($class, 'attr') : '') . '" aria-hidden="true"></i>';
    }
}

if (! function_exists('initials')) {
    function initials(?string $name): string
    {
        $parts = preg_split('/\s+/', trim((string) $name)) ?: [];
        $out   = '';
        foreach (array_slice($parts, 0, 2) as $p) {
            $out .= mb_strtoupper(mb_substr($p, 0, 1));
        }

        return $out ?: '?';
    }
}

if (! function_exists('status_meta')) {
    /**
     * Ekstensi status TIKETIN: 5 nada (success, warning, danger, neutral, info),
     * selalu ikon + teks, tidak pernah warna saja.
     *
     * @return array{label:string,tone:string,icon:string}
     */
    function status_meta(string $group, ?string $status): array
    {
        $map = [
            'booking' => [
                'pending'   => ['Pending', 'warning', 'clock'],
                'paid'      => ['Paid', 'success', 'check-lg'],
                'expired'   => ['Expired', 'neutral', 'dash-lg'],
                'cancelled' => ['Cancelled', 'neutral', 'x-lg'],
                'refunded'  => ['Refunded', 'info', 'arrow-counterclockwise'],
            ],
            'payment' => [
                'pending'  => ['Pending', 'warning', 'clock'],
                'paid'     => ['Paid', 'success', 'check-lg'],
                'failed'   => ['Failed', 'danger', 'x-lg'],
                'expired'  => ['Expired', 'neutral', 'dash-lg'],
                'refunded' => ['Refunded', 'info', 'arrow-counterclockwise'],
            ],
            'ticket' => [
                'valid'     => ['Valid', 'success', 'check-lg'],
                'used'      => ['Used', 'neutral', 'dash-lg'],
                'cancelled' => ['Cancelled', 'danger', 'x-lg'],
            ],
            'event' => [
                'draft'     => ['Draft', 'neutral', 'pencil'],
                'published' => ['Published', 'info', 'eye'],
                'archived'  => ['Archived', 'neutral', 'archive'],
            ],
            'stock' => [
                'ok'  => ['Tersedia', 'success', 'check-lg'],
                'low' => ['Hampir habis', 'warning', 'exclamation-triangle'],
                'out' => ['Habis', 'danger', 'x-lg'],
            ],
            'user' => [
                'active'   => ['Aktif', 'success', 'check-lg'],
                'inactive' => ['Nonaktif', 'neutral', 'dash-lg'],
            ],
            'checkin' => [
                'success'  => ['Berhasil', 'success', 'check-lg'],
                'rejected' => ['Ditolak', 'danger', 'x-lg'],
            ],
        ];

        $m = $map[$group][$status] ?? [ucfirst((string) $status), 'neutral', 'dash-lg'];

        return ['label' => $m[0], 'tone' => $m[1], 'icon' => $m[2]];
    }
}

if (! function_exists('status_badge')) {
    function status_badge(string $group, ?string $status, ?string $label = null, string $extra = ''): string
    {
        $m = status_meta($group, $status);

        return '<span class="tk-badge tone-' . $m['tone'] . ($extra ? ' ' . $extra : '') . '">' . icon($m['icon']) . esc($label ?? $m['label']) . '</span>';
    }
}

if (! function_exists('stock_state')) {
    /** ok | low | out berdasarkan sisa stok (hampir habis = <= 10% kuota atau <= 10). */
    function stock_state(int $available, int $quota): string
    {
        if ($available <= 0) {
            return 'out';
        }
        if ($available <= 10 || ($quota > 0 && $available / $quota <= 0.1)) {
            return 'low';
        }

        return 'ok';
    }
}

if (! function_exists('event_cover')) {
    /**
     * Poster acara, atau blok warna kategori + ikon bila belum ada poster.
     */
    function event_cover(array $event, string $class = '', int $iconSize = 40): string
    {
        $color = esc($event['color'] ?? '#172029', 'attr');
        if (! empty($event['poster'])) {
            return '<div class="tk-cover ' . esc($class, 'attr') . '" style="background:' . $color . '"><img src="' . base_url('uploads/posters/' . rawurlencode($event['poster'])) . '" alt="Poster ' . esc($event['event_name'] ?? '', 'attr') . '" loading="lazy"></div>';
        }

        return '<div class="tk-cover ' . esc($class, 'attr') . '" style="background:' . $color . '" role="img" aria-label="Poster ' . esc($event['event_name'] ?? '', 'attr') . '"><i class="bi bi-' . esc($event['icon'] ?? 'ticket-perforated', 'attr') . '" style="font-size:' . $iconSize . 'px" aria-hidden="true"></i></div>';
    }
}

if (! function_exists('field_error')) {
    /** Pesan error validasi di bawah input (ikon + teks). */
    function field_error(string $field): string
    {
        $errors = session('errors') ?? [];
        if (empty($errors[$field])) {
            return '';
        }

        return '<div class="tk-field-error">' . icon('exclamation-circle') . esc($errors[$field]) . '</div>';
    }
}

if (! function_exists('invalid')) {
    function invalid(string $field): string
    {
        $errors = session('errors') ?? [];

        return empty($errors[$field]) ? '' : ' is-invalid" aria-invalid="true';
    }
}

if (! function_exists('setting_value')) {
    function setting_value(string $key, mixed $default = null): mixed
    {
        return service('settings')->get($key, $default);
    }
}
