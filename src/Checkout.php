<?php

declare(strict_types=1);

namespace Alad;

/** A hosted checkout session. */
final class Checkout
{
    /** @param array<string,mixed> $raw */
    public function __construct(
        public readonly string $orderId,
        public readonly string $token,
        public readonly string $status,
        public readonly float $amount,
        public readonly string $currency,
        public readonly ?string $paymentMethod,
        public readonly ?string $paymentReference,
        public readonly ?string $payUrl,
        public readonly ?string $expiresAt,
        public readonly array $raw,
    ) {
    }

    /** @param array<string,mixed> $m */
    public static function fromArray(array $m): self
    {
        $str = static function (array $m, string ...$keys): ?string {
            foreach ($keys as $k) {
                if (isset($m[$k]) && is_string($m[$k]) && $m[$k] !== '') {
                    return $m[$k];
                }
            }
            return null;
        };
        $num = static function (array $m, string ...$keys): float {
            foreach ($keys as $k) {
                if (isset($m[$k]) && (is_int($m[$k]) || is_float($m[$k]))) {
                    return (float) $m[$k];
                }
            }
            return 0.0;
        };

        return new self(
            orderId: $str($m, 'order_id', 'sessionId', 'session_id') ?? '',
            token: $str($m, 'token') ?? '',
            status: $str($m, 'status') ?? '',
            amount: $num($m, 'amount', 'totalAmount', 'total_amount'),
            currency: $str($m, 'currency') ?? '',
            paymentMethod: $str($m, 'payment_method'),
            paymentReference: $str($m, 'payment_reference'),
            payUrl: $str($m, 'pay_url', 'paymentUrl', 'payment_url'),
            expiresAt: $str($m, 'expires_at'),
            raw: $m,
        );
    }

    public function isPaid(): bool
    {
        return $this->status === 'paid' || $this->status === 'completed';
    }
}
