@extends('layouts.app')
@section('title', 'Peta Kamera')
@push('head')<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">@endpush
@section('content')
<div class="bg-white rounded-2xl p-3 shadow-sm border border-slate-200">
  <div id="map" class="h-[70vh] rounded-xl z-0"></div>
</div>
<div class="mt-4 flex flex-wrap gap-4 text-sm text-slate-600">
  @foreach (['Lancar', 'Ramai lancar', 'Padat', 'Macet'] as $l)
    <span class="flex items-center gap-2"><i class="inline-block h-3 w-3 rounded-full" style="background: {{ \App\Models\Reading::colorFor($l) }}"></i>{{ $l }}</span>
  @endforeach
</div>
@if ($cameras->isEmpty())
  <p class="mt-4 text-sm text-slate-500">Belum ada kamera berkoordinat. Isi latitude dan longitude di menu Kelola Kamera.</p>
@endif
@endsection
@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const cams = @json($cameras->map(fn ($c) => [
  'name' => $c->name, 'location' => $c->location,
  'lat' => (float) $c->latitude, 'lng' => (float) $c->longitude,
  'level' => $c->latestReading?->level, 'occ' => $c->latestReading?->occupancy,
  'color' => \App\Models\Reading::colorFor($c->latestReading?->level),
])->values());
const map = L.map('map').setView(cams.length ? [cams[0].lat, cams[0].lng] : [-5.43, 105.26], 13);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(map);
const pts = [];
cams.forEach(c => {
  L.circleMarker([c.lat, c.lng], { radius: 11, color: '#fff', weight: 2, fillColor: c.color, fillOpacity: .95 })
    .addTo(map)
    .bindPopup('<b>' + c.name + '</b><br>' + (c.location || '') + '<br>' + (c.level ? c.level + ' · ' + c.occ + '%' : 'belum ada data'));
  pts.push([c.lat, c.lng]);
});
if (pts.length > 1) map.fitBounds(pts, { padding: [40, 40] });
</script>
@endpush
