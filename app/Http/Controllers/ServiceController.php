<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Models\TypeOfService;

class ServiceController extends Controller
{
    public function index()
    {
        $services = TypeOfService::orderBy('id', 'desc')->paginate(10);
        return view('admin.service.index', compact('services'));
    }

    public function create()
    {
        return view('admin.service.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'service_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        TypeOfService::create($request->all());
        return redirect()->route('service.index')->with('success', 'Layanan berhasil ditambahkan.');
    }

    public function edit(TypeOfService $service)
    {
        return view('admin.service.edit', compact('service'));
    }

    public function update(Request $request, TypeOfService $service)
    {
        $request->validate([
            'service_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $service->update($request->all());
        return redirect()->route('service.index')->with('success', 'Layanan berhasil diperbarui.');
    }

    public function destroy(TypeOfService $service)
    {
        $service->delete();
        return redirect()->route('service.index')->with('success', 'Layanan berhasil dihapus.');
    }
}
