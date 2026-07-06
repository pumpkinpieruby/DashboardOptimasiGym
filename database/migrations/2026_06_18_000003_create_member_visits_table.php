<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('member_visits', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('gym_members')->cascadeOnDelete();
            $t->string('kode_member', 10);
            $t->string('status', 30);
            $t->enum('jenis_kunjungan', ['Bulanan','Sekali Datang']);
            $t->date('tanggal_kunjungan');
            $t->decimal('nominal', 10, 2)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index('tanggal_kunjungan');
            $t->index('member_id');
        });
    }
    public function down(): void { Schema::dropIfExists('member_visits'); }
};
