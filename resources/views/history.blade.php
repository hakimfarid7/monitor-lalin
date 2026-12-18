@extends('layouts.app')
@section('title', 'Riwayat Kepadatan')
@push('head')<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>@endpush
@section('content')
<form method="get" class="mb-6 flex flex-wrap items-center gap-3">
  <label class="text-sm text-slate-600">Kamera</label>
  <select name="camera" onchange="this.form.submit()" class="rounded-lg border-slate-300 border bg-white px-3 py-2 text-sm">
    <option value="">Semua kamera</option>
    @foreach ($cameras as $c)<option value="{{ $c->id }}" @selected($cid == $c->id)>{{ $c->name }}</option>@endforeach
  </select>
</form>
<div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 mb-6">
  <h2 class="font-semibold mb-4">Okupansi per jam (24 jam terakhir)</h2>
  <div class="h-64"><canvas id="chart"></canvas></div>
</div>
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-500 text-left">
      <tr><th class="px-5 py-3">Waktu</th><th class="px-5 py-3">Kamera</th><th class="px-5 py-3">Okupansi</th><th class="px-5 py-3">Total</th><th class="px-5 py-3">Motor</th><th class="px-5 py-3">Mobil</th><th class="px-5 py-3">Bus</th><th class="px-5 py-3">Truk</th><th class="px-5 py-3">Status</th></tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      @forelse ($readings as $r)
        <tr>
          <td class="px-5 py-3 whitespace-nowrap">{{ $r->created_at->format('d M Y H:i') }}</td>
          <td class="px-5 py-3">{{ $r->camera->name }}</td>
          <td class="px-5 py-3">{{ $r->occupancy }}%</td>
          <td class="px-5 py-3">{{ $r->vehicle_count }}</td><td class="px-5 py-3">{{ $r->count_motor }}</td><td class="px-5 py-3">{{ $r->count_car }}</td><td class="px-5 py-3">{{ $r->count_bus }}</td><td class="px-5 py-3">{{ $r->count_truck }}</td>
          <td class="px-5 py-3"><span class="text-xs font-semibold px-2.5 py-1 rounded-full text-white" style="background: {{ \App\Models\Reading::colorFor($r->level) }}">{{ $r->level }}</span></td>
        </tr>
      @empty
        <tr><td colspan="9" class="px-5 py-10 text-center text-slate-400">Belum ada data.</td></tr>
      @endforelse
    </tbody>
  </table>
  <div class="px-5 py-3">{{ $readings->links() }}</div>
</div>
@endsection
@push('scripts')
<script>
new Chart(document.getElementById('chart'), {
  type: 'bar',
  data: { labels: @json($labels), datasets: [{ label: 'Okupansi (%)', data: @json($values), backgroundColor: '#2563eb', borderRadius: 6 }] },
  options: { maintainAspectRatio: false, scales: { y: { min: 0, max: 100 } }, plugins: { legend: { display: false } } }
});
</script>
@endpush
