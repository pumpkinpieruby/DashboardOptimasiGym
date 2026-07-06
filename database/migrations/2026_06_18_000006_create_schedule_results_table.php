<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('schedule_results', function (Blueprint $t) {
            $t->id();
            $t->foreignId('gym_session_id')->constrained('gym_sessions')->cascadeOnDelete();
            $t->enum('method', ['baseline','pso']);
            $t->unsignedInteger('assigned_unit_idx');
            $t->unsignedInteger('assigned_unit_number');
            $t->unsignedInteger('assigned_start_slot');
            $t->integer('shift_slots');
            $t->boolean('melebihi_toleransi')->default(false);
            $t->timestamps();
            $t->index('method');
        });
    }
    public function down(): void { Schema::dropIfExists('schedule_results'); }
};
