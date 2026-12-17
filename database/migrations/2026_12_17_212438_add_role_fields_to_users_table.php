<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('tecnico')->after('email')->index();
            $table->string('color', 7)->nullable()->after('role');
            $table->boolean('active')->default(true)->after('color')->index();
            $table->string('locale', 5)->default('es')->after('active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role']);
            $table->dropIndex(['active']);
            $table->dropColumn(['role', 'color', 'active', 'locale']);
        });
    }
};
