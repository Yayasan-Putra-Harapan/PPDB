<?php

namespace App\Services\Mdm\Resources;

use App\Services\Mdm\MdmClient;

class AuthResource
{
    public function __construct(
        protected readonly MdmClient $client,
    ) {}

    /**
     * Autentikasi kredensial user ke API MDM dan kembalikan token Sanctum.
     */
    public function login(string $login, string $password, ?string $deviceName = null): array
    {
        $payload = [
            'login' => $login,
            'password' => $password,
        ];

        if ($deviceName !== null && $deviceName !== '') {
            $payload['device_name'] = $deviceName;
        }

        return $this->client->postPublic('/v1/auth/login', $payload);
    }

    /**
     * Ambil profil user yang sedang terautentikasi.
     */
    public function me(): array
    {
        return $this->client->get('/v1/auth/me');
    }

    /**
     * Cabut token akses yang sedang digunakan (logout).
     */
    public function logout(): array
    {
        return $this->client->post('/v1/auth/logout');
    }
}
