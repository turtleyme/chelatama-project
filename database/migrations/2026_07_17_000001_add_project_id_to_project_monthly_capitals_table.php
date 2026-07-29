<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL memerlukan indeks project_manager_id tetap tersedia untuk foreign key
        // sebelum unique gabungan lama boleh dihapus.
        Schema::table('project_monthly_capitals', function (Blueprint $table) {
            $table->index('project_manager_id', 'pm_manager_index');
        });

        Schema::table('project_monthly_capitals', function (Blueprint $table) {
            $table->dropUnique('pm_month_year_unique');
            $table->foreignId('project_id')->nullable()->after('id')->constrained()->cascadeOnDelete();
        });

        // Catatan lama hanya dipetakan otomatis bila proyeknya dapat ditentukan tanpa ambigu.
        DB::table('project_monthly_capitals')->orderBy('id')->each(function ($capital) {
            $projectIds = DB::table('projects')
                ->where('project_manager_id', $capital->project_manager_id)
                ->whereRaw('LOWER(TRIM(bulan)) = ?', [mb_strtolower(trim($capital->bulan))])
                ->where('tahun', $capital->tahun)
                ->limit(2)
                ->pluck('id');

            if ($projectIds->count() === 1) {
                DB::table('project_monthly_capitals')->where('id', $capital->id)->update(['project_id' => $projectIds->first()]);
            }
        });

        Schema::table('project_monthly_capitals', function (Blueprint $table) {
            $table->unique(['project_id', 'bulan', 'tahun'], 'project_month_year_unique');
        });
    }

    public function down(): void
    {
        Schema::table('project_monthly_capitals', function (Blueprint $table) {
            $table->dropUnique('project_month_year_unique');
            $table->dropConstrainedForeignId('project_id');
            $table->unique(['project_manager_id', 'bulan', 'tahun'], 'pm_month_year_unique');
            $table->dropIndex('pm_manager_index');
        });
    }
};
