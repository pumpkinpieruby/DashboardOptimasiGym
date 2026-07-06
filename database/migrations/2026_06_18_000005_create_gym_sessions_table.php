<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('gym_sessions', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('source_session_id');
            $t->date('visit_date')->nullable();
            $t->string('workout_type', 20);
            $t->foreignId('equipment_category_id')->constrained('equipment_categories')->cascadeOnDelete();
            $t->unsignedInteger('duration_slots');
            $t->unsignedInteger('duration_minutes');
            $t->unsignedInteger('preferred_slot');
            $t->time('preferred_time');
            $t->decimal('kepadatan', 8, 4)->nullable();
            $t->decimal('skor_geser', 8, 4)->nullable();
            $t->timestamps();
            $t->index('visit_date');
            $t->index('equipment_category_id');
        });
    }
    public function down(): void { Schema::dropIfExists('gym_sessions'); }
};
