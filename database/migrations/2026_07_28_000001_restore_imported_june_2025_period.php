<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const FIRST_PROJECT_ID = 1627;

    private const LAST_PROJECT_ID = 1721;

    public function up(): void
    {
        DB::transaction(function () {
            DB::table('projects')
                ->whereBetween('id', [self::FIRST_PROJECT_ID, self::LAST_PROJECT_ID])
                ->whereRaw('LOWER(TRIM(bulan)) = ?', ['juni'])
                ->orderBy('id')
                ->eachById(function ($project) {
                    DB::table('projects')
                        ->where('id', $project->id)
                        ->update([
                            'tahun' => 2025,
                            'start_date' => $this->moveDateToYear($project->start_date, 2026, 2025),
                            'end_date' => $this->moveDateToYear($project->end_date, 2026, 2025),
                        ]);
                });

            DB::table('payments')
                ->whereBetween('project_id', [self::FIRST_PROJECT_ID, self::LAST_PROJECT_ID])
                ->whereYear('payment_date', 2026)
                ->orderBy('id')
                ->eachById(function ($payment) {
                    DB::table('payments')
                        ->where('id', $payment->id)
                        ->update([
                            'payment_date' => Carbon::parse($payment->payment_date)
                                ->subYear()
                                ->toDateString(),
                        ]);
                });
        });
    }

    public function down(): void
    {
        // Koreksi data historis tidak dibalik agar rollback tidak merusak
        // proyek Juni 2025 yang memang sudah benar sebelum migrasi dijalankan.
    }

    private function moveDateToYear(?string $date, int $fromYear, int $toYear): ?string
    {
        if (! $date) {
            return null;
        }

        $parsedDate = Carbon::parse($date);

        return $parsedDate->year === $fromYear
            ? $parsedDate->year($toYear)->toDateString()
            : $parsedDate->toDateString();
    }
};
