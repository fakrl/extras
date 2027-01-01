@extends('layouts.app')

@section('title', 'Landing Page Setting')

@section('content')
@php
    $selectedPortfolioProjectIds = array_map('intval', old(
        'portfolio_project_ids',
        $settings['portfolio_project_ids'] ?? $portfolioProjects->where('tampil_portofolio', true)->take(6)->pluck('id')->all(),
    ));
@endphp
<div class="page-header">
    <div>
        <h1>Landing Page Setting</h1>
        <p>Atur section, FAQ, dan shortcut profil extras yang tampil di halaman depan.</p>
    </div>
</div>

<form method="POST" enctype="multipart/form-data" action="{{ route('super-admin.landing-settings') }}" class="card" style="max-width: 920px;">
    @csrf
    @method('PUT')

    <section aria-labelledby="landing-sections-title" style="margin-bottom: 28px;">
        <h2 id="landing-sections-title" style="font-size: 18px; margin: 0 0 12px;">Section landing</h2>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 8px 16px;">
            @foreach (\App\Support\LandingPageSettings::SECTIONS as $key => $label)
                <label style="display: flex; align-items: center; gap: 10px; min-height: 44px; margin: 0; color: var(--text-primary);">
                    <input type="checkbox" name="sections[{{ $key }}]" value="1" style="width: 20px; height: 20px; margin: 0;" @checked(old('sections.'.$key, $settings['sections'][$key] ?? true))>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </section>

    <details open aria-labelledby="landing-copy-title" style="margin-bottom: 28px;">
        <summary id="landing-copy-title" style="font-size: 18px; font-weight: 600; cursor: pointer; padding: 8px 0;">Copy landing</summary>
        <p class="text-muted">Atur tulisan pendukung landing. Data statistik, lowongan, roster, dan poster tetap mengikuti database serta pilihan di bawah.</p>
        @php
            $copyFields = [
                'hero_eyebrow' => ['Label hero', 100],
                'hero_title' => ['Judul hero, gunakan *kata* untuk aksen serif', 180],
                'hero_description' => ['Deskripsi hero', 500],
                'stats_title' => ['Judul statistik', 120],
                'roster_title' => ['Judul roster', 120],
                'roster_note' => ['Keterangan roster publik', 300],
                'jobs_title' => ['Judul lowongan', 120],
                'portfolio_title' => ['Judul portofolio', 120],
                'services_title' => ['Judul layanan', 120],
                'services_description' => ['Keterangan layanan', 300],
                'faq_title' => ['Judul FAQ', 120],
                'collaboration_title' => ['Judul kolaborasi talent', 160],
                'collaboration_description' => ['Keterangan kolaborasi talent', 600],
                'client_title' => ['Judul layanan client', 160],
                'client_description' => ['Keterangan layanan client', 600],
                'contact_title' => ['Judul kontak proyek', 160],
            ];
        @endphp
        <div style="display:grid; gap:12px;">
            @foreach ($copyFields as $key => [$label, $limit])
                <label style="display:grid; gap:6px;">{{ $label }}
                    @if (str_contains($key, 'description') || $key === 'roster_note')
                        <textarea name="copy[{{ $key }}]" rows="2" maxlength="{{ $limit }}">{{ old('copy.'.$key, $settings['copy'][$key]) }}</textarea>
                    @else
                        <input type="text" name="copy[{{ $key }}]" maxlength="{{ $limit }}" value="{{ old('copy.'.$key, $settings['copy'][$key]) }}">
                    @endif
                    @error('copy.'.$key)<span class="field-error">{{ $message }}</span>@enderror
                </label>
            @endforeach
            @foreach ($settings['copy']['services'] as $index => $service)
                <fieldset style="border:1px solid var(--border-color); border-radius:12px; padding:12px; display:grid; gap:8px;">
                    <legend>Layanan {{ $index + 1 }}</legend>
                    <label>Judul<input type="text" name="copy[services][{{ $index }}][title]" maxlength="120" value="{{ old('copy.services.'.$index.'.title', $service['title']) }}"></label>
                    @error('copy.services.'.$index.'.title')<span class="field-error">{{ $message }}</span>@enderror
                    <label>Penjelasan<textarea name="copy[services][{{ $index }}][body]" rows="3" maxlength="600">{{ old('copy.services.'.$index.'.body', $service['body']) }}</textarea></label>
                    @error('copy.services.'.$index.'.body')<span class="field-error">{{ $message }}</span>@enderror
                </fieldset>
            @endforeach
        </div>
    </details>

    <details open aria-labelledby="landing-faq-title" style="margin-bottom: 28px;">
        <summary id="landing-faq-title" style="font-size: 18px; font-weight: 600; cursor: pointer; padding: 8px 0;">FAQ utama</summary>
        <p class="text-muted" style="margin: 0 0 14px;">Isi 5 sampai 7 pertanyaan utama.</p>
        @for ($index = 0; $index < 7; $index++)
            @php
                $faq = old('faq_questions') !== null
                    ? ['question' => old('faq_questions.'.$index, ''), 'answer' => old('faq_answers.'.$index, '')]
                    : ($settings['faqs'][$index] ?? ['question' => '', 'answer' => '']);
            @endphp
            <div style="display: grid; gap: 8px; margin-bottom: 14px;">
                <label for="faq-question-{{ $index }}">Pertanyaan {{ $index + 1 }}</label>
                <input id="faq-question-{{ $index }}" type="text" name="faq_questions[{{ $index }}]" value="{{ $faq['question'] }}" maxlength="180">
                @error('faq_questions.'.$index)<span class="field-error">{{ $message }}</span>@enderror
                <label for="faq-answer-{{ $index }}">Jawaban {{ $index + 1 }}</label>
                <textarea id="faq-answer-{{ $index }}" name="faq_answers[{{ $index }}]" rows="2" maxlength="1200" style="width: 100%; resize: vertical;">{{ $faq['answer'] }}</textarea>
                @error('faq_answers.'.$index)<span class="field-error">{{ $message }}</span>@enderror
            </div>
        @endfor
        @error('faq_questions')<span class="field-error">{{ $message }}</span>@enderror
        @error('faq_answers')<span class="field-error">{{ $message }}</span>@enderror
    </details>

    <section aria-labelledby="landing-poster-title" style="margin-bottom: 28px;">
        <h2 id="landing-poster-title" style="font-size: 18px; margin: 0 0 8px;">Poster portofolio</h2>
        <p class="text-muted" data-portfolio-count style="margin: 0 0 12px;">Dipilih {{ count($selectedPortfolioProjectIds) }} dari 6</p>
        <div style="display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px; margin-bottom:16px;">
            @foreach ($portfolioProjects as $project)
                <label style="display:grid; gap:7px; border:1px solid var(--border-color); border-radius:12px; padding:10px;">
                    <img src="{{ $project->poster_path ? \App\Support\MediaDisk::publicUrl($project->poster_path) : asset('images/placeholder-poster.png') }}" alt="Poster {{ $project->nama_produksi }}" style="width:100%; aspect-ratio:3/4; object-fit:cover; border-radius:8px;">
                    <span><input type="checkbox" name="portfolio_project_ids[]" value="{{ $project->id }}" data-portfolio-choice @checked(in_array($project->id, $selectedPortfolioProjectIds, true))> {{ $project->nama_produksi }}</span>
                </label>
            @endforeach
        </div>
        @error('portfolio_project_ids')<span class="field-error">{{ $message }}</span>@enderror
        @error('portfolio_project_ids.*')<span class="field-error">{{ $message }}</span>@enderror
        <p class="text-muted">Poster yang dipilih persis yang tampil di landing. Kosong berarti section portofolio disembunyikan.</p>
        <p class="text-muted">Ganti gambar utama di bagian portofolio film.</p>
        @if ($settings['portfolio_poster'])<img src="{{ \App\Support\MediaDisk::publicUrl($settings['portfolio_poster']) }}" alt="Poster portofolio saat ini" style="max-width: 260px; display:block; margin-bottom:12px">@endif
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <label for="portfolio-poster" class="btn btn-sm btn-tonal" style="cursor:pointer;">Pilih berkas</label>
            <span id="portfolio-poster-nama" style="font-size:12.5px;color:var(--text-muted);">Belum ada berkas dipilih</span>
        </div>
        <input type="file" name="portfolio_poster" id="portfolio-poster" accept="image/jpeg,image/png,image/webp" class="sr-only" onchange="document.getElementById('portfolio-poster-nama').textContent = this.files[0] ? this.files[0].name : 'Belum ada berkas dipilih'">
        <span style="font-size:12px;color:var(--text-muted);display:block;margin-top:4px;">Format JPG, PNG, atau WebP.</span>
        @error('portfolio_poster')<span class="field-error">{{ $message }}</span>@enderror
    </section>

    <details open aria-labelledby="landing-shortcuts-title" style="margin-bottom: 24px;">
        <summary id="landing-shortcuts-title" style="font-size: 18px; font-weight: 600; cursor: pointer; padding: 8px 0;">Shortcut profil extras pilihan</summary>
        <p class="text-muted" style="margin: 0 0 12px;">Hanya profil yang sudah mengizinkan dan disetujui tampil di halaman publik. Pilih maksimal 12. Yang dipilih di sini persis yang tampil di roster landing. Kosong berarti section roster disembunyikan.</p>
        <p class="text-muted" data-profile-count style="margin:0 0 8px;">Dipilih {{ count(old('shortcut_profile_ids', $settings['shortcut_profile_ids'])) }} dari 12</p>
        <div style="display:grid; gap:8px;">
            @foreach ($profiles as $profile)
                <label><input type="checkbox" name="shortcut_profile_ids[]" value="{{ $profile->id }}" data-profile-choice @checked(in_array($profile->id, array_map('intval', old('shortcut_profile_ids', $settings['shortcut_profile_ids'])), true))> {{ $profile->nama_panggilan ?: $profile->nama_asli ?: $profile->user->name }}{{ $profile->user->username ? ' · @'.$profile->user->username : '' }}</label>
            @endforeach
        </div>
        @php $pratinjauRoster = $profiles->whereIn('id', $settings['shortcut_profile_ids']); @endphp
        <div style="margin-top:16px;">
            <div style="font-weight:600;margin-bottom:8px;">Pratinjau roster di landing</div>
            @if ($pratinjauRoster->isEmpty())
                <p class="text-muted">Roster kosong, section roster tidak tampil di landing.</p>
            @else
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(110px,1fr));gap:10px;">
                    @foreach ($pratinjauRoster as $profile)
                        <figure style="margin:0;">
                            <img src="{{ route('public.extras.foto', $profile->share_token) }}?thumb=1" alt="Foto {{ '@'.$profile->user->username }}" loading="lazy" style="width:100%;aspect-ratio:3/4;object-fit:cover;border-radius:12px;display:block;">
                            <figcaption style="font-size:12px;margin-top:4px;">{{ '@'.$profile->user->username }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif
        </div>
        @error('shortcut_profile_ids')<span class="field-error">{{ $message }}</span>@enderror
        @error('shortcut_profile_ids.*')<span class="field-error">{{ $message }}</span>@enderror
    </details>

    <button type="submit" class="btn btn-primary">Simpan pengaturan</button>
</form>
@push('scripts')
<script>
(function () {
    function limitChoices(selector, countSelector, maks) {
        var choices = Array.from(document.querySelectorAll(selector));
        var count = document.querySelector(countSelector);
        function update() {
            var checked = choices.filter(function (input) { return input.checked; }).length;
            choices.forEach(function (input) { input.disabled = checked >= maks && !input.checked; });
            if (count) count.textContent = 'Dipilih ' + checked + ' dari ' + maks;
        }
        choices.forEach(function (input) { input.addEventListener('change', update); });
        update();
    }
    limitChoices('[data-portfolio-choice]', '[data-portfolio-count]', 6);
    limitChoices('[data-profile-choice]', '[data-profile-count]', 12);
}());
</script>
@endpush
@endsection
