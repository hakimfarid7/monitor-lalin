<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ asset('img/logo.png') }}">
<title>@yield('title', 'Dashboard') · TrafficMonitor</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] } } } }</script>
@stack('head')
</head>
<body class="bg-[#eef3fb] text-slate-800 font-sans antialiased">
@php
$menu = [
  ['dashboard', 'Dashboard', 'M2.25 12l8.954-8.955a1.126 1.126 0 011.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25'],
  ['monitor', 'Monitoring CCTV', 'M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z'],
  ['map', 'Peta Kamera', 'M9 6.75V15m6-6v8.25m.503 3.498l4.875-2.437c.381-.19.622-.58.622-1.006V4.82c0-.836-.88-1.38-1.628-1.006l-3.869 1.934c-.317.159-.69.159-1.006 0L9.503 3.252a1.125 1.125 0 00-1.006 0L3.622 5.689C3.24 5.88 3 6.27 3 6.695V19.18c0 .836.88 1.38 1.628 1.006l3.869-1.934c.317-.159.69-.159 1.006 0l4.994 2.497c.317.158.69.158 1.006 0z'],
  ['history', 'Riwayat', 'M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z'],
  ['cameras.index', 'Kelola Kamera', 'M10.5 6h9.75M10.5 6a1.5 1.5 0 11-3 0m3 0a1.5 1.5 0 10-3 0M3.75 6H7.5m3 12h9.75m-9.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-3.75 0H7.5m9-6h3.75m-3.75 0a1.5 1.5 0 01-3 0m3 0a1.5 1.5 0 00-3 0m-9.75 0h9.75'],
  ['about', 'Tentang & Metode', 'M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z'],
];
@endphp
<div class="min-h-screen lg:flex">
  <div id="overlay" class="fixed inset-0 z-30 bg-black/40 hidden lg:hidden" onclick="toggleSide()"></div>
  <aside id="side" class="fixed inset-y-0 left-0 z-40 w-64 -translate-x-full lg:translate-x-0 transition-transform bg-gradient-to-b from-[#0a1f4d] to-[#0b3b94] text-blue-100 flex flex-col">
    <div class="px-4 py-4 border-b border-white/10"><div class="rounded-xl bg-white p-2"><img src="{{ asset('img/logo.png') }}" alt="TrafficMonitor" class="w-full h-auto"></div></div>
    <nav class="flex-1 px-3 py-4 space-y-1 overflow-y-auto">
      @foreach ($menu as [$route, $label, $icon])
        @php $active = request()->routeIs(\Illuminate\Support\Str::before($route, '.') . '*'); @endphp
        <a href="{{ route($route) }}" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition {{ $active ? 'bg-white text-blue-800 shadow' : 'hover:bg-white/10 hover:text-white' }}">
          <svg class="h-5 w-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.7"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"/></svg>
          {{ $label }}
        </a>
      @endforeach
    </nav>
    <div class="px-5 py-4 text-xs text-slate-500 border-t border-white/10">TrafficMonitor · {{ date('Y') }}</div>
  </aside>

  <div class="lg:ml-64 flex-1 min-w-0 flex flex-col">
    <header class="sticky top-0 z-20 bg-white/90 backdrop-blur border-b border-slate-200 px-4 sm:px-8 h-16 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <button class="lg:hidden p-2 -ml-2 rounded-lg hover:bg-slate-100" onclick="toggleSide()" aria-label="Buka menu">
          <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1 class="text-lg font-semibold">@yield('title', 'Dashboard')</h1>
      </div>
      <div class="text-sm text-slate-500 hidden sm:block">{{ now()->translatedFormat('l, d F Y') }}</div>
    </header>
    <main class="flex-1 p-4 sm:p-8">
      @if (session('ok'))
        <div class="mb-6 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 text-sm">{{ session('ok') }}</div>
      @endif
      @yield('content')
    </main>
  </div>
</div>
<script>
function toggleSide(){document.getElementById('side').classList.toggle('-translate-x-full');document.getElementById('overlay').classList.toggle('hidden')}
</script>
@stack('scripts')
</body>
</html>
