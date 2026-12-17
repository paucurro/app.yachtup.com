<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('boats', function (Blueprint $table) {
            $table->id();
            // Clients and ports with boats can not be deleted (checked in their policies).
            $table->foreignId('client_id')->constrained()->restrictOnDelete();
            $table->string('name')->index();
            $table->string('model')->nullable();
            $table->string('registration', 50)->nullable()->index();
            $table->foreignId('port_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('pontoon', 50)->nullable();
            $table->string('berth', 50)->nullable();
            // Optional technical sheet: oil, filters, materials (see App\Models\Boat).
            $table->json('tech_sheet')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('boats');
    }
};
