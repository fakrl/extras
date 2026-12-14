<?php

namespace App\Services;

use App\Models\ExtrasCategory;
use App\Models\ExtrasProfile;
use App\Models\User;
use App\Rules\NomorWa;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class ExtrasProfileEditor
{
    public function save(Request $request, User $target, bool $adminEditing = false): ExtrasProfile
    {
        abort_unless($target->role === 'extras', 403);

        $allowedSections = ['data_diri', 'kontak', 'tentang', 'pengalaman', 'tautan'];
        if (! $adminEditing) {
            $allowedSections[] = 'privasi';
        }

        $request->validate([
            'bagian' => ['required', Rule::in($allowedSections)],
        ]);
        $section = $request->string('bagian')->value();

        $profile = match ($section) {
            'data_diri' => $this->saveDataDiri($request, $target, $adminEditing),
            'kontak' => $this->saveKontak($request, $target),
            'tentang' => $this->saveTentang($request, $target),
            'pengalaman' => $this->savePengalaman($request, $target),
            'tautan' => $this->saveTautan($request, $target),
            'privasi' => $this->savePrivasi($request, $target),
        };

        if (! $adminEditing && ! $profile->izin_tampil_publik && $profile->tampil_di_beranda) {
            $profile->forceFill(['tampil_di_beranda' => false, 'tampil_di_beranda_at' => null])->save();
        }

        $profile->siapkanKontrakLolos();

        return $profile;
    }

    public function uploadFoto(Request $request, User $target): ExtrasProfile
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:'.config('app.staging.photo_max_kb')],
        ]);

        $profile = $this->profileOrCreate($target);
        $profile->simpanFoto($request->file('foto'));

        return $profile;
    }

    public function uploadVideo(Request $request, User $target): ExtrasProfile
    {
        abort_if(! config('app.staging.video_upload_enabled'), 403, 'Upload video dinonaktifkan di staging.');

        $request->validate([
            'video' => ['required', 'mimes:mp4,mov,webm', 'max:51200'],
        ]);

        $profile = $this->profileOrCreate($target);
        $profile->simpanVideo($request->file('video'));

        return $profile;
    }

    public function uploadFotoTambahan(Request $request, User $target, int $slot): ExtrasProfile
    {
        $request->validate([
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:'.config('app.staging.photo_max_kb')],
        ]);

        $profile = $this->profileOrCreate($target);
        $profile->simpanFotoTambahan($slot, $request->file('foto'));

        return $profile;
    }

    public function hapusFotoTambahan(User $target, int $slot): ExtrasProfile
    {
        $profile = $this->profileOrCreate($target);
        $profile->hapusFotoTambahan($slot);

        return $profile;
    }

    private function saveDataDiri(Request $request, User $target, bool $adminEditing): ExtrasProfile
    {
        $rules = [
            'username' => [
                'required', 'string', 'alpha_dash', 'max:50',
                Rule::unique('users', 'username')->ignore($target->id),
            ],
            'usia' => ['nullable', 'integer', 'min:17', 'max:70'],
            'gender' => ['nullable', 'in:pria,wanita'],
            'tinggi_badan' => ['nullable', 'integer', 'min:140', 'max:210'],
            'berat_badan' => ['nullable', 'integer', 'min:35', 'max:150'],
            'ukuran_baju' => ['nullable', 'string'],
        ];
        if (! $adminEditing) {
            $rules['nama_asli'] = ['required', 'string', 'max:255', "regex:/^[\\pL\\s.'-]+$/u"];
        }

        $data = $request->validate($rules, [
            'nama_asli.regex' => 'Nama asli hanya boleh berisi huruf, spasi, titik, apostrof, dan strip.',
        ]);

        $profile = $this->profileOrCreate($target);
        $profile->update(collect($data)->except('username')->toArray());
        $target->update(['username' => $data['username']]);

        return $profile;
    }

    private function saveKontak(Request $request, User $target): ExtrasProfile
    {
        $data = $request->validate([
            'nomor_wa' => ['nullable', 'string', 'max:20', new NomorWa],
        ]);
        $target->update(['nomor_wa' => $data['nomor_wa'] ?? null]);

        return $this->profileOrCreate($target);
    }

    private function saveTentang(Request $request, User $target): ExtrasProfile
    {
        $data = $request->validate([
            'bahasa' => is_array($request->input('bahasa')) ? ['nullable', 'array', 'max:10'] : ['nullable', 'string'],
            'bahasa.*' => ['nullable', 'string', 'max:40'],
            'categories' => ['nullable', 'array'],
            'categories.*' => ['integer', 'exists:extras_categories,id'],
            'tag_nama' => ['nullable', 'array'],
            'tag_nama.*' => ['nullable', 'string', 'max:100'],
        ], [
            'bahasa.max' => 'Maksimal 10 bahasa.',
        ]);

        $tagIds = $request->boolean('categories_present')
            ? ExtrasCategory::idsDariInput($data['tag_nama'] ?? [], $data['categories'] ?? [], $target)
            : null;

        if (is_array($data['bahasa'] ?? null)) {
            $data['bahasa'] = collect($data['bahasa'])->map(fn ($bahasa) => trim((string) $bahasa))->filter()
                ->unique(fn ($bahasa) => mb_strtolower($bahasa))->implode(', ') ?: null;
        }

        $profile = $this->profileOrCreate($target);
        $profile->update(['bahasa' => $data['bahasa'] ?? null]);
        if ($tagIds !== null) {
            $profile->categories()->sync($tagIds);
        }

        return $profile;
    }

    private function savePengalaman(Request $request, User $target): ExtrasProfile
    {
        $data = $request->validate([
            'pengalaman_judul' => ['nullable', 'array', 'max:20'],
            'pengalaman_judul.*' => ['nullable', 'required_with:pengalaman_keterangan.*,pengalaman_tahun.*', 'string', 'max:150'],
            'pengalaman_keterangan' => ['nullable', 'array', 'max:20'],
            'pengalaman_keterangan.*' => ['nullable', 'string', 'max:255'],
            'pengalaman_tahun' => ['nullable', 'array', 'max:20'],
            'pengalaman_tahun.*' => ['nullable', 'integer', 'min:1950', 'max:'.(now()->year + 1)],
        ], [
            'pengalaman_judul.*.required_with' => 'Judul pengalaman wajib diisi.',
            'pengalaman_judul.max' => 'Maksimal 20 pengalaman.',
        ]);

        $profile = $this->profileOrCreate($target);
        if ($request->has('pengalaman_judul')) {
            $profile->update(['riwayat_pengalaman' => collect($data['pengalaman_judul'] ?? [])->filter()->map(fn ($judul, $i) => [
                'judul' => $judul,
                'keterangan' => $data['pengalaman_keterangan'][$i] ?? null,
                'tahun' => isset($data['pengalaman_tahun'][$i]) ? (int) $data['pengalaman_tahun'][$i] : null,
            ])->values()->all()]);
        }

        return $profile;
    }

    private function saveTautan(Request $request, User $target): ExtrasProfile
    {
        $data = $request->validate([
            'tautan_label' => ['nullable', 'array'],
            'tautan_label.*' => ['nullable', 'string', 'max:100', 'required_with:tautan_url.*'],
            'tautan_url' => ['nullable', 'array'],
            'tautan_url.*' => ['nullable', 'url', 'max:500', 'required_with:tautan_label.*'],
            'rate_card' => ['nullable', 'numeric', 'min:0'],
        ]);

        $tautanTambahan = [];
        foreach ($data['tautan_label'] ?? [] as $index => $label) {
            $url = $data['tautan_url'][$index] ?? null;
            if ($label && $url) {
                $tautanTambahan[] = ['label' => $label, 'url' => $url];
            }
        }

        $profile = $this->profileOrCreate($target);
        $profile->update(['tautan_tambahan' => $tautanTambahan, 'rate_card' => $data['rate_card'] ?? null]);

        return $profile;
    }

    private function savePrivasi(Request $request, User $target): ExtrasProfile
    {
        $profile = $this->profileOrCreate($target);
        if ($request->boolean('izin_present')) {
            $profile->update(['izin_tampil_publik' => $request->boolean('izin_tampil_publik')]);
        }

        return $profile;
    }

    private function profileOrCreate(User $target): ExtrasProfile
    {
        return $target->extrasProfile ?: $target->extrasProfile()->create([]);
    }
}
