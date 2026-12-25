<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil pengguna.
     */
    public function index()
    {
        return view('profile.index');
    }

    /**
     * Update password pengguna.
     */
    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ], [
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
            'password.min' => 'Password baru minimal 8 karakter.',
        ]);

        $user = auth()->user();

        if (! Hash::check($request->current_password, $user->password)) {
            return back()->withErrors(['current_password' => 'Password saat ini tidak sesuai.']);
        }

        $user->update([
            'password' => $request->password,
        ]);

        return back()->with('success', 'Password berhasil diperbarui!');
    }

    /**
     * Update foto profil pengguna.
     */
    public function updatePhoto(Request $request)
    {
        $request->validate([
            'photo' => 'required|image|mimes:jpeg,png,jpg|max:2048',
        ]);

        if (getenv('VERCEL') || isset($_ENV['VERCEL'])) {
            return back()->withErrors(['photo' => 'Unggah foto profil lokal tidak tersedia pada lingkungan serverless Vercel.']);
        }

        $user = auth()->user();

        if ($request->hasFile('photo')) {
            try {
                $file = $request->file('photo');
                $filename = 'user_'.$user->id.'.jpg';

                // Simpan ke disk 'public' agar cocok dengan symlink public/storage/profile_photos
                $file->storeAs('profile_photos', $filename, 'public');

                return back()->with('success', 'Foto profil berhasil diperbarui!');
            } catch (\Throwable $e) {
                return back()->withErrors(['photo' => 'Gagal menyimpan foto profil. Pastikan direktori storage dapat ditulis.']);
            }
        }

        return back()->withErrors(['photo' => 'Gagal mengunggah foto.']);
    }
}
