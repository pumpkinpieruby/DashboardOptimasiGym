<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberVisit extends Model
{
    protected $table = 'member_visits';

    protected $fillable = [
        'member_id',
        'kode_member',
        'status',
        'jenis_kunjungan',
        'tanggal_kunjungan',
        'nominal',
    ];

    protected $casts = [
        'tanggal_kunjungan' => 'date',
        'nominal' => 'decimal:2',
    ];

    public function member(): BelongsTo
    {
        return $this->belongsTo(GymMember::class, 'member_id');
    }
}
