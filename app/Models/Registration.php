<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Registration extends Model
{
    public const TYPE_SISWA_BARU = 'siswa_baru';

    public const TYPE_ALUMNI = 'alumni';

    public const STATUS_MENUNGGU_DIHUBUNGI = 'menunggu_dihubungi';

    public const STATUS_TERJADWAL_WAWANCARA = 'terjadwal_wawancara';

    public const STATUS_DITERIMA = 'diterima';

    public const STATUS_DITOLAK = 'ditolak';

    protected $fillable = [
        'registration_number',
        'parent_user_id',
        'registration_type',
        'mdm_target_unit_id',
        'unit_name',
        'mdm_academic_year_id',
        'academic_year_name',
        'is_boarding',
        'mdm_origin_unit_id',
        'nis',
        'full_name',
        'first_name',
        'last_name',
        'birth_place',
        'birth_date',
        'gender',
        'previous_school',
        'special_needs',
        'address',
        'child_order',
        'student_phone',
        'is_kps_pkh_recipient',
        'is_kip_kpb_recipient',
        'is_pip_eligible',
        'academic_score',
        'achievement_level_id',
        'achievement_certificate_path',
        'status',
        'result_opened_at',
    ];

    protected function casts(): array
    {
        return [
            'is_boarding' => 'boolean',
            'birth_date' => 'date',
            'child_order' => 'integer',
            'is_kps_pkh_recipient' => 'boolean',
            'is_kip_kpb_recipient' => 'boolean',
            'is_pip_eligible' => 'boolean',
            'academic_score' => 'decimal:2',
            'result_opened_at' => 'datetime',
        ];
    }

    public function parentUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'parent_user_id');
    }

    public function parentDetail(): HasOne
    {
        return $this->hasOne(RegistrationParent::class);
    }

    public function achievementLevel(): BelongsTo
    {
        return $this->belongsTo(AchievementLevel::class);
    }

    public function interviewSchedules(): HasMany
    {
        return $this->hasMany(InterviewSchedule::class)->latest('scheduled_at');
    }

    public function latestInterviewSchedule(): HasOne
    {
        return $this->hasOne(InterviewSchedule::class)->latestOfMany('scheduled_at');
    }

    public function siakadAccount(): HasOne
    {
        return $this->hasOne(StudentSiakadAccount::class);
    }
}
