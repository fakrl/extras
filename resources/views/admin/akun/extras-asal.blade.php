@extends('layouts.app')

@section('title', 'Tinjau Asal Akun Extras')

@section('content')
<div style="max-width: 900px; margin: 0 auto;">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 16px;">
        <div>
            <h1 style="margin: 0 0 6px;">Tinjau asal akun Extras</h1>
            <p style="margin: 0; color: var(--text-muted);">Pilih apakah akun dibuat sendiri atau oleh Admin. Akun belum diperiksa terlindungi dari pembersihan otomatis.</p>
        </div>
        <a href="{{ route('admin.akun.extras') }}" class="btn btn-sm">Kembali ke daftar Extras</a>
    </div>

    @if (session('status'))
        <div class="alert-success" role="status">{{ session('status') }}</div>
    @endif

    @forelse ($extras as $extra)
        <section class="card" style="padding: 18px; margin-bottom: 14px;">
            <div style="margin-bottom: 14px;">
                <strong>{{ $extra->name }}</strong>
                <span style="color: var(--text-muted);">{{ $extra->username ? '@'.$extra->username : '' }}</span>
                <div style="font-size: var(--fs-xs); color: var(--text-muted);">{{ $extra->email ?: 'Tidak ada email' }}</div>
            </div>

            <form method="POST" action="{{ route('admin.akun.extras.asal.update', $extra) }}">
                @csrf
                @method('PATCH')

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 12px; margin-bottom: 14px;">
                    <label>
                        Asal akun
                        <select name="asal_akun" required class="form-control" style="display: block; width: 100%; margin-top: 5px;">
                            <option value="">Pilih asal akun</option>
                            <option value="mandiri">Daftar sendiri</option>
                            <option value="admin">Dibuat Admin atau Super Admin</option>
                        </select>
                    </label>

                    <label>
                        Pembuat akun, jika diketahui
                        <select name="dibuat_oleh" class="form-control" style="display: block; width: 100%; margin-top: 5px;">
                            <option value="">Tidak diketahui</option>
                            @foreach ($creators as $creator)
                                <option value="{{ $creator->id }}">{{ $creator->name }} ({{ $creator->role === \App\Models\User::ROLE_SUPER_ADMIN ? 'Super Admin' : 'Admin' }})</option>
                            @endforeach
                        </select>
                    </label>
                </div>

                @error('asal_akun')
                    <div class="alert-danger" role="alert">{{ $message }}</div>
                @enderror
                @error('dibuat_oleh')
                    <div class="alert-danger" role="alert">{{ $message }}</div>
                @enderror

                <button type="submit" class="btn btn-brand">Simpan tinjauan</button>
            </form>
        </section>
    @empty
        <div class="card" style="padding: 20px; color: var(--text-muted);">Tidak ada akun Extras yang menunggu tinjauan.</div>
    @endforelse

    {{ $extras->links() }}
</div>
@endsection
