<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InterviewSchedule extends Model
{
    protected $fillable = [
        'registration_id',
        'contacted_via_wa_at',
        'scheduled_at',
        'location_or_link',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'contacted_via_wa_at' => 'datetime',
            'scheduled_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
