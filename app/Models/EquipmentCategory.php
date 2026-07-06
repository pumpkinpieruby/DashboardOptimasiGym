<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EquipmentCategory extends Model
{
    protected $fillable = ['category_name','parent_workout_type','demand_weight','jumlah_unit','duration_scale'];

    public function units(): HasMany
    {
        return $this->hasMany(EquipmentUnit::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(GymSession::class);
    }
}
