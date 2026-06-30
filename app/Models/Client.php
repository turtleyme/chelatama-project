<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    protected $fillable = [
        'type',
        'name',
        'company_name',
        'phone',
        'email',
        'address',
        'notes',
    ];

    public function projects()
    {
        return $this->hasMany(Project::class);
    }

    public function getDisplayNameAttribute()
    {
        return $this->type === 'company'
            ? "{$this->name} ({$this->company_name})"
            : $this->name;
    }
}
