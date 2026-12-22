<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AchievementLevel extends Model
{
    protected $fillable = [
        'name',
        'rating_scale',
        'conversion_score',
    ];

    protected function casts(): array
    {
        return [
            'rating_scale' => 'integer',
            'conversion_score' => 'integer',
        ];
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }
}
