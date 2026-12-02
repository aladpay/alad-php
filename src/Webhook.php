<?php

declare(strict_types=1);

namespace Alad;

/**
 * Helpers for the JSON body Alad POSTs to your callback URL.
 *
 * Alad does not yet sign webhooks. Treat the payload as a notification and
 * confirm the authoritative status with Client::getCheckout() before fulfilling.
 */
final class Webhook
{
    /**
     * @return array<string,mixed>
     */
    public static function parse(string $rawBody): array
    {
        $data = json_decode($rawBody, true);
        if (!is_array($data)) {
            throw new AladException('Invalid webhook body: not JSON');
        }
        return $data;
    }

    /** @param array<string,mixed> $event */
    public static function isPaid(array $event): bool
    {
        $status = $event['status'] ?? '';
        return $status === 'paid' || $status === 'completed';
    }
}
