<?php

namespace App\Services\Mdm\Resources;

use App\Services\Mdm\MdmClient;

class KelasResource extends CrudResource
{
    public function __construct(MdmClient $client)
    {
        parent::__construct($client, '/v1/kelas');
    }

    /**
     * Daftar siswa (anggota kelas) pada suatu kelas.
     */
    public function siswa(int|string $kelasId, array $query = []): array
    {
        return $this->client->get("/v1/kelas/{$kelasId}/siswa", $query);
    }

    /**
     * Plot / daftarkan siswa ke dalam kelas.
     *
     * @param  array<int, int>  $siswaIds
     */
    public function plotSiswa(
        int|string $kelasId,
        array $siswaIds,
        ?string $tanggalMasuk = null,
        ?string $keterangan = null,
    ): array {
        $payload = array_filter([
            'siswa_ids' => $siswaIds,
            'tanggal_masuk' => $tanggalMasuk,
            'keterangan' => $keterangan,
        ], static fn (mixed $value): bool => $value !== null);

        return $this->client->post("/v1/kelas/{$kelasId}/siswa", $payload);
    }

    /**
     * Keluarkan seorang siswa dari kelas.
     */
    public function removeSiswa(int|string $kelasId, int|string $siswaId, ?string $keterangan = null): array
    {
        $query = $keterangan !== null ? ['keterangan' => $keterangan] : [];

        return $this->client->delete("/v1/kelas/{$kelasId}/siswa/{$siswaId}", $query);
    }

    /**
     * Pindahkan siswa dari kelas asal ke kelas tujuan.
     *
     * @param  array<int, int>  $siswaIds
     */
    public function transferSiswa(
        int|string $sourceKelasId,
        int $targetKelasId,
        array $siswaIds,
        ?string $keterangan = null,
    ): array {
        $payload = array_filter([
            'target_kelas_id' => $targetKelasId,
            'siswa_ids' => $siswaIds,
            'keterangan' => $keterangan,
        ], static fn (mixed $value): bool => $value !== null);

        return $this->client->post("/v1/kelas/{$sourceKelasId}/transfer", $payload);
    }

    /**
     * Daftar plotting guru mata pelajaran pada kelas tertentu.
     */
    public function guruMapel(int|string $kelasId, array $query = []): array
    {
        return $this->client->get("/v1/kelas/{$kelasId}/guru-mapel", $query);
    }

    /**
     * Daftar jadwal pelajaran pada kelas tertentu.
     */
    public function jadwal(int|string $kelasId, array $query = []): array
    {
        return $this->client->get("/v1/kelas/{$kelasId}/jadwal", $query);
    }
}
