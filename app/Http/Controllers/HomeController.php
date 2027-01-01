<?php

namespace App\Http\Controllers;

use App\Models\CastingProject;
use App\Models\ExtrasCategory;
use App\Models\ExtrasProfile;
use App\Support\LandingPageSettings;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    const CAST_TAMPIL = 12;

    const PORTO_MAKS = 8;

    public function index(Request $request)
    {
        $landingSettings = LandingPageSettings::current();
        $cast = $this->dataCast($request, $landingSettings['shortcut_profile_ids']);

        if ($request->ajax() || $request->query('fragmen') === 'cast') {
            return response()->view('partials.cast-fragment', $cast)
                ->header('Cache-Control', 'no-store')
                ->header('Vary', 'X-Requested-With');
        }

        $allTerbuka = CastingProject::where('status', 'dibuka')->where('client_request_status', 'disetujui')
            ->select(['id', 'nama_produksi', 'client_id', 'deadline', 'kuota', 'is_urgent', 'status', 'client_request_status', 'poster_path', 'tampilkan_nama_client', 'share_token'])
            ->orderBy('deadline')
            ->with(['client:id,name,nama_perusahaan', 'classes:id,casting_project_id,nama_kelas,kuota_kelas', 'shootingDates:id,casting_project_id,tanggal'])
            ->get()
            ->filter(fn ($p) => $p->menerimaPendaftaran());

        $proyekTerbuka = $allTerbuka->take(6)->values();
        $adaLebih = $allTerbuka->count() > 6;

        // Satu angka satu arti: peran = jumlah peran unik, kuota = jumlah
        // kebutuhan orang. Keduanya dari query yang sama dengan hero.
        $totalCastingDibuka = $allTerbuka->count();
        $totalPeranDibuka = $allTerbuka->sum(fn ($p) => max(1, $p->classes->count()));
        $totalKuotaDibutuhkan = $allTerbuka->sum(fn ($p) => $p->totalKuota());
        $totalTalentTerdaftar = ExtrasProfile::whereHas('user', fn ($q) => $q->bukanDevSuperAdmin()
            ->where('status', 'aktif')->where('email', 'not like', '%.test'))->count();
        $rentangDeadline = $allTerbuka->isEmpty() ? null : $this->rentangDeadline($allTerbuka->min('deadline'), $allTerbuka->max('deadline'));

        // Sumber kebenaran tunggal: pilihan Landing Page Setting.
        // Kosong berarti section disembunyikan, bukan diisi otomatis.
        $portofolioQuery = CastingProject::query()
            ->whereIn('id', $landingSettings['portfolio_project_ids'] ?? []);
        $portofolio = $portofolioQuery->select(['id', 'nama_produksi', 'client_id', 'poster_path', 'portofolio_judul', 'portofolio_jenis', 'portofolio_tahun', 'tampilkan_nama_client'])
            ->with('client:id,name,nama_perusahaan')
            ->orderByDesc('portofolio_tahun')
            ->latest('updated_at')
            ->take(min(self::PORTO_MAKS, 6))
            ->get();

        $landingShortcutProfiles = ExtrasProfile::tampilDiBeranda()
            ->whereIn('id', $landingSettings['shortcut_profile_ids'])
            ->with('user:id,username')
            ->get(['id', 'user_id', 'share_token'])
            ->sortBy(fn (ExtrasProfile $profile) => array_search($profile->id, $landingSettings['shortcut_profile_ids'], true))
            ->values();
        $landingSections = $landingSettings['sections'];
        $landingSections['faq'] = $landingSections['faq'] && $landingSettings['faqs'] !== [];

        return view('welcome', array_merge(compact(
            'proyekTerbuka', 'adaLebih', 'portofolio',
            'totalCastingDibuka', 'totalPeranDibuka', 'totalKuotaDibutuhkan', 'totalTalentTerdaftar', 'rentangDeadline', 'landingShortcutProfiles'
        ), $cast, [
            'landingSections' => $landingSections,
            'landingFaqs' => $landingSettings['faqs'],
            'landingCopy' => $landingSettings['copy'],
            'landingPortfolioPoster' => $landingSettings['portfolio_poster'],
        ]));
    }

    /**
     * BH.2/BH.4: 6 talent acak + filter kategori publik (Tembok Visibilitas: kategori privat/ngasal
     * diperlakukan persis sama seperti tanpa filter, tanpa bocor info lewat beda perilaku).
     * Dipakai render halaman penuh maupun respons fragmen AJAX (?fragmen=cast), satu sumber markup.
     */
    private function dataCast(Request $request, array $shortcutProfileIds = []): array
    {
        // Roster publik sumbernya tunggal: featured extras di Landing Page
        // Setting. Setting kosong berarti section disembunyikan, tidak
        // diisi talent acak. Maksimal 12, urutan mengikuti setting.
        $kosong = ['castTampil' => false, 'castExtras' => collect(), 'castChips' => collect(), 'castKategoriAktif' => null, 'castAdaLebih' => false, 'castBisaAcak' => false, 'castFeaturedIds' => []];
        if ($shortcutProfileIds === []) {
            return $kosong;
        }

        $grupPublik = array_values(array_diff(array_keys(ExtrasCategory::GRUP), ExtrasCategory::GRUP_PRIVAT));
        $kategori = $request->query('kategori');
        $kategoriAktif = is_string($kategori) && ExtrasCategory::where('nama', $kategori)->whereIn('grup', $grupPublik)->exists()
            ? $kategori : null;

        $query = ExtrasProfile::tampilDiBeranda()
            ->whereIn('id', $shortcutProfileIds)
            ->with(['user:id,username', 'categories' => fn ($q) => $q->whereIn('grup', $grupPublik)]);
        if ($kategoriAktif) {
            $query->whereHas('categories', fn ($q) => $q->where('nama', $kategoriAktif)->whereIn('grup', $grupPublik));
        }
        $castExtras = $query->get(['id', 'user_id', 'share_token'])
            ->sortBy(fn (ExtrasProfile $profile) => array_search($profile->id, $shortcutProfileIds, true))
            ->take(self::CAST_TAMPIL)
            ->values();

        if ($castExtras->isEmpty() && ! $kategoriAktif) {
            return $kosong;
        }

        $urutanGrup = array_keys(ExtrasCategory::GRUP);
        $castChips = ExtrasCategory::whereIn('grup', $grupPublik)
            ->withCount(['extrasProfiles as jumlah' => fn ($q) => $q->tampilDiBeranda()->whereIn('extras_profiles.id', $shortcutProfileIds)])
            ->get(['id', 'nama', 'grup'])
            ->filter(fn ($c) => $c->jumlah > 0)
            ->sort(fn ($a, $b) => $b->jumlah <=> $a->jumlah ?: array_search($a->grup, $urutanGrup) <=> array_search($b->grup, $urutanGrup))
            ->values()
            ->take(8);

        return [
            'castTampil' => true,
            'castExtras' => $castExtras,
            'castChips' => $castChips,
            'castKategoriAktif' => $kategoriAktif,
            'castAdaLebih' => false,
            'castBisaAcak' => false,
            'castFeaturedIds' => $castExtras->pluck('id')->all(),
        ];
    }

    private function rentangDeadline($min, $max): string
    {
        return $min->isSameDay($max)
            ? $min->translatedFormat('d M Y')
            : $min->translatedFormat('d M').' – '.$max->translatedFormat('d M Y');
    }
}
