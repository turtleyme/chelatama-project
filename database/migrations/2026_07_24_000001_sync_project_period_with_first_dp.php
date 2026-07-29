<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $months = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        DB::table('projects')
            ->orderBy('id')
            ->chunkById(100, function ($projects) use ($months) {
                foreach ($projects as $project) {
                    $firstDpDate = DB::table('payments')
                        ->where('project_id', $project->id)
                        ->where('payment_stage', 'dp')
                        ->orderBy('payment_date')
                        ->value('payment_date');
                    $periodDate = $firstDpDate ?? $project->start_date;

                    if (! $periodDate) {
                        continue;
                    }

                    $periodDate = Carbon::parse($periodDate);

                    DB::table('projects')
                        ->where('id', $project->id)
                        ->update([
                            'start_date' => $periodDate->toDateString(),
                            'bulan' => $months[$periodDate->month],
                            'tahun' => $periodDate->year,
                        ]);
                }
            });
    }

    public function down(): void
    {
        // Penyesuaian periode mengikuti DP pertama tidak dapat dibalik dengan aman.
    }
};
