<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
