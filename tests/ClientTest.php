<?php

declare(strict_types=1);

namespace Alad\Tests;

use Alad\AladException;
use Alad\Client;
use Alad\Http\HttpClient;
use Alad\Webhook;
use PHPUnit\Framework\TestCase;

final class FakeHttp implements HttpClient
{
    public ?string $method = null;
    public ?string $url = null;
    /** @var array<string,string> */
    public array $headers = [];
    public ?string $body = null;

    public function __construct(private readonly int $status, private readonly string $response)
    {
    }

    public function request(string $method, string $url, array $headers, ?string $body): array
    {
        $this->method = $method;
        $this->url = $url;
        $this->headers = $headers;
        $this->body = $body;
        return [$this->status, $this->response];
    }
}

final class ClientTest extends TestCase
{
    public function testCreateCheckout(): void
    {
        $http = new FakeHttp(201, json_encode([
            'success' => true,
            'order_id' => 'LK123',
            'pay_url' => 'https://pay.alad.et/LK123',
            'data' => ['sessionId' => 'LK123', 'token' => 'tok_1', 'paymentUrl' => 'https://pay.alad.et/LK123', 'totalAmount' => 250, 'currency' => 'ETB'],
        ], JSON_THROW_ON_ERROR));

        $alad = new Client('lk_test_key', Client::DEFAULT_BASE_URL, $http);
        $co = $alad->createCheckout(['amount' => 250, 'success_url' => 'https://x/ok']);

        self::assertSame('LK123', $co->orderId);
        self::assertSame('tok_1', $co->token);
        self::assertSame('https://pay.alad.et/LK123', $co->payUrl);
        self::assertSame(250.0, $co->amount);
        self::assertSame('POST', $http->method);
        self::assertSame('Bearer lk_test_key', $http->headers['Authorization']);
    }

    public function testVerify(): void
    {
        $http = new FakeHttp(200, json_encode(['valid' => true, 'status' => 'valid', 'bank' => 'cbe', 'data' => ['amount' => 100]], JSON_THROW_ON_ERROR));
        $alad = new Client('lk_test_key', Client::DEFAULT_BASE_URL, $http);
        $r = $alad->verify(['bank' => 'cbe', 'reference' => 'FT123']);

        self::assertTrue($r->valid);
        self::assertSame('valid', $r->status);
        self::assertSame('cbe', $r->bank);
        self::assertStringContainsString('/api/v2/verify', (string) $http->url);
        self::assertStringContainsString('reference=FT123', (string) $http->url);
    }

    public function testApiErrorThrows(): void
    {
        $http = new FakeHttp(401, json_encode(['error' => true, 'msg' => 'invalid or missing API key'], JSON_THROW_ON_ERROR));
        $alad = new Client('lk_test_key', Client::DEFAULT_BASE_URL, $http);

        $this->expectException(AladException::class);
        $this->expectExceptionMessage('invalid or missing API key');
        $alad->listInstitutions();
    }

    public function testWebhook(): void
    {
        $event = Webhook::parse('{"order_id":"LK1","status":"paid","amount":250}');
        self::assertSame('LK1', $event['order_id']);
        self::assertTrue(Webhook::isPaid($event));
    }
}
