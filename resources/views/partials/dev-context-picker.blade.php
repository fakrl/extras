@php
    $requestedAdminContext = in_array(request()->query('dev_role'), ['admin', 'korlap'], true) ? request()->query('dev_role') : null;
    $contextRouteRole = match (true) {
        request()->routeIs('admin.riwayat-kerja*', 'admin.work-history', 'admin.work-history.*') => $requestedAdminContext ?? 'admin',
        request()->routeIs('admin.dashboard', 'admin.attendance.*', 'admin.absensi.*', 'admin.riwayat-kerja*', 'admin.work-history', 'admin.work-history.*') => $requestedAdminContext
            ?? (in_array(session('dev_context_role'), ['admin', 'korlap'], true)
                ? session('dev_context_role')
                : (request()->is('admin/absensi', 'admin/absensi/*') ? 'korlap' : 'admin')),
        request()->routeIs('korlap.*') => 'korlap',
        request()->routeIs('admin.*') => 'admin',
        request()->routeIs('client.*') => 'client',
        request()->routeIs('extras.*') => 'extras',
        default => null,
    };
    // Banner konteks tampil di semua halaman app selama konteks aktif,
    // bukan hanya halaman role yang sama.
    $contextSessionTarget = session('dev_context_user_id')
        ? \App\Models\User::query()->whereKey(session('dev_context_user_id'))
            ->where('status', 'aktif')->where('is_protected', false)->bukanDevSuperAdmin()->first()
        : null;
    $contextTarget = $contextRouteRole && $contextSessionTarget?->role === $contextRouteRole
        ? $contextSessionTarget : null;
    $pickerRole = $contextRouteRole ?? $contextSessionTarget?->role;
    $contextAccounts = $pickerRole
        ? \App\Models\User::query()->where('role', $pickerRole)->where('status', 'aktif')->where('is_protected', false)
            ->bukanDevSuperAdmin()->orderBy('name')->get(['id', 'name', 'username', 'email', 'nama_perusahaan'])
        : collect();
    $contextHiddenCount = $pickerRole
        ? \App\Models\User::query()->where('role', $pickerRole)
            ->where(fn ($q) => $q->where('status', '!=', 'aktif')->orWhere('is_protected', true))->count()
        : 0;
    $contextBack = request()->getRequestUri();
@endphp

