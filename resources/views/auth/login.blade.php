@extends('layouts.app')

@section('title', 'Login - LaundrySync')

@section('content')
<div class="min-h-[calc(100vh-8rem)] flex items-center justify-center">
    <div class="card w-full max-w-md p-8">
        <div class="text-center mb-8">
            <div class="w-12 h-12 rounded-xl bg-[var(--color-primary)] flex items-center justify-center text-white font-bold text-xl mx-auto mb-4">L</div>
            <h1 class="text-2xl font-bold tracking-tight">Selamat Datang</h1>
            <p class="text-[var(--color-text-muted)] text-sm mt-1">Masuk untuk mengelola LaundrySync</p>
        </div>

        @if($errors->any())
            <div class="bg-red-50 text-red-500 p-4 rounded-lg text-sm mb-6 flex gap-3 items-start border border-red-100">
                <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                <span>{{ $errors->first() }}</span>
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf
            <div>
                <label for="email" class="form-label">Email Address</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i data-lucide="mail" class="w-4 h-4 text-slate-400"></i>
                    </div>
                    <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                        class="form-input pl-10" placeholder="admin@laundry.test">
                </div>
            </div>

            <div>
                <label for="password" class="form-label">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                        <i data-lucide="lock" class="w-4 h-4 text-slate-400"></i>
                    </div>
                    <input type="password" id="password" name="password" required
                        class="form-input pl-10" placeholder="••••••••">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit" class="btn-primary w-full py-2.5 text-base shadow-[0_4px_14px_0_rgba(16,185,129,0.39)] hover:shadow-[0_6px_20px_rgba(16,185,129,0.23)] hover:bg-[var(--color-primary)]/90">
                    Masuk ke Sistem
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
