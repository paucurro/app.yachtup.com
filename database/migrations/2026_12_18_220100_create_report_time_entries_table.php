<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Time slots of a report: travel, shopping stop, lunch stop and work on site.
        Schema::create('report_time_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->foreignId('vehicle_id')->nullable()->constrained()->restrictOnDelete();
            $table->boolean('is_driver')->nullable();
            $table->timestamps();

            $table->index(['report_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_time_entries');
    }
};
