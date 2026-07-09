@extends('layouts.app')

@section('title', 'Tambah Layanan - LaundrySync')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Tambah Layanan Baru</h1>
</div>

<div class="card max-w-2xl">
    <form action="{{ route('service.store') }}" method="POST" class="space-y-5">
        @csrf
        
        <div>
            <label class="form-label">Nama Layanan</label>
            <input type="text" name="service_name" class="form-input" required placeholder="Contoh: Cuci Kering">
        </div>
        
        <div>
            <label class="form-label">Tarif (Rp)</label>
            <input type="number" name="price" class="form-input" required placeholder="Contoh: 7000">
        </div>
        
        <div>
            <label class="form-label">Keterangan (Opsional)</label>
            <textarea name="description" rows="3" class="form-input" placeholder="Contoh: Dihitung per kilogram..."></textarea>
        </div>
        
        <div class="pt-4 flex justify-end gap-3">
            <a href="{{ route('service.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Layanan</button>
        </div>
    </form>
</div>
@endsection
