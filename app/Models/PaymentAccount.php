<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentAccount extends Model
{
    protected $fillable = [
        'label',
        'payment_destination',
        'account_name',
        'account_number',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function displayName(): string
    {
        return "{$this->label} - {$this->account_name} ({$this->account_number})";
    }
}
