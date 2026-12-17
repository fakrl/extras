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
            ->select(['id', 'nama_produksi', 'client_id', 'deadline', 'kuota', 'is_urgent', 'status', 'client_request_status', 'poster_path', 'tampilkan_nama_client'])
            ->orderBy('deadline')
            ->with(['client:id,name,nama_perusahaan', 'classes:id,casting_project_id,nama_kelas,kuota_kelas', 'shootingDates:id,casting_project_id,tanggal'])
            ->get()
            ->filter(fn ($p) => $p->menerimaPendaftaran());

        $proyekTerbuka = $allTerbuka->take(6)->values();
        $adaLebih = $allTerbuka->count() > 6;

        $totalCastingDibuka = $allTerbuka->count();
        $totalPeranDibuka = $allTerbuka->sum(fn ($p) => $p->totalKuota());
        $totalTalentTerdaftar = ExtrasProfile::whereHas('user', fn ($q) => $q->bukanDevSuperAdmin())->count();
        $rentangDeadline = $allTerbuka->isEmpty() ? null : $this->rentangDeadline($allTerbuka->min('deadline'), $allTerbuka->max('deadline'));

        $portofolioQuery = CastingProject::query();
        if ($landingSettings['portfolio_project_ids'] !== null) {
            $portofolioQuery->whereIn('id', $landingSettings['portfolio_project_ids']);
        } else {
            $portofolioQuery->where('tampil_portofolio', true);
        }
        if (! $landingSettings['portfolio_poster']) {
            $portofolioQuery->whereNotNull('poster_path');
        }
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
            'totalCastingDibuka', 'totalPeranDibuka', 'totalTalentTerdaftar', 'rentangDeadline', 'landingShortcutProfiles'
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
        $grupPublik = array_values(array_diff(array_keys(ExtrasCategory::GRUP), ExtrasCategory::GRUP_PRIVAT));
        $totalPool = ExtrasProfile::tampilDiBeranda()->count();

        $kategori = $request->query('kategori');
        $kategoriAktif = is_string($kategori) && ExtrasCategory::where('nama', $kategori)->whereIn('grup', $grupPublik)->exists()
            ? $kategori : null;

        $selectedQuery = ExtrasProfile::tampilDiBeranda()
            ->whereIn('id', $shortcutProfileIds)
            ->with(['user:id,username', 'categories' => fn ($q) => $q->whereIn('grup', $grupPublik)]);
        if ($kategoriAktif) {
            $selectedQuery->whereHas('categories', fn ($q) => $q->where('nama', $kategoriAktif)->whereIn('grup', $grupPublik));
        }
        $selectedExtras = $selectedQuery->get(['id', 'user_id', 'share_token'])
            ->sortBy(fn (ExtrasProfile $profile) => array_search($profile->id, $shortcutProfileIds, true))
            ->take(self::CAST_TAMPIL)
            ->values();

        if ($totalPool === 0 && $selectedExtras->isEmpty()) {
            return ['castTampil' => false, 'castExtras' => collect(), 'castChips' => collect(), 'castKategoriAktif' => null, 'castAdaLebih' => false, 'castFeaturedIds' => []];
        }

        $query = ExtrasProfile::tampilDiBeranda()
            ->with(['user:id,username', 'categories' => fn ($q) => $q->whereIn('grup', $grupPublik)]);
        if ($kategoriAktif) {
            $query->whereHas('categories', fn ($q) => $q->where('nama', $kategoriAktif)->whereIn('grup', $grupPublik));
        }

        $totalMatching = (clone $query)->count();
        $excludeIds = collect(explode(',', (string) $request->query('exclude', '')))
            ->filter(fn ($id) => ctype_digit($id))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->all();

        if ($selectedExtras->isEmpty()) {
            if ($excludeIds !== [] && $totalMatching > self::CAST_TAMPIL) {
                $fresh = (clone $query)->whereNotIn('id', $excludeIds)->inRandomOrder()->limit(self::CAST_TAMPIL)->get(['id', 'user_id', 'share_token']);
                if ($fresh->count() < self::CAST_TAMPIL) {
                    $sisa = (clone $query)->whereIn('id', $excludeIds)->inRandomOrder()->limit(self::CAST_TAMPIL - $fresh->count())->get(['id', 'user_id', 'share_token']);
                    $castExtras = $fresh->concat($sisa);
                } else {
                    $castExtras = $fresh;
                }
            } else {
                $castExtras = $query->inRandomOrder()->limit(self::CAST_TAMPIL)->get(['id', 'user_id', 'share_token']);
            }
        } else {
            $availableSlots = self::CAST_TAMPIL - $selectedExtras->count();
            $randomQuery = (clone $query)->whereNotIn('id', $selectedExtras->pluck('id'));
            if ($excludeIds !== []) {
                $randomQuery->whereNotIn('id', $excludeIds);
            }
            $randomExtras = $availableSlots > 0
                ? $randomQuery->inRandomOrder()->limit($availableSlots)->get(['id', 'user_id', 'share_token'])
                : collect();
            if ($randomExtras->count() < $availableSlots && $excludeIds !== [] && $totalMatching > self::CAST_TAMPIL) {
                $sisa = (clone $query)
                    ->whereNotIn('id', $selectedExtras->pluck('id'))
                    ->whereIn('id', $excludeIds)
                    ->inRandomOrder()
                    ->limit($availableSlots - $randomExtras->count())
                    ->get(['id', 'user_id', 'share_token']);
                $randomExtras = $randomExtras->concat($sisa);
            }
            $castExtras = $selectedExtras->concat($randomExtras)->take(self::CAST_TAMPIL)->values();
        }

        $urutanGrup = array_keys(ExtrasCategory::GRUP);
        $castChips = ExtrasCategory::whereIn('grup', $grupPublik)
            ->withCount(['extrasProfiles as jumlah' => fn ($q) => $q->tampilDiBeranda()])
            ->get(['id', 'nama', 'grup'])
            ->filter(fn ($c) => $c->jumlah > 0)
            ->sort(fn ($a, $b) => $b->jumlah <=> $a->jumlah ?: array_search($a->grup, $urutanGrup) <=> array_search($b->grup, $urutanGrup))
            ->values()
            ->take(8);

        return [
            'castTampil' => $totalPool > 0 || $selectedExtras->isNotEmpty(),
            'castExtras' => $castExtras,
            'castChips' => $castChips,
            'castKategoriAktif' => $kategoriAktif,
            'castAdaLebih' => $totalPool > self::CAST_TAMPIL,
            'castBisaAcak' => $totalMatching > self::CAST_TAMPIL,
            'castFeaturedIds' => $selectedExtras->pluck('id')->all(),
        ];
    }

    private function rentangDeadline($min, $max): string
    {
        return $min->isSameDay($max)
            ? $min->translatedFormat('d M Y')
            : $min->translatedFormat('d M').' – '.$max->translatedFormat('d M Y');
    }
}
