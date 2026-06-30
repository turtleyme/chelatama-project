<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'account_name')) {
                $table->string('account_name')->nullable()->after('payment_destination');
            }

            if (! Schema::hasColumn('payments', 'account_number')) {
                $table->string('account_number')->nullable()->after('account_name');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'account_number')) {
                $table->dropColumn('account_number');
            }

            if (Schema::hasColumn('payments', 'account_name')) {
                $table->dropColumn('account_name');
            }
        });
    }
};
