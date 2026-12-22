<?php

namespace App\Services\Mdm\Resources;

use App\Services\Mdm\MdmClient;

class UserResource
{
    public function __construct(
        protected readonly MdmClient $client,
    ) {}

    /**
     * Ambil daftar user terpaginasi.
     */
    public function list(array $query = []): array
    {
        return $this->client->get('/v1/users', $query);
    }

    /**
     * Alias dari list() untuk konsistensi pemanggilan.
     */
    public function all(array $query = []): array
    {
        return $this->list($query);
    }

    /**
     * Ambil detail satu user berdasarkan ID.
     */
    public function find(int|string $id, array $query = []): array
    {
        return $this->client->get("/v1/users/{$id}", $query);
    }
}
