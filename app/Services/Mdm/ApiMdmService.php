<?php

namespace App\Services\Mdm;

use App\Contracts\MdmServiceInterface;
use App\Models\Registration;
use App\Models\StudentSiakadAccount;
use App\Services\Mdm\Exceptions\MdmApiException;
use Carbon\Carbon;

class ApiMdmService implements MdmServiceInterface
{
    public function __construct(
        protected readonly MdmClient $client,
    ) {}

    public function getUnits(): array
    {
        $response = $this->client->units()->list();
        $units = $response['data'] ?? [];

        $mapped = array_values(array_map(function (array $unit): array {
            $jenjang = strtoupper((string) ($unit['jenjang'] ?? ''));

            return [
                'id' => (int) $unit['id'],
                'kode_unit' => (string) ($unit['kode_unit'] ?? ''),
                'nama_unit' => (string) ($unit['nama_unit'] ?? ''),
                'jenjang' => $jenjang,
                'supports_boarding' => in_array($jenjang, ['SMP', 'SMA', 'SMP_BOARDING', 'SMA_BOARDING'], true)
                    || str_contains(strtolower((string) ($unit['nama_unit'] ?? '')), 'boarding'),
                'is_aktif' => (bool) ($unit['is_aktif'] ?? true),
            ];
        }, array_filter($units, static fn (array $unit): bool => (bool) ($unit['is_aktif'] ?? true))));

        $order = [
            'TPA' => 1,
            'PG' => 2,
            'TK' => 3,
            'SD' => 4,
            'SMP' => 5,
            'SMP_BOARDING' => 6,
            'SMA' => 7,
            'SMA_BOARDING' => 8,
        ];

        usort($mapped, static fn (array $a, array $b): int => ($order[$a['jenjang']] ?? 99) <=> ($order[$b['jenjang']] ?? 99));

        return $mapped;
    }

    public function getActiveAcademicYear(): array
    {
        $response = $this->client->tahunAjaran()->list();
        $years = $response['data'] ?? [];

        foreach ($years as $year) {
            if (! empty($year['is_aktif'])) {
                return [
                    'id' => (int) $year['id'],
                    'kode' => (string) ($year['kode'] ?? ''),
                    'nama' => (string) ($year['nama'] ?? ''),
                    'semester' => (string) ($year['semester'] ?? 'ganjil'),
                    'is_aktif' => true,
                ];
            }
        }

        if ($years !== []) {
            $first = $years[0];

            return [
                'id' => (int) $first['id'],
                'kode' => (string) ($first['kode'] ?? ''),
                'nama' => (string) ($first['nama'] ?? ''),
                'semester' => (string) ($first['semester'] ?? 'ganjil'),
                'is_aktif' => (bool) ($first['is_aktif'] ?? false),
            ];
        }

        return [
            'id' => 1,
            'kode' => date('Y').'/'.(date('Y') + 1),
            'nama' => 'Tahun Ajaran '.date('Y').'/'.(date('Y') + 1),
            'semester' => 'ganjil',
            'is_aktif' => true,
        ];
    }

