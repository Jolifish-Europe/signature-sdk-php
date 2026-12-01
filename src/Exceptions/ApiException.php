<?php

declare(strict_types=1);

namespace Jolifish\Signature\Exceptions;

use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Throwable;

/**
 * Erreur renvoyée par l'API : { "error": { "code", "message", "errors" } }.
 */
class ApiException extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $errors
     */
    public function __construct(
        string $message,
        public readonly int $status,
        public readonly string $errorCode,
        public readonly array $errors = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }

    public static function fromResponse(ResponseInterface $response): self
    {
        $data = json_decode((string) $response->getBody(), true);
        $error = is_array($data) ? ($data['error'] ?? []) : [];

        return new self(
            (string) ($error['message'] ?? 'Erreur HTTP '.$response->getStatusCode()),
            $response->getStatusCode(),
            (string) ($error['code'] ?? 'http_error'),
            (array) ($error['errors'] ?? []),
        );
    }
}
