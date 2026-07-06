<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GymSession extends Model
{
    protected $fillable = [
        'source_session_id','workout_type','equipment_category_id',
        'duration_slots','duration_minutes','preferred_slot','preferred_time',
        'kepadatan','skor_geser',
    ];

    public function category(): BelongsTo
    {
        return $this->belongsTo(EquipmentCategory::class,'equipment_category_id');
    }

    public function scheduleResults(): HasMany
    {
        return $this->hasMany(ScheduleResult::class,'gym_session_id');
    }
}