@if ($devSuperAdminActor?->isDevSuperAdmin() && ($pickerRole || $contextSessionTarget))
    @if ($contextSessionTarget)
        <div class="dev-context-banner" role="status">
            <span><i class="ti ti-user-check"></i> Mode developer. Sedang melihat data <strong>{{ $contextSessionTarget->name }}</strong> ({{ \App\Models\User::LABELS[$contextSessionTarget->role] ?? $contextSessionTarget->role }}).</span>
            <div class="dev-context-actions">
                <button class="btn btn-sm" type="button" data-dev-context-open>Ganti konteks</button>
                <form method="POST" action="{{ route('super-admin.mode.keluar') }}">@csrf <button class="btn btn-sm" type="submit">Keluar konteks</button></form>
            </div>
        </div>
    @endif

    @if ($contextRouteRole && ! $contextTarget)
        <div class="dev-context-banner" role="status">
            <span>Halaman ini menampilkan data akun {{ \App\Models\User::LABELS[$contextRouteRole] ?? $contextRouteRole }}. Pilih konteks dulu supaya datanya tidak kosong.</span>
            <div class="dev-context-actions">
                <button class="btn btn-sm btn-brand" type="button" data-dev-context-open>Pilih konteks</button>
            </div>
        </div>
    @endif

    <dialog class="dev-context-dialog" id="dev-context-dialog" aria-labelledby="dev-context-title" data-required="{{ ($contextRouteRole && ! $contextTarget) ? 'true' : 'false' }}">
        <div class="dev-context-dialog-head">
            <div>
                <h2 id="dev-context-title">Pilih akun {{ \App\Models\User::LABELS[$pickerRole] ?? ucfirst((string) $pickerRole) }}</h2>
                <p>Pilih akun yang datanya mau ditampilkan.</p>
            </div>
            @if (! $contextRouteRole || $contextTarget)
                <button type="button" class="btn btn-icon" aria-label="Tutup" data-dev-context-close><i class="ti ti-x"></i></button>
            @endif
        </div>
        <input class="dev-context-search" type="search" placeholder="Cari nama atau username" aria-label="Cari akun" data-dev-context-search>
        <div class="dev-context-list" data-dev-context-list>
            @forelse ($contextAccounts as $account)
                <form method="POST" action="{{ route('super-admin.mode.mulai') }}" class="dev-context-account" data-dev-context-account>
                    @csrf
                    <input type="hidden" name="mode" value="{{ $pickerRole }}">
                    <input type="hidden" name="user_id" value="{{ $account->id }}">
                    <input type="hidden" name="kembali" value="{{ $contextBack }}">
                    <div>
                        <strong>{{ $account->name }}</strong>
                        <small>{{ $account->username ? '@'.$account->username : '' }}{{ $account->nama_perusahaan ? ' · '.$account->nama_perusahaan : '' }}</small>
                    </div>
                    <button class="btn btn-sm btn-brand" type="submit">Pakai akun</button>
                </form>
            @empty
                <p class="dev-context-empty">Belum ada akun aktif untuk role ini.</p>
            @endforelse
            @if ($contextHiddenCount > 0)
                <p class="dev-context-empty">{{ $contextHiddenCount }} akun tidak ditampilkan karena nonaktif atau terproteksi.</p>
            @endif
        </div>
    </dialog>

    <style>
        .dev-context-banner{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;padding:12px 16px;margin:0 0 18px;border:1px solid var(--border-color);border-radius:16px;background:var(--bg-card);color:var(--text-primary)}
        .dev-context-actions{display:flex;align-items:center;gap:8px}.dev-context-actions form{margin:0}
        .dev-context-dialog{width:min(560px,calc(100vw - 28px));max-width:none;max-height:min(78vh,720px);padding:20px;border:1px solid var(--border-color);border-radius:22px;background:var(--bg-sidebar);color:var(--text-primary);box-shadow:0 24px 80px #0004}
        .dev-context-dialog::backdrop{background:#10171480;backdrop-filter:blur(3px)}
        .dev-context-dialog-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px;margin-bottom:16px}.dev-context-dialog h2{margin:0;font-size:1.15rem}.dev-context-dialog p{margin:5px 0 0;color:var(--text-secondary);font-size:.9rem}
        .dev-context-search{width:100%;margin-bottom:12px}.dev-context-list{display:grid;gap:8px;max-height:52vh;overflow:auto}.dev-context-account{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px;border:1px solid var(--border-color);border-radius:14px}.dev-context-account strong,.dev-context-account small{display:block}.dev-context-account small{margin-top:3px;color:var(--text-muted)}.dev-context-empty{padding:12px 0}
        @media(max-width:640px){.dev-context-dialog{padding:16px}.dev-context-account{align-items:flex-start}.dev-context-account .btn{white-space:nowrap}}
    </style>
    <script>
        (function(){
            var dialog=document.getElementById('dev-context-dialog');
            if(!dialog)return;
            if(dialog.dataset.required==='true'){
                if(typeof dialog.showModal==='function')dialog.showModal();else dialog.setAttribute('open','');
            }
            document.addEventListener('click',function(event){
                if(event.target.closest('[data-dev-context-open]')){if(typeof dialog.showModal==='function')dialog.showModal();else dialog.setAttribute('open','');}
                if(event.target.closest('[data-dev-context-close]'))dialog.close();
            });
            var search=dialog.querySelector('[data-dev-context-search]');
            if(search)search.addEventListener('input',function(){
                var query=search.value.trim().toLocaleLowerCase();
                dialog.querySelectorAll('[data-dev-context-account]').forEach(function(row){row.hidden=!row.textContent.toLocaleLowerCase().includes(query);});
            });
        })();
    </script>
@endif
