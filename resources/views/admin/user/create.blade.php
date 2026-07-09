@extends('layouts.app')

@section('title', 'Tambah Pengguna - LaundrySync')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Tambah Pengguna Baru</h1>
</div>

<div class="card max-w-2xl">
    <form action="{{ route('user.store') }}" method="POST" class="space-y-5">
        @csrf
        
        <div>
            <label class="form-label">Tingkat Akses (Role)</label>
            <select name="id_level" class="form-input bg-[var(--color-bg-light)] cursor-pointer" required>
                <option value="">-- Pilih Akses --</option>
                @foreach($levels as $level)
                    <option value="{{ $level->id }}">{{ $level->level_name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="name" class="form-input" required placeholder="Masukkan nama lengkap">
        </div>
        
        <div>
            <label class="form-label">Alamat Email</label>
            <input type="email" name="email" class="form-input" required placeholder="nama@email.com">
        </div>
        
        <div>
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-input" required minlength="8" placeholder="Minimal 8 karakter">
        </div>
        
        <div class="pt-4 flex justify-end gap-3">
            <a href="{{ route('user.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Pengguna</button>
        </div>
    </form>
</div>
@endsection
