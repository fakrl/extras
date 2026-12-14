<?php

namespace App\Http\Controllers\Client;

use App\Exports\ClientRiwayatExport;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CastingProject;
use App\Models\ClientReview;
use App\Models\ExtrasCategory;
use App\Models\ProjectApplication;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

class ReviewController extends Controller
{
    /** CU.5: $statusFilter opsional (dari 3 angka dashboard) - tampilan saja, menyaring daftar yang sudah dihitung, bukan query/aturan baru. */
    public function index(Request $request)
    {
        // CU.5 fix: normalisasi SEBELUM dikirim ke view - nilai mentah tak dikenal
        // (atau array, ?status[]=x) bikin view crash karena diindex langsung ke array literal.
        $statusFilter = in_array($request->query('status'), ['menunggu', 'approved', 'rejected'], true)
            ? $request->query('status') : null;

        $proyek = CastingProject::query()->milikClient($request->user())->where('client_request_status', 'disetujui')
            ->with(['applications' => fn ($q) => $q->terlihatClient()])
            ->get()
            ->map(function ($p) {
                $apps = $p->applications;

                return [
                    'proyek' => $p,
                    'menunggu' => $apps->where('status_partisipasi', 'diajukan_ke_client')->count(),
                    'approved' => $apps->whereIn('status_partisipasi', ['lolos', 'kontrak_ditandatangani', 'selesai_produksi'])->count(),
                    'rejected' => $apps->where('status_partisipasi', 'ditolak')->count(),
                    'total' => $apps->count(),
                ];
            });

        if ($statusFilter) {
            $proyek = $proyek->filter(fn ($item) => $item[$statusFilter] > 0)->values();
        }

        return view('client.reviews.index', compact('proyek', 'statusFilter'));
    }