    public function verifyAlumni(int|string $unitId, string $nis, string $birthDate): ?array
    {
        $normalizedBirthDate = Carbon::parse($birthDate)->format('Y-m-d');
        $normalizedNis = trim($nis);
        $page = 1;

        do {
            $response = $this->client->siswa()->list([
                'page' => $page,
                'unit_id' => $unitId,
                'nis' => $normalizedNis,
            ]);

            foreach ($response['data'] ?? [] as $student) {
                $studentBirthDate = ! empty($student['tanggal_lahir'])
                    ? Carbon::parse((string) $student['tanggal_lahir'])->format('Y-m-d')
                    : null;
                $studentNis = trim((string) ($student['nis'] ?? ''));
                $studentNisn = trim((string) ($student['nisn'] ?? ''));

                if (
                    (int) ($student['unit_id'] ?? 0) === (int) $unitId
                    && ($studentNis === $normalizedNis || $studentNisn === $normalizedNis)
                    && $studentBirthDate === $normalizedBirthDate
                ) {
                    $orangTua = is_array($student['orang_tua'] ?? null) ? $student['orang_tua'] : [];

                    return [
                        'mdm_student_id' => (int) $student['id'],
                        'unit_id' => (int) $student['unit_id'],
                        'unit_name' => (string) ($student['unit']['nama_unit'] ?? ''),
                        'nis' => $studentNis !== '' ? $studentNis : $studentNisn,
                        'nisn' => $studentNisn,
                        'full_name' => (string) ($student['nama_lengkap'] ?? ''),
                        'birth_place' => (string) ($student['tempat_lahir'] ?? ''),
                        'birth_date' => $studentBirthDate,
                        'gender' => strtoupper((string) ($student['jenis_kelamin'] ?? '')) === 'P' ? 'Perempuan' : 'Laki-laki',
                        'address' => (string) ($student['alamat'] ?? ''),
                        'student_phone' => $student['no_hp'] ?? null,
                        'parent' => [
                            'father_name' => (string) ($orangTua['nama_ayah'] ?? '-'),
                            'father_education' => 'Lainnya',
                            'father_occupation' => (string) ($orangTua['pekerjaan_ayah'] ?? '-'),
                            'father_income' => (string) ($orangTua['penghasilan_ayah'] ?? 'Tidak Berpenghasilan'),
                            'father_phone' => (string) ($orangTua['telepon'] ?? '-'),
                            'mother_name' => (string) ($orangTua['nama_ibu'] ?? '-'),
                            'mother_education' => 'Lainnya',
                            'mother_occupation' => (string) ($orangTua['pekerjaan_ibu'] ?? '-'),
                            'mother_income' => (string) ($orangTua['penghasilan_ibu'] ?? 'Tidak Berpenghasilan'),
                            'mother_phone' => (string) ($orangTua['telepon'] ?? '-'),
                            'information_source' => 'Alumni',
                        ],
                    ];
                }
            }

            $lastPage = (int) ($response['meta']['last_page'] ?? 1);
            $page++;
        } while ($page <= $lastPage && $page <= 20);

        return null;
    }

    public function registerParent(array $payload): array
    {
        $filtered = array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null && $value !== ''
        );

        $response = $this->client->orangTua()->create($filtered);
        $data = $response['data'] ?? [];
        $orangTuaId = (int) ($data['id'] ?? 0);

        // Coba ambil mdm_user_id apabila MDM otomatis membuat akun user login untuk orang tua tersebut
        $mdmUserId = null;
        if (! empty($payload['email']) && ! empty($payload['password'])) {
            $authenticated = $this->authenticateParent((string) $payload['email'], (string) $payload['password']);
            $mdmUserId = $authenticated['mdm_user_id'] ?? null;
        }

