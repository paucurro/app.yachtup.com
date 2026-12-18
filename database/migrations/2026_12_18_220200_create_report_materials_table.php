<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Materials used: the planned ones of the job (confirmed) and new ones.
        Schema::create('report_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('work_order_material_id')->nullable()->constrained()->nullOnDelete();
            $table->string('origin', 20);
            $table->decimal('quantity', 10, 2);
            $table->string('description');
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('report_materials');
    }
};
