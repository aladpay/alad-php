<?php

declare(strict_types=1);

namespace Alad;

use Alad\Http\CurlHttpClient;
use Alad\Http\HttpClient;

/**
 * Client for the Alad payments API.
 *
 * ```php
 * $alad = new \Alad\Client('lk_live_...');
 * $checkout = $alad->createCheckout(['amount' => 250, 'success_url' => '...']);
 * header('Location: ' . $checkout->payUrl);
 * ```
 */
final class Client
{
    public const VERSION = '0.1.0';
    public const DEFAULT_BASE_URL = 'https://api.alad.et';

    private readonly string $baseUrl;
    private readonly HttpClient $http;

    public function __construct(
        private readonly string $apiKey,
        string $baseUrl = self::DEFAULT_BASE_URL,
        ?HttpClient $http = null,
    ) {
        if ($apiKey === '') {
            throw new AladException('apiKey is required');
        }
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->http = $http ?? new CurlHttpClient();
    }

    /**
     * Create a hosted checkout session. Keys mirror the API
     * (amount, success_url, failure_url, cancel_url, callback_url, nonce,
     * expires_minutes, metadata, items, settlement_accounts, name, phone, email).
     *
     * @param array<string,mixed> $params
     */
    public function createCheckout(array $params): Checkout
    {
        $env = $this->request('POST', '/api/v1/checkout/session', body: $params);
        $data = is_array($env['data'] ?? null) ? $env['data'] : [];
        if (!isset($data['order_id']) && isset($env['order_id'])) {
            $data['order_id'] = $env['order_id'];
        }
        if (!isset($data['pay_url']) && isset($env['pay_url'])) {
            $data['pay_url'] = $env['pay_url'];
        }
        return Checkout::fromArray($data);
    }

    public function getCheckout(string $token): Checkout
    {
        $env = $this->request('GET', '/api/v1/checkouts/' . rawurlencode($token));
        return Checkout::fromArray($this->pick($env, 'checkout', 'data'));
    }

    public function cancelCheckout(string $token): Checkout
    {
        $env = $this->request('POST', '/api/v1/checkouts/' . rawurlencode($token) . '/cancel');
        return Checkout::fromArray($this->pick($env, 'checkout', 'data'));
    }

    /** @param array<string,mixed> $params */
    public function confirmCheckout(string $token, array $params): Checkout
    {
        $env = $this->request('POST', '/api/v1/checkouts/' . rawurlencode($token) . '/confirm', body: $params);
        return Checkout::fromArray($this->pick($env, 'checkout', 'data'));
    }

    /**
     * Verify a payment at the source. Provide a receipt url, or bank + reference.
     *
     * @param array<string,mixed> $params
     */
    public function verify(array $params): VerifyResult
    {
        $env = $this->request('GET', '/api/v2/verify', query: $params);
        return VerifyResult::fromArray($env);
    }

    /** @return array<int,array<string,mixed>> */
    public function listInstitutions(): array
    {
        $env = $this->request('GET', '/api/v1/institutions');
        return is_array($env['data'] ?? null) ? $env['data'] : [];
    }

    /** @return array<int,array<string,mixed>> */
    public function listPlans(): array
    {
        $env = $this->request('GET', '/api/v1/plans');
        return is_array($env['data'] ?? null) ? $env['data'] : [];
    }

    /** @return array<string,mixed> */
    public function getStatus(): array
    {
        return $this->request('GET', '/api/v1/status');
    }

    /**
     * @param array<string,mixed> $query
     * @param array<string,mixed>|null $body
     * @return array<string,mixed>
     */
    private function request(string $method, string $path, array $query = [], ?array $body = null): array
    {
        $url = $this->baseUrl . $path;
        $clean = array_filter($query, static fn ($v) => $v !== null && $v !== '');
        if ($clean !== []) {
            $url .= '?' . http_build_query($clean);
        }

        $headers = [
            'Authorization' => 'Bearer ' . $this->apiKey,
            'Accept' => 'application/json',
            'User-Agent' => 'alad-php/' . self::VERSION,
        ];
        $payload = null;
        if ($body !== null) {
            $headers['Content-Type'] = 'application/json';
            $payload = json_encode($body, JSON_THROW_ON_ERROR);
        }

        [$status, $raw] = $this->http->request($method, $url, $headers, $payload);

        $decoded = $raw === '' ? [] : json_decode($raw, true);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        if ($status < 200 || $status >= 300) {
            $msg = '';
            foreach (['msg', 'error', 'message'] as $k) {
                if (isset($decoded[$k]) && is_string($decoded[$k]) && $decoded[$k] !== '') {
                    $msg = $decoded[$k];
                    break;
                }
            }
            throw new AladException($msg !== '' ? $msg : "HTTP $status", $status, $decoded);
        }

        return $decoded;
    }

    /**
     * @param array<string,mixed> $m
     * @return array<string,mixed>
     */
    private function pick(array $m, string ...$keys): array
    {
        foreach ($keys as $k) {
            if (isset($m[$k]) && is_array($m[$k])) {
                return $m[$k];
            }
        }
        return [];
    }
}
