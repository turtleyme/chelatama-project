<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'location_latitude')) {
                $table->decimal('location_latitude', 10, 7)->nullable()->after('lokasi');
            }

            if (! Schema::hasColumn('projects', 'location_longitude')) {
                $table->decimal('location_longitude', 10, 7)->nullable()->after('location_latitude');
            }
        });

        Schema::table('payments', function (Blueprint $table) {
            if (! Schema::hasColumn('payments', 'payment_destination')) {
                $table->string('payment_destination')->nullable()->after('payment_stage');
            }

            if (! Schema::hasColumn('payments', 'proof_path')) {
                $table->string('proof_path')->nullable()->after('note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            if (Schema::hasColumn('payments', 'proof_path')) {
                $table->dropColumn('proof_path');
            }

            if (Schema::hasColumn('payments', 'payment_destination')) {
                $table->dropColumn('payment_destination');
            }
        });

        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'location_longitude')) {
                $table->dropColumn('location_longitude');
            }

            if (Schema::hasColumn('projects', 'location_latitude')) {
                $table->dropColumn('location_latitude');
            }
        });
    }
};
