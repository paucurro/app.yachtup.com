<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Read-only screens (the workshop touch screen) opened by a secret link, without login.
        Schema::create('display_screens', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('token', 64)->unique();
            // App\Enums\CalendarView shown at start and after a while untouched.
            $table->string('default_view', 10)->default('week');
            $table->unsignedSmallInteger('idle_seconds')->default(120);
            $table->boolean('active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('display_screens');
    }
};
