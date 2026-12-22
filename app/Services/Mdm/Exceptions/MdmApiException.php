<?php

namespace App\Services\Mdm\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

class MdmApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $status = null,
        public readonly array $errors = [],
        public readonly array $body = [],
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $status ?? 0, $previous);
    }

    public static function missingToken(): self
    {
        return new self(
            'MDM API token belum dikonfigurasi. Silakan isi MDM_API_TOKEN di file .env.',
            401,
        );
    }

    public static function fromResponse(Response $response): self
    {
        $json = $response->json();
        $body = is_array($json) ? $json : [];
        $errors = is_array($body['errors'] ?? null) ? $body['errors'] : [];
        $message = is_string($body['message'] ?? null) && $body['message'] !== ''
            ? $body['message']
            : "MDM API request failed with HTTP status {$response->status()}.";

        return new self(
            message: $message,
            status: $response->status(),
            errors: $errors,
            body: $body,
        );
    }
}
