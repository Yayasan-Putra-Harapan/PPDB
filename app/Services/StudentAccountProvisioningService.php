<?php

namespace App\Services;

use App\Contracts\MdmServiceInterface;
use App\Models\Registration;
use App\Models\StudentSiakadAccount;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class StudentAccountProvisioningService
{
    public const EMAIL_DOMAIN = 'siswa.putraharapan.my.id';

    public function __construct(
        protected readonly MdmServiceInterface $mdmService,
    ) {}

    /**
     * Buat akun SIAKAD dan NIS untuk pendaftaran yang diterima (idempoten).
     */
    public function provision(Registration $registration): StudentSiakadAccount
    {
        $prefix = $this->buildNisPrefix($registration);
        if (! is_string($registration->nis) || ! str_starts_with($registration->nis, $prefix)) {
            $nis = $this->generateUniqueNis($registration);
            $registration->update(['nis' => $nis]);
            $registration->refresh();
        }

        $account = $registration->siakadAccount()->first();
        $defaultPassword = $this->formatDefaultPassword($registration->birth_date);

        if (! $account) {
            $email = $this->generateUniqueEmail($registration->full_name);

            $account = StudentSiakadAccount::create([
                'registration_id' => $registration->id,
                'siakad_email' => $email,
                'password_hash' => Hash::make($defaultPassword),
                'initial_password_hint' => "Tanggal lahir 8 digit (DDMMYYYY), misal: {$defaultPassword}",
            ]);
        }

        if ($account->synced_to_mdm_at === null) {
            try {
                $syncResult = $this->mdmService->pushAcceptedStudent($registration, $account, $defaultPassword);

                if (! empty($syncResult['synced'])) {
                    $account->update([
                        'synced_to_mdm_at' => now(),
                        'mdm_student_id' => $syncResult['mdm_student_id'] ?? null,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('Gagal sinkronisasi siswa diterima ke MDM: '.$e->getMessage(), [
                    'registration_id' => $registration->id,
                ]);
            }
        }

        return $account->fresh();
    }

    /**
     * Parsing nama lengkap sesuai akta menjadi {nama_depan}.{nama_belakang}@siswa.putraharapan.my.id.
     *
     * @return array{first_name: string, last_name: ?string, local_part: string}
     */
    public function parseNameParts(string $fullName): array
    {
        $ascii = Str::ascii($fullName);
        $cleaned = preg_replace('/[^a-zA-Z\s]/', ' ', $ascii) ?? '';
        $normalized = strtolower(trim(preg_replace('/\s+/', ' ', $cleaned) ?? ''));

        if ($normalized === '') {
            return [
                'first_name' => 'siswa',
                'last_name' => null,
                'local_part' => 'siswa',
            ];
        }

        $words = explode(' ', $normalized);

        if (count($words) === 1) {
            return [
                'first_name' => $words[0],
                'last_name' => null,
                'local_part' => $words[0],
            ];
        }

        $firstName = $words[0];
        $lastName = $words[count($words) - 1];

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'local_part' => "{$firstName}.{$lastName}",
        ];
    }

    /**
     * Hasilkan email unik dengan akhiran angka jika sudah terdaftar.
     */
    public function generateUniqueEmail(string $fullName): string
    {
        $parts = $this->parseNameParts($fullName);
        $baseLocalPart = $parts['local_part'];

        $candidate = "{$baseLocalPart}@".self::EMAIL_DOMAIN;
        if (! StudentSiakadAccount::where('siakad_email', $candidate)->exists()) {
            return $candidate;
        }

        $suffix = 2;
        while (true) {
            $candidate = "{$baseLocalPart}{$suffix}@".self::EMAIL_DOMAIN;
            if (! StudentSiakadAccount::where('siakad_email', $candidate)->exists()) {
                return $candidate;
            }
            $suffix++;
        }
    }

    /**
     * Format password awal menjadi 8 digit DDMMYYYY dari tanggal lahir.
     */
    public function formatDefaultPassword(Carbon|\DateTimeInterface|string $birthDate): string
    {
        return Carbon::parse($birthDate)->format('dmY');
    }

    /**
     * Bangun prefix NIS: 4 digit tahun angkatan + 2 digit ID unit (YYYYUU).
     */
    public function buildNisPrefix(Registration $registration): string
    {
        $year = date('Y');
        if (
            is_string($registration->academic_year_name)
            && preg_match('/\b(20\d{2})\b/', $registration->academic_year_name, $matches) === 1
        ) {
            $year = $matches[1];
        }

        $unitCode = str_pad((string) $registration->mdm_target_unit_id, 2, '0', STR_PAD_LEFT);

        return "{$year}{$unitCode}";
    }

    /**
     * Hasilkan NIS unik dengan format: 4 digit tahun angkatan + 2 digit ID Unit + 3 digit nomor urut.
     */
    public function generateUniqueNis(Registration $registration): string
    {
        $prefix = $this->buildNisPrefix($registration);

        $existing = Registration::query()
            ->where('nis', 'like', "{$prefix}%")
            ->pluck('nis');

        $maxSequence = 0;
        foreach ($existing as $nis) {
            if (is_string($nis) && preg_match('/^'.preg_quote($prefix, '/').'(\d{3,})$/', $nis, $matches) === 1) {
                $seq = (int) $matches[1];
                if ($seq > $maxSequence) {
                    $maxSequence = $seq;
                }
            }
        }

        $nextSequence = $maxSequence + 1;
        while (true) {
            $candidate = $prefix.str_pad((string) $nextSequence, 3, '0', STR_PAD_LEFT);
            if (! Registration::where('nis', $candidate)->exists()) {
                return $candidate;
            }
            $nextSequence++;
        }
    }
}
