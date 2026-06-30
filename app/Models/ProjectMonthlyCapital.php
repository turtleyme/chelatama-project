<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProjectMonthlyCapital extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_manager_id',
        'bulan',
        'tahun',
        'amount',
        'note',
    ];

    protected $casts = [
        'tahun' => 'integer',
        'amount' => 'decimal:2',
    ];

    public function projectManager()
    {
        return $this->belongsTo(ProjectManager::class);
    }
}
