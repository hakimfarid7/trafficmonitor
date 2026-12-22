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

    public function welcome()
    {
        $cameras = Camera::with('latestReading')->get();
        $levels = $cameras->map(fn ($c) => $c->latestReading?->occupancy)->filter(fn ($v) => $v !== null);

        return view('welcome', [
            'cameraCount' => $cameras->count(),
            'todayCount' => Reading::whereDate('created_at', today())->count(),
            'avgNow' => $levels->isEmpty() ? null : round($levels->avg(), 1),
        ]);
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

    public function analytics(Request $request)
    {
        $days = in_array($request->integer('days'), [7, 14, 30]) ? $request->integer('days') : 14;
        $cid = $request->integer('camera');
        $cameras = Camera::orderBy('name')->get();

        $rows = Reading::select('camera_id', 'occupancy', 'created_at')
            ->where('created_at', '>=', now()->subDays($days))
            ->get();
        $heatRows = $cid ? $rows->where('camera_id', $cid) : $rows;

        // Heatmap hari (1=Senin..7=Minggu) x jam (0..23)
        $heat = array_fill(1, 7, array_fill(0, 24, null));
        foreach ($heatRows->groupBy(fn ($r) => $r->created_at->dayOfWeekIso . '-' . $r->created_at->hour) as $key => $g) {
            [$d, $h] = explode('-', $key);
            $heat[(int) $d][(int) $h] = round($g->avg('occupancy'), 1);
        }

        $byHour = $heatRows->groupBy(fn ($r) => $r->created_at->hour)->map(fn ($g) => round($g->avg('occupancy'), 1));
        $byDay = $heatRows->groupBy(fn ($r) => $r->created_at->dayOfWeekIso)->map(fn ($g) => round($g->avg('occupancy'), 1));
        $dayNames = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

        $busyHour = $byHour->sortDesc()->keys()->first();
        $calmHour = $byHour->sort()->keys()->first();
        $busyDay = $byDay->sortDesc()->keys()->first();
        $stats = [
            'busyHour' => $busyHour === null ? null : [sprintf('%02d:00', $busyHour), $byHour[$busyHour]],
            'calmHour' => $calmHour === null ? null : [sprintf('%02d:00', $calmHour), $byHour[$calmHour]],
            'busyDay' => $busyDay === null ? null : [$dayNames[$busyDay], $byDay[$busyDay]],
            'samples' => $heatRows->count(),
        ];

        // Peringkat kamera
        $ranking = $cameras->map(function ($c) use ($rows) {
            $g = $rows->where('camera_id', $c->id);
            if ($g->isEmpty()) {
                return null;
            }
            $hours = $g->groupBy(fn ($r) => $r->created_at->hour)->map(fn ($x) => $x->avg('occupancy'));
            $peak = $hours->sortDesc()->keys()->first();

            return [
                'name' => $c->name,
                'location' => $c->location,
                'avg' => round($g->avg('occupancy'), 1),
                'peak_hour' => sprintf('%02d:00', $peak),
                'peak_val' => round($hours[$peak], 1),
                'dense_pct' => (int) round($g->filter(fn ($r) => $r->occupancy >= 30)->count() / $g->count() * 100),
                'samples' => $g->count(),
            ];
        })->filter()->sortByDesc('avg')->values();

        // Perbandingan pola harian antar kamera
        $labels = collect(range(0, 23))->map(fn ($h) => sprintf('%02d:00', $h));
        $series = $cameras->map(function ($c) use ($rows, $labels) {
            $g = $rows->where('camera_id', $c->id)->groupBy(fn ($r) => $r->created_at->hour);

            return [
                'name' => $c->name,
                'data' => collect(range(0, 23))->map(fn ($h) => isset($g[$h]) ? round($g[$h]->avg('occupancy'), 1) : null)->all(),
            ];
        })->filter(fn ($s) => collect($s['data'])->filter(fn ($v) => $v !== null)->isNotEmpty())->values();

        return view('analytics', compact('cameras', 'cid', 'days', 'heat', 'dayNames', 'stats', 'ranking', 'labels', 'series'));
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
