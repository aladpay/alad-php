<?php

declare(strict_types=1);

namespace Alad\Http;

/** Transport abstraction so the client can be unit-tested without real HTTP. */
interface HttpClient
{
    /**
     * @param array<string,string> $headers
     * @return array{0:int,1:string} [statusCode, rawBody]
     */
    public function request(string $method, string $url, array $headers, ?string $body): array;
}
