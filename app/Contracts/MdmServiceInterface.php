<?php

namespace App\Contracts;

use App\Models\Registration;
use App\Models\StudentSiakadAccount;

interface MdmServiceInterface
{
    /**
     * Ambil daftar unit / jenjang pendidikan Yayasan Putra Harapan dari MDM.
     *
     * @return array<int, array{
     *     id: int,
     *     kode_unit: string,
     *     nama_unit: string,
     *     jenjang: string,
     *     supports_boarding: bool,
     *     is_aktif: bool
     * }>
     */
    public function getUnits(): array;

    /**
     * Ambil tahun ajaran aktif dari MDM.
     *
     * @return array{
     *     id: int,
     *     kode: string,
     *     nama: string,
     *     semester: string,
     *     is_aktif: bool
     * }
     */
    public function getActiveAcademicYear(): array;

    /**
     * Verifikasi data siswa alumni yayasan berdasarkan unit asal, NIS, dan tanggal lahir.
     *
     * @return array<string, mixed>|null
     */
    public function verifyAlumni(int|string $unitId, string $nis, string $birthDate): ?array;

    /**
     * Daftarkan akun orang tua baru ke entitas OrangTua di MDM.
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     mdm_orang_tua_id: int,
     *     mdm_user_id: ?int,
     *     telepon: string,
     *     email: string
     * }
     */
    public function registerParent(array $payload): array;

    /**
     * Autentikasi akun orang tua lama yang sudah terdaftar di MDM.
     *
     * @return array{
     *     mdm_user_id: int,
     *     mdm_orang_tua_id: ?int,
     *     name: string,
     *     email: string,
     *     phone: ?string
     * }|null
     */
    public function authenticateParent(string $login, string $password): ?array;

    /**
     * Kerangka SSO Admin/Panitia PPDB melalui MDM.
     *
     * @return array{
     *     mdm_user_id: int,
     *     name: string,
     *     email: string,
     *     phone: ?string,
     *     role: string
     * }|null
     */
    public function authenticateAdminSso(string $login, string $password): ?array;

    /**
     * Kirim data siswa yang berstatus diterima beserta akun SIAKAD ke MDM.
     *
     * @return array{
     *     synced: bool,
     *     mdm_student_id: ?int,
     *     message: string
     * }
     */
    public function pushAcceptedStudent(
        Registration $registration,
        StudentSiakadAccount $siakadAccount,
        string $defaultPassword,
    ): array;
}
