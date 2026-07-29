<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Project extends Model
{
    use HasFactory;

    public const OUTSTANDING_TOLERANCE = 5000;

    protected $fillable = [
        'no_penawaran',
        'project_name',
        'project_manager_id',
        'client_id',
        'batch',
        'bulan',
        'tahun',
        'lokasi',
        'location_latitude',
        'location_longitude',
        'prefix',
        'jenis_pekerjaan',
        'qty',
        'total_project',
        'payment_type', // lunas / cicil
        'status',
        'start_date',
        'end_date',
    ];

    protected $casts = [
        'batch' => 'integer',
        'tahun' => 'integer',
        'qty' => 'integer',
        'total_project' => 'decimal:2',
        'location_latitude' => 'decimal:7',
        'location_longitude' => 'decimal:7',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    /* ======================
     |  RELATIONSHIPS
     ====================== */

    public function projectManager()
    {
        return $this->belongsTo(ProjectManager::class);
    }

    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function workTypes()
    {
        return $this->belongsToMany(WorkType::class)->withTimestamps();
    }

    public function logs()
    {
        return $this->hasMany(ProjectLog::class);
    }

    public function monthlyCapitals()
    {
        return $this->hasMany(ProjectMonthlyCapital::class);
    }

    /* ======================
     |  ACCESSORS
     ====================== */

    public function getTotalPaidAttribute()
    {
        return $this->payments()->sum('amount');
    }

    public function getOutstandingBalanceAttribute()
    {
        $balance = (float) $this->total_project - (float) $this->total_paid;

        return $balance < self::OUTSTANDING_TOLERANCE ? 0.0 : $balance;
    }

    public function getNeedsProgressReminderAttribute(): bool
    {
        return $this->status === 'on-progress'
            && $this->start_date !== null
            && $this->start_date->lt(today()->subMonth());
    }

    public function getProgressDaysAttribute(): int
    {
        return $this->start_date?->startOfDay()->diffInDays(today()) ?? 0;
    }

    public function scopeNeedsProgressReminder(Builder $query): Builder
    {
        return $query
            ->where('status', 'on-progress')
            ->whereNotNull('start_date')
            ->whereDate('start_date', '<', today()->subMonth()->toDateString());
    }

    public static function monthNameFromDate(Carbon|string $date): string
    {
        return [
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
        ][Carbon::parse($date)->month];
    }

    public function syncPeriodFromFirstDp(): void
    {
        $firstDpDate = $this->payments()
            ->where('payment_stage', 'dp')
            ->oldest('payment_date')
            ->value('payment_date');
        $periodDate = $firstDpDate ?? $this->start_date;

        if (! $periodDate) {
            return;
        }

        $periodDate = Carbon::parse($periodDate);

        $this->forceFill([
            'start_date' => $periodDate,
            'bulan' => self::monthNameFromDate($periodDate),
            'tahun' => $periodDate->year,
        ])->saveQuietly();
    }

    /* ======================
     |  BUSINESS LOGIC
     ====================== */

    public function syncPaymentStatus(): void
    {
        $this->status = $this->resolvePaymentStatus();

        $this->saveQuietly();
    }

    public function resolvePaymentStatus(): string
    {
        if ($this->end_date || ((float) $this->total_paid > 0 && $this->outstanding_balance === 0.0)) {
            return 'selesai';
        }

        if ($this->start_date || $this->total_paid > 0) {
            return 'on-progress';
        }

        return 'planning';
    }
}
