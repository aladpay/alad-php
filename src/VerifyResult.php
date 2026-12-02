<?php

declare(strict_types=1);

namespace Alad;

/** The outcome of a payment verification. */
final class VerifyResult
{
    /**
     * @param array<string,mixed>|null $data
     * @param array<string,mixed> $raw
     */
    public function __construct(
        public readonly bool $valid,
        public readonly string $status,
        public readonly ?string $bank,
        public readonly bool $cached,
        public readonly ?array $data,
        public readonly ?string $error,
        public readonly array $raw,
    ) {
    }

    /** @param array<string,mixed> $m */
    public static function fromArray(array $m): self
    {
        return new self(
            valid: ($m['valid'] ?? false) === true,
            status: is_string($m['status'] ?? null) ? $m['status'] : '',
            bank: is_string($m['bank'] ?? null) ? $m['bank'] : null,
            cached: ($m['cached'] ?? false) === true,
            data: is_array($m['data'] ?? null) ? $m['data'] : null,
            error: is_string($m['error'] ?? null) ? $m['error'] : null,
            raw: $m,
        );
    }
}
