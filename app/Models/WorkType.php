<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkType extends Model
{
    protected $fillable = [
        'name',
        'category',
        'unit',
        'note',
    ];

    public function projects()
    {
        return $this->belongsToMany(Project::class)->withTimestamps();
    }
}
