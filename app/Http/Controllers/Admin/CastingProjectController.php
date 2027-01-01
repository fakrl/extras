<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\CastingProject;
use App\Models\ExtrasCategory;
use App\Models\ExtrasProfile;
use App\Models\Payment;
use App\Models\ProjectApplication;
use App\Models\User;
use App\Notifications\InAppNotification;
use App\Services\KeuanganService;
use App\Support\AdminRingkasan;
use App\Support\LandingPageSettings;
use App\Support\MediaDisk;
use App\Support\PerHalaman;
use App\Support\Periode;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class CastingProjectController extends Controller
{
    public function index(Request $request)
    {
        $isSuperAdmin = $request->user()->isSuperAdmin();
        // CV.2.1: SA selalu lihat semua (tidak ada toggle); "semua" cuma berarti sesuatu untuk Admin.
        $semua = $isSuperAdmin || ($request->boolean('semua') && $request->user()->isDevSuperAdmin());
        $peserta = $request->query('peserta');
        $tahap = array_key_exists((string) $request->query('tahap'), CastingProject::TAHAP) ? $request->query('tahap') : null;
        // CX.1: Admin biasa tidak boleh mengakses tahap menunggu_acc
        if ($tahap === 'menunggu_acc' && ! $isSuperAdmin) {
            $tahap = null;
        }
        $bayar = in_array($request->query('bayar'), ['staf', 'extras', 'sengketa'], true) ? $request->query('bayar') : null;
        $cari = trim((string) $request->query('q'));
        $adminId = $request->integer('admin_id') ?: null;
        $korlapId = $request->integer('korlap_id') ?: null;
        $clientId = $request->integer('client_id') ?: null;
        $peran = in_array($request->query('peran'), ['pic', 'korlap', 'client', 'tanpa_pic', 'tanpa_client'], true) ? $request->query('peran') : null;
        $tindakan = $request->boolean('tindakan');
        $urut = in_array($request->query('urut'), ['baru', 'nama'], true) ? $request->query('urut') : 'shooting';
        // CQ.1: rumus parsing/swap tanggal di-reuse dari Periode (satu rumus, jangan disalin) -
        // tapi halaman ini TIDAK punya default/preset, jadi pakai opsional() yang null kalau kosong.
        $periode = Periode::opsional($request);

        // CX.1: Data persetujuan untuk tab "Menunggu Keputusan" (khusus Super Admin)
        $menungguKeputusanCount = 0;
        $pengajuanBaru = collect();
        $pengajuanRevisi = collect();
        $tanpaPic = collect();
        $akunPerhatianList = collect();
        $adminsAktif = collect();
        $korlapsAktif = collect();
        $tabAwalPersetujuan = 'pengajuan-baru';

        if ($isSuperAdmin) {
            $pengajuanBaruCount = CastingProject::where('client_request_status', 'menunggu_acc')->whereNull('alasan_tolak')->count();
            $pengajuanRevisiCount = CastingProject::where('client_request_status', 'menunggu_acc')->whereNotNull('alasan_tolak')->count();
            $tanpaPicCount = CastingProject::tanpaPicClient()->count();
            $akunPerhatianCount = User::where('role', 'client')->where('wajib_ganti_password', true)->where('updated_at', '<=', now()->subDays(7))->count();
            $menungguKeputusanCount = $pengajuanBaruCount + $pengajuanRevisiCount + $tanpaPicCount + $akunPerhatianCount;

            if ($tahap === 'menunggu_acc') {
                $saringCariProyek = function ($query) use ($cari) {
                    if ($cari === '') {
                        return $query;
                    }

                    return $query->where(function ($w) use ($cari) {
                        $w->where('nama_produksi', 'like', "%{$cari}%")
                            ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$cari}%")->orWhere('nama_perusahaan', 'like', "%{$cari}%"))
                            ->orWhere(fn ($k) => $k->cariKode($cari));
                    });
                };

                $saringCariAkun = function ($query) use ($cari) {
                    if ($cari === '') {
                        return $query;
                    }

                    return $query->where(function ($w) use ($cari) {
                        $w->where('name', 'like', "%{$cari}%")
                            ->orWhere('email', 'like', "%{$cari}%")
                            ->orWhere('nama_perusahaan', 'like', "%{$cari}%");
                    });
                };

                $pengajuanBaru = $saringCariProyek(
                    CastingProject::where('client_request_status', 'menunggu_acc')->whereNull('alasan_tolak')
                )->with('client', 'classes', 'shootingDates', 'attachments')->latest()->get();

                $pengajuanRevisi = $saringCariProyek(
                    CastingProject::where('client_request_status', 'menunggu_acc')->whereNotNull('alasan_tolak')
                )->with('client', 'classes', 'shootingDates', 'attachments')->latest()->get();

                $tanpaPic = $saringCariProyek(
                    CastingProject::tanpaPicClient()
                )->with('client')->latest()->get();

                $akunPerhatianList = $saringCariAkun(
                    User::where('role', 'client')->where('wajib_ganti_password', true)->where('updated_at', '<=', now()->subDays(7))
                )->oldest('updated_at')->get();

                $adminsAktif = User::where('role', User::ROLE_ADMIN)->where('status', 'aktif')->orderBy('name')->get();
                $korlapsAktif = User::where('role', User::ROLE_KORLAP)->where('status', 'aktif')->orderBy('name')->get();

                $tabAwalPersetujuan = collect([
                    'pengajuan-baru' => $pengajuanBaru->count(),
                    'pengajuan-revisi' => $pengajuanRevisi->count(),
                    'tanpa-pic' => $tanpaPic->count(),
                    'akun' => $akunPerhatianList->count(),
                ])->search(fn ($n) => $n > 0) ?: 'pengajuan-baru';
            }
        }

        // CM.2.3: default hanya proyek yang dikelola Admin/Korlap. Super Admin tetap lihat-saja
        // semua proyek (GET) seperti sebelumnya, karena di luar mode dia tidak "mengelola" proyek manapun.
        $saring = fn ($q) => $q
            ->when(! $semua, fn ($q) => $q->dikelolaOleh($request->user()))
            ->when($request->query('status'), fn ($q, $status) => $q->where('status', $status))
            ->when($peserta, fn ($q) => $q->whereHas('applications', fn ($a) => $a->where('status_partisipasi', $peserta)))
            ->when($request->boolean('tanpa_client') || $peran === 'tanpa_client', fn ($q) => $q->tanpaPicClient())
            ->when($periode, fn ($q) => $q->shootingDalam(...$periode))
            ->when($bayar === 'staf', fn ($q) => $q->whereHas('payrolls', fn ($p) => $p->where('status_bayar', '!=', 'sudah')))
            ->when($bayar === 'extras', fn ($q) => $q->whereHas('payments', fn ($p) => $p->perluDitransfer()))
            ->when($bayar === 'sengketa', fn ($q) => $q->whereHas('payments', fn ($p) => $p->where('status', 'disengketakan')))
            ->when($peran === 'pic', fn ($q) => $q->whereNotNull('admin_id'))
            ->when($peran === 'korlap', fn ($q) => $q->whereHas('adminAssignments'))
            ->when($peran === 'client', fn ($q) => $q->whereNotNull('client_id'))
            ->when($peran === 'tanpa_pic', fn ($q) => $q->whereNull('admin_id'))
            ->when($adminId, fn ($q) => $q->where('admin_id', $adminId))
            ->when($korlapId, fn ($q) => $q->whereHas('adminAssignments', fn ($a) => $a->where('user_id', $korlapId)))
            ->when($clientId, fn ($q) => $q->where('client_id', $clientId))
            ->when($cari !== '', fn ($q) => $q->where(fn ($w) => $w->where('nama_produksi', 'like', "%{$cari}%")
                ->orWhereHas('client', fn ($c) => $c->where('name', 'like', "%{$cari}%")->orWhere('nama_perusahaan', 'like', "%{$cari}%"))
                ->orWhere(fn ($k) => $k->cariKode($cari))))
            ->when($request->boolean('urgent'), fn ($q) => $q->urgent());
        $diTahap = fn ($q, string $t) => $t === 'menunggu_acc'
            ? $q->whereIn('client_request_status', ['menunggu_acc', 'ditolak'])
            : $q->diTahap($t);

        // CV.2.1.4: "Perlu tindakan saja" - reuse AdminRingkasan::perluPerProyek(), bukan query SQL
        // terpisah yang bisa menyimpang dari definisi "perlu" yang sudah ada (riwayat bug CR/CU).
        // Dihitung SEKALI dari seluruh proyek ruang lingkup PIC, dipakai lagi di badge tab & query
        // berpaginasi, supaya "Semua"/tab lain tidak nyimpang dari toggle ini saat aktif (bug lama).
        $idsPerlu = $tindakan ? array_keys(AdminRingkasan::perluPerProyek($saring(CastingProject::query())->pluck('id')->all())) : null;
        $filterTindakan = fn ($q) => $tindakan ? $q->whereIn('casting_projects.id', $idsPerlu ?: [0]) : $q;

        $jumlahTahap = collect(CastingProject::TAHAP)->map(fn ($label, $t) => $filterTindakan($diTahap($saring(CastingProject::query()), $t))->count())
            ->prepend($filterTindakan($saring(CastingProject::query()))->count(), '');

        if ($isSuperAdmin) {
            $jumlahTahap['menunggu_acc'] = $menungguKeputusanCount;
        }

        $dasar = $filterTindakan($saring(CastingProject::withCount('applications')->withApplicationsAktifCount()->with(['client', 'admin', 'adminAssignments.user', 'shootingDates', 'classes' => fn ($q) => $q->withTerisi()])))
            ->when($tahap, fn ($q) => $diTahap($q, $tahap));

        $dasar = match ($urut) {
            'baru' => $dasar->latest(),
            'nama' => $dasar->orderBy('nama_produksi'),
            default => $dasar->withMin(['shootingDates as tanggal_acuan' => fn ($d) => $d->whereDate('tanggal', '>=', today())], 'tanggal')
                ->orderByRaw('tanggal_acuan is null')->orderBy('tanggal_acuan'),
        };

        $projects = $dasar->orderByDesc('is_urgent')
            ->paginate(PerHalaman::dari($request, PerHalaman::KARTU))
            ->withQueryString();

        $perlu = AdminRingkasan::perluPerProyek($projects->pluck('id')->all());

        // Ringkasan gaji lintas proyek dari data payments yang sama dengan
        // tab Keuangan proyek, cakupan mengikuti daftar yang terlihat.
        $ringkasanGaji = collect();
        if ($bayar === 'extras') {
            $ringkasanGaji = Payment::perluDitransfer()
                ->whereHas('projectApplication.castingProject', function ($q) use ($request, $semua) {
                    if (! $semua) {
                        $q->dikelolaOleh($request->user());
                    }
                })
                ->with(['projectApplication.extras.user:id,name,username', 'addons'])
                ->get()
                ->groupBy(fn ($pay) => $pay->projectApplication?->extras_id)
                ->map(fn ($grup) => [
                    'nama' => $grup->first()->projectApplication?->extras?->user?->name ?? 'Extras',
                    'username' => $grup->first()->projectApplication?->extras?->user?->username,
                    'jumlah_proyek' => $grup->count(),
                    'total' => $grup->sum(fn ($pay) => $pay->nominalTotal()),
                ])
                ->sortByDesc('total')
                ->values();
        }

        $pics = User::where('role', User::ROLE_ADMIN)->where('status', 'aktif')->orderBy('name')->get();
        $korlaps = User::where('role', User::ROLE_KORLAP)->where('status', 'aktif')->orderBy('name')->get();
        $clients = User::where('role', User::ROLE_CLIENT)->where('status', 'aktif')->orderBy('name')->get();

        return view('admin.projects.index', compact(
            'projects', 'perlu', 'peserta', 'tahap', 'bayar', 'cari', 'periode', 'jumlahTahap', 'semua',
            'adminId', 'korlapId', 'clientId', 'peran', 'tindakan', 'urut', 'pics', 'korlaps', 'clients',
            'menungguKeputusanCount', 'pengajuanBaru', 'pengajuanRevisi', 'tanpaPic', 'akunPerhatianList',
            'adminsAktif', 'korlapsAktif', 'tabAwalPersetujuan', 'ringkasanGaji'
        ));
    }

    /**
     * BD.2.4: detail proyek, tab info | pendaftar | keuangan | lampiran.
     */
    public function show(Request $request, CastingProject $castingProject, KeuanganService $keuangan)
    {
        $tab = in_array($request->query('tab'), ['pendaftar', 'keuangan', 'lampiran', 'riwayat'], true) ? $request->query('tab') : 'info';

        $castingProject->load(['client', 'admin', 'shootingDates', 'classes.categories', 'adminAssignments.user']);

        $pendaftar = $tab === 'pendaftar'
            ? $castingProject->applications()
                ->with(['extras' => fn ($q) => $q->withProyekSelesai(), 'extras.user', 'extras.categories', 'castingProjectClass.categories'])
                ->latest()->get()
            : collect();

        $usulanInvoice = null;
        if ($tab === 'keuangan') {
            $castingProject->load(['invoices', 'expenses.pembuat', 'payments.addons', 'payments.projectApplication.extras.user', 'payments.projectApplication.castingProjectClass', 'payrolls.addons', 'payrolls.assignment.user']);
            $usulanInvoice = $keuangan->nilaiInvoice($castingProject);
        }

        $stafTersedia = $tab === 'keuangan' && $request->user()->isSuperAdmin()
            ? User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_KORLAP])->where('status', 'aktif')
                ->whereNotIn('id', $castingProject->adminAssignments->pluck('user_id'))->orderBy('name')->get()
            : collect();

        // CV.2.5: tab Riwayat - linimasa activity_logs untuk proyek ini & pendaftarannya saja.
        $riwayat = null;
        if ($tab === 'riwayat') {
            $appIds = $castingProject->applications()->pluck('id');
            $riwayat = ActivityLog::where(fn ($w) => $w->where('subject_type', CastingProject::class)->where('subject_id', $castingProject->id))
                ->orWhere(fn ($w) => $w->where('subject_type', ProjectApplication::class)->whereIn('subject_id', $appIds))
                ->with('user')
                ->latest('created_at')
                ->paginate(PerHalaman::dari($request, PerHalaman::TABEL))
                ->withQueryString();
        }

        return view('admin.projects.show', compact('castingProject', 'tab', 'pendaftar', 'usulanInvoice', 'stafTersedia', 'riwayat'));
    }

    public function create()
    {
        // SA-01: otorisasi POST memang benar menolak super_admin di luar mode Monitoring Admin
        // (godmode ditahan untuk aksi tulis) - tapi form-nya sendiri tidak boleh kelihatan bisa
        // dipakai kalau submit-nya pasti 403. Redirect dengan pesan, bukan diam-diam 403 juga.
        $user = auth()->user();
        if ($user->isSuperAdmin() && $user->modeSa() !== 'admin') {
            return redirect()->route('admin.projects.index')
                ->with('status', 'Masuk mode Monitoring sebagai Admin dulu untuk membuat proyek baru.');
        }

        return view('admin.projects.create', [
            'tagGroups' => ExtrasCategory::perGrup(),
            'admins' => User::where('role', User::ROLE_ADMIN)->where('status', 'aktif')->orderBy('name')->get(),
            'clients' => User::where('role', User::ROLE_CLIENT)->where('status', 'aktif')->orderBy('name')->get(),
        ]);
    }

    /**
     * RF-09: Admin Default membuat proyek casting, nama produksi, kriteria
     * per kelas, kuota, deadline, tanggal-tanggal shooting (jamak, tidak
     * harus berurutan), serta penanda "Butuh Dadakan/Urgent".
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'nama_produksi' => ['required', 'string', 'max:255'],
            'admin_id' => [$user->isSuperAdmin() ? 'required' : 'nullable', 'integer', $this->akunAktif(User::ROLE_ADMIN)],
            // D1: tiap proyek wajib punya 1 akun Client
            'client_id' => ['required', 'integer', $this->akunAktif(User::ROLE_CLIENT)],
            'poster_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'link_grup' => ['nullable', 'url'],
            'deadline' => $this->aturanDeadline($request, true),
            'kuota' => ['required', 'integer', 'min:1'],
            'is_urgent' => ['nullable', 'boolean'],
            'nego_terbuka' => ['nullable', 'boolean'],
            'tanggal_shooting' => ['required', 'array', 'min:1'],
            'tanggal_shooting.*' => ['required', 'date'],
            'kelas' => ['required', 'array', 'min:1'],
            'kelas.*.nama_kelas' => ['required', 'string'],
            'kelas.*.kriteria' => ['nullable', 'string', 'max:500'],
            'kelas.*.budget_client' => ['required', 'numeric', 'min:0'],
            'kelas.*.kuota_kelas' => ['required', 'integer', 'min:1'],
            'kelas.*.jam_callsheet' => ['nullable', 'string'],
            'kelas.*.jam_callingan' => ['nullable', 'string'],
            'kelas.*.keterangan_scene' => ['nullable', 'string', 'max:255'],
            'kelas.*.tipe_continuity' => ['nullable', 'in:continuity,free'],
            'kelas.*.categories' => ['nullable', 'array'],
            'kelas.*.categories.*' => ['integer', 'exists:extras_categories,id'],
            'kelas.*.tag_nama' => ['nullable', 'array'],
            'kelas.*.tag_nama.*' => ['nullable', 'string', 'max:100'],
        ], [], $this->atributProyek());

        $data['kelas'] = $this->tagKelas($data['kelas'], $user);

        $posterPath = $request->hasFile('poster_path')
            ? $request->file('poster_path')->store('posters', MediaDisk::publicName())
            : null;

        $client = isset($data['client_id']) ? User::find($data['client_id']) : null;

        $project = CastingProject::create([
            'admin_id' => $data['admin_id'] ?? $user->id,
            'client_id' => $client?->id,
            'nama_produksi' => $data['nama_produksi'],
            'poster_path' => $posterPath,
            'share_token' => Str::random(32),
            'link_grup' => $data['link_grup'] ?? null,
            'deadline' => $data['deadline'],
            'kuota' => $data['kuota'],
            'is_urgent' => $request->boolean('is_urgent'),
            'nego_terbuka' => $request->boolean('nego_terbuka'),
            'status' => 'dibuka',
            'client_request_status' => 'disetujui',
        ]);

        foreach (array_unique($data['tanggal_shooting']) as $tanggal) {
            $project->shootingDates()->create(['tanggal' => $tanggal]);
        }

        foreach ($data['kelas'] as $kelas) {
            if (! empty($kelas['jam_callsheet']) && empty($kelas['jam_callingan'])) {
                $kelas['jam_callingan'] = date('H:i', strtotime($kelas['jam_callsheet'].' -1 hour'));
            }
            $this->simpanKelas($project, $kelas);
        }

        ActivityLog::record('CREATE_PROJECT', "Proyek '{$project->nama_produksi}' dibuat oleh {$user->name} ({$user->label()})", $project);

        return redirect()->route('admin.projects.show', $project)->with('status', 'Proyek casting berhasil dibuat.');
    }

    /**
     * RF-10: Admin Default mengedit proyek casting yang sudah dibuat.
     */
    public function edit(CastingProject $castingProject)
    {
        $castingProject->load('classes.categories', 'shootingDates');

        $applicantsCount = $castingProject->applications()->count();

        return view('admin.projects.edit', [
            ...compact('castingProject', 'applicantsCount'),
            'tagGroups' => ExtrasCategory::perGrup(),
            'admins' => User::where('role', User::ROLE_ADMIN)->where('status', 'aktif')->orderBy('name')->get(),
            'clients' => User::where('role', User::ROLE_CLIENT)->where('status', 'aktif')->orderBy('name')->get(),
        ]);
    }

    /**
     * RF-10: kalau proyek sudah punya pendaftar, kelas yang sudah ada TIDAK
     * boleh dihapus (di-update in-place), cegah project_applications
     * (via casting_project_class_id, RF-30) jadi merujuk kelas yang hilang.
     * Kelas baru tetap boleh ditambah. Proyek tanpa pendaftar: delete-recreate
     * biasa, sama seperti store().
     */
    public function update(Request $request, CastingProject $castingProject): RedirectResponse
    {
        $this->authorize('kelola', $castingProject);

        $data = $request->validate([
            'nama_produksi' => ['required', 'string', 'max:255'],
            'admin_id' => [$request->user()->isSuperAdmin() ? 'required' : 'nullable', 'integer', $this->akunAktif(User::ROLE_ADMIN)],
            'client_id' => ['required', 'integer', $this->akunAktif(User::ROLE_CLIENT)],
            'poster_path' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'link_grup' => ['nullable', 'url'],
            'deadline' => $this->aturanDeadline($request, false),
            'kuota' => ['required', 'integer', 'min:1'],
            'is_urgent' => ['nullable', 'boolean'],
            'nego_terbuka' => ['nullable', 'boolean'],
            'tanggal_shooting' => ['required', 'array', 'min:1'],
            'tanggal_shooting.*' => ['required', 'date'],
            'kelas' => ['required', 'array', 'min:1'],
            'kelas.*.id' => ['nullable', 'integer'],
            'kelas.*.nama_kelas' => ['required', 'string'],
            'kelas.*.kriteria' => ['nullable', 'string', 'max:500'],
            // CN.3.2: nullable di sini - Admin PIC mengisi budget per orang bertahap per kelas
            // pasca-approval Client (RF-09 store() di atas tetap wajib, itu bukan jalur CN).
            'kelas.*.budget_client' => ['nullable', 'numeric', 'min:0'],
            'kelas.*.kuota_kelas' => ['required', 'integer', 'min:1'],
            'kelas.*.jam_callsheet' => ['nullable', 'string'],
            'kelas.*.jam_callingan' => ['nullable', 'string'],
            'kelas.*.keterangan_scene' => ['nullable', 'string', 'max:255'],
            'kelas.*.tipe_continuity' => ['nullable', 'in:continuity,free'],
            'kelas.*.categories' => ['nullable', 'array'],
            'kelas.*.categories.*' => ['integer', 'exists:extras_categories,id'],
            'kelas.*.tag_nama' => ['nullable', 'array'],
            'kelas.*.tag_nama.*' => ['nullable', 'string', 'max:100'],
        ], [
            'admin_id.required' => 'Pilih Admin PIC proyek ini.',
            'client_id.required' => 'Pilih akun Client proyek ini dulu (proyek lama belum punya Client).',
        ], $this->atributProyek());
        $data['kelas'] = $this->tagKelas($data['kelas'], $request->user());

        $hasApplicants = $castingProject->applications()->exists();

        if ($hasApplicants) {
            $existingIds = $castingProject->classes()->pluck('id');
            $submittedIds = collect($data['kelas'])->pluck('id')->filter();

            if ($existingIds->diff($submittedIds)->isNotEmpty()) {
                return back()->withErrors([
                    'kelas' => 'Proyek ini sudah punya pendaftar, kelas yang sudah ada tidak bisa dihapus.',
                ])->withInput();
            }
        }

        $castingProject->loadMissing('admin', 'client');
        $adminId = (int) ($data['admin_id'] ?? $castingProject->admin_id);
        $client = User::find($data['client_id']);

        $perubahan = array_filter([
            (int) $castingProject->admin_id !== $adminId ? 'Admin PIC '.($castingProject->admin?->name ?? '-').' menjadi '.User::find($adminId)->name : null,
            (int) $castingProject->client_id !== $client->id ? 'Client '.($castingProject->client?->name ?? '-').' menjadi '.$client->name.($castingProject->client_id ? ', akses Client lama dicabut' : '') : null,
        ]);

        $updateData = [
            'nama_produksi' => $data['nama_produksi'],
            'admin_id' => $adminId,
            'client_id' => $client->id,
            'link_grup' => $data['link_grup'] ?? null,
            'deadline' => $data['deadline'],
            'kuota' => $data['kuota'],
            'is_urgent' => $request->boolean('is_urgent'),
        ];

        if (! $castingProject->sudahAdaPenawaran()) {
            $updateData['nego_terbuka'] = $request->boolean('nego_terbuka');
        }

        if ($request->hasFile('poster_path')) {
            if ($castingProject->poster_path) {
                Storage::disk(MediaDisk::publicName())->delete($castingProject->poster_path);
            }
            $updateData['poster_path'] = $request->file('poster_path')->store('posters', MediaDisk::publicName());
        }

        $castingProject->update($updateData);

        $tanggalLama = $castingProject->shootingDates()->pluck('tanggal')->map(fn ($t) => Carbon::parse($t)->toDateString());
        $castingProject->shootingDates()->delete();
        foreach (array_unique($data['tanggal_shooting']) as $tanggal) {
            $castingProject->shootingDates()->create(['tanggal' => $tanggal]);
        }
        $castingProject->kabariBentrokJadwal(
            collect($data['tanggal_shooting'])->map(fn ($t) => Carbon::parse($t)->toDateString())->diff($tanggalLama)
        );

        foreach ($data['kelas'] as &$k) {
            if (! empty($k['jam_callsheet']) && empty($k['jam_callingan'])) {
                $k['jam_callingan'] = date('H:i', strtotime($k['jam_callsheet'].' -1 hour'));
            }
        }
        unset($k);

        if (! $hasApplicants) {
            $castingProject->classes()->delete();
        }
        foreach ($data['kelas'] as $kelas) {
            $this->simpanKelas($castingProject, $hasApplicants ? $kelas : Arr::except($kelas, 'id'));
        }

        if ($perubahan) {
            ActivityLog::record('UPDATE_PROJECT_PIC', "Proyek '{$castingProject->nama_produksi}' diubah oleh {$request->user()->name}: ".implode('; ', $perubahan), $castingProject);
        }

        return redirect()->route('admin.projects.index')->with('status', 'Proyek casting berhasil diperbarui.');
    }

    /**
     * Pembaruan cepat tim pengelola (Client, PIC, Korlap) langsung dari modal ringkasan proyek.
     */
    public function updatePengelola(Request $request, CastingProject $castingProject): RedirectResponse|JsonResponse
    {
        // SA boleh semua proyek; Admin hanya proyek yang dia pegang (PIC/penugasan) lewat gate `kelola`.
        $user = $request->user();
        abort_unless($user->isSuperAdmin() || ($user->isAdmin() && $user->can('kelola', $castingProject)), 403, 'Proyek ini bukan tanggung jawab Anda.');

        $data = $request->validate([
            'admin_id' => ['nullable', 'integer', $this->akunAktif(User::ROLE_ADMIN)],
            'korlap_id' => ['nullable', 'integer', $this->akunAktif(User::ROLE_KORLAP)],
            'client_id' => ['nullable', 'integer', $this->akunAktif(User::ROLE_CLIENT)],
        ]);

        $castingProject->loadMissing(['admin', 'client', 'adminAssignments.user']);
        $perubahan = [];

        // 1. Update Client
        if ($request->has('client_id')) {
            $newClientId = $data['client_id'] ?: null;
            if ((int) $castingProject->client_id !== (int) $newClientId) {
                $clientLama = $castingProject->client?->name ?? 'Belum ada Client';
                $clientBaru = $newClientId ? User::find($newClientId)?->name : 'Dikosongkan';
                $castingProject->update(['client_id' => $newClientId]);
                $perubahan[] = "Client: {$clientLama} menjadi {$clientBaru}";
            }
        }

        // 2. Update Admin PIC
        if ($request->has('admin_id')) {
            $newAdminId = $data['admin_id'] ?: null;
            if ((int) $castingProject->admin_id !== (int) $newAdminId) {
                $oldAdminId = $castingProject->admin_id;
                $picLama = $castingProject->admin?->name ?? 'Belum ada PIC';
                $picBaru = $newAdminId ? User::find($newAdminId)?->name : 'Dikosongkan';
                $castingProject->update(['admin_id' => $newAdminId]);
                $this->gantiPenugasan($castingProject, $oldAdminId, $newAdminId, $request->user()->id);
                if ($newAdminId) {
                    try {
                        User::find($newAdminId)?->notify(new InAppNotification('Ditugaskan sebagai PIC Proyek', "Anda ditetapkan sebagai Admin PIC proyek '{$castingProject->namaKode()}'.", route('admin.projects.show', $castingProject)));
                    } catch (\Throwable) {
                    }
                }
                $perubahan[] = "PIC: {$picLama} menjadi {$picBaru}";
            }
        }

        // 3. Update Korlap
        if ($request->has('korlap_id')) {
            $newKorlapId = $data['korlap_id'] ?: null;
            $currentKorlap = $castingProject->korlap();
            if ((int) $currentKorlap?->id !== (int) $newKorlapId) {
                $korlapLama = $currentKorlap?->name ?? 'Belum ada Korlap';
                $korlapBaru = $newKorlapId ? User::find($newKorlapId)?->name : 'Dikosongkan';

                $this->gantiPenugasan($castingProject, $currentKorlap?->id, $newKorlapId, $request->user()->id);

                if ($newKorlapId) {
                    try {
                        User::find($newKorlapId)?->notify(new InAppNotification('Ditugaskan sebagai Korlap Proyek', "Anda ditetapkan sebagai Koordinator Lapangan proyek '{$castingProject->namaKode()}'.", route('admin.projects.show', $castingProject)));
                    } catch (\Throwable) {
                    }
                }
                $perubahan[] = "Korlap: {$korlapLama} menjadi {$korlapBaru}";
            }
        }

        if (! empty($perubahan)) {
            ActivityLog::record(
                'UPDATE_PROJECT_PIC',
                "{$request->user()->label()} {$request->user()->name} memperbarui pengelola proyek '{$castingProject->nama_produksi}': ".implode(', ', $perubahan),
                $castingProject
            );
        }

        $pesan = ! empty($perubahan)
            ? 'Pengelola proyek berhasil diperbarui: '.implode(', ', $perubahan)
            : 'Tidak ada perubahan pengelola.';

        if ($request->wantsJson() || $request->ajax()) {
            $castingProject->refresh();

            return response()->json([
                'success' => true,
                'message' => $pesan,
                'client_name' => $castingProject->namaClient(),
                'pic_name' => $castingProject->admin?->name ?? 'Belum ada PIC',
                'korlap_name' => $castingProject->korlap()?->name ?? 'Belum ada Korlap',
            ]);
        }

        return back()->with('status', $pesan);
    }

    /**
     * Audit item 4: ganti PIC/Korlap tidak boleh hapus baris adminAssignments lama
     * (StaffPayroll turunannya bisa kecabut cascade), tapi orang lama juga wajib
     * langsung kehilangan akses `dikelolaOleh` - ditandai `dicabut_at`, bukan dihapus.
     * Satu jalur yang sama dipakai untuk PIC maupun Korlap.
     */
    private function gantiPenugasan(CastingProject $castingProject, ?int $oldUserId, ?int $newUserId, int $assignedBy): void
    {
        if ($oldUserId && $oldUserId !== $newUserId) {
            $castingProject->adminAssignments()->where('user_id', $oldUserId)->whereNull('dicabut_at')->update(['dicabut_at' => now()]);

            $namaBaru = $newUserId ? User::find($newUserId)?->name : null;
            $pesan = $namaBaru
                ? "Penugasanmu di proyek '{$castingProject->namaKode()}' dialihkan ke {$namaBaru}."
                : "Penugasanmu di proyek '{$castingProject->namaKode()}' telah dicabut.";
            try {
                User::find($oldUserId)?->notify(new InAppNotification('Penugasan Proyek Dialihkan', $pesan, route('admin.projects.show', $castingProject)));
            } catch (\Throwable) {
            }
        }

        if ($newUserId) {
            $castingProject->adminAssignments()->updateOrCreate(
                ['user_id' => $newUserId],
                ['assigned_by' => $assignedBy, 'dicabut_at' => null]
            );
        }
    }

    /** AD-30: deadline tidak di masa lalu (saat buat baru) dan tidak lewat tanggal shooting pertama. */
    private function aturanDeadline(Request $request, bool $baru): array
    {
        return array_filter([
            'required',
            'date',
            $baru ? 'after_or_equal:today' : null,
            function ($atribut, $nilai, $gagal) use ($request) {
                $pertama = collect($request->input('tanggal_shooting', []))->filter()->min();
                if ($pertama && $nilai > $pertama) {
                    $gagal('Deadline pendaftaran tidak boleh lewat tanggal shooting pertama ('.Carbon::parse($pertama)->translatedFormat('d F Y').').');
                }
            },
        ]);
    }

    private function akunAktif(string $role): Exists
    {
        return Rule::exists('users', 'id')->where('role', $role)->where('status', 'aktif')->whereNull('deleted_at');
    }

    /** ADM-04: nama atribut ramah pengguna buat pesan validasi store()/update() (bukan "client id"/"kelas.0.nama_kelas" mentah). */
    private function atributProyek(): array
    {
        return [
            'nama_produksi' => 'nama produksi',
            'admin_id' => 'Admin PIC',
            'client_id' => 'Client',
            'poster_path' => 'poster',
            'link_grup' => 'link grup',
            'deadline' => 'deadline',
            'kuota' => 'kuota',
            'tanggal_shooting' => 'tanggal shooting',
            'tanggal_shooting.*' => 'tanggal shooting',
            'kelas' => 'kelas/peran',
            'kelas.*.nama_kelas' => 'nama kelas',
            'kelas.*.kriteria' => 'kriteria',
            'kelas.*.budget_client' => 'Budget / Orang',
            'kelas.*.kuota_kelas' => 'kuota kelas',
            'kelas.*.jam_callsheet' => 'jam callsheet',
            'kelas.*.jam_callingan' => 'jam callingan',
            'kelas.*.keterangan_scene' => 'keterangan scene',
        ];
    }

    /** BJ.1: tag peran dari input bebas (nama) + id lama → daftar id di 'categories'. */
    private function tagKelas(array $kelas, User $user): array
    {
        foreach ($kelas as $i => $k) {
            $kelas[$i]['categories'] = ExtrasCategory::idsDariInput($k['tag_nama'] ?? [], $k['categories'] ?? [], $user, "kelas.{$i}.tag_nama");
        }

        return $kelas;
    }

    private function simpanKelas(CastingProject $project, array $kelas): void
    {
        $data = Arr::except($kelas, ['id', 'categories', 'tag_nama']);

        if (empty($kelas['id'])) {
            $class = $project->classes()->create($data);
        } elseif ($class = $project->classes()->find($kelas['id'])) {
            $class->update($data);
        } else {
            return;
        }

        $class->categories()->sync($kelas['categories'] ?? []);
    }

    /**
     * RF-10: Admin Default menutup/membuka proyek casting.
     */
    /** BH.3: kurasi portofolio beranda, cuma proyek selesai. */
    public function updatePortofolio(Request $request, CastingProject $castingProject): RedirectResponse
    {
        $this->authorize('kelola', $castingProject);
        if (! $castingProject->bisaPortofolio()) {
            return back()->with('error', 'Portofolio cuma bisa diatur untuk proyek yang sudah selesai.');
        }

        $data = $request->validate([
            'portofolio_judul' => ['nullable', 'string', 'max:150'],
            'portofolio_jenis' => ['nullable', 'string', 'max:80'],
            'portofolio_tahun' => ['nullable', 'integer', 'min:2000', 'max:'.(now()->year + 1)],
        ]);
        $castingProject->update($data + [
            'tampil_portofolio' => $request->boolean('tampil_portofolio'),
            'tampilkan_nama_client' => $request->boolean('tampilkan_nama_client'),
        ]);

        LandingPageSettings::syncPortfolioProject($castingProject->id, $castingProject->tampil_portofolio);

        ActivityLog::record(
            'UPDATE_PORTOFOLIO',
            "{$request->user()->label()} {$request->user()->name} ".($castingProject->tampil_portofolio ? 'menampilkan' : 'menyembunyikan')." proyek '{$castingProject->nama_produksi}' di portofolio beranda",
            $castingProject,
            $castingProject->only(['tampil_portofolio', 'portofolio_judul', 'portofolio_jenis', 'portofolio_tahun', 'tampilkan_nama_client'])
        );

        return back()->with('status', 'Portofolio beranda diperbarui.');
    }

    public function toggleStatus(CastingProject $castingProject): RedirectResponse
    {
        $this->authorize('kelola', $castingProject);

        if ($castingProject->client_request_status !== 'disetujui') {
            return back()->with('error', 'Lowongan hanya bisa dibuka/ditutup untuk proyek yang sudah di-ACC Owner.');
        }

        // CN.3.3: buka lowongan diblokir sampai semua peran punya budget per orang.
        if ($castingProject->status !== 'dibuka' && ! $castingProject->loadMissing('classes')->semuaKelasPunyaBudget()) {
            return back()->with('error', 'Lengkapi budget per orang untuk semua peran dulu sebelum membuka lowongan.');
        }

        $castingProject->update([
            'status' => $castingProject->status === 'dibuka' ? 'ditutup' : 'dibuka',
        ]);

        return back()->with('status', "Lowongan {$castingProject->nama_produksi} ".($castingProject->status === 'dibuka' ? 'dibuka.' : 'ditutup.'));
    }

    /**
     * RF-14/RF-15: Admin Default memfilter pendaftar dan menetapkan Grade.
     */
    public function showApplicants(Request $request, CastingProject $castingProject)
    {
        $grade = $request->query('grade');
        $tab = $request->query('tab');
        $statuses = array_values(array_intersect((array) $request->query('status', []), array_keys(ProjectApplication::LABELS)));

        $tagIds = array_map('intval', array_filter((array) $request->query('tag', []), 'is_numeric'));
        $urut = in_array($request->query('urut'), ['cocok', 'favorit'], true) ? $request->query('urut') : null;
        $favorit = $request->boolean('favorit');
        $cari = trim((string) $request->query('q', ''));

        $applicants = $castingProject->applications()
            ->with([
                'extras' => fn ($q) => $q->withProyekSelesai(),
                'extras.user', 'extras.categories',
                'castingProjectClass.categories', 'fieldNotes.korlap', 'contract', 'payment',
            ])
            ->when($tab === 'client', fn ($q) => $q->diajukanKeClient())
            ->when($tab !== 'client' && $grade === 'belum', fn ($q) => $q->whereNull('grade'))
            ->when($tab !== 'client' && in_array($grade, ['A', 'B', 'C'], true), fn ($q) => $q->where('grade', $grade))
            ->when($tab !== 'client' && $statuses, fn ($q) => $q->whereIn('status_partisipasi', $statuses))
            ->when($tagIds, fn ($q) => $q->whereHas('extras.categories', fn ($c) => $c->whereIn('extras_categories.id', $tagIds)))
            ->when($cari !== '', fn ($q) => $q->where(function ($w) use ($cari) {
                $like = "%{$cari}%";
                $w->whereHas('extras', fn ($e) => $e->where('nama_asli', 'like', $like)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $like)->orWhere('username', 'like', $like)))
                    ->orWhereHas('castingProjectClass', fn ($c) => $c->where('nama_kelas', 'like', $like))
                    ->orWhere('karakter_override', 'like', $like);
            }))
            ->when($favorit, fn ($q) => $q->whereHas('extras', fn ($e) => $e->where('apresiasi', true)))
            ->when($urut === 'cocok', fn ($q) => $q->urutPalingCocok())
            ->when($urut === 'favorit', fn ($q) => $q->orderByDesc(ExtrasProfile::select('apresiasi')->whereColumn('extras_profiles.id', 'project_applications.extras_id')))
            ->latest()
            ->paginate(PerHalaman::dari($request, PerHalaman::KARTU))
            ->withQueryString();

        $tagDicari = ExtrasCategory::dicariDiProyek($castingProject->id);
        $tagGroups = ExtrasCategory::perGrup();

        return view('admin.projects.applicants', compact('castingProject', 'applicants', 'grade', 'tab', 'statuses', 'tagIds', 'urut', 'favorit', 'tagDicari', 'cari', 'tagGroups'));
    }
}
