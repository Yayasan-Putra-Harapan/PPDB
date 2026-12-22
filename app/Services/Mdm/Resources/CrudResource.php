<?php

namespace App\Services\Mdm\Resources;

use App\Services\Mdm\MdmClient;

class CrudResource
{
    public function __construct(
        protected readonly MdmClient $client,
        protected readonly string $endpoint,
        protected readonly bool $usesMultipart = false,
    ) {}

    /**
     * Ambil daftar resource terpaginasi.
     */
    public function list(array $query = []): array
    {
        return $this->client->get($this->endpoint, $query);
    }

    /**
     * Alias dari list() untuk konsistensi pemanggilan.
     */
    public function all(array $query = []): array
    {
        return $this->list($query);
    }

    /**
     * Ambil detail satu resource berdasarkan ID.
     */
    public function find(int|string $id, array $query = []): array
    {
        return $this->client->get("{$this->endpoint}/{$id}", $query);
    }

    /**
     * Buat resource baru.
     */
    public function create(array $data, array $files = []): array
    {
        if ($this->usesMultipart || $files !== []) {
            return $this->client->postMultipart($this->endpoint, $data, $files);
        }

        return $this->client->post($this->endpoint, $data);
    }

    /**
     * Perbarui resource berdasarkan ID.
     */
    public function update(int|string $id, array $data, array $files = []): array
    {
        $path = "{$this->endpoint}/{$id}";

        if ($this->usesMultipart || $files !== []) {
            return $this->client->putMultipart($path, $data, $files);
        }

        return $this->client->put($path, $data);
    }

    /**
     * Hapus resource berdasarkan ID.
     */
    public function delete(int|string $id, array $query = []): array
    {
        return $this->client->delete("{$this->endpoint}/{$id}", $query);
    }
}
