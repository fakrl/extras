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
                    <img src="{{ $project->poster_path ? asset('storage/'.$project->poster_path) : asset('images/placeholder-poster.png') }}" alt="Poster {{ $project->nama_produksi }}" style="width:100%; aspect-ratio:3/4; object-fit:cover; border-radius:8px;">
                    <span><input type="checkbox" name="portfolio_project_ids[]" value="{{ $project->id }}" data-portfolio-choice @checked(in_array($project->id, $selectedPortfolioProjectIds, true))> {{ $project->nama_produksi }}</span>
                </label>
            @endforeach
        </div>
        @error('portfolio_project_ids')<span class="field-error">{{ $message }}</span>@enderror
        @error('portfolio_project_ids.*')<span class="field-error">{{ $message }}</span>@enderror
        <p class="text-muted">Ganti gambar utama di bagian portofolio film.</p>
        @if ($settings['portfolio_poster'])<img src="{{ asset('storage/'.$settings['portfolio_poster']) }}" alt="Poster portofolio saat ini" style="max-width: 260px; display:block; margin-bottom:12px">@endif
        <input type="file" name="portfolio_poster" accept="image/*">
        @error('portfolio_poster')<span class="field-error">{{ $message }}</span>@enderror
    </section>

    <details open aria-labelledby="landing-shortcuts-title" style="margin-bottom: 24px;">
        <summary id="landing-shortcuts-title" style="font-size: 18px; font-weight: 600; cursor: pointer; padding: 8px 0;">Shortcut profil extras pilihan</summary>
        <p class="text-muted" style="margin: 0 0 12px;">Hanya profil yang sudah mengizinkan dan disetujui tampil di halaman publik. Pilih maksimal 6.</p>
        <p class="text-muted" data-profile-count style="margin:0 0 8px;">Dipilih {{ count(old('shortcut_profile_ids', $settings['shortcut_profile_ids'])) }} dari 6</p>
        <div style="display:grid; gap:8px;">
            @foreach ($profiles as $profile)
                <label><input type="checkbox" name="shortcut_profile_ids[]" value="{{ $profile->id }}" data-profile-choice @checked(in_array($profile->id, array_map('intval', old('shortcut_profile_ids', $settings['shortcut_profile_ids'])), true))> {{ $profile->nama_panggilan ?: $profile->nama_asli ?: $profile->user->name }}{{ $profile->user->username ? ' · @'.$profile->user->username : '' }}</label>
            @endforeach
        </div>
        @error('shortcut_profile_ids')<span class="field-error">{{ $message }}</span>@enderror
        @error('shortcut_profile_ids.*')<span class="field-error">{{ $message }}</span>@enderror
    </details>

    <button type="submit" class="btn btn-primary">Simpan pengaturan</button>
</form>
@push('scripts')
<script>
(function () {
    function limitChoices(selector, countSelector, label) {
        var choices = Array.from(document.querySelectorAll(selector));
        var count = document.querySelector(countSelector);
        function update() {
            var checked = choices.filter(function (input) { return input.checked; }).length;
            choices.forEach(function (input) { input.disabled = checked >= 6 && !input.checked; });
            if (count) count.textContent = 'Dipilih ' + checked + ' dari 6';
        }
        choices.forEach(function (input) { input.addEventListener('change', update); });
        update();
    }
    limitChoices('[data-portfolio-choice]', '[data-portfolio-count]', 'poster');
    limitChoices('[data-profile-choice]', '[data-profile-count]', 'profil');
}());
</script>
@endpush
@endsection
