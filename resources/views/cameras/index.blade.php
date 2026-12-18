@extends('layouts.app')
@section('title', 'Kelola Kamera')
@section('content')
<div class="flex justify-between items-center mb-4">
  <p class="text-sm text-slate-500">{{ $cameras->count() }} kamera terdaftar</p>
  <a href="{{ route('cameras.create') }}" class="rounded-lg bg-blue-600 hover:bg-blue-500 text-white text-sm font-semibold px-4 py-2.5">+ Tambah kamera</a>
</div>
<div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-x-auto">
  <table class="w-full text-sm">
    <thead class="bg-slate-50 text-slate-500 text-left">
      <tr><th class="px-5 py-3">Nama</th><th class="px-5 py-3">Lokasi</th><th class="px-5 py-3">Koordinat</th><th class="px-5 py-3">Status terakhir</th><th class="px-5 py-3 text-right">Aksi</th></tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      @forelse ($cameras as $c)
        <tr>
          <td class="px-5 py-3 font-medium">{{ $c->name }} @unless($c->is_active)<span class="ml-1 text-xs text-slate-400">(nonaktif)</span>@endunless</td>
          <td class="px-5 py-3 text-slate-600">{{ $c->location ?: '-' }}</td>
          <td class="px-5 py-3 text-slate-500">{{ $c->latitude && $c->longitude ? $c->latitude . ', ' . $c->longitude : '-' }}</td>
          <td class="px-5 py-3">
            @if ($c->latestReading)
              <span class="text-xs font-semibold px-2.5 py-1 rounded-full text-white" style="background: {{ \App\Models\Reading::colorFor($c->latestReading->level) }}">{{ $c->latestReading->level }}</span>
            @else <span class="text-slate-400">-</span> @endif
          </td>
          <td class="px-5 py-3 text-right whitespace-nowrap">
            <a href="{{ route('cameras.edit', $c) }}" class="text-blue-600 hover:underline mr-3">Ubah</a>
            <form action="{{ route('cameras.destroy', $c) }}" method="post" class="inline" onsubmit="return confirm('Hapus kamera ini beserta riwayatnya?')">
              @csrf @method('DELETE')
              <button class="text-red-600 hover:underline">Hapus</button>
            </form>
          </td>
        </tr>
      @empty
        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada kamera.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
@endsection