        return [
            'mdm_orang_tua_id' => $orangTuaId,
            'mdm_user_id' => $mdmUserId,
            'telepon' => (string) ($data['telepon'] ?? $payload['telepon']),
            'email' => (string) ($data['email'] ?? $payload['email']),
        ];
    }

    public function authenticateParent(string $login, string $password): ?array
    {
        try {
            $response = $this->client->auth()->login($login, $password, 'ppdb_ph_parent');
            $user = $response['data']['user'] ?? null;

            if (! is_array($user) || empty($user['is_aktif'])) {
                return null;
            }

            $roles = array_map('strtolower', (array) ($user['roles'] ?? [$user['role'] ?? '']));
            if (! in_array('orang_tua', $roles, true) && empty($user['orang_tua_id'])) {
                return null;
            }

            $orangTua = is_array($user['orang_tua'] ?? null) ? $user['orang_tua'] : [];

            return [
                'mdm_user_id' => (int) $user['id'],
                'mdm_orang_tua_id' => isset($user['orang_tua_id']) ? (int) $user['orang_tua_id'] : (isset($orangTua['id']) ? (int) $orangTua['id'] : null),
                'name' => (string) ($user['name'] ?? ''),
                'email' => (string) ($user['email'] ?? ''),
                'phone' => $orangTua['telepon'] ?? null,
                'parent_profile' => $orangTua !== [] ? [
                    'father_name' => (string) ($orangTua['nama_ayah'] ?? '-'),
                    'father_education' => 'Lainnya',
                    'father_occupation' => (string) ($orangTua['pekerjaan_ayah'] ?? '-'),
                    'father_income' => (string) ($orangTua['penghasilan_ayah'] ?? '-'),
                    'father_phone' => (string) ($orangTua['telepon'] ?? '-'),
                    'mother_name' => (string) ($orangTua['nama_ibu'] ?? '-'),
                    'mother_education' => 'Lainnya',
                    'mother_occupation' => (string) ($orangTua['pekerjaan_ibu'] ?? '-'),
                    'mother_income' => (string) ($orangTua['penghasilan_ibu'] ?? '-'),
                    'mother_phone' => (string) ($orangTua['telepon'] ?? '-'),
                ] : null,
            ];
        } catch (MdmApiException) {
            return null;
        }
    }

    public function authenticateAdminSso(string $login, string $password): ?array
    {
        try {
            $response = $this->client->auth()->login($login, $password, 'ppdb_ph_admin');
            $user = $response['data']['user'] ?? null;

            if (! is_array($user) || empty($user['is_aktif'])) {
                return null;
            }

            $role = strtolower((string) ($user['role'] ?? ''));
            $roles = array_map('strtolower', (array) ($user['roles'] ?? []));
            if ($role !== '') {
                $roles[] = $role;
            }
            $roles = array_values(array_unique($roles));

            $staffRoles = ['guru', 'staf', 'kepala_sekolah', 'ketua_yayasan', 'pustakawan', 'musyrif', 'admin', 'super_admin'];
            $hasStaffRole = count(array_intersect($roles, $staffRoles)) > 0;

            if (! $hasStaffRole && (in_array($role, ['siswa', 'orang_tua'], true) || empty($user['karyawan_id']))) {
                return null;
            }

            return [
                'mdm_user_id' => (int) $user['id'],
                'name' => (string) ($user['name'] ?? ''),
                'email' => (string) ($user['email'] ?? ''),
                'phone' => $user['karyawan']['telepon'] ?? null,
                'role' => 'admin_ppdb',
            ];
        } catch (MdmApiException) {
            return null;
        }
    }

    public function pushAcceptedStudent(
        Registration $registration,
        StudentSiakadAccount $siakadAccount,
        string $defaultPassword,
    ): array {
        $rawNis = preg_replace('/\D/', '', (string) ($registration->nis ?? '')) ?? '';
        $nisn = strlen($rawNis) === 10
            ? $rawNis
            : date('y').str_pad((string) $registration->id, 8, '0', STR_PAD_LEFT);

        $localPart = strstr($siakadAccount->siakad_email, '@', true) ?: $siakadAccount->siakad_email;
        $username = trim((string) preg_replace('/[^a-zA-Z0-9_-]+/', '_', $localPart), '_');

        $registration->loadMissing('parentUser');

        $payload = array_filter([
            'nisn' => $nisn,
            'nis' => $registration->nis,
            'nama_lengkap' => $registration->full_name,
            'nama_panggilan' => $registration->first_name,
            'jenis_kelamin' => $registration->gender === 'Perempuan' ? 'P' : 'L',
            'tempat_lahir' => $registration->birth_place,
            'tanggal_lahir' => $registration->birth_date->format('Y-m-d'),
            'orang_tua_id' => $registration->parentUser?->mdm_orang_tua_id,
            'no_hp' => $registration->student_phone,
            'alamat' => $registration->address,
            'username' => $username,
            'password' => $defaultPassword,
            'unit_id' => $registration->mdm_target_unit_id,
            'angkatan' => (int) date('Y'),
            'status' => 'aktif',
        ], static fn (mixed $value): bool => $value !== null);

        $response = $this->client->siswa()->create($payload);
        $studentId = $response['data']['id'] ?? null;

        return [
            'synced' => true,
            'mdm_student_id' => $studentId !== null ? (int) $studentId : null,
            'message' => 'Data siswa dan akun SIAKAD berhasil disinkronkan ke MDM.',
        ];
    }
}
