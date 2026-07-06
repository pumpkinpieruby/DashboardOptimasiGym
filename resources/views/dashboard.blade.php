@extends('layouts.app')
@section('title', 'Dashboard Optimasi Gym Kampus')

@section('content')

@php
$slotToTime = fn($slot) => sprintf('%02d:%02d',
    $startHour + intdiv($slot * $slotMinutes, 60),
    ($slot * $slotMinutes) % 60
);

$statusLabel = [
    'Member Umum'         => ['MU', 'badge-m'],
    'Member Pelajar'      => ['MP', 'badge-p'],
    'Non Member Umum'     => ['NU', 'badge-nu'],
    'Non Member Pelajar'  => ['NP', 'badge-np'],
];

$workoutColors = [
    'Cardio'   => '#3b82f6',
    'Strength' => '#f59e0b',
    'Yoga'     => '#10b981',
    'HIIT'     => '#ef4444',
];

$cvBaseline = $latestRun?->baseline_evaluation['per_category_cv'] ?? [];
$cvPso      = $latestRun?->pso_evaluation['per_category_cv'] ?? [];
$baseEval   = $latestRun?->baseline_evaluation ?? [];
$psoEval    = $latestRun?->pso_evaluation ?? [];
@endphp

{{-- ═══════════════════════════════════════════════════════════
     KPI CARDS
═══════════════════════════════════════════════════════════ --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">

    <div class="card p-4">
        <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Total Member</p>
        <p class="text-3xl font-bold text-slate-900 mt-1">{{ number_format($totalMembers) }}</p>
        <p class="text-xs text-slate-400 mt-1">orang unik terdaftar</p>
    </div>

    <div class="card p-4">
        <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Rata-rata Kunjungan</p>
        <p class="text-3xl font-bold text-blue-600 mt-1">{{ number_format($avgVisitsPerDay, 1) }}</p>
        <p class="text-xs text-slate-400 mt-1">kunjungan / hari</p>
    </div>

    <div class="card p-4">
        <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Konflik Setelah PSO</p>
        @if($latestRun)
            <p class="text-3xl font-bold text-emerald-600 mt-1">{{ $psoEval['total_conflict'] ?? '–' }}</p>
            <p class="text-xs text-slate-400 mt-1">dari {{ $baseEval['total_conflict'] ?? '–' }} (manual)</p>
        @else
            <p class="text-3xl font-bold text-slate-300 mt-1">–</p>
            <p class="text-xs text-slate-400 mt-1">belum dijalankan</p>
        @endif
    </div>

    <div class="card p-4">
        <p class="text-xs font-medium text-slate-500 uppercase tracking-wide">Perlu Unit Tambahan</p>
        @if($latestRun)
            <p class="text-3xl font-bold text-amber-500 mt-1">{{ count($unitRecommendations) }}</p>
            <p class="text-xs text-slate-400 mt-1">kategori alat</p>
        @else
            <p class="text-3xl font-bold text-slate-300 mt-1">–</p>
            <p class="text-xs text-slate-400 mt-1">belum dijalankan</p>
        @endif
    </div>

</div>

{{-- ═══════════════════════════════════════════════════════════
     TAB NAVIGATION
═══════════════════════════════════════════════════════════ --}}
<div x-data="{ tab: 'member' }" class="space-y-6">

    {{-- Tab Bar --}}
    <div class="bg-white border border-slate-200 rounded-xl overflow-hidden">
        <div class="flex border-b border-slate-200 overflow-x-auto">
            @foreach([
                ['member',   'Data Member',     'M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z M15 11a3 3 0 11-6 0 3 3 0 016 0z'],
                ['alat',     'Inventaris Alat', 'M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10'],
                ['optimasi', 'Hasil Optimasi',  'M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z'],
                ['jadwal',   'Jadwal Alat',     'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
            ] as [$key, $label, $icon])
                <button @click="tab = '{{ $key }}'"
                    class="flex items-center gap-2 px-5 py-3.5 text-sm whitespace-nowrap transition-colors"
                    :class="tab === '{{ $key }}' ? 'tab-active bg-blue-50' : 'tab-inactive'">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="{{ $icon }}"/></svg>
                    {{ $label }}
                </button>
            @endforeach
        </div>

        {{-- ─── TAB: DATA MEMBER ─────────────────────────────────────── --}}
        <div x-show="tab === 'member'" x-transition.opacity class="p-6">
            <div class="grid md:grid-cols-3 gap-6">

                {{-- Donut: distribusi tipe --}}
                <div>
                    <h3 class="text-sm font-semibold text-slate-700 mb-4">Distribusi Tipe Pengguna</h3>
                    <div class="relative h-48">
                        <canvas id="chartDonut"></canvas>
                    </div>
                    <div class="mt-4 space-y-1.5">
                        @foreach($membersByStatus as $status => $count)
                            @php [$badge, $cls] = $statusLabel[$status] ?? [$status, 'bg-slate-100 text-slate-600']; @endphp
                            <div class="flex items-center justify-between text-sm">
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-bold px-1.5 py-0.5 rounded {{ $cls }}">{{ $badge }}</span>
                                    <span class="text-slate-600">{{ $status }}</span>
                                </div>
                                <span class="font-semibold text-slate-800">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Line chart: kunjungan harian --}}
                <div class="md:col-span-2">
                    <h3 class="text-sm font-semibold text-slate-700 mb-4">Kunjungan Harian</h3>
                    <div class="h-48">
                        <canvas id="chartDailyVisits"></canvas>
                    </div>
                    <div class="mt-4 grid grid-cols-3 gap-3">
                        <div class="bg-slate-50 rounded-lg p-3 text-center">
                            <p class="text-lg font-bold text-slate-800">{{ number_format($totalVisits) }}</p>
                            <p class="text-xs text-slate-500">Total kunjungan</p>
                        </div>
                        <div class="bg-slate-50 rounded-lg p-3 text-center">
                            <p class="text-lg font-bold text-blue-600">{{ $dailyVisits->max('total') ?? '–' }}</p>
                            <p class="text-xs text-slate-500">Kunjungan terbanyak</p>
                        </div>
                        <div class="bg-slate-50 rounded-lg p-3 text-center">
                            <p class="text-lg font-bold text-slate-800">{{ $dailyVisits->min('total') ?? '–' }}</p>
                            <p class="text-xs text-slate-500">Kunjungan tersedikit</p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Revenue table --}}
            @if($revenueByMonth->count())
            <div class="mt-6">
                <h3 class="text-sm font-semibold text-slate-700 mb-3">Pembayaran Member Bulanan per Periode</h3>
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-slate-500 text-xs uppercase">
                            <tr>
                                <th class="text-left px-4 py-2 rounded-l-lg">Periode</th>
                                <th class="text-right px-4 py-2">Jumlah Pembayaran</th>
                                <th class="text-right px-4 py-2 rounded-r-lg">Total Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($revenueByMonth as $row)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="px-4 py-2.5 font-medium">{{ $row->bulan_periode }}</td>
                                <td class="px-4 py-2.5 text-right text-slate-600">{{ $row->n_pembayaran }} transaksi</td>
                                <td class="px-4 py-2.5 text-right font-semibold text-slate-800">Rp {{ number_format($row->total_revenue, 0, ',', '.') }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif
        </div>

        {{-- ─── TAB: INVENTARIS ALAT ────────────────────────────────── --}}
        <div x-show="tab === 'alat'" x-transition.opacity x-cloak class="p-6">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-slate-700">Kategori Alat &amp; Jumlah Unit</h3>
                <span class="text-sm text-slate-500">Total: <strong class="text-slate-800">{{ $totalUnits }} unit</strong> dalam {{ $categories->count() }} kategori</span>
            </div>

            <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
                @foreach($categories as $cat)
                @php
                    $workoutType = $cat->parent_workout_type;
                    $dotColor = match($workoutType) {
                        'Cardio' => 'bg-blue-500',
                        'Strength' => 'bg-amber-500',
                        'Yoga' => 'bg-emerald-500',
                        'HIIT' => 'bg-red-500',
                        default => 'bg-slate-400'
                    };
                    $bgColor = match($workoutType) {
                        'Cardio' => 'bg-blue-50 border-blue-100',
                        'Strength' => 'bg-amber-50 border-amber-100',
                        'Yoga' => 'bg-emerald-50 border-emerald-100',
                        'HIIT' => 'bg-red-50 border-red-100',
                        default => 'bg-slate-50 border-slate-100'
                    };
                    $unitFillPct = $cat->jumlah_unit > 0 ? min(100, ($cat->jumlah_unit / $totalUnits) * 100 * 3) : 0;
                @endphp
                <div class="border rounded-xl p-4 {{ $bgColor }}">
                    <div class="flex items-start justify-between gap-2 mb-3">
                        <div>
                            <p class="font-semibold text-slate-800 text-sm">{{ $cat->category_name }}</p>
                            <div class="flex items-center gap-1.5 mt-0.5">
                                <span class="w-2 h-2 rounded-full {{ $dotColor }}"></span>
                                <span class="text-xs text-slate-500">{{ $workoutType }}</span>
                            </div>
                        </div>
                        <span class="text-2xl font-bold text-slate-800">{{ $cat->jumlah_unit }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="flex-1 bg-white bg-opacity-60 rounded-full h-1.5">
                            <div class="h-1.5 rounded-full {{ $dotColor }}" style="width: {{ $unitFillPct }}%; opacity: 0.7"></div>
                        </div>
                        <span class="text-xs text-slate-500 whitespace-nowrap">{{ $cat->jumlah_unit }} unit</span>
                    </div>
                    <p class="text-xs text-slate-400 mt-2">Durasi ×{{ $cat->duration_scale }} &middot; Bobot permintaan: {{ number_format($cat->demand_weight * 100, 1) }}%</p>
                </div>
                @endforeach
            </div>
        </div>

        {{-- ─── TAB: HASIL OPTIMASI ─────────────────────────────────── --}}
        <div x-show="tab === 'optimasi'" x-transition.opacity x-cloak class="p-6">
            @if(!$latestRun)
                <div class="text-center py-16 text-slate-400">
                    <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
                    <p class="text-sm">Belum ada hasil optimasi. Klik <strong>Jalankan Optimasi</strong> di atas.</p>
                </div>
            @else
                {{-- Ringkasan angka --}}
                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-6">
                    @foreach([
                        ['Konflik (Baseline)', $baseEval['total_conflict'] ?? '–', 'text-red-500'],
                        ['Konflik (PSO)',       $psoEval['total_conflict'] ?? '–',  'text-emerald-600'],
                        ['Rata-rata Geser (Baseline)', ($baseEval['avg_abs_shift_minutes'] ?? '–').'m', 'text-slate-700'],
                        ['Rata-rata Geser (PSO)',       ($psoEval['avg_abs_shift_minutes'] ?? '–').'m',  'text-blue-600'],
                    ] as [$label, $val, $cls])
                    <div class="bg-slate-50 rounded-xl p-4 text-center">
                        <p class="text-2xl font-bold {{ $cls }}">{{ $val }}</p>
                        <p class="text-xs text-slate-500 mt-1">{{ $label }}</p>
                    </div>
                    @endforeach
                </div>

                {{-- Rekomendasi unit tambahan --}}
                @if(count($unitRecommendations))
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-4 mb-6">
                    <p class="text-sm font-semibold text-amber-800 mb-2 flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Kategori yang Membutuhkan Unit Tambahan
                    </p>
                    <div class="grid sm:grid-cols-{{ min(count($unitRecommendations), 3) }} gap-2">
                        @foreach($unitRecommendations as $rec)
                        <div class="bg-white rounded-lg p-3 border border-amber-100">
                            <p class="font-semibold text-slate-800 text-sm">{{ $rec['category'] }}</p>
                            <p class="text-xs text-amber-700 mt-0.5">{{ $rec['sesi_tidak_tertampung'] }} sesi tidak tertampung</p>
                            <p class="text-xs text-slate-500">Saat ini: {{ $rec['unit_saat_ini'] }} unit</p>
                        </div>
                        @endforeach
                    </div>
                </div>
                @endif

                {{-- Chart: CV comparison + Shift comparison --}}
                <div class="grid md:grid-cols-2 gap-6 mb-6">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-700 mb-3">Keseimbangan Pemakaian Unit (CV)</h3>
                        <p class="text-xs text-slate-400 mb-3">Lebih kecil = lebih merata</p>
                        <div class="h-52"><canvas id="chartCV"></canvas></div>
                    </div>
                    <div>
                        <h3 class="text-sm font-semibold text-slate-700 mb-3">Rata-rata Geser Waktu per Kategori</h3>
                        <p class="text-xs text-slate-400 mb-3">Dalam menit dari waktu yang diminta</p>
                        <div class="h-52"><canvas id="chartShift"></canvas></div>
                    </div>
                </div>

                {{-- Chart: Konvergensi PSO --}}
                <div>
                    <h3 class="text-sm font-semibold text-slate-700 mb-1">Kurva Konvergensi PSO</h3>
                    <p class="text-xs text-slate-400 mb-3">Nilai fitness terbaik (gbest) sepanjang 150 iterasi</p>
                    <div class="h-40"><canvas id="chartConvergence"></canvas></div>
                </div>

                <p class="text-xs text-slate-400 mt-4">
                    Run terakhir: {{ $latestRun->created_at->format('d M Y, H:i') }} &middot;
                    {{ $latestRun->meta['n_sessions'] ?? '–' }} sesi &middot;
                    {{ $latestRun->meta['slot_minutes'] ?? 15 }} menit/slot &middot;
                    {{ $latestRun->meta['operating_start_hour'] ?? 6 }}.00–{{ $latestRun->meta['operating_end_hour'] ?? 22 }}.00
                </p>
            @endif
        </div>

        {{-- ─── TAB: JADWAL ALAT ───────────────────────────────────── --}}
        <div x-show="tab === 'jadwal'" x-transition.opacity x-cloak class="p-6"
             x-data="{ filter: '', search: '' }">

            @if(!$latestRun || $schedulePso->isEmpty())
                <div class="text-center py-16 text-slate-400">
                    <svg class="w-12 h-12 mx-auto mb-3 opacity-30" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    <p class="text-sm">Belum ada jadwal. Klik <strong>Jalankan Optimasi</strong> untuk mengisi.</p>
                </div>
            @else
                <div class="flex flex-wrap gap-3 mb-4">
                    <select x-model="filter"
                        class="border border-slate-200 rounded-lg text-sm px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                        <option value="">Semua Kategori</option>
                        @foreach($categoryNames as $name)
                            <option>{{ $name }}</option>
                        @endforeach
                    </select>
                    <input type="text" x-model="search" placeholder="Cari sesi atau jenis latihan..."
                        class="border border-slate-200 rounded-lg text-sm px-3 py-2 bg-white focus:outline-none focus:ring-2 focus:ring-blue-500 w-64">
                    <span class="text-sm text-slate-500 self-center">
                        {{ $schedulePso->count() }} sesi total
                    </span>
                </div>

                <div class="overflow-x-auto rounded-xl border border-slate-200 max-h-[480px] overflow-y-auto">
                    <table class="w-full text-sm" id="tableJadwal">
                        <thead class="bg-slate-50 sticky top-0 z-10">
                            <tr class="text-left text-xs text-slate-500 uppercase tracking-wide">
                                <th class="px-4 py-3">Sesi</th>
                                <th class="px-4 py-3">Kategori Alat</th>
                                <th class="px-4 py-3">Jenis Latihan</th>
                                <th class="px-4 py-3">Unit</th>
                                <th class="px-4 py-3">Waktu Diminta</th>
                                <th class="px-4 py-3">Waktu Dijadwalkan</th>
                                <th class="px-4 py-3">Geser</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach($schedulePso as $row)
                            @php
                                $catName = optional($row->session->category)->category_name ?? '-';
                                $wType   = $row->session->workout_type ?? '-';
                                $prefTime = $row->session->preferred_time ?? '-';
                                $assignedTime = is_numeric($row->assigned_start_slot)
                                    ? $slotToTime($row->assigned_start_slot)
                                    : '-';
                                $shiftMin = $row->shift_slots * $slotMinutes;
                            @endphp
                            <tr class="hover:bg-slate-50 transition-colors schedule-row"
                                data-kategori="{{ $catName }}"
                                data-search="{{ strtolower($catName . ' ' . $wType) }}"
                                x-show="(filter === '' || filter === '{{ $catName }}') && (search === '' || '{{ strtolower($catName . ' ' . $wType) }}'.includes(search.toLowerCase()))">
                                <td class="px-4 py-2.5 font-mono text-xs text-slate-400">#{{ $row->session->source_session_id ?? $loop->iteration }}</td>
                                <td class="px-4 py-2.5 font-medium text-slate-800">{{ $catName }}</td>
                                <td class="px-4 py-2.5">
                                    <span class="inline-flex items-center gap-1">
                                        <span class="w-2 h-2 rounded-full inline-block" style="background: {{ $workoutColors[$wType] ?? '#94a3b8' }}"></span>
                                        {{ $wType }}
                                    </span>
                                </td>
                                <td class="px-4 py-2.5 text-center font-semibold text-slate-700">{{ $row->assigned_unit_number }}</td>
                                <td class="px-4 py-2.5 font-mono text-slate-500">{{ is_string($prefTime) ? substr($prefTime, 0, 5) : $prefTime }}</td>
                                <td class="px-4 py-2.5 font-mono font-medium text-slate-800">{{ $assignedTime }}</td>
                                <td class="px-4 py-2.5 text-center">
                                    @if($shiftMin == 0)
                                        <span class="text-emerald-600 text-xs">–</span>
                                    @elseif($shiftMin > 0)
                                        <span class="text-blue-600 text-xs">+{{ $shiftMin }}m</span>
                                    @else
                                        <span class="text-amber-600 text-xs">{{ $shiftMin }}m</span>
                                    @endif
                                </td>
                                <td class="px-4 py-2.5">
                                    @if($row->melebihi_toleransi)
                                        <span class="text-xs badge-warn px-2 py-0.5 rounded-full font-medium">Perlu unit tambahan</span>
                                    @else
                                        <span class="text-xs badge-ok px-2 py-0.5 rounded-full font-medium">Tertampung</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    </div>{{-- end tab panels --}}
</div>{{-- end x-data tab --}}

{{-- ═══════════════════════════════════════════════════════════
     CHART INITIALIZATIONS
═══════════════════════════════════════════════════════════ --}}
<script>
const CHART_DEFAULTS = {
    font: { family: 'Inter, sans-serif', size: 11 },
    color: '#94a3b8',
};
Chart.defaults.font = CHART_DEFAULTS.font;
Chart.defaults.color = CHART_DEFAULTS.color;

const BORDER_COLORS = ['#3b82f6','#8b5cf6','#10b981','#f59e0b','#ef4444','#06b6d4','#f97316','#84cc16','#ec4899'];

// ── Donut: distribusi tipe member ──────────────────────────────
const memberData = @json(array_values($membersByStatus));
const memberLabels = @json(array_keys($membersByStatus));
new Chart(document.getElementById('chartDonut'), {
    type: 'doughnut',
    data: {
        labels: memberLabels,
        datasets: [{ data: memberData, backgroundColor: BORDER_COLORS.slice(0, memberData.length), borderWidth: 2, borderColor: '#f8fafc' }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.raw} orang` } }
        },
        cutout: '68%',
    }
});

// ── Line: kunjungan harian ─────────────────────────────────────
const dailyLabels  = @json($dailyVisits->pluck('tanggal_kunjungan')->map(fn($d) => \Carbon\Carbon::parse($d)->format('d/m')));
const dailyBulanan = @json($dailyVisits->pluck('bulanan'));
const dailySekali  = @json($dailyVisits->pluck('sekali'));
new Chart(document.getElementById('chartDailyVisits'), {
    type: 'bar',
    data: {
        labels: dailyLabels,
        datasets: [
            { label: 'Member Bulanan', data: dailyBulanan, backgroundColor: '#3b82f620', borderColor: '#3b82f6', borderWidth: 1.5, borderRadius: 3 },
            { label: 'Sekali Datang',  data: dailySekali,  backgroundColor: '#10b98120', borderColor: '#10b981', borderWidth: 1.5, borderRadius: 3 },
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        scales: { x: { grid: { display: false }, ticks: { maxTicksLimit: 12 } }, y: { beginAtZero: true } },
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 12 } } },
        interaction: { mode: 'index' },
    }
});

@if($latestRun)
const catNames = @json($categoryNames);
const cvBase   = @json(array_values($cvBaseline));
const cvPso    = @json(array_values($cvPso));
const shiftBase = catNames.map(c => @json($avgShiftBaseline)[c] ?? 0);
const shiftPso  = catNames.map(c => @json($avgShiftPso)[c] ?? 0);
const convergence = @json($latestRun->convergence_history ?? []);

// ── Bar: CV comparison ──────────────────────────────────────────
new Chart(document.getElementById('chartCV'), {
    type: 'bar',
    data: {
        labels: catNames,
        datasets: [
            { label: 'Baseline (manual)', data: cvBase, backgroundColor: '#94a3b830', borderColor: '#94a3b8', borderWidth: 1.5, borderRadius: 4 },
            { label: 'Fuzzy + PSO',       data: cvPso,  backgroundColor: '#2563eb30', borderColor: '#2563eb', borderWidth: 1.5, borderRadius: 4 },
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        scales: { x: { grid: { display: false }, ticks: { maxRotation: 35, font: { size: 10 } } }, y: { beginAtZero: true } },
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 10 } } },
    }
});

// ── Bar: Shift comparison ───────────────────────────────────────
new Chart(document.getElementById('chartShift'), {
    type: 'bar',
    data: {
        labels: catNames,
        datasets: [
            { label: 'Baseline (manual)', data: shiftBase, backgroundColor: '#94a3b830', borderColor: '#94a3b8', borderWidth: 1.5, borderRadius: 4 },
            { label: 'Fuzzy + PSO',       data: shiftPso,  backgroundColor: '#16a34a30', borderColor: '#16a34a', borderWidth: 1.5, borderRadius: 4 },
        ]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        scales: {
            x: { grid: { display: false }, ticks: { maxRotation: 35, font: { size: 10 } } },
            y: { beginAtZero: true, title: { display: true, text: 'menit', font: { size: 10 } } }
        },
        plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 10 } } },
    }
});

// ── Line: Konvergensi PSO ───────────────────────────────────────
new Chart(document.getElementById('chartConvergence'), {
    type: 'line',
    data: {
        labels: convergence.map((_, i) => i),
        datasets: [{
            label: 'Fitness terbaik (gbest)',
            data: convergence,
            borderColor: '#2563eb',
            borderWidth: 2,
            pointRadius: 0,
            fill: true,
            backgroundColor: '#2563eb10',
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        scales: {
            x: { title: { display: true, text: 'Iterasi', font: { size: 10 } }, grid: { display: false } },
            y: { beginAtZero: false }
        },
        plugins: { legend: { display: false } },
    }
});
@endif
</script>
@endsection
