<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use Illuminate\Http\Request;

class CameraController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:120',
            'location' => 'nullable|string|max:200',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            'source_url' => 'nullable|string|max:500',
        ];
    }

    public function index()
    {
        return view('cameras.index', ['cameras' => Camera::with('latestReading')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('cameras.form', ['camera' => new Camera(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        Camera::create($data);

        return redirect()->route('cameras.index')->with('ok', 'Kamera berhasil ditambahkan.');
    }

    public function edit(Camera $camera)
    {
        return view('cameras.form', compact('camera'));
    }

    public function update(Request $request, Camera $camera)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        $camera->update($data);

        return redirect()->route('cameras.index')->with('ok', 'Data kamera diperbarui.');
    }

    public function destroy(Camera $camera)
    {
        $camera->delete();

        return redirect()->route('cameras.index')->with('ok', 'Kamera dihapus.');
    }
}
