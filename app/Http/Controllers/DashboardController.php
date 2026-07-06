<?php

namespace App\Http\Controllers;

use App\Models\EquipmentCategory;
use App\Models\GymMember;
use App\Models\MemberVisit;
use App\Models\OptimizationRun;
use App\Models\ScheduleResult;
use App\Services\OptimizationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // ── BAGIAN 1: Statistik member ────────────────────────────────────
        $totalMembers = GymMember::count();

        $membersByStatus = GymMember::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->pluck('total', 'status')
            ->toArray();

        $totalVisits = MemberVisit::count();

        // Kunjungan harian (90 hari terakhir untuk chart)
        $dailyVisits = MemberVisit::select(
                'tanggal_kunjungan',
                DB::raw('count(*) as total'),
                DB::raw("SUM(CASE WHEN jenis_kunjungan='Bulanan' THEN 1 ELSE 0 END) as bulanan"),
                DB::raw("SUM(CASE WHEN jenis_kunjungan='Sekali Datang' THEN 1 ELSE 0 END) as sekali")
            )
            ->groupBy('tanggal_kunjungan')
            ->orderBy('tanggal_kunjungan')
            ->get();

        $avgVisitsPerDay = $dailyVisits->avg('total');

        // Kunjungan per hari dalam seminggu (heatmap)
        $visitsByDayOfWeek = MemberVisit::select(
                DB::raw('DAYOFWEEK(tanggal_kunjungan) as dow'),
                DB::raw('count(*) as total')
            )
            ->groupBy('dow')
            ->orderBy('dow')
            ->pluck('total', 'dow')
            ->toArray();

        // Nominal pendapatan bulanan
        $revenueByMonth = DB::table('member_payments')
            ->select(DB::raw('bulan_periode, SUM(nominal) as total_revenue, count(*) as n_pembayaran'))
            ->groupBy('bulan_periode')
            ->orderBy('bulan_periode')
            ->get();

        // ── BAGIAN 2: Inventaris alat ─────────────────────────────────────
        $categories = EquipmentCategory::withCount('units')
            ->orderBy('category_name')
            ->get();

        $totalUnits = $categories->sum('jumlah_unit');

        // ── BAGIAN 3: Hasil optimasi terbaru ─────────────────────────────
        $latestRun = OptimizationRun::latest()->first();

        $schedulePso = collect();
        $scheduleBaseline = collect();
        $categoryNames = $categories->pluck('category_name')->values();
        $avgShiftPso = collect();
        $avgShiftBaseline = collect();

        if ($latestRun) {
            $slotMinutes = $latestRun->meta['slot_minutes'] ?? 15;
            $startHour   = $latestRun->meta['operating_start_hour'] ?? 6;

            $schedulePso = ScheduleResult::with('session.category')
                ->where('method', 'pso')
                ->get();

            $scheduleBaseline = ScheduleResult::with('session.category')
                ->where('method', 'baseline')
                ->get();

            $avgShiftPso = $schedulePso
                ->groupBy(fn($r) => optional($r->session->category)->category_name ?? '-')
                ->map(fn($items) => round($items->avg(fn($i) => abs($i->shift_slots) * $slotMinutes), 1));

            $avgShiftBaseline = $scheduleBaseline
                ->groupBy(fn($r) => optional($r->session->category)->category_name ?? '-')
                ->map(fn($items) => round($items->avg(fn($i) => abs($i->shift_slots) * $slotMinutes), 1));
        } else {
            $slotMinutes = 15;
            $startHour   = 6;
        }

        // ── BAGIAN 4: Rekomendasi unit tambahan ───────────────────────────
        $unitRecommendations = [];
        if ($latestRun) {
            $psoEval = $latestRun->pso_evaluation ?? [];
            foreach ($psoEval['melebihi_by_category'] ?? [] as $catName => $count) {
                $unitRecommendations[] = [
                    'category' => $catName,
                    'sesi_tidak_tertampung' => $count,
                    'unit_saat_ini' => $categories->firstWhere('category_name', $catName)?->jumlah_unit ?? '-',
                ];
            }
        }

        return view('dashboard', compact(
            'totalMembers',
            'membersByStatus',
            'totalVisits',
            'dailyVisits',
            'avgVisitsPerDay',
            'visitsByDayOfWeek',
            'revenueByMonth',
            'categories',
            'totalUnits',
            'latestRun',
            'schedulePso',
            'scheduleBaseline',
            'categoryNames',
            'avgShiftPso',
            'avgShiftBaseline',
            'slotMinutes',
            'startHour',
            'unitRecommendations',
        ));
    }

    public function runOptimization(OptimizationService $service): RedirectResponse
    {
        try {
            $service->runAndStore();
            return redirect()->route('dashboard')
                ->with('status', 'success')
                ->with('message', 'Optimasi Fuzzy + PSO berhasil dijalankan. Hasil terbaru sudah ditampilkan.');
        } catch (\Throwable $e) {
            return redirect()->route('dashboard')
                ->with('status', 'error')
                ->with('message', 'Gagal menjalankan optimasi: ' . $e->getMessage());
        }
    }

    public function scheduleJson(): \Illuminate\Http\JsonResponse
    {
        $latestRun = OptimizationRun::latest()->first();
        if (! $latestRun) {
            return response()->json(['pso' => [], 'baseline' => []]);
        }

        $slotMinutes = $latestRun->meta['slot_minutes'] ?? 15;
        $startHour   = $latestRun->meta['operating_start_hour'] ?? 6;

        $slotToTime = fn($slot) => sprintf(
            '%02d:%02d',
            $startHour + intdiv($slot * $slotMinutes, 60),
            ($slot * $slotMinutes) % 60
        );

        $pso = ScheduleResult::with('session.category')
            ->where('method', 'pso')
            ->get()
            ->map(fn($r) => [
                'session_id'     => $r->session->source_session_id ?? '-',
                'category'       => optional($r->session->category)->category_name ?? '-',
                'workout_type'   => $r->session->workout_type ?? '-',
                'unit'           => $r->assigned_unit_number,
                'preferred_time' => $r->session->preferred_time ?? '-',
                'assigned_time'  => $slotToTime($r->assigned_start_slot),
                'shift_minutes'  => $r->shift_slots * $slotMinutes,
                'status'         => $r->melebihi_toleransi ? 'perlu_unit_tambahan' : 'tertampung',
            ]);

        return response()->json(['pso' => $pso]);
    }
}
