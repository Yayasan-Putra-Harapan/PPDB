<?php

namespace Tests\Feature;

use App\Services\Mdm\ApiMdmService;
use App\Services\Mdm\Exceptions\MdmApiException;
use App\Services\Mdm\MdmClient;
use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MdmClientTest extends TestCase
{
    protected function makeClient(?string $token = 'sk-yayasan-ph-test-token'): MdmClient
    {
        return new MdmClient(
            baseUrl: 'https://mdm.putraharapan.my.id/api',
            token: $token,
            timeout: 10,
            retryTimes: 0,
            retrySleepMs: 0,
        );
    }

    public function test_it_resolves_singleton_from_container_with_config(): void
    {
        config()->set('mdm.base_url', 'https://mdm.putraharapan.my.id/api');
        config()->set('mdm.token', 'sk-yayasan-ph-config-token');
        $this->app->forgetInstance(MdmClient::class);

        $client = $this->app->make(MdmClient::class);

        $this->assertTrue($client->hasToken());
    }

    public function test_protected_endpoint_throws_when_token_is_missing(): void
    {
        $client = $this->makeClient(null);

        $this->expectException(MdmApiException::class);
        $this->expectExceptionCode(401);

        $client->units()->list();
    }

    public function test_login_does_not_require_existing_token(): void
    {
        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/auth/login' => Http::response([
                'status' => 'success',
                'message' => 'Autentikasi berhasil.',
                'data' => [
                    'token' => 'sk-yayasan-ph-new',
                    'token_type' => 'Bearer',
                    'user' => ['id' => 1, 'name' => 'Admin PPDB'],
                ],
            ], 200),
        ]);

        $response = $this->makeClient(null)->auth()->login('admin@ph.sch.id', 'secret', 'ppdb_ph');

        $this->assertSame('sk-yayasan-ph-new', $response['data']['token']);

        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://mdm.putraharapan.my.id/api/v1/auth/login'
                && $request->method() === 'POST'
                && ! $request->hasHeader('Authorization')
                && $request['login'] === 'admin@ph.sch.id'
                && $request['device_name'] === 'ppdb_ph';
        });
    }

    public function test_authenticated_requests_send_bearer_token_and_accept_json(): void
    {
        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/auth/me' => Http::response([
                'status' => 'success',
                'data' => ['id' => 1, 'name' => 'Operator'],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/data-quality' => Http::response([
                'status' => 'success',
                'data' => ['summary' => 98.5],
                'timestamp' => '2026-12-17T00:00:00Z',
            ], 200),
        ]);

        $client = $this->makeClient('sk-yayasan-ph-abc');
        $me = $client->auth()->me();
        $dq = $client->dataQuality()->summary();

        $this->assertSame('Operator', $me['data']['name']);
        $this->assertSame(98.5, $dq['data']['summary']);

        Http::assertSent(function (Request $request): bool {
            return $request->hasHeader('Authorization', 'Bearer sk-yayasan-ph-abc')
                && $request->hasHeader('Accept', 'application/json');
        });
    }

    public function test_crud_and_kelas_nested_endpoints(): void
    {
        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/units*' => Http::response(['data' => [], 'meta' => ['total' => 2]], 200),
            'https://mdm.putraharapan.my.id/api/v1/tahun-ajaran' => Http::response(['data' => ['id' => 5]], 201),
            'https://mdm.putraharapan.my.id/api/v1/kelas/10/siswa' => Http::response([
                'message' => 'Siswa berhasil ditambahkan',
                'data' => ['enrolled' => 2, 'current_total' => 25, 'kapasitas' => 30],
            ], 201),
            'https://mdm.putraharapan.my.id/api/v1/kelas/10/siswa/99*' => Http::response([
                'message' => 'Siswa dikeluarkan',
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/kelas/10/transfer' => Http::response([
                'message' => 'Transfer berhasil',
                'data' => ['transferred' => 1, 'source_kelas' => '7A', 'target_kelas' => '7B'],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/kelas/10/jadwal*' => Http::response(['data' => []], 200),
        ]);

        $client = $this->makeClient();

        $units = $client->units()->list(['page' => 2]);
        $ta = $client->tahunAjaran()->create(['kode' => '2026/2027', 'nama' => '2026/2027', 'semester' => 'ganjil']);
        $plot = $client->kelas()->plotSiswa(10, [101, 102], '2026-07-15', 'PPDB Gelombang 1');
        $removed = $client->kelas()->removeSiswa(10, 99, 'Pindah');
        $transferred = $client->kelas()->transferSiswa(10, 11, [101], 'Naik kelas');
        $jadwal = $client->kelas()->jadwal(10, ['hari' => 'senin', 'is_aktif' => '1']);

        $this->assertSame(2, $units['meta']['total']);
        $this->assertSame(5, $ta['data']['id']);
        $this->assertSame(2, $plot['data']['enrolled']);
        $this->assertSame('Siswa dikeluarkan', $removed['message']);
        $this->assertSame(1, $transferred['data']['transferred']);
        $this->assertSame([], $jadwal['data']);
    }

    public function test_multipart_create_and_update_with_file(): void
    {
        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/siswa' => Http::response(['data' => ['id' => 12]], 201),
            'https://mdm.putraharapan.my.id/api/v1/siswa/12' => Http::response(['data' => ['id' => 12]], 200),
        ]);

        $client = $this->makeClient();
        $photo = UploadedFile::fake()->create('siswa.jpg', 100, 'image/jpeg');

        $created = $client->siswa()->create([
            'nisn' => '0123456789',
            'nama_lengkap' => 'Budi Santoso',
            'hapus_foto' => false,
        ], ['foto' => $photo]);

        $updated = $client->siswa()->update(12, [
            'nama_lengkap' => 'Budi Santoso S.',
        ], ['foto' => $photo]);

        $this->assertSame(12, $created['data']['id']);
        $this->assertSame(12, $updated['data']['id']);

        Http::assertSent(function (Request $request): bool {
            if ($request->url() !== 'https://mdm.putraharapan.my.id/api/v1/siswa/12') {
                return true;
            }

            return $request->method() === 'POST'
                && $request->isMultipart()
                && str_contains($request->body(), 'name="_method"')
                && str_contains($request->body(), 'PUT');
        });
    }

    public function test_validation_error_throws_mdm_api_exception_with_errors(): void
    {
        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/units' => Http::response([
                'message' => 'The kode unit has already been taken.',
                'errors' => [
                    'kode_unit' => ['The kode unit has already been taken.'],
                ],
            ], 422),
        ]);

        try {
            $this->makeClient()->units()->create(['kode_unit' => 'SD01']);
            $this->fail('Expected MdmApiException was not thrown.');
        } catch (MdmApiException $e) {
            $this->assertSame(422, $e->status);
            $this->assertSame('The kode unit has already been taken.', $e->getMessage());
            $this->assertArrayHasKey('kode_unit', $e->errors);
        }
    }

    public function test_artisan_mdm_test_command(): void
    {
        config()->set('mdm.token', '');
        $this->app->forgetInstance(MdmClient::class);

        $this->artisan('mdm:test')
            ->assertFailed();

        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/auth/me' => Http::response([
                'status' => 'success',
                'data' => ['id' => 1, 'name' => 'Admin MDM', 'email' => 'admin@putraharapan.my.id'],
            ], 200),
            'https://mdm.putraharapan.my.id/api/v1/units' => Http::response([
                'data' => [['id' => 1, 'nama_unit' => 'SDIT Putra Harapan']],
                'meta' => ['total' => 1],
            ], 200),
        ]);

        $this->artisan('mdm:test', ['--token' => 'sk-yayasan-ph-valid'])
            ->assertSuccessful();
    }

    public function test_api_mdm_service_registers_orang_tua_on_mdm(): void
    {
        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/orang-tua' => Http::response([
                'data' => [
                    'id' => 42,
                    'telepon' => '081234567890',
                    'email' => 'ayah@example.com',
                    'alamat' => 'Jl. Merdeka No. 5',
                ],
            ], 201),
            'https://mdm.putraharapan.my.id/api/v1/auth/login' => Http::response([
                'status' => 'success',
                'message' => 'Autentikasi berhasil.',
                'data' => [
                    'token' => 'sk-parent',
                    'token_type' => 'Bearer',
                    'user' => [
                        'id' => 88,
                        'name' => 'Ahmad',
                        'email' => 'ayah@example.com',
                        'role' => 'orang_tua',
                        'roles' => ['orang_tua'],
                        'is_aktif' => true,
                        'orang_tua_id' => 42,
                        'orang_tua' => ['id' => 42, 'telepon' => '081234567890'],
                    ],
                ],
            ], 200),
        ]);

        $service = new ApiMdmService($this->makeClient());
        $result = $service->registerParent([
            'nama_ayah' => 'Ahmad',
            'telepon' => '081234567890',
            'email' => 'ayah@example.com',
            'password' => 'secret123',
            'alamat' => 'Jl. Merdeka No. 5',
        ]);

        $this->assertSame(42, $result['mdm_orang_tua_id']);
        $this->assertSame(88, $result['mdm_user_id']);
    }

    public function test_api_mdm_service_authenticates_guru_and_staf_from_mdm(): void
    {
        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/auth/login' => Http::response([
                'status' => 'success',
                'message' => 'Autentikasi berhasil.',
                'data' => [
                    'token' => 'sk-guru',
                    'token_type' => 'Bearer',
                    'user' => [
                        'id' => 55,
                        'name' => 'Ustadz Ahmad',
                        'email' => 'ahmad.guru@putraharapan.my.id',
                        'role' => 'guru',
                        'roles' => ['guru'],
                        'is_aktif' => true,
                        'karyawan_id' => 12,
                        'karyawan' => ['id' => 12, 'telepon' => '081234500001'],
                    ],
                ],
            ], 200),
        ]);

        $service = new ApiMdmService($this->makeClient());
        $guru = $service->authenticateAdminSso('ahmad.guru@putraharapan.my.id', 'rahasia');

        $this->assertNotNull($guru);
        $this->assertSame(55, $guru['mdm_user_id']);
        $this->assertSame('admin_ppdb', $guru['role']);
        $this->assertSame('081234500001', $guru['phone']);
    }

    public function test_api_mdm_service_pushes_accepted_student_with_10_digit_nisn_and_valid_username(): void
    {
        Http::fake([
            'https://mdm.putraharapan.my.id/api/v1/siswa' => Http::response([
                'data' => ['id' => 777],
            ], 201),
        ]);

        $parent = \App\Models\User::factory()->make([
            'id' => 10,
            'mdm_orang_tua_id' => 42,
        ]);

        $registration = new \App\Models\Registration([
            'registration_number' => 'PPDB-2026-0009',
            'mdm_target_unit_id' => 5,
            'full_name' => 'Eka Bintang Wicaksono',
            'first_name' => 'eka',
            'birth_place' => 'Purwokerto',
            'birth_date' => '2010-05-09',
            'gender' => 'Laki-laki',
            'address' => 'Jl. Sudirman No. 1',
        ]);
        $registration->id = 9;
        $registration->setRelation('parentUser', $parent);

        $siakadAccount = new \App\Models\StudentSiakadAccount([
            'siakad_email' => 'eka.wicaksono@siswa.putraharapan.my.id',
        ]);

        $service = new ApiMdmService($this->makeClient());
        $result = $service->pushAcceptedStudent($registration, $siakadAccount, '09052010');

        $this->assertTrue($result['synced']);
        $this->assertSame(777, $result['mdm_student_id']);

        Http::assertSent(function (Request $request): bool {
            $body = $request->body();

            return $request->url() === 'https://mdm.putraharapan.my.id/api/v1/siswa'
                && preg_match('/\b\d{10}\b/', $body) === 1
                && str_contains($body, 'eka_wicaksono');
        });
    }
}
