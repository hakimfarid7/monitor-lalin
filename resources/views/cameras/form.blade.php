@extends('layouts.app')
@section('title', $camera->exists ? 'Ubah Kamera' : 'Tambah Kamera')
@section('content')
@php
  $fields = [
    ['name', 'Nama kamera', 'text', 'mis. Simpang Tugu'],
    ['location', 'Lokasi / nama jalan', 'text', ''],
    ['latitude', 'Latitude', 'text', 'mis. -5.4295'],
    ['longitude', 'Longitude', 'text', 'mis. 105.2610'],
    ['source_url', 'URL sumber (opsional, catatan saja)', 'text', 'https://...'],
  ];
@endphp
<form method="post" action="{{ $camera->exists ? route('cameras.update', $camera) : route('cameras.store') }}" class="max-w-xl bg-white rounded-2xl p-6 shadow-sm border border-slate-200 space-y-4">
  @csrf
  @if ($camera->exists) @method('PUT') @endif
  @foreach ($fields as [$name, $label, $type, $ph])
    <div>
      <label class="block text-sm font-medium mb-1" for="{{ $name }}">{{ $label }}</label>
      <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" placeholder="{{ $ph }}" value="{{ old($name, $camera->$name) }}" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500">
      @error($name)<p class="text-xs text-red-600 mt-1">{{ $message }}</p>@enderror
    </div>
  @endforeach
  <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $camera->is_active))> Kamera aktif</label>
  <div class="flex gap-3 pt-2">
    <button class="rounded-lg bg-blue-700 text-white text-sm font-medium px-5 py-2.5 hover:bg-blue-600">Simpan</button>
    <a href="{{ route('cameras.index') }}" class="rounded-lg border border-slate-300 text-sm px-5 py-2.5 hover:bg-slate-50">Batal</a>
  </div>
</form>
@endsection
