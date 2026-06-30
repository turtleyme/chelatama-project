<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ProjectManager extends Model
{
    protected $fillable = ['name','email','phone'];

    public function projects() {
        return $this->hasMany(Project::class);
    }

    public static function normalizeName(string $name): string
    {
        return Str::of($name)
            ->lower()
            ->replaceMatches('/\b(bapak|pak|ibu|bu|mas|mbak|mba)\b/u', '')
            ->replaceMatches('/[^a-z0-9]+/u', ' ')
            ->squish()
            ->toString();
    }

    public static function firstMatchingName(string $name): ?self
    {
        $normalizedName = self::normalizeName($name);

        if ($normalizedName === '') {
            return null;
        }

        return self::orderBy('id')
            ->get()
            ->first(fn (self $manager) => self::normalizeName($manager->name) === $normalizedName);
    }

    public static function firstOrCreateByNormalizedName(string $name): self
    {
        return self::firstMatchingName($name) ?? self::create(['name' => trim($name)]);
    }

    public static function uniqueByNormalizedName()
    {
        return self::orderBy('name')
            ->get()
            ->sortBy('id')
            ->unique(fn (self $manager) => self::normalizeName($manager->name))
            ->sortBy('name')
            ->values();
    }
}
