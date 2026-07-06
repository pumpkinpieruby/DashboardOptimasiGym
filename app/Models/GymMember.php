<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GymMember extends Model
{
    protected $table = 'gym_members';

    protected $fillable = [
        'kode_member',
        'status',
        'tanggal_pertama',
    ];

    protected $casts = [
        'tanggal_pertama' => 'date',
    ];

    public function visits(): HasMany
    {
        return $this->hasMany(MemberVisit::class, 'member_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(MemberPayment::class, 'member_id');
    }
}
