<?php

namespace App\Database\Seeds;

use App\Services\SettingsService;
use CodeIgniter\Database\Seeder;

/** Peran, pengguna, kategori acara, acara, kategori tiket, dan penugasan petugas. */
class MasterSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');
        $pw  = password_hash('password123', PASSWORD_DEFAULT);

        // --- Peran (RBAC) ---------------------------------------------------
        $roles = [
            ['admin', 'Super Admin', 'Akses penuh terhadap pengguna, acara, transaksi, konfigurasi, dan laporan.'],
            ['organizer', 'Event Organizer', 'Mengelola acara, kategori tiket, kuota, peserta, dan laporan acaranya.'],
            ['officer', 'Ticket Officer', 'Memindai QR Code, memvalidasi tiket, dan memeriksa kehadiran.'],
            ['customer', 'Customer', 'Mencari acara, memesan tiket, membayar, dan mengunduh e-ticket.'],
        ];
        $roleId = [];
        foreach ($roles as [$name, $label, $desc]) {
            $this->db->table('roles')->insert(['role_name' => $name, 'label' => $label, 'description' => $desc, 'created_at' => $now, 'updated_at' => $now]);
            $roleId[$name] = (int) $this->db->insertID();
        }

        // --- Pengguna -----------------------------------------------------------
        $users = [
            ['admin', 'Sari Wulandari', 'admin@tiketin.id', '0811 2000 1111', null, 'active'],
            ['organizer', 'Bagas Wicaksono', 'bagas@svaralive.id', '0812 7788 2211', 'Svara Live', 'active'],
            ['organizer', 'Laras Putri', 'laras@rupastudio.id', '0813 5521 9090', 'Rupa Studio', 'active'],
            ['organizer', 'Putra Wibowo', 'putra@pasarrasa.id', '0819 2210 7788', 'Pasar Rasa', 'active'],
            ['officer', 'Yoga Prasetyo', 'yoga.officer@tiketin.id', '0815 3300 4411', null, 'active'],
            ['officer', 'Nadia Rahma', 'nadia.officer@tiketin.id', '0817 8800 1234', null, 'active'],
            ['customer', 'Rina Amelia', 'rina@email.com', '0812 3456 7890', null, 'active'],
            ['customer', 'Maya Lestari', 'maya@email.com', '0857 6655 4433', null, 'active'],
            ['customer', 'Andi Saputra', 'andi@email.com', '0821 1122 3344', null, 'inactive'],
        ];
        $uid = [];
        foreach ($users as $i => [$role, $name, $email, $phone, $org, $status]) {
            $this->db->table('users')->insert([
                'role_id' => $roleId[$role], 'name' => $name, 'email' => $email, 'password' => $pw, 'phone' => $phone,
                'organization' => $org, 'status' => $status,
                'last_login_at' => date('Y-m-d H:i:s', strtotime('-' . ($i * 7) . ' hours')),
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . (240 - $i * 10) . ' days')), 'updated_at' => $now,
            ]);
            $uid[$email] = (int) $this->db->insertID();
        }

        $faker = \Faker\Factory::create('id_ID');
        $faker->seed(2026);
        for ($i = 0; $i < 40; $i++) {
            $name  = $faker->firstName() . ' ' . $faker->lastName();
            $email = strtolower(preg_replace('/[^a-z]/i', '', $name)) . $i . '@email.com';
            $this->db->table('users')->insert([
                'role_id' => $roleId['customer'], 'name' => $name, 'email' => $email, 'password' => $pw,
                'phone' => '08' . $faker->numerify('## #### ####'), 'status' => 'active',
                'last_login_at' => date('Y-m-d H:i:s', strtotime('-' . random_int(1, 400) . ' hours')),
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . random_int(20, 200) . ' days')), 'updated_at' => $now,
            ]);
        }

        // --- Kategori acara -------------------------------------------------------
        $cats = [
            ['Seminar & Workshop', 'seminar-workshop', 'Kelas, seminar, dan workshop keterampilan.', '#1932B9', 'mortarboard'],
            ['Konser & Pertunjukan', 'konser-pertunjukan', 'Musik, teater, dan pertunjukan panggung.', '#C536A4', 'music-note-beamed'],
            ['Pendidikan', 'pendidikan', 'Expo kampus, beasiswa, dan kelas belajar.', '#172029', 'book'],
            ['Festival & Pameran', 'festival-pameran', 'Festival kuliner, seni, dan pameran.', '#BF0000', 'flag'],
            ['Komunitas', 'komunitas', 'Kegiatan dan temu komunitas.', '#373737', 'people'],
        ];
        $catId = [];
        foreach ($cats as [$name, $slug, $desc, $color, $icon]) {
            $this->db->table('event_categories')->insert(['category_name' => $name, 'slug' => $slug, 'description' => $desc, 'color' => $color, 'icon' => $icon, 'created_at' => $now, 'updated_at' => $now]);
            $catId[$slug] = (int) $this->db->insertID();
        }

        // --- Acara + kategori tiket -------------------------------------------------
        // [key, nama, kategori, organizer, offset hari, mulai, selesai, venue, kota, alamat, status, tiket[[nama, harga, kuota, max, mulaiJual, selesaiJual]]]
        $d   = static fn (int $days) => date('Y-m-d', strtotime("{$days} days"));
        $dt  = static fn (int $days, string $t = '00:00:00') => date('Y-m-d', strtotime("{$days} days")) . ' ' . $t;
        $events = [
            ['akustik', 'Malam Akustik di Taman Kota', 'konser-pertunjukan', 'bagas@svaralive.id', 11, '19:00', '22:00', 'Amphitheater Taman Kota', 'Jakarta Selatan', 'Jl. Taman Kota No. 1, Kebayoran Baru', 'published',
                [['Early Bird', 100000, 60, 4, -40, -10], ['Regular', 150000, 200, 4, -40, 10], ['VIP', 250000, 50, 4, -40, 10]]],
            ['orkestra', 'Konser Orkestra Musim Hujan', 'konser-pertunjukan', 'bagas@svaralive.id', 0, '20:00', '22:30', 'Gedung Kesenian Kota', 'Jakarta Pusat', 'Jl. Gedung Kesenian No. 1, Pasar Baru', 'published',
                [['Regular', 75000, 220, 4, -45, 0], ['VIP', 150000, 60, 4, -45, 0]]],
            ['workshop', 'Workshop UI/UX untuk Pemula', 'seminar-workshop', 'laras@rupastudio.id', 32, '09:00', '15:00', 'Rupa Studio Space', 'Bandung', 'Jl. Braga No. 21, Sumur Bandung', 'published',
                [['Regular', 100000, 40, 2, -20, 30]]],
            ['kuliner', 'Festival Kuliner Nusantara', 'festival-pameran', 'putra@pasarrasa.id', 19, '14:00', '22:00', 'Lapangan Pasar Rasa', 'Yogyakarta', 'Jl. Malioboro No. 99, Gedong Tengen', 'published',
                [['Regular', 50000, 300, 6, -30, 18], ['Keluarga (4 orang)', 180000, 60, 2, -30, 18]]],
            ['lari', 'Temu Komunitas Lari Pagi', 'komunitas', 'putra@pasarrasa.id', 40, '05:30', '09:00', 'Bundaran Monas', 'Jakarta Pusat', 'Silang Monas, Gambir', 'published',
                [['Regular', 75000, 60, 2, -25, 38]]],
            ['siber', 'Seminar Keamanan Siber', 'seminar-workshop', 'laras@rupastudio.id', 57, '13:00', '17:00', 'Auditorium Digital Hub', 'Jakarta Selatan', 'Jl. Gatot Subroto Kav. 52', 'published',
                [['Regular', 120000, 150, 4, -10, 55], ['Mahasiswa', 60000, 50, 1, -10, 55]]],
            ['senirupa', 'Pameran Seni Rupa Kontemporer', 'festival-pameran', 'putra@pasarrasa.id', 60, '10:00', '20:00', 'Galeri Nasional Bandung', 'Bandung', 'Jl. Naripan No. 7', 'published',
                [['Reguler', 60000, 200, 4, -5, 59]]],
            ['foto', 'Meetup Fotografi Kota Tua', 'komunitas', 'bagas@svaralive.id', 68, '07:00', '11:00', 'Museum Fatahillah', 'Jakarta Barat', 'Jl. Taman Fatahillah No. 1, Pinangsia', 'published',
                [['Peserta', 35000, 60, 2, -3, 66]]],
            ['menulis', 'Kelas Menulis Kreatif', 'pendidikan', 'laras@rupastudio.id', 74, '09:00', '12:00', 'Perpustakaan Kota', 'Yogyakarta', 'Jl. Suroto No. 9, Kotabaru', 'published',
                [['Peserta', 90000, 40, 2, -2, 72]]],
            ['expo27', 'Expo Kampus & Beasiswa 2027', 'pendidikan', 'laras@rupastudio.id', 38, '08:00', '16:00', 'Grand City Convention', 'Surabaya', 'Jl. Walikota Mustajab No. 1', 'draft',
                [['Gratis', 0, 2000, 2, 1, 37]]],
            ['jazz', 'Jazz di Atap Kota', 'konser-pertunjukan', 'bagas@svaralive.id', 67, '19:30', '22:30', 'Rooftop Sky Garden', 'Jakarta Pusat', 'Jl. M.H. Thamrin No. 10', 'draft',
                [['Regular', 200000, 120, 4, 5, 66]]],
            ['expo26', 'Expo Kampus & Beasiswa 2026', 'pendidikan', 'laras@rupastudio.id', -70, '08:00', '16:00', 'Grand City Convention', 'Surabaya', 'Jl. Walikota Mustajab No. 1', 'archived',
                [['Gratis', 0, 300, 2, -120, -71]]],
            ['jalan', 'Jalan Sehat Akhir Pekan', 'komunitas', 'putra@pasarrasa.id', -20, '06:00', '09:00', 'Alun-alun Kota', 'Bandung', 'Jl. Asia Afrika, Balonggede', 'published',
                [['Peserta', 25000, 150, 4, -60, -21]]],
        ];

        $descriptions = [
            'konser-pertunjukan' => "Nikmati malam penuh musik bersama musisi pilihan dalam suasana yang hangat dan intim. Tata suara dan cahaya disiapkan khusus untuk pengalaman menonton terbaik.\n\nAcara terbuka untuk umum mulai usia 13 tahun. Area makanan dan minuman tersedia di lokasi.",
            'seminar-workshop'   => "Sesi belajar praktis bersama praktisi industri. Peserta akan mendapat materi, studi kasus, dan sesi tanya jawab.\n\nBawa laptop pribadi. Sertifikat elektronik diberikan untuk peserta yang hadir penuh.",
            'festival-pameran'   => "Jelajahi ragam karya dan sajian terbaik dari berbagai daerah dalam satu tempat. Cocok untuk dinikmati bersama teman dan keluarga.\n\nTiket berlaku untuk akses area festival sepanjang hari acara.",
            'komunitas'          => "Kegiatan komunitas untuk memperluas jejaring dan berbagi pengalaman bersama orang-orang dengan minat yang sama.\n\nPeserta mendapat kit acara yang dapat diambil di meja registrasi.",
            'pendidikan'         => "Temui perwakilan kampus dan penyedia beasiswa, ikuti sesi konsultasi, dan dapatkan informasi pendaftaran terbaru.\n\nTerbuka untuk pelajar, mahasiswa, dan orang tua.",
        ];

        $eventIds = $ticketIds = [];
        foreach ($events as $i => [$key, $name, $cat, $org, $off, $start, $end, $venue, $city, $address, $status, $tickets]) {
            $slug = url_title(strtolower($name), '-', true);
            $this->db->table('events')->insert([
                'organizer_id' => $uid[$org], 'category_id' => $catId[$cat], 'event_name' => $name,
                'slug' => $slug, 'description' => $descriptions[$cat], 'poster' => $this->seedPoster($slug),
                'event_date' => $d($off), 'start_time' => $start . ':00', 'end_time' => $end . ':00',
                'venue' => $venue, 'city' => $city, 'address' => $address, 'status' => $status,
                'created_at' => date('Y-m-d H:i:s', strtotime('-' . (60 - $i * 3) . ' days')), 'updated_at' => $now,
            ]);
            $eventIds[$key] = (int) $this->db->insertID();
            foreach ($tickets as [$tName, $price, $quota, $max, $s, $e]) {
                $this->db->table('ticket_categories')->insert([
                    'event_id' => $eventIds[$key], 'ticket_name' => $tName, 'price' => $price, 'quota' => $quota,
                    'max_per_order' => $max, 'sale_start' => $dt($s), 'sale_end' => $dt($e, '23:59:00'),
                    'is_active' => 1, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $ticketIds[$key][$tName] = (int) $this->db->insertID();
            }
        }

        // --- Penugasan petugas (event_officers) ---------------------------------------
        $assign = [
            ['orkestra', 'yoga.officer@tiketin.id', 'Gerbang 1'], ['orkestra', 'nadia.officer@tiketin.id', 'Gerbang 2'],
            ['akustik', 'yoga.officer@tiketin.id', 'Gerbang Utama'], ['lari', 'yoga.officer@tiketin.id', 'Start Point'],
            ['kuliner', 'nadia.officer@tiketin.id', 'Pintu Timur'], ['expo26', 'nadia.officer@tiketin.id', 'Lobby'],
            ['jalan', 'yoga.officer@tiketin.id', 'Alun-alun'],
        ];
        foreach ($assign as [$ev, $off, $gate]) {
            $this->db->table('event_officers')->insert(['event_id' => $eventIds[$ev], 'officer_id' => $uid[$off], 'gate' => $gate, 'assigned_at' => $now]);
        }

        // --- Pengaturan -----------------------------------------------------------------
        foreach (SettingsService::DEFAULTS as $k => $v) {
            $this->db->table('settings')->insert(['setting_key' => $k, 'setting_value' => $v, 'updated_at' => $now]);
        }
    }

    /**
     * Salin foto contoh (app/Database/Seeds/posters/<slug>.jpg) ke folder upload poster.
     * Sumber & lisensi foto: app/Database/Seeds/posters/CREDITS.md.
     */
    private function seedPoster(string $slug): ?string
    {
        $src = __DIR__ . '/posters/' . $slug . '.jpg';
        if (! is_file($src)) {
            return null;
        }
        $name = 'seed-' . $slug . '.jpg';
        $dir  = FCPATH . 'uploads/posters/';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return copy($src, $dir . $name) ? $name : null;
    }
}
