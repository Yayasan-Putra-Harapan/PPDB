<?php

namespace App\Services\Mdm;

use App\Services\Mdm\Exceptions\MdmApiException;
use App\Services\Mdm\Resources\AuthResource;
use App\Services\Mdm\Resources\CrudResource;
use App\Services\Mdm\Resources\DataQualityResource;
use App\Services\Mdm\Resources\KelasResource;
use App\Services\Mdm\Resources\UserResource;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use SplFileInfo;

class MdmClient
{
    public function __construct(
        protected readonly string $baseUrl,
        protected readonly ?string $token = null,
        protected readonly int $timeout = 15,
        protected readonly int $retryTimes = 2,
        protected readonly int $retrySleepMs = 200,
    ) {}

    public function hasToken(): bool
    {
        return is_string($this->token) && trim($this->token) !== '';
    }

    public function withToken(?string $token): self
    {
        return new self(
            baseUrl: $this->baseUrl,
            token: $token,
            timeout: $this->timeout,
            retryTimes: $this->retryTimes,
            retrySleepMs: $this->retrySleepMs,
        );
    }

    public function auth(): AuthResource
    {
        return new AuthResource($this);
    }

    public function units(): CrudResource
    {
        return new CrudResource($this, '/v1/units');
    }

    public function siswa(): CrudResource
    {
        return new CrudResource($this, '/v1/siswa', usesMultipart: true);
    }

    public function orangTua(): CrudResource
    {
        return new CrudResource($this, '/v1/orang-tua');
    }

    public function alumni(): CrudResource
    {
        return new CrudResource($this, '/v1/alumni', usesMultipart: true);
    }

    public function karyawan(): CrudResource
    {
        return new CrudResource($this, '/v1/karyawan', usesMultipart: true);
    }

    public function guru(): CrudResource
    {
        return new CrudResource($this, '/v1/guru', usesMultipart: true);
    }

    public function tahunAjaran(): CrudResource
    {
        return new CrudResource($this, '/v1/tahun-ajaran');
    }

    public function kelas(): KelasResource
    {
        return new KelasResource($this);
    }

    public function guruMapel(): CrudResource
    {
        return new CrudResource($this, '/v1/guru-mapel');
    }

    public function jadwalPelajaran(): CrudResource
    {
        return new CrudResource($this, '/v1/jadwal-pelajaran');
    }

    public function mataPelajaran(): CrudResource
    {
        return new CrudResource($this, '/v1/mata-pelajaran');
    }

    public function ekstrakurikuler(): CrudResource
    {
        return new CrudResource($this, '/v1/ekstrakurikuler');
    }

    public function bangunan(): CrudResource
    {
        return new CrudResource($this, '/v1/bangunan');
    }

    public function ruang(): CrudResource
    {
        return new CrudResource($this, '/v1/ruang');
    }

    public function vendor(): CrudResource
    {
        return new CrudResource($this, '/v1/vendor', usesMultipart: true);
    }

    public function users(): UserResource
    {
        return new UserResource($this);
    }

    public function dataQuality(): DataQualityResource
    {
        return new DataQualityResource($this);
    }

    public function get(string $path, array $query = []): array
    {
        return $this->decodeResponse(
            $this->buildRequest()->get($this->normalizePath($path), $query)
        );
    }

    public function post(string $path, array $data = []): array
    {
        return $this->decodeResponse(
            $this->buildRequest()->post($this->normalizePath($path), $data)
        );
    }

    public function postPublic(string $path, array $data = []): array
    {
        return $this->decodeResponse(
            $this->buildRequest(requireAuth: false)->post($this->normalizePath($path), $data)
        );
    }

    public function put(string $path, array $data = []): array
    {
        return $this->decodeResponse(
            $this->buildRequest()->put($this->normalizePath($path), $data)
        );
    }

    public function delete(string $path, array $query = []): array
    {
        return $this->decodeResponse(
            $this->buildRequest()->delete($this->normalizePath($path), $query)
        );
    }

    public function postMultipart(string $path, array $data = [], array $files = []): array
    {
        $request = $this->attachFiles($this->buildRequest(), $files);

        return $this->decodeResponse(
            $request->post($this->normalizePath($path), $this->prepareMultipartData($data))
        );
    }

    public function putMultipart(string $path, array $data = [], array $files = []): array
    {
        if ($files === []) {
            return $this->put($path, $data);
        }

        // PHP tidak mem-parsing multipart/form-data pada HTTP PUT mentah; gunakan method spoofing Laravel.
        $request = $this->attachFiles($this->buildRequest(), $files);
        $payload = $this->prepareMultipartData($data);
        $payload['_method'] = 'PUT';

        return $this->decodeResponse(
            $request->post($this->normalizePath($path), $payload)
        );
    }

    protected function buildRequest(bool $requireAuth = true): PendingRequest
    {
        if ($requireAuth && ! $this->hasToken()) {
            throw MdmApiException::missingToken();
        }

        $request = Http::baseUrl(rtrim($this->baseUrl, '/'))
            ->acceptJson()
            ->timeout($this->timeout);

        if ($this->retryTimes > 0) {
            $request->retry(
                $this->retryTimes,
                $this->retrySleepMs,
                static fn (\Throwable $exception): bool => $exception instanceof ConnectionException,
                throw: false,
            );
        }

        if ($requireAuth) {
            $request->withToken(trim((string) $this->token));
        }

        return $request;
    }

    protected function attachFiles(PendingRequest $request, array $files): PendingRequest
    {
        if ($files === []) {
            return $request->asMultipart();
        }

        foreach ($files as $field => $file) {
            if ($file === null) {
                continue;
            }

            if ($file instanceof UploadedFile) {
                $request->attach(
                    $field,
                    $file->getContent(),
                    $file->getClientOriginalName(),
                );
            } elseif ($file instanceof SplFileInfo) {
                $contents = file_get_contents($file->getRealPath() ?: $file->getPathname());
                $request->attach($field, $contents !== false ? $contents : '', $file->getFilename());
            } elseif (is_array($file) && array_key_exists('contents', $file)) {
                $request->attach(
                    $field,
                    $file['contents'],
                    $file['filename'] ?? "{$field}.bin",
                    $file['headers'] ?? [],
                );
            } elseif (is_string($file) && is_file($file)) {
                $contents = file_get_contents($file);
                $request->attach($field, $contents !== false ? $contents : '', basename($file));
            }
        }

        return $request;
    }

    protected function prepareMultipartData(array $data): array
    {
        $prepared = [];

        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }

            if (is_bool($value)) {
                $prepared[$key] = $value ? '1' : '0';
            } elseif (is_array($value)) {
                $prepared[$key] = $this->prepareMultipartData($value);
            } else {
                $prepared[$key] = (string) $value;
            }
        }

        return $prepared;
    }

    protected function normalizePath(string $path): string
    {
        return '/'.ltrim($path, '/');
    }

    protected function decodeResponse(Response $response): array
    {
        if ($response->failed()) {
            throw MdmApiException::fromResponse($response);
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }
}
