<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function index()
    {
        $customers = Customer::orderBy('customer_name')->paginate(10);
        return view('admin.customer.index', compact('customers'));
    }

    public function create()
    {
        return view('admin.customer.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('customer', 'phone')->whereNull('deleted_at'),
            ],
            'address' => 'required|string',
        ], [
            'phone.unique' => 'Nomor Handphone Sudah terdaftar',
        ]);

        Customer::create($validated);
        return redirect()->route('customer.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function edit(Customer $customer)
    {
        return view('admin.customer.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $validated = $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('customer', 'phone')->ignore($customer->id)->whereNull('deleted_at'),
            ],
            'address' => 'required|string',
        ], [
            'phone.unique' => 'Nomor Handphone Sudah terdaftar',
        ]);

        $customer->update($validated);
        return redirect()->route('customer.index')->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return redirect()->route('customer.index')->with('success', 'Pelanggan berhasil dihapus.');
    }
}
