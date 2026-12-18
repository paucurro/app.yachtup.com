<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Invoice and payment of a job. The status field still says where the job is.
        Schema::table('work_orders', function (Blueprint $table) {
            $table->string('invoice_number', 50)->nullable()->after('status')->index();
            $table->date('invoiced_on')->nullable()->after('invoice_number');
            $table->decimal('invoiced_amount', 10, 2)->nullable()->after('invoiced_on');
            $table->date('paid_on')->nullable()->after('invoiced_amount');
        });
    }

    public function down(): void
    {
        Schema::table('work_orders', function (Blueprint $table) {
            $table->dropIndex(['invoice_number']);
            $table->dropColumn(['invoice_number', 'invoiced_on', 'invoiced_amount', 'paid_on']);
        });
    }
};