    public function review(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'application_ids' => ['required', 'array', 'min:1'],
            'application_ids.*' => ['exists:project_applications,id'],
            'keputusan' => ['required', 'in:approve,reject'],
            'grade_client' => ['nullable', 'required_if:keputusan,approve', 'in:A,B,C'],
        ]);

        $applications = ProjectApplication::whereIn('id', $data['application_ids'])
            ->where('status_partisipasi', 'diajukan_ke_client')
            ->whereHas('castingProject', fn ($q) => $q->milikClient($request->user()))
            ->with('extras.user', 'castingProject.admin')
            ->get();

        foreach ($applications as $application) {
            $application->clientReviews()->create([
                'client_id' => $request->user()->id,
                'keputusan' => $data['keputusan'],
                'grade_client' => $data['grade_client'] ?? null,
            ]);

            $application->update([
                'status_partisipasi' => $data['keputusan'] === 'approve' ? 'lolos' : 'ditolak',
            ]);

            $application->kirimNotifikasiHasil();
            $application->siapkanKontrakDanPembayaran();
            if ($application->isPasti()) {
                $application->kabariBentrokPasti();
            }

            ActivityLog::record(
                $data['keputusan'] === 'approve' ? 'REVIEW_CANDIDATE_LOCK' : 'REVIEW_CANDIDATE_REJECT',
                "Client {$request->user()->name} me-{$data['keputusan']} kandidat extras {$application->extras->user->name} untuk proyek {$application->castingProject->nama_produksi}",
                $application,
                ['grade_client' => $data['grade_client'] ?? null]
            );
        }

        $this->kabariAdmin($request->user(), $applications, $data['keputusan'] === 'approve', $data['grade_client'] ?? null);

        $jumlah = $applications->count();
        $aksi = $data['keputusan'] === 'approve' ? 'disetujui' : 'ditolak';

        return back()->with('status', "{$jumlah} kandidat berhasil {$aksi}.");
    }

    /** Satu notif in-app per proyek per keputusan ke Admin PIC (pola notif kontrak & bentrok), link ke accordion Kelola Akun ▸ Client. */
    private function kabariAdmin(User $client, Collection $applications, bool $lock, ?string $grade): void
    {
        foreach ($applications->groupBy('casting_project_id') as $apps) {
            $proyek = $apps->first()->castingProject;
            $nama = $apps->map(fn ($a) => '@'.$a->extras->user->username);
            $daftar = $nama->take(5)->join(', ').($nama->count() > 5 ? ' +'.($nama->count() - 5).' lainnya' : '');

            $proyek->admin?->kabari(
                $lock ? 'Client Lock Kandidat' : 'Client Menolak Kandidat',
                "{$client->name} ".($lock ? 'me-lock' : 'menolak')." {$daftar} di proyek {$proyek->namaKode()}".($lock && $grade ? " (Grade {$grade})" : '').'.',
                route('admin.akun.client', ['q' => $client->name, 'proyek' => $proyek->id]).'#proyek-'.$proyek->id,
                jenis: 'keputusan_client',
            );
        }
    }

    public function show(Request $request, CastingProject $castingProject): Response
    {
        abort_unless($castingProject->milikClient($request->user()), 403);
        abort_unless($castingProject->client_request_status === 'disetujui', 404);

        $statusFilter = $request->query('status');
        $genderFilter = $request->query('gender');
        $usiaMin = $request->query('usia_min');
        $usiaMax = $request->query('usia_max');
        $cari = trim((string) $request->query('q', ''));

        $query = ProjectApplication::where('casting_project_id', $castingProject->id)
            ->terlihatClient()
            ->with([
                'extras' => fn ($q) => $q->select('id', 'user_id', 'usia', 'gender', 'tinggi_badan', 'berat_badan', 'ukuran_baju', 'riwayat_pengalaman', 'bahasa', 'foto_profil_path', 'video_profil_path')->withProyekSelesai(),
                'extras.user:id,username',
                'extras.categories',
                'castingProjectClass:id,nama_kelas,kriteria',
                'castingProjectClass.categories',
                'clientReviews' => fn ($q) => $q->where('client_id', $request->user()->id)->latest()->limit(1),
            ]);

        if ($statusFilter === 'menunggu') {
            $query->where('status_partisipasi', 'diajukan_ke_client');
        } elseif ($statusFilter === 'approved') {
            $query->whereIn('status_partisipasi', ['lolos', 'kontrak_ditandatangani', 'selesai_produksi']);
        } elseif ($statusFilter === 'rejected') {
            $query->where('status_partisipasi', 'ditolak');
        }

        if ($cari !== '') {
            $query->where(fn ($q) => $q
                ->whereHas('extras.user', fn ($u) => $u->where('username', 'like', "%{$cari}%"))
                ->orWhereHas('castingProjectClass', fn ($k) => $k->where('nama_kelas', 'like', "%{$cari}%")));
        }

        if ($genderFilter) {
            $query->whereHas('extras', fn ($q) => $q->where('gender', $genderFilter));
        }

        if ($usiaMin !== null && $usiaMin !== '') {
            $query->whereHas('extras', fn ($q) => $q->where('usia', '>=', (int) $usiaMin));
        }

        if ($usiaMax !== null && $usiaMax !== '') {
            $query->whereHas('extras', fn ($q) => $q->where('usia', '<=', (int) $usiaMax));
        }

        $applications = $query->latest()->get();

        // Tag warna kulit kandidat ikut jadi chip filter (ganti select warna kulit lama).
        $tagDicari = ExtrasCategory::dicariDiProyek($castingProject->id)
            ->merge($applications->flatMap(fn ($a) => $a->extras->categories->where('grup', 'Warna kulit')))
            ->unique('id')->values();

        // CLI-03: total kandidat terpilih PROYEK, bukan cuma yang kebetulan lolos filter tab aktif.
        $terpilihCount = ProjectApplication::where('casting_project_id', $castingProject->id)
            ->where(fn ($q) => $q->whereIn('status_partisipasi', ProjectApplication::STATUS_LOLOS_KE_ATAS)
                ->orWhereHas('clientReviews', fn ($r) => $r->where('client_id', $request->user()->id)->where('keputusan', 'approve')))
            ->count();

        return response()->view('client.reviews.show', compact('applications', 'castingProject', 'statusFilter', 'genderFilter', 'usiaMin', 'usiaMax', 'tagDicari', 'terpilihCount', 'cari'));
    }

    /** BI.1: profil Extras versi Client, cuma kandidat yang sudah diajukan di proyek Client ini (D3 sementara). */
    public function profil(Request $request, User $user)
    {
        $profile = $user->extrasProfile()->withTerpilih()->first();
        abort_unless($profile && $profile->applications()
            ->terlihatClient()
            ->whereHas('castingProject', fn ($q) => $q->milikClient($request->user()))
            ->exists(), 403);

        // Tembok visibilitas: cuma proyek milik Client ini + status lolos-ke-atas yang pernah sampai ke query/response.
        $profile->load([
            'user', 'categories',
            'applications' => fn ($q) => $q->whereIn('status_partisipasi', ProjectApplication::STATUS_LOLOS_KE_ATAS)
                ->whereHas('castingProject', fn ($c) => $c->milikClient($request->user())->where('client_request_status', 'disetujui'))
                ->with('castingProject.shootingDates')
                ->latest(),
        ]);

        return view($request->ajax() || $request->boolean('partial') ? 'partials.profil-extras-app' : 'extras.profile-show', ['profile' => $profile, 'mode' => 'client']);
    }

    public function exportRiwayatXlsx(Request $request, CastingProject $castingProject)
    {
        abort_unless($castingProject->milikClient($request->user()), 403);

        return Excel::download(
            new ClientRiwayatExport($request->user()->id, $castingProject->id),
            'riwayat-'.Str::slug($castingProject->nama_produksi).'.xlsx'
        );
    }

    /** CLI-01: viewer in-app (bukan buka PDF mentah) biar tidak menjebak PWA standalone. */
    public function exportRiwayatPdfViewer(Request $request, CastingProject $castingProject)
    {
        abort_unless($castingProject->milikClient($request->user()), 403);

        return view('partials.pdf-viewer', [
            'title' => 'Riwayat Kandidat: '.$castingProject->nama_produksi,
            'pdfUrl' => route('client.riwayat.export.pdf', [$castingProject, 'preview' => 1]),
            'downloadUrl' => route('client.riwayat.export.pdf', $castingProject),
        ]);
    }

    public function exportRiwayatPdf(Request $request, CastingProject $castingProject)
    {
        abort_unless($castingProject->milikClient($request->user()), 403);
        $klienId = $request->user()->id;
        $reviews = ClientReview::where('client_id', $klienId)
            ->whereHas('projectApplication', fn ($q) => $q->where('casting_project_id', $castingProject->id))
            ->with(['projectApplication.extras:id,user_id', 'projectApplication.extras.user:id,username'])
            ->latest()
            ->get();

        $filename = 'riwayat-'.Str::slug($castingProject->nama_produksi).'.pdf';
        $pdf = Pdf::loadView('client.reviews.riwayat-pdf', compact('reviews', 'castingProject'));

        if ($request->boolean('preview')) {
            return $pdf->stream($filename);
        }

        return $pdf->download($filename);
    }
}
