@extends('layouts.app')
@section('title', 'Analitik Jam Sibuk')
@push('head')<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1"></script>@endpush
@section('content')
@php
  use App\Models\Reading;
  $cards = [
    ['Jam tersibuk', $stats['busyHour'] ? $stats['busyHour'][0] : '-', $stats['busyHour'] ? 'rata-rata ' . $stats['busyHour'][1] . '%' : 'belum ada data'],
    ['Jam terlancar', $stats['calmHour'] ? $stats['calmHour'][0] : '-', $stats['calmHour'] ? 'rata-rata ' . $stats['calmHour'][1] . '%' : 'belum ada data'],
    ['Hari tersibuk', $stats['busyDay'] ? $stats['busyDay'][0] : '-', $stats['busyDay'] ? 'rata-rata ' . $stats['busyDay'][1] . '%' : 'belum ada data'],
    ['Data dianalisis', number_format($stats['samples'], 0, ',', '.'), $days . ' hari terakhir'],
  ];
@endphp

<form method="get" class="mb-6 flex flex-wrap items-center gap-3">
  <label class="text-sm text-slate-600">Kamera</label>
  <select name="camera" onchange="this.form.submit()" class="rounded-lg border-slate-300 border bg-white px-3 py-2 text-sm">
    <option value="">Semua kamera</option>
    @foreach ($cameras as $c)<option value="{{ $c->id }}" @selected($cid == $c->id)>{{ $c->name }}</option>@endforeach
  </select>
  <label class="text-sm text-slate-600 ml-2">Periode</label>
  <select name="days" onchange="this.form.submit()" class="rounded-lg border-slate-300 border bg-white px-3 py-2 text-sm">
    @foreach ([7, 14, 30] as $d)<option value="{{ $d }}" @selected($days == $d)>{{ $d }} hari terakhir</option>@endforeach
  </select>
</form>

<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
  @foreach ($cards as [$label, $value, $sub])
    <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
      <div class="text-sm text-slate-500">{{ $label }}</div>
      <div class="mt-2 text-2xl font-bold truncate">{{ $value }}</div>
      <div class="text-xs text-slate-400 mt-1">{{ $sub }}</div>
    </div>
  @endforeach
</div>

<div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200 mb-6">
  <h2 class="font-semibold">Peta panas kepadatan: hari × jam</h2>
  <p class="text-sm text-slate-500 mb-4">Rata-rata okupansi (%) tiap jam pada tiap hari. Semakin merah, semakin padat.</p>
  <div class="overflow-x-auto">
    <table class="text-xs border-separate" style="border-spacing: 2px">
      <thead>
        <tr>
          <th></th>
          @for ($h = 0; $h < 24; $h++)<th class="font-medium text-slate-400 px-1 min-w-[34px]">{{ sprintf('%02d', $h) }}</th>@endfor
        </tr>
      </thead>
      <tbody>
        @foreach ($heat as $d => $hours)
          <tr>
            <th class="text-left font-medium text-slate-600 pr-3 whitespace-nowrap">{{ $dayNames[$d] }}</th>
            @foreach ($hours as $h => $v)
              @if ($v === null)
                <td class="h-8 rounded bg-slate-100" title="{{ $dayNames[$d] }} {{ sprintf('%02d', $h) }}:00 · belum ada data"></td>
              @else
                <td class="h-8 rounded text-center text-white font-semibold" style="background: {{ Reading::colorFor(Reading::levelFor($v)) }}" title="{{ $dayNames[$d] }} {{ sprintf('%02d', $h) }}:00 · {{ $v }}% ({{ Reading::levelFor($v) }})">{{ round($v) }}</td>
              @endif
            @endforeach
          </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="mt-4 flex flex-wrap gap-4 text-xs text-slate-600">
    @foreach (['Lancar', 'Ramai lancar', 'Padat', 'Macet'] as $l)
      <span class="flex items-center gap-2"><i class="inline-block h-3 w-3 rounded" style="background: {{ Reading::colorFor($l) }}"></i>{{ $l }}</span>
    @endforeach
    <span class="flex items-center gap-2"><i class="inline-block h-3 w-3 rounded bg-slate-100 border border-slate-200"></i>Belum ada data</span>
  </div>
</div>

<div class="grid xl:grid-cols-2 gap-6">
  <div class="bg-white rounded-2xl p-5 shadow-sm border border-slate-200">
    <h2 class="font-semibold mb-4">Pola harian per kamera</h2>
    <div class="h-72"><canvas id="compare"></canvas></div>
    @if (count($series) === 0)<p class="text-sm text-slate-400 text-center mt-2">Belum ada data.</p>@endif
  </div>

  <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-x-auto">
    <div class="p-5 pb-2"><h2 class="font-semibold">Peringkat kamera terpadat</h2></div>
    <table class="w-full text-sm">
      <thead class="bg-slate-50 text-slate-500 text-left">
        <tr><th class="px-5 py-3">#</th><th class="px-5 py-3">Kamera</th><th class="px-5 py-3">Rata-rata</th><th class="px-5 py-3">Puncak</th><th class="px-5 py-3">Waktu padat</th></tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        @forelse ($ranking as $i => $r)
          <tr>
            <td class="px-5 py-3 text-slate-400">{{ $i + 1 }}</td>
            <td class="px-5 py-3"><div class="font-medium">{{ $r['name'] }}</div><div class="text-xs text-slate-400">{{ $r['location'] ?: '-' }}</div></td>
            <td class="px-5 py-3"><span class="text-xs font-semibold px-2.5 py-1 rounded-full text-white" style="background: {{ Reading::colorFor(Reading::levelFor($r['avg'])) }}">{{ $r['avg'] }}%</span></td>
            <td class="px-5 py-3 whitespace-nowrap">{{ $r['peak_hour'] }} <span class="text-slate-400">({{ $r['peak_val'] }}%)</span></td>
            <td class="px-5 py-3">{{ $r['dense_pct'] }}%</td>
          </tr>
        @empty
          <tr><td colspan="5" class="px-5 py-10 text-center text-slate-400">Belum ada data pengukuran.</td></tr>
        @endforelse
      </tbody>
    </table>
    <p class="px-5 py-3 text-xs text-slate-400">Waktu padat = persentase pengukuran dengan okupansi 30% ke atas (status Padat atau Macet).</p>
  </div>
</div>
@endsection
@push('scripts')
<script>
const palette = ['#2563eb', '#ea580c', '#16a34a', '#a855f7', '#dc2626', '#0891b2', '#ca8a04', '#db2777'];
const series = @json($series);
if (series.length) {
  new Chart(document.getElementById('compare'), {
    type: 'line',
    data: {
      labels: @json($labels),
      datasets: series.map((s, i) => ({
        label: s.name, data: s.data, borderColor: palette[i % palette.length],
        backgroundColor: palette[i % palette.length], tension: .35, pointRadius: 0, borderWidth: 2, spanGaps: true,
      })),
    },
    options: {
      maintainAspectRatio: false,
      interaction: { mode: 'index', intersect: false },
      scales: { y: { min: 0, max: 100, title: { display: true, text: 'Okupansi (%)' } } },
      plugins: { legend: { position: 'bottom' } },
    },
  });
}
</script>
@endpush
