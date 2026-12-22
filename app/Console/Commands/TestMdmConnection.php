<?php

namespace App\Console\Commands;

use App\Services\Mdm\Exceptions\MdmApiException;
use App\Services\Mdm\MdmClient;
use Illuminate\Console\Command;

class TestMdmConnection extends Command
{
    protected $signature = 'mdm:test {--token= : Override MDM API Bearer token untuk pengujian}';

    protected $description = 'Uji koneksi dan autentikasi ke REST API MDM Yayasan Putra Harapan';

    public function handle(MdmClient $client): int
    {
        $tokenOverride = $this->option('token');
        if (is_string($tokenOverride) && trim($tokenOverride) !== '') {
            $client = $client->withToken($tokenOverride);
        }

        if (! $client->hasToken()) {
            $this->error('MDM_API_TOKEN belum diisi di .env (atau gunakan --token=...).');

            return self::FAILURE;
        }

        $this->info('Menguji koneksi ke '.config('mdm.base_url').'...');

        try {
            $me = $client->auth()->me();
            $user = $me['data'] ?? [];
            $this->info('Autentikasi berhasil sebagai: '.($user['name'] ?? '-').' ('.($user['email'] ?? '-').')');

            $units = $client->units()->list();
            $totalUnits = $units['meta']['total'] ?? count($units['data'] ?? []);
            $this->info("Endpoint /v1/units dapat diakses (total unit: {$totalUnits}).");

            return self::SUCCESS;
        } catch (MdmApiException $e) {
            $this->error("Gagal terhubung ke API MDM [{$e->status}]: {$e->getMessage()}");

            return self::FAILURE;
        } catch (\Throwable $e) {
            $this->error("Terjadi kesalahan koneksi: {$e->getMessage()}");

            return self::FAILURE;
        }
    }
}
