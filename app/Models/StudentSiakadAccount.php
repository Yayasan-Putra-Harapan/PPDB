<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentSiakadAccount extends Model
{
    protected $fillable = [
        'registration_id',
        'siakad_email',
        'password_hash',
        'initial_password_hint',
        'synced_to_mdm_at',
        'mdm_student_id',
    ];

    protected $hidden = [
        'password_hash',
    ];

    protected function casts(): array
    {
        return [
            'synced_to_mdm_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }
}
