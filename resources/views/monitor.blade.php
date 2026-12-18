@extends('layouts.app')
@section('title', 'Monitoring CCTV')
@section('content')
<div class="grid xl:grid-cols-3 gap-6">
  <div class="xl:col-span-2 space-y-4">
    <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-200">
      <canvas id="view" width="640" height="360" class="w-full rounded-xl bg-blue-950 cursor-crosshair" style="aspect-ratio:16/9"></canvas>
      <div class="flex flex-wrap gap-2 mt-3">
        <button id="bDemo" class="rounded-lg bg-blue-700 text-white text-sm px-4 py-2 hover:bg-blue-600">Demo simulasi</button>
        <label class="rounded-lg border border-slate-300 text-sm px-4 py-2 cursor-pointer hover:bg-blue-50">Unggah video<input id="file" type="file" accept="video/*" class="hidden"></label>
        <button id="bShare" class="rounded-lg border border-slate-300 text-sm px-4 py-2 hover:bg-blue-50">Bagikan layar/tab</button>
        <button id="bRoi" class="rounded-lg border border-slate-300 text-sm px-4 py-2 hover:bg-blue-50">Reset area pantau</button>
        <button id="bBg" class="rounded-lg border border-slate-300 text-sm px-4 py-2 hover:bg-blue-50">Reset latar</button>
      </div>
      <p class="text-xs text-slate-500 mt-3">Seret pada gambar untuk menggambar area pantau (garis putus-putus biru) di badan jalan. Untuk CCTV web, buka halamannya di tab lain lalu pakai &ldquo;Bagikan layar/tab&rdquo;. Demo simulasi selalu memakai mode gerakan.</p>
      <p id="msg" class="text-xs text-blue-700 mt-1"></p>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
      <h2 class="font-semibold mb-3">Mesin deteksi</h2>
      <div class="grid sm:grid-cols-2 gap-3 text-sm">
        <label class="flex flex-col gap-1"><span class="text-slate-600">Mode</span>
          <select id="engine" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="motion">Cepat: berbasis gerakan (tanpa jenis kendaraan)</option>
            <option value="ai">Deteksi AI: motor, mobil, bus, truk, sepeda</option>
          </select></label>
        <label class="flex flex-col gap-1"><span class="text-slate-600">Model AI</span>
          <select id="model" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="lite_mobilenet_v2">Ringan (lebih cepat)</option>
            <option value="mobilenet_v2">Akurat (lebih berat)</option>
          </select></label>
      </div>
      <h2 class="font-semibold mt-5 mb-3">Parameter</h2>
      <div class="grid sm:grid-cols-2 gap-x-8 gap-y-3 text-sm">
        @foreach ([['conf','Keyakinan AI min. (%)',20,90,40],['th','Sensitivitas gerakan',10,70,28],['lr','Adaptasi latar',1,30,4],['ms','Ukuran min. objek',2,60,12],['dd','Demo: kepadatan',1,10,4]] as [$id,$lb,$mn,$mx,$df])
          <label class="flex items-center gap-3"><span class="w-40 text-slate-600">{{ $lb }}</span><input id="{{ $id }}" type="range" min="{{ $mn }}" max="{{ $mx }}" value="{{ $df }}" class="flex-1 accent-blue-600"><output id="{{ $id }}O" class="w-6 text-right text-slate-500">{{ $df }}</output></label>
        @endforeach
      </div>
      <p class="text-xs text-slate-500 mt-3">Mode AI memuat model dari internet saat pertama dipakai (TensorFlow.js + COCO-SSD). Akurasi turun untuk kendaraan yang sangat kecil di gambar, malam hari, atau kamera yang terlalu tinggi.</p>
    </div>
  </div>

  <div class="space-y-4">
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
      <div class="text-sm text-slate-500">Status saat ini</div>
      <div id="lvl" class="text-3xl font-bold mt-1 text-slate-400">Menunggu sumber</div>
      <div class="h-3 rounded-full bg-slate-200 mt-3 overflow-hidden"><div id="fill" class="h-full w-0 transition-all"></div></div>
      <div class="grid grid-cols-3 gap-3 mt-4 text-center">
        <div class="rounded-xl bg-blue-50 p-3"><div id="occ" class="text-xl font-bold text-blue-900">0</div><div class="text-xs text-slate-500">% okupansi</div></div>
        <div class="rounded-xl bg-blue-50 p-3"><div id="cnt" class="text-xl font-bold text-blue-900">0</div><div class="text-xs text-slate-500">kendaraan</div></div>
        <div class="rounded-xl bg-blue-50 p-3"><div id="fps" class="text-xl font-bold text-blue-900">0</div><div class="text-xs text-slate-500">FPS</div></div>
      </div>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
      <h2 class="font-semibold mb-3">Jenis kendaraan di area pantau</h2>
      <div class="grid grid-cols-2 gap-3 text-sm">
        @foreach ([['motor','Motor','#fb923c'],['car','Mobil','#38bdf8'],['bus','Bus','#facc15'],['truck','Truk','#a855f7'],['bicycle','Sepeda','#22c55e']] as [$k,$lb,$col])
          <div class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2.5">
            <span class="flex items-center gap-2"><i class="inline-block h-3 w-3 rounded-full" style="background: {{ $col }}"></i>{{ $lb }}</span>
            <b id="t_{{ $k }}" class="text-blue-900">-</b>
          </div>
        @endforeach
      </div>
      <p id="typeHint" class="text-xs text-slate-500 mt-3">Aktifkan &ldquo;Deteksi AI&rdquo; dan putar video nyata untuk melihat jumlah per jenis.</p>
    </div>

    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
      <h2 class="font-semibold mb-3">Simpan ke riwayat</h2>
      @if ($cameras->isEmpty())
        <p class="text-sm text-slate-500">Belum ada kamera. <a class="text-blue-600 underline" href="{{ route('cameras.create') }}">Tambah kamera</a> dulu untuk menyimpan hasil.</p>
      @else
        <select id="camera" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm mb-3">
          @foreach ($cameras as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
        </select>
        <label class="flex items-center gap-2 text-sm mb-3"><input id="auto" type="checkbox"> Simpan otomatis tiap
          <select id="every" class="rounded border border-slate-300 px-2 py-1 text-sm"><option value="10">10</option><option value="30" selected>30</option><option value="60">60</option></select> detik</label>
        <button id="bSave" class="w-full rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold py-2.5">Simpan sekarang</button>
        <p id="saved" class="text-xs text-emerald-700 mt-2"></p>
      @endif
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script src="{{ asset('js/analyzer.js') }}"></script>
<script>
const $ = id => document.getElementById(id);
const colors = { 'Lancar': '#16a34a', 'Ramai lancar': '#ca8a04', 'Padat': '#ea580c', 'Macet': '#dc2626' };
const levelOf = o => o < 12 ? 'Lancar' : o < 30 ? 'Ramai lancar' : o < 50 ? 'Padat' : 'Macet';
const kinds = ['motor', 'car', 'bus', 'truck', 'bicycle'];
['conf', 'th', 'lr', 'ms', 'dd'].forEach(i => $(i).oninput = () => $(i + 'O').textContent = $(i).value);

let last = null;
const az = TrafficAnalyzer($('view'),
  () => ({ conf: $('conf').value, th: $('th').value, lr: $('lr').value, ms: $('ms').value, dd: $('dd').value }),
  r => {
    last = r;
    const L = levelOf(r.occ), c = colors[L];
    $('lvl').textContent = L; $('lvl').style.color = c;
    $('fill').style.width = Math.min(100, r.occ * 1.5) + '%'; $('fill').style.background = c;
    $('occ').textContent = r.occ.toFixed(1); $('cnt').textContent = r.cnt; $('fps').textContent = r.fps.toFixed(0);
    kinds.forEach(k => $('t_' + k).textContent = r.types ? r.types[k] : '-');
    $('typeHint').style.display = r.types ? 'none' : '';
  },
  t => $('msg').textContent = t);

$('bDemo').onclick = () => { $('msg').textContent = ''; az.demo(); };
$('file').onchange = e => { if (e.target.files[0]) { $('msg').textContent = ''; az.file(e.target.files[0]); } };
$('bShare').onclick = () => az.screen().then(() => $('msg').textContent = '').catch(e => $('msg').textContent = e.message || 'Bagikan layar dibatalkan');
$('bRoi').onclick = () => az.resetRoi();
$('bBg').onclick = () => az.resetBg();

function applyEngine() {
  const ai = $('engine').value === 'ai';
  az.useAI(ai, $('model').value).catch(e => { $('msg').textContent = 'Gagal memuat model AI: ' + (e.message || e) + ' (butuh koneksi internet).'; $('engine').value = 'motion'; });
}
$('engine').onchange = applyEngine;
$('model').onchange = () => { if ($('engine').value === 'ai') applyEngine(); };

async function save() {
  if (!last || !$('camera')) return;
  const body = { camera_id: $('camera').value, occupancy: +last.occ.toFixed(1), vehicle_count: last.cnt };
  if (last.types) Object.assign(body, { count_motor: last.types.motor, count_car: last.types.car, count_bus: last.types.bus, count_truck: last.types.truck, count_bicycle: last.types.bicycle });
  try {
    const res = await fetch(@json(route('readings.store')), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
      body: JSON.stringify(body)
    });
    if (!res.ok) throw new Error();
    $('saved').className = 'text-xs text-emerald-700 mt-2';
    $('saved').textContent = 'Tersimpan ' + new Date().toLocaleTimeString('id-ID');
  } catch (e) { $('saved').className = 'text-xs text-red-600 mt-2'; $('saved').textContent = 'Gagal menyimpan.'; }
}
if ($('bSave')) {
  $('bSave').onclick = save;
  let timer = null;
  const arm = () => { clearInterval(timer); if ($('auto').checked) timer = setInterval(save, +$('every').value * 1000); };
  $('auto').onchange = arm; $('every').onchange = arm;
}
</script>
@endpush
