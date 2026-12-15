<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class UbahPasswordController extends Controller
{
    public function edit()
    {
        return view('auth.ubah-password');
    }

    public function validateCurrentPassword(Request $request)
    {
        return response()->json([
            'valid' => Hash::check($request->input('password', ''), $request->user()->password),
        ]);
    }

    public function update(Request $request)
    {
        $user = $request->user();

        if ($request->boolean('account_settings')) {
            $data = $request->validate([
                'name' => ['required', 'string', 'max:120'],
                'profile_photo' => ['nullable', 'image', 'max:2048'],
                'theme_preference' => ['required', 'in:light,dark'],
            ], [
                'name.required' => 'Nama tampilan wajib diisi.',
                'name.max' => 'Nama tampilan maksimal 120 karakter.',
                'profile_photo.image' => 'Foto profil harus berupa gambar.',
                'profile_photo.max' => 'Ukuran foto maksimal 2 MB.',
                'theme_preference.in' => 'Tema yang dipilih tidak tersedia.',
            ]);

            $changes = ['name' => $data['name'], 'theme_preference' => $data['theme_preference']];
            if ($request->hasFile('profile_photo')) {
                $oldPhoto = $user->profile_photo_path;
                $changes['profile_photo_path'] = $request->file('profile_photo')->store('profile-photos', 'public');
                if ($oldPhoto) {
                    Storage::disk('public')->delete($oldPhoto);
                }
            }

            $user->update($changes);

            return back()->with('status', 'Pengaturan akun berhasil disimpan.');
        }

        // BO.2: akun daftar via Google belum punya password → boleh set pertama tanpa password lama.
        $request->validate([
            'current_password' => [$user->password ? 'required' : 'nullable'],
            'new_password' => ['required', 'min:8', 'confirmed'],
        ]);

        if ($user->password && ! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini tidak sesuai.'])->withInput();
        }

        $dipaksa = $user->wajib_ganti_password;
        $user->update(['password' => Hash::make($request->new_password), 'wajib_ganti_password' => false]);

        return ($dipaksa ? redirect($user->dashboardUrl()) : back())->with('status', 'Kata sandi berhasil diubah.');
    }
}
