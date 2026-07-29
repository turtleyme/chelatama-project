<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PROJECT_IDS = [1722, 1723, 1724];

    public function up(): void
    {
        DB::transaction(function () {
            DB::table('projects')
                ->whereIn('id', self::PROJECT_IDS)
                ->orderBy('id')
                ->get()
                ->each(function ($project) {
                    DB::table('projects')
                        ->where('id', $project->id)
                        ->update([
                            'tahun' => 2026,
                            'start_date' => $this->moveDateToYear($project->start_date, 2025, 2026),
                            'end_date' => $this->moveDateToYear($project->end_date, 2025, 2026),
                        ]);
                });

            DB::table('payments')
                ->whereIn('project_id', self::PROJECT_IDS)
                ->whereYear('payment_date', 2025)
                ->orderBy('id')
                ->get()
                ->each(function ($payment) {
                    DB::table('payments')
                        ->where('id', $payment->id)
                        ->update([
                            'payment_date' => Carbon::parse($payment->payment_date)
                                ->addYear()
                                ->toDateString(),
                        ]);
                });
        });
    }

    public function down(): void
    {
        // Koreksi ini mempertahankan data asli Juni 2026 dan tidak boleh dibalik.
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
