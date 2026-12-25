@extends('layouts.app')

@section('title', 'Login - LaundrySync')

@section('content')
<div class="min-h-[calc(100vh-8rem)] flex items-center justify-center py-4 sm:py-8">
    <div class="w-full max-w-5xl rounded-3xl overflow-hidden shadow-2xl shadow-slate-900/10 dark:shadow-black/40 border border-[var(--color-border)] bg-[var(--color-bg-light)] grid grid-cols-1 lg:grid-cols-12 transition-colors duration-300">

        <!-- Panel Kiri: Branding & Ilustrasi -->
        <div class="lg:col-span-6 relative overflow-hidden bg-gradient-to-br from-emerald-500 via-emerald-600 to-teal-700 p-7 sm:p-10 flex flex-col justify-between text-white">
            <!-- Ornamen background halus -->
            <div class="pointer-events-none absolute -top-20 -left-20 w-56 h-56 rounded-full bg-white/10 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -right-16 w-64 h-64 rounded-full bg-emerald-950/30 blur-3xl"></div>
            <div class="pointer-events-none absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-80 h-80 rounded-full border border-white/10"></div>

            <!-- Brand Header -->
            <div class="relative z-10 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-sm border border-white/30 flex items-center justify-center text-white font-black text-lg shadow-sm">
                        L
                    </div>
                    <div>
                        <span class="font-bold text-xl tracking-tight leading-none block">Laundry<span class="text-emerald-100">Sync</span></span>
                        <span class="text-[11px] font-medium text-emerald-100/90 tracking-wide">Management System</span>
                    </div>
                </div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-semibold bg-white/15 border border-white/20 backdrop-blur-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-200 animate-pulse"></span>
                    v2.0
                </span>
            </div>

            <!-- Floating Illustration Card -->
            <div class="relative z-10 my-6 lg:my-8 flex flex-col items-center">
                <div class="w-full max-w-[240px] sm:max-w-[290px] lg:max-w-[330px] bg-white rounded-3xl p-4 sm:p-5 shadow-2xl shadow-emerald-950/25 ring-1 ring-white/50 transition-transform duration-500 hover:-translate-y-1">
                    <img
                        src="{{ asset('images/login-illustration.jpg') }}"
                        alt="Ilustrasi Mesin Cuci LaundrySync"
                        class="w-full aspect-square object-contain rounded-2xl select-none"
                    >
                </div>
            </div>

            <!-- Tagline & Highlights -->
            <div class="relative z-10 text-center lg:text-left">
                <h2 class="text-lg sm:text-xl font-bold tracking-tight text-white">
                    Kelola cucian lebih rapi, cepat, dan terpantau.
                </h2>
                <p class="text-xs sm:text-sm text-emerald-50/90 mt-1.5 hidden sm:block">
                    Satu platform terintegrasi untuk kasir, ruang cuci, pengambilan, hingga laporan omzet harian.
                </p>
            </div>
        </div>

        <!-- Panel Kanan: Form Login -->
        <div class="lg:col-span-6 p-7 sm:p-10 lg:p-12 flex flex-col justify-between bg-[var(--color-bg-light)]">
            <!-- Top Row: Theme Toggle -->
            <div class="flex items-center justify-end mb-6 lg:mb-8">
                <button
                    type="button"
                    id="login-theme-toggle"
                    aria-label="Ganti tema terang atau gelap"
                    class="p-2 rounded-xl border border-[var(--color-border)] text-[var(--color-text-muted)] hover:text-[var(--color-primary)] hover:bg-[var(--color-secondary)] transition-colors focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/40"
                >
                    <i id="login-theme-dark-icon" data-lucide="moon" class="w-4 h-4 hidden"></i>
                    <i id="login-theme-light-icon" data-lucide="sun" class="w-4 h-4 hidden"></i>
                </button>
            </div>

            <!-- Form Container -->
            <div class="my-auto w-full max-w-md mx-auto">
                <div class="mb-7">
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[var(--color-text-main)]">
                        Selamat Datang
                    </h1>
                    <p class="text-[var(--color-text-muted)] text-sm mt-2">
                        Masuk menggunakan akun Anda untuk mengelola operasional LaundrySync.
                    </p>
                </div>

                @if($errors->any())
                    <div class="bg-red-50 dark:bg-red-500/10 text-red-600 dark:text-red-300 p-4 rounded-xl text-sm mb-6 flex gap-3 items-start border border-red-100 dark:border-red-500/30">
                        <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                        <span>{{ $errors->first() }}</span>
                    </div>
                @endif

                <form id="login-form" method="POST" action="{{ route('login') }}" class="space-y-5">
                    @csrf

                    <div>
                        <label for="email" class="form-label">Email Address</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <i data-lucide="mail" class="w-4 h-4 text-[var(--color-text-muted)]"></i>
                            </div>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="{{ old('email') }}"
                                required
                                autofocus
                                autocomplete="email"
                                class="form-input pl-10 rounded-xl border-slate-200 dark:border-slate-700"
                                placeholder="admin@laundry.test"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="password" class="form-label">Password</label>
                        <div class="relative">
                            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none">
                                <i data-lucide="lock" class="w-4 h-4 text-[var(--color-text-muted)]"></i>
                            </div>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                autocomplete="current-password"
                                class="form-input pl-10 pr-11 rounded-xl border-slate-200 dark:border-slate-700"
                                placeholder="••••••••"
                            >
                            <button
                                type="button"
                                id="toggle-password"
                                aria-label="Tampilkan atau sembunyikan password"
                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-[var(--color-text-muted)] hover:text-[var(--color-primary)] transition-colors focus:outline-none"
                            >
                                <i id="eye-icon" data-lucide="eye" class="w-4 h-4"></i>
                            </button>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button
                            type="submit"
                            id="login-submit-btn"
                            class="btn-primary w-full py-3 rounded-xl text-base font-semibold gap-2 shadow-lg shadow-emerald-500/25 hover:shadow-emerald-500/35 transition-all disabled:opacity-70 disabled:cursor-not-allowed"
                        >
                            <i data-lucide="log-in" class="w-4 h-4"></i>
                            <span id="login-submit-text">Masuk ke Sistem</span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Subtle Role Info Footer -->
            <div class="mt-8 pt-5 border-t border-[var(--color-border)] flex items-center justify-center gap-2 text-xs text-[var(--color-text-muted)] text-center">
                <i data-lucide="shield-check" class="w-4 h-4 text-[var(--color-primary)] shrink-0"></i>
                <span>Akses internal khusus Administrator!</span>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        // Show / Hide Password Toggle
        const passwordInput = document.getElementById('password');
        const togglePasswordBtn = document.getElementById('toggle-password');
        const eyeIcon = document.getElementById('eye-icon');

        if (passwordInput && togglePasswordBtn && eyeIcon) {
            togglePasswordBtn.addEventListener('click', function () {
                const isHidden = passwordInput.type === 'password';
                passwordInput.type = isHidden ? 'text' : 'password';
                eyeIcon.setAttribute('data-lucide', isHidden ? 'eye-off' : 'eye');
                if (typeof lucide !== 'undefined') {
                    lucide.createIcons();
                }
            });
        }

        // Subtle Theme Toggle on Login Page
        const themeBtn = document.getElementById('login-theme-toggle');
        const darkIcon = document.getElementById('login-theme-dark-icon');
        const lightIcon = document.getElementById('login-theme-light-icon');

        function syncThemeIcons() {
            if (!darkIcon || !lightIcon) return;
            const isDark = document.documentElement.classList.contains('dark');
            lightIcon.classList.toggle('hidden', !isDark);
            darkIcon.classList.toggle('hidden', isDark);
        }

        syncThemeIcons();

        if (themeBtn) {
            themeBtn.addEventListener('click', function () {
                const isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('color-theme', isDark ? 'dark' : 'light');
                syncThemeIcons();
            });
        }

        // Prevent Double Submit
        const loginForm = document.getElementById('login-form');
        const submitBtn = document.getElementById('login-submit-btn');
        const submitText = document.getElementById('login-submit-text');

        if (loginForm && submitBtn && submitText) {
            loginForm.addEventListener('submit', function () {
                submitBtn.disabled = true;
                submitText.textContent = 'Memproses...';
            });
        }
    })();
</script>
@endpush
