@extends('layouts.app')

@section('title', 'Edit Pelanggan - LaundrySync')

@section('content')
<div class="mb-6">
    <h1 class="text-2xl font-bold text-[var(--color-text-main)] tracking-tight">Edit Pelanggan</h1>
</div>

@if($errors->any())
<div class="bg-red-50 text-red-500 p-4 rounded-lg text-sm mb-6 flex gap-3 items-start border border-red-100">
    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
    <span>{{ $errors->first() }}</span>
</div>
@endif

<div class="card max-w-2xl">
    <form action="{{ route('customer.update', $customer->id) }}" method="POST" class="space-y-5">
        @csrf @method('PUT')
        
        <div>
            <label class="form-label">Nama Pelanggan</label>
            <input type="text" name="customer_name" class="form-input" value="{{ $customer->customer_name }}" required>
        </div>
        
        <div>
            <label class="form-label">Nomor Telepon</label>
            <input type="text" name="phone" class="form-input" value="{{ $customer->phone }}" required>
        </div>
        
        <div>
            <label class="form-label">Alamat Lengkap</label>
            <textarea name="address" rows="3" class="form-input" required>{{ $customer->address }}</textarea>
        </div>
        
        <div class="pt-4 flex justify-end gap-3">
            <a href="{{ route('customer.index') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">Perbarui Data</button>
        </div>
    </form>
</div>
@endsection
