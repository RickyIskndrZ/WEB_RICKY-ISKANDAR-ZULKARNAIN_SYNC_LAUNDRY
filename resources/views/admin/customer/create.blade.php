@extends('layouts.app')

@section('title', 'Tambah Pelanggan - LaundrySync')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Tambah Pelanggan Baru</h1>
</div>

@if($errors->any())
<div class="bg-red-50 text-red-500 p-4 rounded-lg text-sm mb-6 flex gap-3 items-start border border-red-100">
    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
    <span>{{ $errors->first() }}</span>
</div>
@endif

<div class="card max-w-2xl">
    <form action="{{ route('customer.store') }}" method="POST" class="space-y-5">
        @csrf
        
        <div>
            <label class="form-label">Nama Pelanggan</label>
            <input type="text" name="customer_name" class="form-input" required placeholder="Masukkan nama lengkap">
        </div>
        
        <div>
            <label class="form-label">Nomor Telepon</label>
            <input type="text" name="phone" class="form-input" required placeholder="Contoh: 08123456789">
        </div>
        
        <div>
            <label class="form-label">Alamat Lengkap</label>
            <textarea name="address" rows="3" class="form-input" required placeholder="Masukkan alamat lengkap pelanggan"></textarea>
        </div>
        
        <div class="pt-4 flex justify-end gap-3">
            <a href="{{ route('customer.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Simpan Pelanggan</button>
        </div>
    </form>
</div>
@endsection
