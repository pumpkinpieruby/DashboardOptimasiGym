<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('member_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('member_id')->constrained('gym_members')->cascadeOnDelete();
            $t->string('kode_member', 10);
            $t->string('status', 30);
            $t->string('bulan_periode', 8)->comment('format YYYY-MM');
            $t->date('tanggal_bayar');
            $t->decimal('nominal', 10, 2);
            $t->timestamp('created_at')->useCurrent();
            $t->index('bulan_periode');
        });
    }
    public function down(): void { Schema::dropIfExists('member_payments'); }
};
