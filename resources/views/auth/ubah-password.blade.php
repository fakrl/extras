@extends('layouts.app')

@section('title', 'Ubah Kata Sandi')

@section('content')
<div style="max-width:480px; margin-inline:auto;">
    <h2 style="margin-bottom:20px; font-size:18px; font-weight:600;">Pengaturan Akun</h2>

    <div class="card" style="padding:24px; margin-bottom:18px;">
        <h3 style="margin:0 0 16px; font-size:16px;">Profil dan tampilan</h3>
        <form method="POST" action="{{ route('ubah-password.update') }}" enctype="multipart/form-data">
            @csrf
            <input type="hidden" name="account_settings" value="1">
            <div style="margin-bottom:16px;">
                @if (auth()->user()->profile_photo_path)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk(\App\Support\MediaDisk::publicName())->url(auth()->user()->profile_photo_path) }}" alt="Foto profil" width="72" height="72" style="object-fit:cover; border-radius:50%; margin-bottom:10px;">
                @endif
                <label for="profile-photo">Foto profil</label>
                <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                    <label for="profile-photo" class="btn btn-sm btn-tonal" style="cursor:pointer;">Pilih berkas</label>
                    <span id="profile-photo-nama" style="font-size:12.5px;color:var(--text-muted);">Belum ada berkas dipilih</span>
                </div>
                <input type="file" name="profile_photo" id="profile-photo" accept="image/jpeg,image/png,image/webp" class="sr-only" onchange="document.getElementById('profile-photo-nama').textContent = this.files[0] ? this.files[0].name : 'Belum ada berkas dipilih'">
                <span style="font-size:12px;color:var(--text-muted);display:block;margin-top:4px;">Format JPG, PNG, atau WebP, maksimal 2 MB.</span>
                @error('profile_photo')<span style="color:var(--danger); font-size:12px;">{{ $message }}</span>@enderror
            </div>
            <div style="margin-bottom:16px;">
                <label for="display-name">Nama tampil</label>
                <input type="text" name="name" id="display-name" value="{{ old('name', auth()->user()->name) }}" required maxlength="120">
                @error('name')<span style="color:var(--danger); font-size:12px;">{{ $message }}</span>@enderror
            </div>
            <button type="submit" class="btn btn-brand" style="width:100%;">Simpan Pengaturan</button>
        </form>
    </div>

    <div class="card" style="padding:24px;">
        <h3 style="margin:0 0 16px; font-size:16px;">Ubah Kata Sandi</h3>
        <form method="POST" action="{{ route('ubah-password.update') }}" novalidate>
            @csrf

            @if (auth()->user()->password)
            <div style="margin-bottom:16px;">
                <label for="current-password-field">Kata Sandi Saat Ini <span class="wajib" aria-hidden="true">*</span></label>
                <input type="password" name="current_password" id="current-password-field" required autocomplete="current-password"
                    class="{{ $errors->has('current_password') ? 'input-error' : '' }}" style="margin-bottom:0;">
                <span id="cp-hint" style="font-size:12px; margin-top:4px; display:block;"></span>
                @error('current_password')
                    <span style="color:var(--danger); font-size:12px; margin-top:4px; display:block;">{{ $message }}</span>
                @enderror
            </div>
            @else
            <p style="font-size:13px; color:var(--text-secondary); margin:0 0 16px;">Akunmu dibuat lewat Google dan belum punya kata sandi. Buat kata sandi supaya bisa masuk tanpa Google juga.</p>
            @endif

            <div style="margin-bottom:16px;">
                <label for="new-password-field">Kata Sandi Baru <span class="wajib" aria-hidden="true">*</span></label>
                <input type="password" name="new_password" id="new-password-field" required minlength="8" autocomplete="new-password" aria-describedby="new-password-hint"
                    class="{{ $errors->has('new_password') ? 'input-error' : '' }}" style="margin-bottom:0;">
                <span id="new-password-hint" class="field-hint" style="display:block; margin:4px 0 0;">Minimal 8 karakter.</span>
                @error('new_password')
                    <span style="color:var(--danger); font-size:12px; margin-top:4px; display:block;">{{ $message }}</span>
                @enderror
            </div>

            <div style="margin-bottom:20px;">
                <label for="new-password-confirm-field">Konfirmasi Kata Sandi Baru <span class="wajib" aria-hidden="true">*</span></label>
                <input type="password" name="new_password_confirmation" id="new-password-confirm-field" required autocomplete="new-password" style="margin-bottom:0;">
            </div>

            <button type="submit" class="btn btn-brand" style="width:100%;">Simpan Kata Sandi</button>
        </form>
    </div>
    @include('partials.google-akun')
</div>
@push('scripts')
<script>
(function () {
    var timer;
    var hint = document.getElementById('cp-hint');
    var field = document.getElementById('current-password-field');
    if (!field) return;
    field.addEventListener('input', function () {
        var val = this.value;
        clearTimeout(timer);
        if (!val) { hint.textContent = ''; return; }
        timer = setTimeout(function () {
            fetch('{{ route('ubah-password.validate') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ password: val }),
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.valid) {
                    hint.textContent = '';
                } else {
                    hint.style.color = 'var(--danger)';
                    hint.textContent = 'Kata sandi saat ini tidak cocok';
                }
            });
        }, 500);
    });
}());
</script>
@endpush

@endsection
