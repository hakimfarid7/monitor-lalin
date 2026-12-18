<?php

namespace App\Http\Controllers;

use App\Models\Reading;
use Illuminate\Http\Request;

class ReadingController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'camera_id' => 'required|exists:cameras,id',
            'occupancy' => 'required|numeric|min:0|max:100',
            'vehicle_count' => 'required|integer|min:0',
            'count_motor' => 'nullable|integer|min:0',
            'count_car' => 'nullable|integer|min:0',
            'count_bus' => 'nullable|integer|min:0',
            'count_truck' => 'nullable|integer|min:0',
            'count_bicycle' => 'nullable|integer|min:0',
        ]);
        $data['level'] = Reading::levelFor((float) $data['occupancy']);
        Reading::create($data);

        return response()->json(['ok' => true, 'level' => $data['level']]);
    }
}
