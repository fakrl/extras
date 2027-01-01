<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\CastingProject;
use App\Models\ExtrasProfile;
use App\Support\LandingPageSettings;
use App\Support\MediaDisk;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\ValidationException;

class LandingPageSettingController extends Controller
{
    public function edit()
    {
        $this->authorizeDev();

        $settings = LandingPageSettings::current();
        $profiles = ExtrasProfile::tampilDiBeranda()
            ->with('user:id,name,username')
            ->orderBy('id')
            ->get(['id', 'user_id', 'share_token']);
        $portfolioProjects = CastingProject::query()->whereNotNull('poster_path')
            ->orderByDesc('portofolio_tahun')->orderBy('nama_produksi')
            ->get(['id', 'nama_produksi', 'poster_path', 'portofolio_tahun', 'tampil_portofolio']);

        return view('super-admin.landing-settings', compact('settings', 'profiles', 'portfolioProjects'));
    }

    public function update(Request $request)
    {
        $this->authorizeDev();

        $request->merge(['copy' => array_replace_recursive(
            LandingPageSettings::current()['copy'],
            is_array($request->input('copy')) ? $request->input('copy') : [],
        )]);

        $validated = $request->validate([
            'sections' => ['nullable', 'array'],
            'sections.*' => ['boolean'],
            'faq_questions' => ['nullable', 'array', 'max:7'],
            'faq_questions.*' => ['nullable', 'string', 'max:180'],
            'faq_answers' => ['nullable', 'array', 'max:7'],
            'faq_answers.*' => ['nullable', 'string', 'max:1200'],
            'portfolio_poster' => ['nullable', 'image', 'max:5120'],
            'shortcut_profile_ids' => ['nullable', 'array', 'max:12'],
            'shortcut_profile_ids.*' => ['integer', 'distinct'],
            'portfolio_project_ids' => ['nullable', 'array', 'max:6'],
            'portfolio_project_ids.*' => ['integer', 'distinct', 'exists:casting_projects,id'],
            'copy' => ['required', 'array'],
            'copy.hero_eyebrow' => ['required', 'string', 'max:100'],
            'copy.hero_title' => ['required', 'string', 'max:180'],
            'copy.hero_description' => ['required', 'string', 'max:500'],
            'copy.stats_title' => ['required', 'string', 'max:120'],
            'copy.roster_title' => ['required', 'string', 'max:120'],
            'copy.roster_note' => ['required', 'string', 'max:300'],
            'copy.jobs_title' => ['required', 'string', 'max:120'],
            'copy.portfolio_title' => ['required', 'string', 'max:120'],
            'copy.services_title' => ['required', 'string', 'max:120'],
            'copy.services_description' => ['required', 'string', 'max:300'],
            'copy.services' => ['required', 'array', 'size:3'],
            'copy.services.*.title' => ['required', 'string', 'max:120'],
            'copy.services.*.body' => ['required', 'string', 'max:600'],
            'copy.faq_title' => ['required', 'string', 'max:120'],
            'copy.collaboration_title' => ['required', 'string', 'max:160'],
            'copy.collaboration_description' => ['required', 'string', 'max:600'],
            'copy.client_title' => ['required', 'string', 'max:160'],
            'copy.client_description' => ['required', 'string', 'max:600'],
            'copy.contact_title' => ['required', 'string', 'max:160'],
        ], [
            'faq_questions.*.max' => 'Pertanyaan FAQ maksimal 180 karakter.',
            'faq_answers.*.max' => 'Jawaban FAQ maksimal 1.200 karakter.',
            'shortcut_profile_ids.max' => 'Pilih maksimal 6 profil extras.',
            'shortcut_profile_ids.*.distinct' => 'Profil extras yang sama hanya boleh dipilih satu kali.',
            'portfolio_project_ids.max' => 'Pilih maksimal 6 poster portofolio. Lepas satu pilihan dulu.',
            'portfolio_project_ids.*.distinct' => 'Poster yang sama hanya boleh dipilih satu kali.',
        ]);

        $questions = $validated['faq_questions'] ?? [];
        $answers = $validated['faq_answers'] ?? [];
        $faqs = [];
        foreach (array_unique(array_merge(array_keys($questions), array_keys($answers))) as $index) {
            $question = trim((string) ($questions[$index] ?? ''));
            $answer = trim((string) ($answers[$index] ?? ''));

            if ($question === '' && $answer === '') {
                continue;
            }
            if ($question === '' || $answer === '') {
                throw ValidationException::withMessages([
                    'faq_questions.'.$index => 'Isi pertanyaan dan jawaban FAQ, atau kosongkan keduanya.',
                ]);
            }

            $faqs[] = ['question' => $question, 'answer' => $answer];
        }
        if ($faqs !== [] && count($faqs) < 5) {
            throw ValidationException::withMessages([
                'faq_questions' => 'Isi minimal 5 FAQ utama, atau kosongkan semua untuk menyembunyikan bagian FAQ.',
            ]);
        }

        $shortcutIds = array_values(array_unique(array_map('intval', $validated['shortcut_profile_ids'] ?? [])));
        if ($shortcutIds !== []) {
            $publicIds = ExtrasProfile::tampilDiBeranda()->whereIn('id', $shortcutIds)->pluck('id')->map(fn ($id) => (int) $id)->all();
            if (count($publicIds) !== count($shortcutIds)) {
                throw ValidationException::withMessages([
                    'shortcut_profile_ids' => 'Pilih profil extras yang sudah disetujui tampil di halaman publik.',
                ]);
            }
        }

        $defaultSections = LandingPageSettings::defaults()['sections'];
        $submittedSections = Arr::only($validated['sections'] ?? [], array_keys($defaultSections));
        $sections = array_map(
            fn ($key) => filter_var($submittedSections[$key] ?? false, FILTER_VALIDATE_BOOLEAN),
            array_keys($defaultSections),
        );
        $sections = array_combine(array_keys($defaultSections), $sections);

        LandingPageSettings::save([
            'sections' => $sections,
            'faqs' => $faqs,
            'shortcut_profile_ids' => $shortcutIds,
            'portfolio_poster' => $request->file('portfolio_poster')?->store('landing', MediaDisk::publicName()) ?? LandingPageSettings::current()['portfolio_poster'],
            'portfolio_project_ids' => array_values(array_unique(array_map('intval', $validated['portfolio_project_ids'] ?? []))),
            'copy' => $validated['copy'],
        ]);

        return to_route('super-admin.landing-settings')->with('status', 'Pengaturan landing berhasil disimpan.');
    }

    private function authorizeDev(): void
    {
        abort_unless(auth()->user()?->isDevSuperAdmin(), 403);
    }
}
