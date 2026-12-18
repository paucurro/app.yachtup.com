<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            // T-2027-0001: a counter per year (year + sequence), shown to clients and technicians.
            $table->string('code', 20)->unique();
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('sequence');
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->foreignId('boat_id')->constrained()->restrictOnDelete();
            $table->foreignId('work_order_type_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            // App\Enums\WorkOrderStatus
            $table->string('status', 20)->default('pendiente')->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['year', 'sequence']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
