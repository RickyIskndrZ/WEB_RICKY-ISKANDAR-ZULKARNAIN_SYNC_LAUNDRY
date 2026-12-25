<?php

namespace App\Http\Controllers;

use App\Models\TypeOfService;
use Illuminate\Http\Request;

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
        $validated = $request->validate([
            'service_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        TypeOfService::create($validated);
        return redirect()->route('service.index')->with('success', 'Layanan berhasil ditambahkan.');
    }

    public function edit(TypeOfService $service)
    {
        return view('admin.service.edit', compact('service'));
    }

    public function update(Request $request, TypeOfService $service)
    {
        $validated = $request->validate([
            'service_name' => 'required|string|max:255',
            'price' => 'required|numeric|min:0',
            'description' => 'nullable|string',
        ]);

        $service->update($validated);
        return redirect()->route('service.index')->with('success', 'Layanan berhasil diperbarui.');
    }

    public function destroy(TypeOfService $service)
    {
        $service->delete();
        return redirect()->route('service.index')->with('success', 'Layanan berhasil dihapus.');
    }
}
