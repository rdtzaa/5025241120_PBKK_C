<?php

use App\Models\UserModel;

if (! function_exists('current_user')) {
    /**
     * Pengguna yang sedang login (di-cache per request), atau null.
     */
    function current_user(bool $refresh = false): ?array
    {
        static $cache = false;

        $id = session('user_id');
        if (! $id) {
            return null;
        }
        if ($cache === false || $refresh || ($cache['id'] ?? null) !== (int) $id) {
            $user  = model(UserModel::class)->withRole()->where('users.id', $id)->first();
            $cache = $user ? array_merge($user, ['id' => (int) $user['id']]) : null;
        }

        return $cache;
    }
}

if (! function_exists('user_id')) {
    function user_id(): ?int
    {
        $id = session('user_id');

        return $id ? (int) $id : null;
    }
}

if (! function_exists('user_role')) {
    function user_role(): ?string
    {
        return session('role');
    }
}

if (! function_exists('has_role')) {
    function has_role(string ...$roles): bool
    {
        return in_array(user_role(), $roles, true);
    }
}

if (! function_exists('role_home')) {
    /** URL beranda sesuai peran (sistem mengarahkan sesuai peran setelah login). */
    function role_home(?string $role = null): string
    {
        return match ($role ?? user_role()) {
            'admin', 'organizer' => site_url('admin/dashboard'),
            'officer'            => site_url('officer'),
            default              => site_url('/'),
        };
    }
}

if (! function_exists('role_label')) {
    /** Label peran; tanpa argumen memakai peran pengguna yang sedang login. */
    function role_label(?string $role = null): string
    {
        return match ($role ?? user_role()) {
            'admin'     => 'Super Admin',
            'organizer' => 'Event Organizer',
            'officer'   => 'Ticket Officer',
            'customer'  => 'Customer',
            default     => '-',
        };
    }
}
