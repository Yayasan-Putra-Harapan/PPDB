<?php

namespace App\Http\Requests;

use App\Models\AchievementLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSiswaBaruRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isParent() ?? false;
    }

    public function rules(): array
    {
        $levelId = $this->input('achievement_level_id');
        $requiresCertificate = false;

        if ($levelId) {
            $level = AchievementLevel::find($levelId);
            $requiresCertificate = $level !== null && $level->rating_scale > 0;
        }

        return [
            'mdm_target_unit_id' => ['required', 'integer'],
            'is_boarding' => ['required', 'boolean'],

            // Tahap A: Data Siswa
            'full_name' => ['required', 'string', 'max:150'],
            'birth_place' => ['required', 'string', 'max:100'],
            'birth_date' => ['required', 'date', 'before:today'],
            'gender' => ['required', Rule::in(['Laki-laki', 'Perempuan'])],
            'previous_school' => ['required', 'string', 'max:150'],
            'special_needs' => ['required', 'string', 'max:255'],
            'address' => ['required', 'string', 'max:1000'],
            'child_order' => ['required', 'integer', 'min:1', 'max:30'],
            'student_phone' => ['nullable', 'string', 'max:30'],
            'is_kps_pkh_recipient' => ['required', 'boolean'],
            'is_kip_kpb_recipient' => ['required', 'boolean'],
            'is_pip_eligible' => ['required', 'boolean'],

            // Data Orang Tua (diambil otomatis dari profil akun orang tua; opsional jika dikirim langsung)
            'father_name' => ['nullable', 'string', 'max:150'],
            'father_education' => ['nullable', 'string', 'max:50'],
            'father_occupation' => ['nullable', 'string', 'max:100'],
            'father_income' => ['nullable', 'string', 'max:100'],
            'father_phone' => ['nullable', 'string', 'max:30'],
            'mother_name' => ['nullable', 'string', 'max:150'],
            'mother_education' => ['nullable', 'string', 'max:50'],
            'mother_occupation' => ['nullable', 'string', 'max:100'],
            'mother_income' => ['nullable', 'string', 'max:100'],
            'mother_phone' => ['nullable', 'string', 'max:30'],
            'information_source' => ['required', 'string', 'max:150'],

            // Tahap C: Nilai Akademik & Prestasi Tambahan
            'academic_score' => ['required', 'numeric', 'min:0', 'max:100'],
            'achievement_level_id' => ['required', 'integer', 'exists:achievement_levels,id'],
            'achievement_certificate' => [
                $requiresCertificate ? 'required' : 'nullable',
                'file',
                'mimes:pdf,jpg,jpeg,png',
                'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'achievement_certificate.required' => 'Sertifikat prestasi wajib diunggah jika memilih tingkat prestasi tambahan.',
            'achievement_certificate.mimes' => 'Format sertifikat harus PDF, JPG, JPEG, atau PNG.',
            'achievement_certificate.max' => 'Ukuran sertifikat maksimal 2 MB.',
        ];
    }
}
