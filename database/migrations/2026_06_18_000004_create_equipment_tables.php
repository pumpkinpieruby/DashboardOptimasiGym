<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('equipment_categories', function (Blueprint $t) {
            $t->id();
            $t->string('category_name', 60);
            $t->string('parent_workout_type', 20);
            $t->decimal('demand_weight', 8, 5)->default(0);
            $t->unsignedInteger('jumlah_unit')->default(0);
            $t->decimal('duration_scale', 4, 2)->default(1);
            $t->timestamps();
        });

        Schema::create('equipment_units', function (Blueprint $t) {
            $t->id();
            $t->foreignId('equipment_category_id')->constrained('equipment_categories')->cascadeOnDelete();
            $t->unsignedInteger('unit_number');
            $t->string('unit_label', 40);
            $t->timestamps();
        });
    }
    public function down(): void {
        Schema::dropIfExists('equipment_units');
        Schema::dropIfExists('equipment_categories');
    }
};
