<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Set by the organization for each Tabung, from 0% to 10%.
        Schema::table('tabungs', function (Blueprint $table) {
            $table->decimal('operating_cost_rate', 4, 2)->default(0);
        });

        // Both are paid on top of total_amount, which stays the pure donation.
        Schema::table('donation_transactions', function (Blueprint $table) {
            $table->decimal('operating_cost_rate', 4, 2)->default(0);
            $table->decimal('operating_cost_amount', 10, 2)->default(0);
            $table->decimal('support_amount', 10, 2)->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('tabungs', function (Blueprint $table) {
            $table->dropColumn('operating_cost_rate');
        });

        Schema::table('donation_transactions', function (Blueprint $table) {
            $table->dropColumn(['operating_cost_rate', 'operating_cost_amount', 'support_amount']);
        });
    }
};
