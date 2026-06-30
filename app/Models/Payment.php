<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $fillable = [
        'project_id',
        'payment_stage',
        'payment_destination',
        'account_name',
        'account_number',
        'amount',
        'payment_date',
        'note',
        'proof_path',
    ];

    protected $casts = [
        'payment_date' => 'date',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }
}
