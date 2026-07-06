<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('gym_members', function (Blueprint $t) {
            $t->id();
            $t->string('kode_member', 10)->unique();
            $t->enum('status', ['Member Umum','Member Pelajar','Non Member Umum','Non Member Pelajar']);
            $t->date('tanggal_pertama')->nullable();
            $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('gym_members'); }
};
