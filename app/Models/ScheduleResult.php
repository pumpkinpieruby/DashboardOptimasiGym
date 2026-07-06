<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduleResult extends Model
{
    protected $fillable = [
        'gym_session_id','method','assigned_unit_idx','assigned_unit_number',
        'assigned_start_slot','shift_slots','melebihi_toleransi',
    ];

    protected $casts = ['melebihi_toleransi' => 'boolean'];

    public function session(): BelongsTo
    {
        return $this->belongsTo(GymSession::class,'gym_session_id');
    }
}
