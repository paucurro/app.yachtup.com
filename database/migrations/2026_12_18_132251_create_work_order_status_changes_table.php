<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_order_status_changes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('work_order_id')->constrained()->cascadeOnDelete();
            // Null when the job is created.
            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            // Who did it; null for an automatic change (first technician assigned, first report opened).
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('automatic')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_order_status_changes');
    }
};
