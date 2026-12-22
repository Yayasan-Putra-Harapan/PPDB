<?php

namespace Tests\Feature;

use App\Models\AchievementLevel;
use App\Models\Registration;
use App\Models\User;
use Database\Seeders\AchievementLevelSeeder;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PpdbPhaseOneTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            AchievementLevelSeeder::class,
            AdminUserSeeder::class,
        ]);
    }

    public function test_parent_can_register_with_required_phone_and_view_dashboard(): void
    {
        $this->post('/register', [
            'name' => 'Siti Rahmawati',
            'email' => 'siti@example.com',
            'username' => 'siti.rahmawati',
            'telepon' => '081234567899',
            'alamat' => 'Jl. Jend. Sudirman No. 12, Purwokerto',
            'no_kk' => '3302010101010001',
            'nama_ayah' => 'Ahmad Hidayat',
            'pendidikan_ayah' => 'S1',
            'pekerjaan_ayah' => 'Pegawai Swasta',
            'penghasilan_ayah' => 'Rp 5.000.000 - Rp 10.000.000',
            'telepon_ayah' => '081211112222',
            'nama_ibu' => 'Siti Rahmawati',
            'pendidikan_ibu' => 'S1',
            'pekerjaan_ibu' => 'Wiraswasta',
            'penghasilan_ibu' => 'Rp 3.000.000 - Rp 5.000.000',
            'telepon_ibu' => '081234567899',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $user = User::where('email', 'siti@example.com')->firstOrFail();
        $this->assertSame('081234567899', $user->phone);
        $this->assertSame(User::ROLE_PARENT, $user->role);
        $this->assertSame(User::PROVIDER_MDM_SSO, $user->auth_provider);
        $this->assertNotNull($user->mdm_orang_tua_id);
        $this->assertSame('Ahmad Hidayat', $user->parent_profile['father_name']);
        $this->assertSame('Siti Rahmawati', $user->parent_profile['mother_name']);

        $this->get('/dashboard')->assertOk();

        // Daftar siswa baru tanpa mengisi ulang data orang tua
        $noneLevel = AchievementLevel::where('rating_scale', 0)->firstOrFail();
        $this->post('/pendaftaran/siswa-baru', [
            'mdm_target_unit_id' => 4,
            'is_boarding' => false,
            'full_name' => 'Zaidan Alfarizi',
            'birth_place' => 'Purwokerto',
            'birth_date' => '2014-01-10',
            'gender' => 'Laki-laki',
            'previous_school' => 'SD Negeri 1 Purwokerto',
            'special_needs' => 'Tidak',
            'address' => 'Jl. Jend. Sudirman No. 12, Purwokerto',
            'child_order' => 1,
            'is_kps_pkh_recipient' => false,
            'is_kip_kpb_recipient' => false,
            'is_pip_eligible' => false,
            'academic_score' => 89.5,
            'achievement_level_id' => $noneLevel->id,
            'information_source' => 'Website',
        ])->assertRedirect();

        $this->assertDatabaseHas('registration_parents', [
            'father_name' => 'Ahmad Hidayat',
            'mother_name' => 'Siti Rahmawati',
            'father_phone' => '081211112222',
            'mother_phone' => '081234567899',
            'information_source' => 'Website',
        ]);
    }

    public function test_returning_parent_can_login_via_mock_mdm(): void
    {
        $this->post('/login', [
            'email' => 'ortu.alumni@putraharapan.my.id',
            'password' => 'password',
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'ortu.alumni@putraharapan.my.id',
            'auth_provider' => User::PROVIDER_MDM_SSO,
            'role' => User::ROLE_PARENT,
        ]);
    }

    public function test_admin_can_login_via_local_seeder_and_mock_sso_and_role_guard_is_enforced(): void
    {
        $parent = User::where('email', 'ortu@example.com')->firstOrFail();
        $this->actingAs($parent)->get('/admin/pendaftar')->assertRedirect('/dashboard');

        $this->post('/logout');

        $this->post('/login', [
            'email' => 'sso.admin@putraharapan.my.id',
            'password' => 'password',
        ])->assertRedirect('/admin/pendaftar');

        $this->get('/admin/pendaftar')->assertOk();
        $this->get('/dashboard')->assertRedirect('/admin/pendaftar');
    }

    public function test_staff_and_admin_can_login_from_main_login_page_and_redirect_to_admin_dashboard(): void
    {
        // Login dengan akun admin lokal melalui /login
        $this->post('/login', [
            'email' => 'admin@putraharapan.my.id',
            'password' => 'password',
        ])->assertRedirect('/admin/pendaftar');

        $this->post('/logout');

        // Login dengan akun staf/admin MDM melalui /login
        $this->post('/login', [
            'email' => 'sso.admin@putraharapan.my.id',
            'password' => 'password',
        ])->assertRedirect('/admin/pendaftar');

        $this->assertAuthenticated();
        $this->get('/admin/pendaftar')->assertOk();
    }

    public function test_siswa_baru_registration_requires_certificate_only_when_achievement_selected(): void
    {
        Storage::fake('public');
        $parent = User::where('email', 'ortu@example.com')->firstOrFail();
        $nationalLevel = AchievementLevel::where('rating_scale', 4)->firstOrFail();
        $noneLevel = AchievementLevel::where('rating_scale', 0)->firstOrFail();

        $basePayload = [
            'mdm_target_unit_id' => 4,
            'is_boarding' => true,
            'full_name' => 'Muhammad Rafa Pratama',
            'birth_place' => 'Purwokerto',
            'birth_date' => '2013-04-12',
            'gender' => 'Laki-laki',
            'previous_school' => 'SD Negeri 2 Purwokerto',
            'special_needs' => 'Tidak',
            'address' => 'Jl. Overste Isdiman No. 10',
            'child_order' => 1,
            'student_phone' => '085612345678',
            'is_kps_pkh_recipient' => false,
            'is_kip_kpb_recipient' => false,
            'is_pip_eligible' => false,
            'father_name' => 'Rahmat Hidayat',
            'father_education' => 'S1',
            'father_occupation' => 'Pegawai Swasta',
            'father_income' => 'Rp 5.000.000 - Rp 10.000.000',
            'father_phone' => '081211112222',
            'mother_name' => 'Rina Kartika',
            'mother_education' => 'S1',
            'mother_occupation' => 'Guru',
            'mother_income' => 'Rp 3.000.000 - Rp 5.000.000',
            'mother_phone' => '081233334444',
            'information_source' => 'Media Sosial',
            'academic_score' => 91.5,
        ];

        // Memilih prestasi nasional tanpa file sertifikat harus gagal validasi
        $this->actingAs($parent)
            ->post('/pendaftaran/siswa-baru', [
                ...$basePayload,
                'achievement_level_id' => $nationalLevel->id,
            ])
            ->assertSessionHasErrors('achievement_certificate');

        // Dengan sertifikat -> berhasil
        $response = $this->actingAs($parent)
            ->post('/pendaftaran/siswa-baru', [
                ...$basePayload,
                'achievement_level_id' => $nationalLevel->id,
                'achievement_certificate' => UploadedFile::fake()->create('piagam.pdf', 200, 'application/pdf'),
            ]);

        $registration = Registration::firstOrFail();
        $response->assertRedirect(route('parent.registrations.success', $registration));
        $this->assertTrue($registration->is_boarding);
        $this->assertNotNull($registration->achievement_certificate_path);
        Storage::disk('public')->assertExists($registration->achievement_certificate_path);

        // Tanpa prestasi tambahan -> berhasil tanpa sertifikat
        $this->actingAs($parent)
            ->post('/pendaftaran/siswa-baru', [
                ...$basePayload,
                'full_name' => 'Bintang',
                'achievement_level_id' => $noneLevel->id,
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('registrations', 2);
    }

    public function test_alumni_verification_and_submission_then_admin_interview_and_acceptance_flow(): void
    {
        $parent = User::where('email', 'ortu@example.com')->firstOrFail();
        $admin = User::where('email', 'admin@putraharapan.my.id')->firstOrFail();

        // 1. Verifikasi alumni gagal jika NIS tidak cocok
        $this->actingAs($parent)
            ->postJson('/pendaftaran/verifikasi-alumni', [
                'mdm_origin_unit_id' => 3,
                'nis' => '999999',
                'birth_date' => '2014-05-09',
            ])
            ->assertStatus(422);

        // 2. Verifikasi alumni berhasil menggunakan data MockMdmService
        $this->actingAs($parent)
            ->postJson('/pendaftaran/verifikasi-alumni', [
                'mdm_origin_unit_id' => 3,
                'nis' => '202001001',
                'birth_date' => '2014-05-09',
            ])
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('alumni.full_name', 'Eka Bintang Wicaksono');

        // 3. Submit jalur alumni
        $this->actingAs($parent)
            ->post('/pendaftaran/alumni', [
                'mdm_target_unit_id' => 4,
                'is_boarding' => true,
                'mdm_origin_unit_id' => 3,
                'nis' => '202001001',
                'birth_date' => '2014-05-09',
            ])
            ->assertRedirect();

        $registration = Registration::firstOrFail();
        $this->assertSame(Registration::TYPE_ALUMNI, $registration->registration_type);
        $this->assertSame('Eka Bintang Wicaksono', $registration->full_name);

        // 4. Admin mencatat jadwal wawancara
        $this->actingAs($admin)
            ->post("/admin/pendaftar/{$registration->id}/jadwal-wawancara", [
                'scheduled_at' => '2026-12-20 09:30:00',
                'location_or_link' => 'Gedung SMP Putra Harapan Ruang 1',
                'notes' => 'Orang tua sudah dihubungi via WA',
            ])
            ->assertRedirect();

        $registration->refresh();
        $this->assertSame(Registration::STATUS_TERJADWAL_WAWANCARA, $registration->status);

        // 5. Admin menetapkan Lulus / Diterima -> auto-generate akun SIAKAD & sync ke MDM
        $this->actingAs($admin)
            ->post("/admin/pendaftar/{$registration->id}/terima")
            ->assertRedirect();

        $registration->refresh();
        $this->assertSame(Registration::STATUS_DITERIMA, $registration->status);
        $this->assertSame('202604001', $registration->nis);
        $this->assertDatabaseHas('student_siakad_accounts', [
            'registration_id' => $registration->id,
            'siakad_email' => 'eka.wicaksono@siswa.putraharapan.my.id',
        ]);

        // 6. Dashboard orang tua menampilkan akun SIAKAD & menandai hasil sudah dibuka sekali saja
        $this->actingAs($parent)
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('eka.wicaksono@siswa.putraharapan.my.id')
            ->assertSee('09052014');

        $this->assertNull($registration->fresh()->result_opened_at);

        $this->actingAs($parent)
            ->postJson("/pendaftaran/{$registration->id}/buka-hasil")
            ->assertOk()
            ->assertJsonPath('result_opened', true);

        $this->assertNotNull($registration->fresh()->result_opened_at);
    }
}
