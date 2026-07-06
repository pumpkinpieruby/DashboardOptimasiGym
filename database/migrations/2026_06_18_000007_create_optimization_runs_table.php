<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('optimization_runs', function (Blueprint $t) {
            $t->id();
            $t->json('meta');
            $t->json('baseline_evaluation');
            $t->json('pso_evaluation');
            $t->json('convergence_history');
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('optimization_runs'); }
};
