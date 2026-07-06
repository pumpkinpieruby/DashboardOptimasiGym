<?php

namespace App\Services;

use App\Models\EquipmentCategory;
use App\Models\EquipmentUnit;
use App\Models\GymSession;
use App\Models\OptimizationRun;
use App\Models\ScheduleResult;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OptimizationService
{
    public function runAndStore(): OptimizationRun
    {
        $baseUrl = config('services.fastapi.base_url', 'http://127.0.0.1:8001');

        $response = Http::timeout(90)->post("{$baseUrl}/run-optimization");

        if (! $response->successful()) {
            throw new RuntimeException(
                'Gagal memanggil FastAPI: ' . $response->status() . ' — ' . $response->body()
            );
        }

        $data = $response->json();

        return DB::transaction(function () use ($data) {
            ScheduleResult::query()->delete();
            GymSession::query()->delete();
            EquipmentUnit::query()->delete();
            EquipmentCategory::query()->delete();

            $categoryIdMap = [];
            foreach ($data['categories'] as $cat) {
                $model = EquipmentCategory::create([
                    'category_name'       => $cat['category_name'],
                    'parent_workout_type' => $cat['parent_workout_type'],
                    'demand_weight'       => $cat['demand_weight'],
                    'jumlah_unit'         => $cat['jumlah_unit'],
                    'duration_scale'      => $cat['duration_scale'],
                ]);
                $categoryIdMap[$cat['category_id']] = $model->id;
            }

            foreach ($data['units'] as $unit) {
                EquipmentUnit::create([
                    'equipment_category_id' => $categoryIdMap[$unit['category_id']],
                    'unit_number'           => $unit['unit_number'],
                    'unit_label'            => $unit['unit_label'],
                ]);
            }

            $sessionIdMap = [];
            foreach ($data['pso']['schedule'] as $row) {
                $session = GymSession::create([
                    'source_session_id'     => $row['session_id'],
                    'workout_type'          => $row['workout_type'],
                    'equipment_category_id' => $categoryIdMap[$row['category_id']],
                    'duration_slots'        => $row['duration_slots'],
                    'duration_minutes'      => $row['duration_minutes'],
                    'preferred_slot'        => $row['preferred_slot'],
                    'preferred_time'        => $row['preferred_time'],
                    'kepadatan'             => $row['kepadatan'] ?? null,
                    'skor_geser'            => $row['skor_geser'] ?? null,
                ]);
                $sessionIdMap[$row['session_id']] = $session->id;

                ScheduleResult::create([
                    'gym_session_id'       => $session->id,
                    'method'               => 'pso',
                    'assigned_unit_idx'    => $row['assigned_unit_idx'],
                    'assigned_unit_number' => $row['assigned_unit_number'],
                    'assigned_start_slot'  => $row['assigned_start_slot'],
                    'shift_slots'          => $row['shift_slots'],
                    'melebihi_toleransi'   => $row['melebihi_toleransi'] ?? false,
                ]);
            }

            foreach ($data['baseline']['schedule'] as $row) {
                $laravelId = $sessionIdMap[$row['session_id']] ?? null;
                if (! $laravelId) continue;
                ScheduleResult::create([
                    'gym_session_id'       => $laravelId,
                    'method'               => 'baseline',
                    'assigned_unit_idx'    => $row['assigned_unit_idx'],
                    'assigned_unit_number' => $row['assigned_unit_number'],
                    'assigned_start_slot'  => $row['assigned_start_slot'],
                    'shift_slots'          => $row['shift_slots'],
                    'melebihi_toleransi'   => false,
                ]);
            }

            return OptimizationRun::create([
                'meta'                => $data['meta'],
                'baseline_evaluation' => $data['baseline']['evaluation'],
                'pso_evaluation'      => $data['pso']['evaluation'],
                'convergence_history' => $data['pso']['convergence_history'],
            ]);
        });
    }
}
