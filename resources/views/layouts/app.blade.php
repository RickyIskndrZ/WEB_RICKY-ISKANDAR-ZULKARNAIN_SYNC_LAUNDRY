<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Laundry Management')</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Icons -->
    <script src="https://unpkg.com/lucide@latest"></script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[var(--color-bg-muted)] text-[var(--color-text-main)] font-sans antialiased min-h-screen flex">
    @auth
        <!-- =============================================================== -->
        <!-- MASTER LAYOUT (app.blade.php)                                   -->
        <!-- =============================================================== -->
        <!-- File ini adalah "Kerangka Dasar" dari semua halaman di aplikasi ini.
             Sidebar, Navbar (Header), dan background abu-abu dibuat di sini.
             Halaman lain (seperti halaman Kasir) hanya perlu mengisi bagian "Konten" 
             saja, sehingga kita tidak perlu menulis ulang Sidebar di setiap file! -->

        <!-- Mobile Sidebar Backdrop -->
        <div id="mobile-sidebar-backdrop" class="fixed inset-0 bg-slate-950/50 backdrop-blur-xs z-40 hidden md:hidden print:hidden"></div>

        <!-- Sidebar (single source of truth: slide-over drawer on mobile, sticky on desktop) -->
        <aside id="app-sidebar" class="fixed md:sticky inset-y-0 left-0 z-50 w-72 bg-[var(--color-bg-light)] border-r border-[var(--color-border)] flex flex-col h-screen shrink-0 -translate-x-full md:translate-x-0 transition-transform duration-300 md:transition-colors print:hidden">
            <!-- Logo -->
            <div class="h-16 flex items-center justify-between px-6 border-b border-[var(--color-border)] shrink-0">
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-[var(--color-primary)] flex items-center justify-center text-white font-bold">L</div>
                    <span class="font-bold text-lg tracking-tight">Laundry<span class="text-[var(--color-primary)]">Sync</span></span>
                </div>
                <button type="button" id="mobile-menu-close" aria-label="Tutup menu" class="p-1.5 rounded-lg text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] md:hidden">
                    <i data-lucide="x" class="w-5 h-5"></i>
                </button>
            </div>
            
            <!-- User Profile (Pojok Kiri Atas) -->
            <div class="p-4 border-b border-[var(--color-border)]">
                <a href="{{ route('profile.index') }}" class="flex items-center gap-3 p-2 rounded-xl hover:bg-[var(--color-bg-muted)] transition-colors group">
                    @php
                        $sidebarPhotoPath = 'storage/profile_photos/user_' . auth()->user()->id . '.jpg';
                    @endphp
                    @if(file_exists(public_path($sidebarPhotoPath)))
                        <div class="w-10 h-10 rounded-full overflow-hidden shadow-sm group-hover:scale-105 transition-transform bg-[var(--color-bg-muted)] shrink-0">
                            <img src="{{ asset($sidebarPhotoPath) }}?v={{ time() }}" alt="Profile" class="w-full h-full object-cover">
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-full bg-[var(--color-primary)]/10 text-[var(--color-primary)] flex items-center justify-center font-bold shadow-sm group-hover:scale-105 transition-transform shrink-0">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                    <div class="flex flex-col flex-1 min-w-0">
                        <span class="text-sm font-bold text-[var(--color-text-main)] truncate">{{ auth()->user()->name }}</span>
                        <span class="text-xs font-medium text-[var(--color-primary)] truncate">{{ auth()->user()->level?->level_name ?? 'User' }}</span>
                    </div>
                    <i data-lucide="chevron-right" class="w-4 h-4 text-[var(--color-text-muted)] group-hover:text-[var(--color-primary)] transition-colors"></i>
                </a>
            </div>

            
            <!-- Menu -->
            <nav class="flex-1 px-4 py-6 space-y-1 overflow-y-auto">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('dashboard') ? 'bg-[var(--color-secondary)] text-[var(--color-primary)]' : 'text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-text-main)]' }}">
                    <i data-lucide="layout-dashboard" class="w-5 h-5"></i> Dashboard
                </a>
                
                @if(auth()->user()->level?->level_name === 'Administrator')
                    <div class="pt-4 pb-2">
                        <p class="px-3 text-xs font-bold text-slate-400 uppercase tracking-wider">Master Data</p>
                    </div>
                    <a href="{{ route('customer.index') }}" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('customer.*') ? 'bg-[var(--color-secondary)] text-[var(--color-primary)]' : 'text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-text-main)]' }}">
                        <i data-lucide="users" class="w-5 h-5"></i> Pelanggan
                    </a>
                    <a href="{{ route('service.index') }}" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('service.*') ? 'bg-[var(--color-secondary)] text-[var(--color-primary)]' : 'text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-text-main)]' }}">
                        <i data-lucide="briefcase" class="w-5 h-5"></i> Layanan
                    </a>
                    <a href="{{ route('user.index') }}" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('user.*') ? 'bg-[var(--color-secondary)] text-[var(--color-primary)]' : 'text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-text-main)]' }}">
                        <i data-lucide="user-cog" class="w-5 h-5"></i> Pengguna
                    </a>
                @endif
                
                @if(in_array(auth()->user()->level?->level_name, ['Administrator', 'Operator']))
                    <div class="pt-4 pb-2">
                        <p class="px-3 text-xs font-bold text-slate-400 uppercase tracking-wider">Operasional</p>
                    </div>
                    <a href="{{ route('transaction.index') }}" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('transaction.*') ? 'bg-[var(--color-secondary)] text-[var(--color-primary)]' : 'text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-text-main)]' }}">
                        <i data-lucide="inbox" class="w-5 h-5"></i> Transaksi Masuk
                    </a>
                    <a href="{{ route('tracking.index') }}" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('tracking.*') ? 'bg-[var(--color-secondary)] text-[var(--color-primary)]' : 'text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-text-main)]' }}">
                        <i data-lucide="activity" class="w-5 h-5"></i> Tracking Laundry
                    </a>
                    <a href="{{ route('pickup.index') }}" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('pickup.*') ? 'bg-[var(--color-secondary)] text-[var(--color-primary)]' : 'text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-text-main)]' }}">
                        <i data-lucide="package-check" class="w-5 h-5"></i> Pengambilan
                    </a>
                    <a href="{{ route('archive.index') }}" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('archive.*') ? 'bg-[var(--color-secondary)] text-[var(--color-primary)]' : 'text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-text-main)]' }}">
                        <i data-lucide="archive" class="w-5 h-5"></i> Arsip Keamanan
                    </a>
                @endif
                
                @if(in_array(auth()->user()->level?->level_name, ['Administrator', 'Pimpinan']))
                    <div class="pt-4 pb-2">
                        <p class="px-3 text-xs font-bold text-slate-400 uppercase tracking-wider">Laporan</p>
                    </div>
                    <a href="{{ route('report.index') }}" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg transition-colors {{ request()->routeIs('report.*') ? 'bg-[var(--color-secondary)] text-[var(--color-primary)]' : 'text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-text-main)]' }}">
                        <i data-lucide="bar-chart-3" class="w-5 h-5"></i> Laporan Omzet
                    </a>
                @endif
            </nav>
            
            <!-- Sidebar Footer -->
            <div class="p-4 border-t border-[var(--color-border)] shrink-0">
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium rounded-lg w-full text-red-600 hover:bg-red-50 dark:hover:bg-red-500/10 transition-colors">
                        <i data-lucide="log-out" class="w-5 h-5"></i> Keluar Sistem
                    </button>
                </form>
            </div>
        </aside>
    @endauth

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 min-h-screen">
        <!-- Top Navbar -->
        @auth
        <header class="bg-[var(--color-bg-light)] border-b border-[var(--color-border)] h-16 flex items-center justify-between px-4 sm:px-6 sticky top-0 z-30 transition-colors duration-300 print:hidden">
            <div class="flex items-center gap-2.5 md:hidden">
                <button type="button" id="mobile-menu-open" aria-label="Buka menu navigasi" class="p-2 -ml-2 rounded-lg text-[var(--color-text-muted)] hover:bg-[var(--color-bg-muted)] hover:text-[var(--color-text-main)] transition-colors">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div class="w-8 h-8 rounded-lg bg-[var(--color-primary)] flex items-center justify-center text-white font-bold">L</div>
                <span class="font-bold text-lg tracking-tight">Laundry<span class="text-[var(--color-primary)]">Sync</span></span>
            </div>
            
            <div class="hidden md:flex flex-1 items-center">
                <span class="text-sm font-medium text-[var(--color-text-muted)]">
                    {{ \Carbon\Carbon::now()->isoFormat('dddd, D MMMM Y') }}
                </span>
            </div>

            <!-- Navbar Right Side (Profile & Theme Toggle) -->
            <div class="flex items-center gap-4 ml-auto">
                <!-- Theme Toggle Button -->
                <button id="theme-toggle" class="p-2 rounded-lg text-[var(--color-text-muted)] hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors focus:outline-none focus:ring-2 focus:ring-[var(--color-primary)]/50">
                    <i id="theme-toggle-dark-icon" data-lucide="moon" class="hidden w-5 h-5"></i>
                    <i id="theme-toggle-light-icon" data-lucide="sun" class="hidden w-5 h-5"></i>
                </button>
                
                <div class="h-6 w-px bg-[var(--color-border)] mx-1"></div>
                
                <!-- Profile Info -->
                <a href="{{ route('profile.index') }}" class="flex items-center gap-3 hover:opacity-80 transition-opacity">
                    <div class="flex flex-col text-right hidden sm:flex">
                        <span class="text-sm font-semibold leading-tight">{{ auth()->user()->name }}</span>
                        <span class="text-xs text-[var(--color-text-muted)]">{{ auth()->user()->level?->level_name ?? 'User' }}</span>
                    </div>
                    @php
                        $navPhotoPath = 'storage/profile_photos/user_' . auth()->user()->id . '.jpg';
                    @endphp
                    @if(file_exists(public_path($navPhotoPath)))
                        <div class="w-9 h-9 rounded-full overflow-hidden shadow-sm border border-[var(--color-primary)]/20 bg-[var(--color-bg-muted)] shrink-0">
                            <img src="{{ asset($navPhotoPath) }}?v={{ time() }}" alt="Profile" class="w-full h-full object-cover">
                        </div>
                    @else
                        <div class="w-9 h-9 rounded-full bg-[var(--color-primary)]/10 text-[var(--color-primary)] flex items-center justify-center font-bold text-sm border border-[var(--color-primary)]/20 shadow-sm shrink-0">
                            {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                        </div>
                    @endif
                </a>
            </div>
        </header>
        @endauth

        <!-- Global Flash Messages -->
        <div class="print:hidden">
            @include('components.flash-messages')
        </div>

        <!-- Main Content -->
        <main class="flex-grow p-6 sm:p-8 lg:p-10 w-full print:p-0">
            <div class="w-full relative">
                @yield('content')
            </div>
        </main>
        
        <!-- Footer -->
        <footer class="bg-[var(--color-bg-light)] border-t border-[var(--color-border)] py-6 mt-auto w-full transition-colors duration-300 print:hidden">
            <div class="px-4 sm:px-6 lg:px-8 text-center text-sm text-[var(--color-text-muted)]">
                &copy; {{ date('Y') }} LaundrySync. All rights reserved.
            </div>
        </footer>
    </div>

    <script>
        lucide.createIcons();
        
        // Dark Mode Logic
        var themeToggleDarkIcon = document.getElementById('theme-toggle-dark-icon');
        var themeToggleLightIcon = document.getElementById('theme-toggle-light-icon');
        var themeToggleBtn = document.getElementById('theme-toggle');

        // Apply saved or system color scheme even on guest pages (e.g. login)
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            if (themeToggleLightIcon) themeToggleLightIcon.classList.remove('hidden');
            document.documentElement.classList.add('dark');
        } else {
            if (themeToggleDarkIcon) themeToggleDarkIcon.classList.remove('hidden');
            document.documentElement.classList.remove('dark');
        }

        if (themeToggleBtn && themeToggleDarkIcon && themeToggleLightIcon) {
            themeToggleBtn.addEventListener('click', function() {
                themeToggleDarkIcon.classList.toggle('hidden');
                themeToggleLightIcon.classList.toggle('hidden');

                if (localStorage.getItem('color-theme')) {
                    if (localStorage.getItem('color-theme') === 'light') {
                        document.documentElement.classList.add('dark');
                        localStorage.setItem('color-theme', 'dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                        localStorage.setItem('color-theme', 'light');
                    }
                } else {
                    if (document.documentElement.classList.contains('dark')) {
                        document.documentElement.classList.remove('dark');
                        localStorage.setItem('color-theme', 'light');
                    } else {
                        document.documentElement.classList.add('dark');
                        localStorage.setItem('color-theme', 'dark');
                    }
                }
            });
        }

        // Mobile Sidebar Drawer Logic
        var sidebar = document.getElementById('app-sidebar');
        var backdrop = document.getElementById('mobile-sidebar-backdrop');
        var openMenuBtn = document.getElementById('mobile-menu-open');
        var closeMenuBtn = document.getElementById('mobile-menu-close');

        function openMobileMenu() {
            if (!sidebar || !backdrop) return;
            sidebar.classList.remove('-translate-x-full');
            backdrop.classList.remove('hidden');
            document.body.classList.add('overflow-hidden');
        }

        function closeMobileMenu() {
            if (!sidebar || !backdrop) return;
            sidebar.classList.add('-translate-x-full');
            backdrop.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }

        if (openMenuBtn) openMenuBtn.addEventListener('click', openMobileMenu);
        if (closeMenuBtn) closeMenuBtn.addEventListener('click', closeMobileMenu);
        if (backdrop) backdrop.addEventListener('click', closeMobileMenu);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') closeMobileMenu();
        });
    </script>
    @stack('scripts')
</body>
</html>
