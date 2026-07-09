@extends('layouts.app')

@section('title', 'Profil Pengguna - LaundrySync')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[var(--color-text-main)]">Profil Pengguna</h1>
            <p class="text-sm text-[var(--color-text-muted)] mt-1">Kelola informasi akun dan pengaturan keamanan Anda.</p>
        </div>
    </div>

    @if(session('success'))
        <div class="p-4 rounded-xl bg-green-50/80 border border-green-200 text-green-700 flex items-start gap-3 backdrop-blur-sm">
            <i data-lucide="check-circle-2" class="w-5 h-5 text-green-500 shrink-0 mt-0.5"></i>
            <div>
                <h4 class="font-semibold">Berhasil</h4>
                <p class="text-sm">{{ session('success') }}</p>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Informasi Profil (Kiri) -->
        <div class="col-span-1 space-y-6">
            <div class="bg-[var(--color-bg-light)]/90 backdrop-blur-xl rounded-2xl border border-[var(--color-border)] p-6 shadow-sm flex flex-col items-center text-center">
                <div class="relative group mb-4">
                    @php
                        $photoPath = 'storage/profile_photos/user_' . auth()->user()->id . '.jpg';
                    @endphp
                    @if(file_exists(public_path($photoPath)))
                        <div class="w-24 h-24 rounded-full overflow-hidden shadow-lg ring-4 ring-white dark:ring-slate-800 relative bg-slate-100">
                            <img src="{{ asset($photoPath) }}?v={{ time() }}" alt="Profile Photo" class="w-full h-full object-cover">
                        </div>
                    @else
                        <div class="w-24 h-24 rounded-full bg-gradient-to-tr from-[var(--color-primary)] to-blue-400 text-white flex items-center justify-center font-bold text-3xl shadow-lg ring-4 ring-white dark:ring-slate-800 relative">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                    
                    <!-- Upload Button Overlay -->
                    <button type="button" onclick="document.getElementById('photo-upload').click()" class="absolute bottom-0 right-0 w-8 h-8 bg-[var(--color-bg-light)] dark:bg-slate-700 rounded-full flex items-center justify-center shadow border border-[var(--color-border)] dark:border-slate-600 text-[var(--color-text-muted)] dark:text-slate-300 hover:text-[var(--color-primary)] hover:border-[var(--color-primary)] transition-colors cursor-pointer z-10">
                        <i data-lucide="camera" class="w-4 h-4"></i>
                    </button>
                    
                    <form id="photo-form" action="{{ route('profile.photo.update') }}" method="POST" enctype="multipart/form-data" class="hidden">
                        @csrf
                        <input type="file" id="photo-upload" name="photo" accept="image/jpeg,image/png,image/jpg" onchange="document.getElementById('photo-form').submit()">
                    </form>
                </div>
                @error('photo')
                    <p class="text-red-500 text-xs mb-4 flex items-center justify-center gap-1"><i data-lucide="alert-circle" class="w-3 h-3"></i> {{ $message }}</p>
                @enderror
                <h2 class="text-xl font-bold text-[var(--color-text-main)]">{{ auth()->user()->name }}</h2>
                <p class="text-[var(--color-primary)] font-medium text-sm mt-1 mb-4 flex items-center gap-1.5 justify-center">
                    <i data-lucide="shield" class="w-4 h-4"></i> {{ auth()->user()->level->level_name }}
                </p>
                
                <div class="w-full h-px bg-[var(--color-border)] my-2"></div>
                
                <div class="w-full text-left mt-3 space-y-3">
                    <div>
                        <p class="text-xs font-semibold text-[var(--color-text-muted)] uppercase tracking-wider mb-1">Username</p>
                        <p class="text-sm font-medium text-[var(--color-text-main)] flex items-center gap-2">
                            <i data-lucide="user" class="w-4 h-4 text-slate-400"></i> {{ auth()->user()->username }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold text-[var(--color-text-muted)] uppercase tracking-wider mb-1">Terdaftar Sejak</p>
                        <p class="text-sm font-medium text-[var(--color-text-main)] flex items-center gap-2">
                            <i data-lucide="calendar" class="w-4 h-4 text-slate-400"></i> {{ auth()->user()->created_at->translatedFormat('d F Y') }}
                        </p>
                    </div>
                </div>
            </div>
            
            <div class="bg-blue-50/50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-800/50 rounded-2xl p-5 backdrop-blur-md">
                <div class="flex items-start gap-3">
                    <i data-lucide="info" class="w-5 h-5 text-blue-500 shrink-0 mt-0.5"></i>
                    <p class="text-xs text-blue-800 dark:text-blue-300 leading-relaxed">
                        Saat ini Anda hanya dapat mengubah kata sandi. Untuk mengubah Nama atau Username, silakan hubungi Administrator sistem.
                    </p>
                </div>
            </div>
        </div>

        <!-- Form Ubah Password (Kanan) -->
        <div class="col-span-1 md:col-span-2">
            <div class="bg-[var(--color-bg-light)] rounded-2xl border border-[var(--color-border)] shadow-sm overflow-hidden h-full">
                <div class="p-6 border-b border-[var(--color-border)] bg-[var(--color-bg-muted)]">
                    <h3 class="text-lg font-bold text-[var(--color-text-main)] flex items-center gap-2">
                        <i data-lucide="key-round" class="w-5 h-5 text-[var(--color-primary)]"></i> Ubah Kata Sandi
                    </h3>
                    <p class="text-sm text-[var(--color-text-muted)] mt-1">Pastikan akun Anda menggunakan kata sandi yang panjang dan acak agar tetap aman.</p>
                </div>
                
                <form action="{{ route('profile.password.update') }}" method="POST" class="p-6 space-y-6">
                    @csrf
                    @method('PUT')
                    
                    <div>
                        <label class="block text-sm font-semibold text-[var(--color-text-main)] mb-2">Password Saat Ini</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <i data-lucide="lock" class="w-5 h-5 text-slate-400"></i>
                            </div>
                            <input type="password" name="current_password" required 
                                class="w-full pl-10 pr-4 py-2.5 bg-[var(--color-bg-light)] border border-[var(--color-border)] text-[var(--color-text-main)] rounded-xl text-sm focus:ring-2 focus:ring-[var(--color-primary)] focus:border-[var(--color-primary)] transition-all @error('current_password') border-red-500 focus:ring-red-500 @enderror"
                                placeholder="Masukkan password Anda saat ini">
                        </div>
                        @error('current_password')
                            <p class="text-red-500 text-xs mt-1.5 flex items-center gap-1"><i data-lucide="alert-circle" class="w-3 h-3"></i> {{ $message }}</p>
                        @enderror
                    </div>
                    
                    <div class="w-full h-px bg-[var(--color-border)]"></div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-semibold text-[var(--color-text-main)] mb-2">Password Baru</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i data-lucide="key" class="w-5 h-5 text-slate-400"></i>
                                </div>
                                <input type="password" name="password" required 
                                    class="w-full pl-10 pr-4 py-2.5 bg-[var(--color-bg-light)] border border-[var(--color-border)] text-[var(--color-text-main)] rounded-xl text-sm focus:ring-2 focus:ring-[var(--color-primary)] focus:border-[var(--color-primary)] transition-all @error('password') border-red-500 focus:ring-red-500 @enderror"
                                    placeholder="Minimal 6 karakter">
                            </div>
                            @error('password')
                                <p class="text-red-500 text-xs mt-1.5 flex items-center gap-1"><i data-lucide="alert-circle" class="w-3 h-3"></i> {{ $message }}</p>
                            @enderror
                        </div>
                        
                        <div>
                            <label class="block text-sm font-semibold text-[var(--color-text-main)] mb-2">Konfirmasi Password Baru</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i data-lucide="check-circle" class="w-5 h-5 text-slate-400"></i>
                                </div>
                                <input type="password" name="password_confirmation" required 
                                    class="w-full pl-10 pr-4 py-2.5 bg-[var(--color-bg-light)] border border-[var(--color-border)] text-[var(--color-text-main)] rounded-xl text-sm focus:ring-2 focus:ring-[var(--color-primary)] focus:border-[var(--color-primary)] transition-all"
                                    placeholder="Ulangi password baru">
                            </div>
                        </div>
                    </div>
                    
                    <div class="pt-4 flex justify-end">
                        <button type="submit" class="inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-[var(--color-primary)] hover:bg-blue-700 text-white text-sm font-medium rounded-xl transition-all shadow-sm shadow-blue-500/20">
                            <i data-lucide="save" class="w-4 h-4"></i> Simpan Password Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
