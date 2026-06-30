<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (! Schema::hasColumn('projects', 'tahun')) {
                $table->unsignedSmallInteger('tahun')->nullable()->after('bulan');
            }
        });

        if (Schema::hasColumn('projects', 'tahun')) {
            $yearExpression = DB::connection()->getDriverName() === 'sqlite'
                ? "CAST(strftime('%Y', start_date) AS INTEGER)"
                : 'YEAR(start_date)';

            DB::table('projects')
                ->whereNull('tahun')
                ->whereNotNull('start_date')
                ->update(['tahun' => DB::raw($yearExpression)]);
        }
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            if (Schema::hasColumn('projects', 'tahun')) {
                $table->dropColumn('tahun');
            }
        });
    }
};
