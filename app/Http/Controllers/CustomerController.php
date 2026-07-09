<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\Customer;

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
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:customer,phone',
            'address' => 'required|string',
        ], [
            'phone.unique' => 'Nomor Handphone Sudah terdaftar'
        ]);

        Customer::create($request->all());
        return redirect()->route('customer.index')->with('success', 'Pelanggan berhasil ditambahkan.');
    }

    public function edit(Customer $customer)
    {
        return view('admin.customer.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer)
    {
        $request->validate([
            'customer_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20|unique:customer,phone,' . $customer->id,
            'address' => 'required|string',
        ], [
            'phone.unique' => 'Pelanggan Sudah terdaftar'
        ]);

        $customer->update($request->all());
        return redirect()->route('customer.index')->with('success', 'Pelanggan berhasil diperbarui.');
    }

    public function destroy(Customer $customer)
    {
        $customer->delete();
        return redirect()->route('customer.index')->with('success', 'Pelanggan berhasil dihapus.');
    }
}
