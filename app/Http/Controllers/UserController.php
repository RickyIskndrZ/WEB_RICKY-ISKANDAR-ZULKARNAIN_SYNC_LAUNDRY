<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\User;
use App\Models\Level;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index()
    {
        $users = User::with('level')->paginate(10);
        return view('admin.user.index', compact('users'));
    }

    public function create()
    {
        $levels = Level::all();
        return view('admin.user.create', compact('levels'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_level' => 'required|exists:level,id',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:user',
            'password' => 'required|string|min:8',
        ]);

        User::create([
            'id_level' => $request->id_level,
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
        ]);

        return redirect()->route('user.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user)
    {
        $levels = Level::all();
        return view('admin.user.edit', compact('user', 'levels'));
    }

    public function update(Request $request, User $user)
    {
        $request->validate([
            'id_level' => 'required|exists:level,id',
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:user,email,' . $user->id,
            'password' => 'nullable|string|min:8',
        ]);

        $data = $request->except('password');
        if ($request->filled('password')) {
            $data['password'] = Hash::make($request->password);
        }

        $user->update($data);
        return redirect()->route('user.index')->with('success', 'Pengguna berhasil diperbarui.');
    }

    public function destroy(User $user)
    {
        if (auth()->id() === $user->id) {
            return back()->withErrors(['Tidak dapat menghapus akun sendiri.']);
        }
        $user->delete();
        return redirect()->route('user.index')->with('success', 'Pengguna berhasil dihapus.');
    }
}
