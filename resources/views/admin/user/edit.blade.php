@extends('layouts.app')

@section('title', 'Edit Pengguna - LaundrySync')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Edit Pengguna</h1>
</div>

<div class="card max-w-2xl">
    <form action="{{ route('user.update', $user->id) }}" method="POST" class="space-y-5">
        @csrf @method('PUT')
        
        <div>
            <label class="form-label">Tingkat Akses (Role)</label>
            <select name="id_level" class="form-input bg-[var(--color-bg-light)] cursor-pointer" required>
                @foreach($levels as $level)
                    <option value="{{ $level->id }}" {{ $user->id_level == $level->id ? 'selected' : '' }}>
                        {{ $level->level_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="name" class="form-input" value="{{ $user->name }}" required>
        </div>
        
        <div>
            <label class="form-label">Alamat Email</label>
            <input type="email" name="email" class="form-input" value="{{ $user->email }}" required>
        </div>
        
        <div>
            <label class="form-label">Password <span class="text-xs text-slate-400 font-normal">(Kosongkan jika tidak ingin mengubah)</span></label>
            <input type="password" name="password" class="form-input" minlength="8">
        </div>
        
        <div class="pt-4 flex justify-end gap-3">
            <a href="{{ route('user.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Perbarui Pengguna</button>
        </div>
    </form>
</div>
@endsection
