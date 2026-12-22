<?php

namespace App\Services\Mdm;

use App\Contracts\MdmServiceInterface;
use App\Models\Registration;
use App\Models\StudentSiakadAccount;
use Carbon\Carbon;

class MockMdmService implements MdmServiceInterface
{
    public function getUnits(): array
    {
        return [
            [
                'id' => 6,
                'kode_unit' => 'TPA-PH',
                'nama_unit' => 'Taman Penitipan Anak Putra Harapan Purwokerto',
                'jenjang' => 'TPA',
                'supports_boarding' => false,
                'is_aktif' => true,
            ],
            [
                'id' => 1,
                'kode_unit' => 'PG-PH',
                'nama_unit' => 'Playgroup Putra Harapan Purwokerto',
                'jenjang' => 'PG',
                'supports_boarding' => false,
                'is_aktif' => true,
            ],
            [
                'id' => 2,
                'kode_unit' => 'TK-PH',
                'nama_unit' => 'TK Putra Harapan Purwokerto',
                'jenjang' => 'TK',
                'supports_boarding' => false,
                'is_aktif' => true,
            ],
            [
                'id' => 3,
                'kode_unit' => 'SD-PH',
                'nama_unit' => 'SD Putra Harapan Purwokerto',
                'jenjang' => 'SD',
                'supports_boarding' => false,
                'is_aktif' => true,
            ],
            [
                'id' => 4,
                'kode_unit' => 'SMP-PH',
                'nama_unit' => 'SMP Putra Harapan Purwokerto',
                'jenjang' => 'SMP',
                'supports_boarding' => true,
                'is_aktif' => true,
            ],
            [
                'id' => 5,
                'kode_unit' => 'SMA-PH',
                'nama_unit' => 'SMA Putra Harapan Purwokerto',
                'jenjang' => 'SMA',
                'supports_boarding' => true,
                'is_aktif' => true,
            ],
        ];
    }

    public function getActiveAcademicYear(): array
    {
        return [
            'id' => 1,
            'kode' => '2026/2027-GANJIL',
            'nama' => 'Tahun Ajaran 2026/2027',
            'semester' => 'ganjil',
            'is_aktif' => true,
        ];
    }

