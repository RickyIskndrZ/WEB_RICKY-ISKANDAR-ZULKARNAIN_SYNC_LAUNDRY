@extends('layouts.app')

@section('title', 'Master Layanan - LaundrySync')

@section('content')
<div class="mb-6 flex justify-between items-end">
    <div>
        <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Manajemen Layanan</h1>
        <p class="text-[var(--color-text-muted)] mt-1 text-sm">Kelola daftar layanan dan tarif.</p>
    </div>
    <a href="{{ route('service.create') }}" class="btn-primary">
        <i data-lucide="plus" class="w-4 h-4 mr-2"></i> Tambah Layanan
    </a>
</div>

@if(session('success'))
<div class="bg-emerald-50 text-emerald-600 p-4 rounded-lg text-sm mb-6 flex gap-3 items-start border border-emerald-100">
    <i data-lucide="check-circle" class="w-5 h-5 shrink-0"></i>
    <span>{{ session('success') }}</span>
</div>
@endif



<div class="card overflow-hidden p-0">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="bg-[var(--color-bg-muted)] border-b border-[var(--color-border)] text-sm text-[var(--color-text-muted)]">
                    <th class="py-3 px-6 font-medium">Nama Layanan</th>
                    <th class="py-3 px-6 font-medium">Tarif / Harga</th>
                    <th class="py-3 px-6 font-medium">Keterangan</th>
                    <th class="py-3 px-6 font-medium text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="text-sm">
                @foreach($services as $service)
                <tr class="border-b border-slate-50 last:border-0 hover:bg-[var(--color-bg-muted)]/50 transition-colors">
                    <td class="py-4 px-6 font-medium">{{ $service->service_name }}</td>
                    <td class="py-4 px-6 text-[var(--color-primary)] font-medium">Rp {{ number_format($service->price, 0, ',', '.') }}</td>
                    <td class="py-4 px-6 text-[var(--color-text-muted)]">{{ $service->description ?? '-' }}</td>
                    <td class="py-4 px-6 text-right">
                        <div class="flex items-center justify-end gap-2">
                            <a href="{{ route('service.edit', $service->id) }}" class="p-1.5 text-blue-500 hover:bg-blue-50 rounded transition-colors">
                                <i data-lucide="edit" class="w-4 h-4"></i>
                            </a>
                            <form action="{{ route('service.destroy', $service->id) }}" method="POST" onsubmit="return confirm('Hapus layanan ini?')">
                                @csrf @method('DELETE')
                                <button type="submit" class="p-1.5 text-red-500 hover:bg-red-50 rounded transition-colors">
                                    <i data-lucide="trash-2" class="w-4 h-4"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="p-4 border-t border-[var(--color-border)]">
        {{ $services->links() }}
    </div>
</div>
@endsection
