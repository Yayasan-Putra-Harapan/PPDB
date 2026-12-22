<?php

namespace Tests\Unit;

use App\Models\Registration;
use App\Models\User;
use App\Services\StudentAccountProvisioningService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentAccountProvisioningServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_parses_one_two_and_more_than_two_word_names(): void
    {
        $service = app(StudentAccountProvisioningService::class);

        $oneWord = $service->parseNameParts('Bintang');
        $this->assertSame('bintang', $oneWord['local_part']);

        $twoWords = $service->parseNameParts('Eka Bintang');
        $this->assertSame('eka.bintang', $twoWords['local_part']);

        $threeWords = $service->parseNameParts('Eka Bintang Wicaksono');
        $this->assertSame('eka.wicaksono', $threeWords['local_part']);

        $noisyName = $service->parseNameParts('  Muhammad   Faiz Al-Farizi, S. ');
        $this->assertSame('muhammad.s', $noisyName['local_part']);
    }

    public function test_it_formats_default_password_as_ddmmyyyy(): void
    {
        $service = app(StudentAccountProvisioningService::class);

        $this->assertSame('09052012', $service->formatDefaultPassword('2012-05-09'));
        $this->assertSame('17082019', $service->formatDefaultPassword('2019-08-17'));
    }

    public function test_it_provisions_siakad_account_with_deduplicated_email_and_hashed_password(): void
    {
        $service = app(StudentAccountProvisioningService::class);
        $parent = User::factory()->create(['role' => User::ROLE_PARENT, 'phone' => '08123456789']);

        $reg1 = $this->createRegistration($parent, 'PPDB-2026-0001', 'Eka Bintang Wicaksono', '2012-05-09');
        $reg2 = $this->createRegistration($parent, 'PPDB-2026-0002', 'Eka Putra Wicaksono', '2013-11-20');
        $reg3 = $this->createRegistration($parent, 'PPDB-2026-0003', 'Eka Andi Wicaksono', '2014-01-02');

        $acc1 = $service->provision($reg1);
        $acc2 = $service->provision($reg2);
        $acc3 = $service->provision($reg3);

        $this->assertSame('eka.wicaksono@siswa.putraharapan.my.id', $acc1->siakad_email);
        $this->assertSame('eka.wicaksono2@siswa.putraharapan.my.id', $acc2->siakad_email);
        $this->assertSame('eka.wicaksono3@siswa.putraharapan.my.id', $acc3->siakad_email);

        $this->assertTrue(Hash::check('09052012', $acc1->password_hash));
        $this->assertTrue(Hash::check('20112013', $acc2->password_hash));
        $this->assertNotNull($acc1->synced_to_mdm_at);
        $this->assertNotNull($acc1->mdm_student_id);

        // NIS otomatis: 4 digit tahun angkatan (2026) + 2 digit ID unit (04) + 3 digit urut (001..003)
        $this->assertSame('202604001', $reg1->fresh()->nis);
        $this->assertSame('202604002', $reg2->fresh()->nis);
        $this->assertSame('202604003', $reg3->fresh()->nis);

        // Idempotent: calling again returns the exact same record and keeps NIS unchanged
        $acc1Again = $service->provision($reg1->fresh());
        $this->assertSame($acc1->id, $acc1Again->id);
        $this->assertSame('202604001', $reg1->fresh()->nis);
    }

    protected function createRegistration(User $parent, string $number, string $fullName, string $birthDate): Registration
    {
        return Registration::create([
            'registration_number' => $number,
            'parent_user_id' => $parent->id,
            'registration_type' => Registration::TYPE_SISWA_BARU,
            'mdm_target_unit_id' => 4,
            'unit_name' => 'SMP Putra Harapan Purwokerto',
            'mdm_academic_year_id' => 1,
            'academic_year_name' => 'Tahun Ajaran 2026/2027',
            'is_boarding' => false,
            'full_name' => $fullName,
            'first_name' => 'eka',
            'last_name' => 'wicaksono',
            'birth_place' => 'Purwokerto',
            'birth_date' => $birthDate,
            'gender' => 'Laki-laki',
            'previous_school' => 'SD Negeri 1 Purwokerto',
            'special_needs' => 'Tidak',
            'address' => 'Jl. Sudirman No. 1',
            'child_order' => 1,
            'is_kps_pkh_recipient' => false,
            'is_kip_kpb_recipient' => false,
            'is_pip_eligible' => false,
            'status' => Registration::STATUS_DITERIMA,
        ]);
    }
}