    public function verifyAlumni(int|string $unitId, string $nis, string $birthDate): ?array
    {
        $normalizedBirthDate = Carbon::parse($birthDate)->format('Y-m-d');
        $normalizedNis = trim($nis);

        $alumniRecords = [
            [
                'mdm_student_id' => 1001,
                'unit_id' => 2,
                'unit_name' => 'TK Putra Harapan Purwokerto',
                'nis' => '202302002',
                'nisn' => '3190002002',
                'full_name' => 'Aisyah Putri Ramadhani',
                'birth_place' => 'Purwokerto',
                'birth_date' => '2019-08-17',
                'gender' => 'Perempuan',
                'address' => 'Jl. Jend. Sudirman No. 45, Purwokerto',
                'student_phone' => null,
                'parent' => [
                    'father_name' => 'Hendra Wijaya',
                    'father_education' => 'S1',
                    'father_occupation' => 'Pegawai Swasta',
                    'father_income' => 'Rp 5.000.000 - Rp 10.000.000',
                    'father_phone' => '081311223344',
                    'mother_name' => 'Siti Aminah',
                    'mother_education' => 'S1',
                    'mother_occupation' => 'Guru',
                    'mother_income' => 'Rp 3.000.000 - Rp 5.000.000',
                    'mother_phone' => '081311223355',
                    'information_source' => 'Alumni',
                ],
            ],
            [
                'mdm_student_id' => 1002,
                'unit_id' => 3,
                'unit_name' => 'SD Putra Harapan Purwokerto',
                'nis' => '202001001',
                'nisn' => '0140001001',
                'full_name' => 'Eka Bintang Wicaksono',
                'birth_place' => 'Banyumas',
                'birth_date' => '2014-05-09',
                'gender' => 'Laki-laki',
                'address' => 'Perum Griya Satria Blok C-12, Purwokerto',
                'student_phone' => '085712345678',
                'parent' => [
                    'father_name' => 'Agus Wicaksono',
                    'father_education' => 'S2',
                    'father_occupation' => 'Dosen',
                    'father_income' => 'Rp 5.000.000 - Rp 10.000.000',
                    'father_phone' => '081222334455',
                    'mother_name' => 'Dewi Lestari',
                    'mother_education' => 'S1',
                    'mother_occupation' => 'Wiraswasta',
                    'mother_income' => 'Rp 3.000.000 - Rp 5.000.000',
                    'mother_phone' => '081222334466',
                    'information_source' => 'Alumni',
                ],
            ],
            [
                'mdm_student_id' => 1003,
                'unit_id' => 4,
                'unit_name' => 'SMP Putra Harapan Purwokerto',
                'nis' => '202203003',
                'nisn' => '0110003003',
                'full_name' => 'Muhammad Faiz Alfarizi',
                'birth_place' => 'Purwokerto',
                'birth_date' => '2011-03-21',
                'gender' => 'Laki-laki',
                'address' => 'Jl. Gerilya Barat No. 18, Purwokerto',
                'student_phone' => '085899887766',
                'parent' => [
                    'father_name' => 'Ahmad Fauzi',
                    'father_education' => 'S1',
                    'father_occupation' => 'Wiraswasta',
                    'father_income' => 'Rp 5.000.000 - Rp 10.000.000',
                    'father_phone' => '081344556677',
                    'mother_name' => 'Nurul Hidayah',
                    'mother_education' => 'SMA/SMK',
                    'mother_occupation' => 'Ibu Rumah Tangga',
                    'mother_income' => 'Tidak Berpenghasilan',
                    'mother_phone' => '081344556688',
                    'information_source' => 'Alumni',
                ],
            ],
        ];

        foreach ($alumniRecords as $record) {
            if (
                (int) $record['unit_id'] === (int) $unitId
                && $record['nis'] === $normalizedNis
                && $record['birth_date'] === $normalizedBirthDate
            ) {
                return $record;
            }
        }

        return null;
    }

    public function registerParent(array $payload): array
    {
        return [
            'mdm_orang_tua_id' => 7000 + random_int(1, 999),
            'mdm_user_id' => 9100 + random_int(1, 899),
            'telepon' => (string) $payload['telepon'],
            'email' => (string) $payload['email'],
        ];
    }

    public function authenticateParent(string $login, string $password): ?array
    {
        if ($login === 'ortu.alumni@putraharapan.my.id' && $password === 'password') {
            return [
                'mdm_user_id' => 9001,
                'mdm_orang_tua_id' => 7001,
                'name' => 'Agus Wicaksono (Orang Tua Alumni)',
                'email' => 'ortu.alumni@putraharapan.my.id',
                'phone' => '081222334455',
                'parent_profile' => [
                    'father_name' => 'Agus Wicaksono',
                    'father_education' => 'S2',
                    'father_occupation' => 'Dosen',
                    'father_income' => 'Rp 5.000.000 - Rp 10.000.000',
                    'father_phone' => '081222334455',
                    'mother_name' => 'Dewi Lestari',
                    'mother_education' => 'S1',
                    'mother_occupation' => 'Wiraswasta',
                    'mother_income' => 'Rp 3.000.000 - Rp 5.000.000',
                    'mother_phone' => '081222334466',
                ],
            ];
        }

        return null;
    }

    public function authenticateAdminSso(string $login, string $password): ?array
    {
        if ($login === 'sso.admin@putraharapan.my.id' && $password === 'password') {
            return [
                'mdm_user_id' => 8001,
                'name' => 'Admin SSO MDM Putra Harapan',
                'email' => 'sso.admin@putraharapan.my.id',
                'phone' => '081200001111',
                'role' => 'admin_ppdb',
            ];
        }

        return null;
    }

    public function pushAcceptedStudent(
        Registration $registration,
        StudentSiakadAccount $siakadAccount,
        string $defaultPassword,
    ): array {
        return [
            'synced' => true,
            'mdm_student_id' => 50000 + $registration->id,
            'message' => 'Mock sync ke MDM berhasil.',
        ];
    }
}
