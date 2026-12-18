<?php

namespace App\Http\Controllers;

use App\Models\Camera;
use App\Models\Reading;
use Illuminate\Http\Request;

class PageController extends Controller
{
    private function hourly($readings): array
    {
        $h = $readings->groupBy(fn ($r) => $r->created_at->format('H'))
            ->map(fn ($g) => round($g->avg('occupancy'), 1))
            ->sortKeys();

        return [$h->keys()->map(fn ($k) => $k . ':00')->values(), $h->values()];
    }

    public function dashboard()
    {
        $cameras = Camera::with('latestReading')->orderBy('name')->get();
        $recent = Reading::where('created_at', '>=', now()->subDay())->get();
        [$labels, $values] = $this->hourly($recent);

        $avgNow = round($cameras->map(fn ($c) => $c->latestReading?->occupancy)
            ->filter(fn ($v) => $v !== null)->avg() ?? 0, 1);
        $busiest = $cameras->filter(fn ($c) => $c->latestReading)
            ->sortByDesc(fn ($c) => $c->latestReading->occupancy)->first();
        $todayCount = Reading::whereDate('created_at', today())->count();
        $mix = [
            'Motor' => (int) $recent->sum('count_motor'),
            'Mobil' => (int) $recent->sum('count_car'),
            'Bus' => (int) $recent->sum('count_bus'),
            'Truk' => (int) $recent->sum('count_truck'),
            'Sepeda' => (int) $recent->sum('count_bicycle'),
        ];

        return view('dashboard', compact('cameras', 'labels', 'values', 'avgNow', 'busiest', 'todayCount', 'mix'));
    }

    public function monitor()
    {
        return view('monitor', ['cameras' => Camera::orderBy('name')->get()]);
    }

    public function map()
    {
        $cameras = Camera::with('latestReading')->whereNotNull('latitude')->whereNotNull('longitude')->get();

        return view('map', compact('cameras'));
    }

    public function history(Request $request)
    {
        $cid = $request->integer('camera');
        $base = fn () => Reading::with('camera')->when($cid, fn ($q) => $q->where('camera_id', $cid));

        $readings = $base()->latest()->paginate(15)->withQueryString();
        [$labels, $values] = $this->hourly($base()->where('created_at', '>=', now()->subDay())->get());

        return view('history', [
            'readings' => $readings,
            'cameras' => Camera::orderBy('name')->get(),
            'cid' => $cid,
            'labels' => $labels,
            'values' => $values,
        ]);
    }

    public function about()
    {
        return view('about');
    }
}
