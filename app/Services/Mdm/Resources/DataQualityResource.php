<?php

namespace App\Services\Mdm\Resources;

use App\Services\Mdm\MdmClient;

class DataQualityResource
{
    public function __construct(
        protected readonly MdmClient $client,
    ) {}

    /**
     * Ambil ringkasan audit kualitas data MDM.
     */
    public function summary(): array
    {
        return $this->client->get('/v1/data-quality');
    }
}
