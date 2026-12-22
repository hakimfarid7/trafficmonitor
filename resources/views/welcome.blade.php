<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" href="{{ asset('img/logo.png') }}">
<title>Selamat Datang · TrafficMonitor</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.tailwindcss.com"></script>
<script>tailwind.config = { theme: { extend: { fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] } } } }</script>
</head>
<body class="font-sans antialiased text-white min-h-screen" style="background: linear-gradient(160deg,#0a1f4d 0%,#0b3b94 55%,#1d4ed8 100%)">
@php
  use App\Models\Reading;
  $avgLevel = $avgNow !== null ? Reading::levelFor($avgNow) : null;
  $features = [
    ['Monitoring CCTV', 'Analisis kepadatan langsung dari video CCTV, unggahan file, atau tab browser.', 'monitor'],
    ['Deteksi AI', 'Hitung motor, mobil, bus, truk, dan sepeda di dalam area pantau.', 'monitor'],
    ['Analitik Jam Sibuk', 'Peta panas hari × jam dan perbandingan pola antar kamera.', 'analytics'],
    ['Riwayat', 'Telusuri seluruh pengukuran yang tersimpan, lengkap dengan grafik per jam.', 'history'],
  ];
@endphp
<main class="max-w-6xl mx-auto px-5 sm:px-8 py-10 sm:py-16 min-h-screen flex flex-col">
  <div class="flex-1 grid lg:grid-cols-2 gap-10 items-center">
    <section>
      <div class="inline-block rounded-2xl bg-white p-3 shadow-lg w-56 sm:w-64"><img src="{{ asset('img/logo.png') }}" alt="TrafficMonitor" class="w-full h-auto"></div>
      <p id="greet" class="mt-8 text-blue-200 font-medium">Selamat datang</p>
      <h1 class="mt-2 text-3xl sm:text-5xl font-extrabold leading-tight">Pantau kepadatan lalu lintas kota, lebih cepat dan jelas.</h1>
      <p class="mt-4 text-blue-100 leading-relaxed max-w-xl">TrafficMonitor menaksir kepadatan dari citra CCTV memakai computer vision, lalu menyimpan dan menyajikannya dalam dashboard, analitik, dan riwayat.</p>
      <div class="mt-8 flex flex-wrap gap-3">
        <a href="{{ route('dashboard') }}" class="rounded-xl bg-white text-blue-800 font-semibold px-6 py-3 shadow hover:bg-blue-50 transition">Masuk ke Dashboard</a>
        <a href="{{ route('monitor') }}" class="rounded-xl border border-white/40 text-white font-semibold px-6 py-3 hover:bg-white/10 transition">Mulai Monitoring</a>
      </div>
      <div class="mt-10 grid grid-cols-3 gap-3 max-w-xl">
        <div class="rounded-xl bg-white/10 border border-white/15 p-4">
          <div class="text-2xl font-bold">{{ $cameraCount }}</div>
          <div class="text-xs text-blue-200 mt-1">Kamera terdaftar</div>
        </div>
        <div class="rounded-xl bg-white/10 border border-white/15 p-4">
          <div class="text-2xl font-bold">{{ $todayCount }}</div>
          <div class="text-xs text-blue-200 mt-1">Pengukuran hari ini</div>
        </div>
        <div class="rounded-xl bg-white/10 border border-white/15 p-4">
          @if ($avgNow !== null)
            <div class="text-2xl font-bold">{{ $avgNow }}%</div>
            <div class="text-xs mt-1 flex items-center gap-1.5 text-blue-200"><i class="inline-block h-2 w-2 rounded-full" style="background: {{ Reading::colorFor($avgLevel) }}"></i>{{ $avgLevel }}</div>
          @else
            <div class="text-2xl font-bold">-</div>
            <div class="text-xs text-blue-200 mt-1">Belum ada data</div>
          @endif
        </div>
      </div>
    </section>

    <section class="grid sm:grid-cols-2 gap-4">
      @foreach ($features as [$title, $desc, $route])
        <a href="{{ route($route) }}" class="group rounded-2xl bg-white/10 border border-white/15 p-5 hover:bg-white/15 transition">
          <div class="font-semibold">{{ $title }}</div>
          <p class="mt-2 text-sm text-blue-100 leading-relaxed">{{ $desc }}</p>
          <div class="mt-3 text-sm font-medium text-blue-200 group-hover:text-white">Buka &rarr;</div>
        </a>
      @endforeach
    </section>
  </div>
  <footer class="mt-12 text-xs text-blue-300">TrafficMonitor · {{ date('Y') }} · Video tidak disimpan di server, hanya angka hasil pengukuran.</footer>
</main>
<script>
(function () {
  var h = new Date().getHours();
  var s = h < 4 ? 'Selamat malam' : h < 11 ? 'Selamat pagi' : h < 15 ? 'Selamat siang' : h < 18 ? 'Selamat sore' : 'Selamat malam';
  document.getElementById('greet').textContent = s + ', selamat datang di TrafficMonitor';
})();
</script>
</body>
</html>
