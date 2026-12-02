<?php

declare(strict_types=1);

namespace Alad;

/** Thrown for API errors (non-2xx) and transport failures. */
class AladException extends \RuntimeException
{
    /** @param array<string,mixed>|null $body */
    public function __construct(
        string $message,
        public readonly int $statusCode = 0,
        public readonly ?array $body = null,
    ) {
        parent::__construct($message, $statusCode);
    }
}
