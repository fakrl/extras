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
            'copy' => [
                'hero_eyebrow' => 'Untuk talent extras',
                'hero_title' => 'Profilmu bisa jadi bagian dari *cerita*.',
                'hero_description' => 'Kenalkan dirimu lewat profil yang kamu izinkan untuk tampil. Pilih lowongan yang cocok, lalu pantau kabar sampai hari syuting.',
                'stats_title' => 'Cerita yang sedang berjalan',
                'roster_title' => 'Kenalan dengan talent extras',
                'roster_note' => 'Yang tampil di sini hanya profil extras yang mengizinkan profilnya dilihat publik.',
                'jobs_title' => 'Lowongan casting terbuka',
                'portfolio_title' => 'Poster portofolio',
                'services_title' => 'Cara kerja casting extras',
                'services_description' => 'Alur dari pendaftaran sampai penerimaan honor syuting.',
                'services' => [
                    ['title' => 'Lengkapi profil lookbook', 'body' => 'Daftar akun gratis dan lengkapi data fisik: foto lookbook (disarankan tiga foto: close-up, setengah badan, seluruh badan), tinggi badan, usia, dan nomor WhatsApp aktif.'],
                    ['title' => 'Lamar lowongan yang cocok', 'body' => 'Pilih peran yang sesuai dengan fisik dan jadwalmu di halaman lowongan. Jika sutradara atau pengarah peran memilih profilmu, kamu akan menerima panggilan jadwal syuting.'],
                    ['title' => 'Syuting dan pencairan honor', 'body' => 'Tanda tangani kontrak kerja digital sebelum syuting. Hadir di lokasi dan lakukan presensi dengan foto selfie. Setelah produksi selesai, pantau status pembayaran dan konfirmasi penerimaan honor di aplikasi.'],
                ],
                'faq_title' => 'Pertanyaan yang sering ditanyakan',
                'collaboration_title' => 'Ingin ikut syuting film atau iklan?',
                'collaboration_description' => 'Daftar akun gratis, lengkapi foto lookbook profil, dan lamar peran casting yang sedang buka. Kontrak kerja tercatat di aplikasi dan pencairan honor ditransfer langsung ke rekening bank kamu.',
                'client_title' => 'Kebutuhan extras untuk produksi film?',
                'client_description' => 'Dapatkan data talent dengan spesifikasi fisik jelas, koordinasi oleh koordinator lapangan di lokasi set, presensi kehadiran berbasis foto selfie, serta administrasi kontrak kerja terpusat.',
                'contact_title' => 'Hubungi kami',
            ],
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
            'copy' => self::normalizeCopy($stored['copy'] ?? []),
        ];
    }

    private static function normalizeCopy(mixed $stored): array
    {
        $copy = self::defaults()['copy'];
        if (! is_array($stored)) {
            return $copy;
        }
        $services = is_array($stored['services'] ?? null) ? $stored['services'] : [];

        foreach ($copy as $key => $default) {
            if ($key === 'services') {
                foreach ($default as $index => $service) {
                    foreach (['title', 'body'] as $field) {
                        $value = is_array($services[$index] ?? null) ? ($services[$index][$field] ?? null) : null;
                        if (is_string($value) && trim($value) !== '') {
                            $copy['services'][$index][$field] = trim($value);
                        }
                    }
                }

                continue;
            }

            $value = $stored[$key] ?? null;
            if (is_string($value) && trim($value) !== '') {
                $copy[$key] = trim($value);
            }
        }

        return $copy;
    }

    /** Satu sumber poster landing: toggle portofolio proyek ikut mengubah pilihan setting. */
    public static function syncPortfolioProject(int $projectId, bool $show): void
    {
        $settings = self::current();
        $ids = $settings['portfolio_project_ids'] ?? [];
        $ids = $show
            ? array_values(array_unique([...$ids, $projectId]))
            : array_values(array_diff($ids, [$projectId]));
        $settings['portfolio_project_ids'] = array_slice($ids, 0, 6);
        self::save($settings);
    }

    public static function save(array $settings): void
    {
        Setting::query()->updateOrCreate(
            ['key' => self::KEY],
            ['value' => $settings],
        );
    }
}
