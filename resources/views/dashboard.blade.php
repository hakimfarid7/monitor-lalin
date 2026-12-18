@extends('layouts.app')
@section('title', 'Dashboard')
@push('head')<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>@endpush
@section('content')
@php
  $avgLevel = \App\Models\Reading::levelFor($avgNow);
  $cards = [
    ['Kamera terdaftar', $cameras->count(), 'unit'],
    ['Rata-rata okupansi terkini', $avgNow . '%', $avgLevel],
    ['Titik terpadat', $busiest?->name ?? '-', $busiest ? $busiest->latestReading->occupancy . '%' : 'belum ada data'],
    ['Pengukuran hari ini', $todayCount, 'data tersimpan'],
  ];
@endphp
<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  @foreach ($cards as [$label, $value, $sub])
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
      <div class="text-sm text-slate-500">{{ $label }}</div>
      <div class="mt-2 text-2xl font-bold truncate" @if($loop->index==1) style="color: {{ \App\Models\Reading::colorFor($avgLevel) }}" @endif>{{ $value }}</div>
      <div class="text-xs text-slate-400 mt-1">{{ $sub }}</div>
    </div>
  @endforeach
</div>

<div class="grid xl:grid-cols-3 gap-6">
  <div class="xl:col-span-2 bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
    <div class="flex items-center justify-between mb-4">
      <h2 class="font-semibold">Rata-rata okupansi per jam (24 jam terakhir)</h2>
    </div>
    <div class="h-72"><canvas id="chart"></canvas></div>
  </div>

  <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
    <h2 class="font-semibold mb-4">Status kamera terkini</h2>
    <ul class="divide-y divide-slate-100">
      @forelse ($cameras as $c)
        @php $r = $c->latestReading; @endphp
        <li class="py-3 flex items-center justify-between gap-3">
          <div class="min-w-0">
            <div class="text-sm font-medium truncate">{{ $c->name }}</div>
            <div class="text-xs text-slate-400 truncate">{{ $c->location ?: '-' }}</div>
          </div>
          @if ($r)
            <span class="shrink-0 text-xs font-semibold px-2.5 py-1 rounded-full text-white" style="background: {{ \App\Models\Reading::colorFor($r->level) }}">{{ $r->level }} · {{ $r->occupancy }}%</span>
          @else
            <span class="text-xs text-slate-400">belum ada data</span>
          @endif
        </li>
      @empty
        <li class="py-6 text-sm text-slate-400 text-center">Belum ada kamera. <a class="text-blue-600 underline" href="{{ route('cameras.create') }}">Tambah kamera</a></li>
      @endforelse
    </ul>
    <a href="{{ route('monitor') }}" class="mt-4 block text-center rounded-lg bg-blue-700 text-white text-sm font-medium py-2.5 hover:bg-blue-600">Buka Monitoring CCTV</a>
  </div>
</div>
<div class="grid xl:grid-cols-3 gap-6 mt-6">
  <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
    <h2 class="font-semibold mb-4">Komposisi kendaraan (24 jam)</h2>
    <div class="h-64"><canvas id="mix"></canvas></div>
    @if (array_sum($mix) == 0)<p class="text-sm text-slate-400 text-center mt-2">Belum ada data per jenis kendaraan.</p>@endif
  </div>
  <div class="xl:col-span-2 rounded-2xl p-6 text-white shadow-sm" style="background: linear-gradient(135deg,#0a1f4d,#1d4ed8)">
    <h2 class="font-semibold text-lg">Deteksi per jenis kendaraan</h2>
    <p class="mt-2 text-blue-100 leading-relaxed">Di menu Monitoring CCTV, pilih <b>Deteksi AI</b> untuk menghitung motor, mobil, bus, truk, dan sepeda di dalam area pantau. Hasilnya tersimpan dan muncul di grafik ini serta di halaman Riwayat.</p>
    <a href="{{ route('monitor') }}" class="inline-block mt-4 rounded-lg bg-white text-blue-800 text-sm font-semibold px-4 py-2.5 hover:bg-blue-50">Coba sekarang</a>
  </div>
</div>
@endsection
@push('scripts')
<script>
new Chart(document.getElementById('chart'), {
  type: 'line',
  data: { labels: @json($labels), datasets: [{ label: 'Okupansi (%)', data: @json($values), borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,.15)', fill: true, tension: .35, pointRadius: 2 }] },
  options: { maintainAspectRatio: false, scales: { y: { min: 0, max: 100 } }, plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('mix'), {
  type: 'doughnut',
  data: { labels: ['Motor', 'Mobil', 'Bus', 'Truk', 'Sepeda'], datasets: [{ data: @json(array_values($mix)), backgroundColor: ['#fb923c', '#38bdf8', '#facc15', '#a855f7', '#22c55e'], borderWidth: 0 }] },
  options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom' } } }
});
</script>
@endpush
