<?php
// EquipmentUnit.php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EquipmentUnit extends Model
{
    protected $fillable = ['equipment_category_id','unit_number','unit_label'];
    public function category(): BelongsTo { return $this->belongsTo(EquipmentCategory::class,'equipment_category_id'); }
}
