@extends('layouts.app')

@section('title', 'Master Pengguna - LaundrySync')

@section('content')
<div class="mb-6 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Manajemen Pengguna</h1>
        <p class="text-[var(--color-text-muted)] mt-1 text-sm">Kelola akses akun dan otorisasi.</p>
    </div>
    <a href="{{ route('user.create') }}" class="btn-primary">
        <i data-lucide="plus" class="w-4 h-4 mr-2"></i> Tambah Pengguna
    </a>
</div>

@if(session('success'))
<div class="bg-emerald-50 text-emerald-600 p-4 rounded-lg text-sm mb-6 flex gap-3 items-start border border-emerald-100">
    <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
    <span>{{ session('success') }}</span>
</div>
@endif

@if($errors->any())
<div class="bg-red-50 text-red-500 p-4 rounded-lg text-sm mb-6 flex gap-3 items-start border border-red-100">
    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
    <span>{{ $errors->first() }}</span>
</div>
@endif



<div class="card overflow-hidden p-0">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[var(--color-bg-muted)] border-b border-[var(--color-border)] text-sm text-[var(--color-text-muted)]">
                    <th class="py-3 px-6 font-medium">Nama / Email</th>
                    <th class="py-3 px-6 font-medium">Tingkat Akses (Role)</th>
                    <th class="py-3 px-6 font-medium text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-sm">
                @foreach($users as $user)
                <tr class="border-b border-slate-50 last:border-0 hover:bg-[var(--color-bg-muted)]/50 transition-colors">
                    <td class="py-4 px-6">
                        <p class="font-medium text-[var(--color-text-main)]">{{ $user->name }}</p>
                        <p class="text-xs text-[var(--color-text-muted)]">{{ $user->email }}</p>
                    </td>
                    <td class="py-4 px-6">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium 
                            @if($user->level->level_name == 'Administrator') bg-purple-50 text-purple-600 border border-purple-100/50
                            @elseif($user->level->level_name == 'Operator') bg-blue-50 text-blue-600 border border-blue-100/50
                            @else bg-amber-50 text-amber-600 border border-amber-100/50 @endif">
                            {{ $user->level->level_name }}
                        </span>
                    </td>
                    <td class="py-4 px-6 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('user.edit', $user->id) }}" class="p-1.5 text-blue-500 hover:bg-blue-50 rounded transition-colors">
                                <i data-lucide="edit" class="w-4 h-4"></i>
                            </a>
                            @if(auth()->id() !== $user->id)
                            <form action="{{ route('user.destroy', $user->id) }}" method="POST" onsubmit="return confirm('Hapus akun ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-1.5 text-red-500 hover:bg-red-50 rounded transition-colors">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-[var(--color-border)]">
        {{ $users->links() }}
    </div>
</div>
@endsection
