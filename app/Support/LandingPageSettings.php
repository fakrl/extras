<?php

namespace App\Support;

use App\Models\Setting;

class LandingPageSettings
{
    public const KEY = 'landing_page';

    public const SECTIONS = [
        'hero' => 'Hero',
        'how_it_works' => 'Cara Kerja',
        'jobs' => 'Lowongan',
        'roster' => 'Roster talent',
        'portfolio' => 'Portofolio',
        'faq' => 'FAQ',
        'collaboration' => 'Kolaborasi',
        'contact' => 'Kontak',
    ];

    public static function defaults(): array
    {
        return [
            'sections' => array_fill_keys(array_keys(self::SECTIONS), true),
            'faqs' => [
                ['question' => 'Daftarnya bayar?', 'answer' => 'Gratis.'],
                ['question' => 'Kapan honor dibayar?', 'answer' => 'Setelah kontrak ditandatangani dan produksi berjalan; status transfer bisa kamu cek dan konfirmasi di aplikasi.'],
                ['question' => 'Kalau batal ikut gimana?', 'answer' => 'Batal kurang dari 2 hari sebelum shooting dihitung batal mendadak; 3 kali batal mendadak membuat akun dinonaktifkan.'],
                ['question' => 'Data KTP dan rekening aman?', 'answer' => 'Disimpan terenkripsi dan hanya dipakai untuk kontrak dan pembayaran; tidak terlihat oleh Client.'],
                ['question' => 'Bagaimana cara melamar lowongan?', 'answer' => 'Pilih lowongan yang sesuai di halaman Lowongan, lalu kirim lamaran lewat akunmu.'],
                ['question' => 'Di mana melihat kabar lamaran?', 'answer' => 'Status lamaran dan kabar proyek bisa dilihat dari Beranda akun Extras.'],
            ],
            'shortcut_profile_ids' => [],
            'portfolio_poster' => null,
            'portfolio_project_ids' => null,
        ];
    }

    public static function current(): array
    {
        $stored = Setting::query()->where('key', self::KEY)->first()?->value;
        $defaults = self::defaults();

        if (! is_array($stored)) {
            return $defaults;
        }

        $sections = is_array($stored['sections'] ?? null) ? $stored['sections'] : [];
        $faqs = is_array($stored['faqs'] ?? null) ? $stored['faqs'] : $defaults['faqs'];
        $shortcutProfileIds = is_array($stored['shortcut_profile_ids'] ?? null) ? $stored['shortcut_profile_ids'] : [];

        return [
            'sections' => array_replace($defaults['sections'], array_intersect_key($sections, $defaults['sections'])),
            'faqs' => $faqs,
            'shortcut_profile_ids' => array_values(array_unique(array_map('intval', $shortcutProfileIds))),
            'portfolio_poster' => $stored['portfolio_poster'] ?? null,
            'portfolio_project_ids' => array_key_exists('portfolio_project_ids', $stored)
                ? array_values(array_unique(array_map('intval', is_array($stored['portfolio_project_ids']) ? $stored['portfolio_project_ids'] : [])))
                : null,
        ];
    }

    public static function save(array $settings): void
    {
        Setting::query()->updateOrCreate(
            ['key' => self::KEY],
            ['value' => $settings],
        );
    }
}
