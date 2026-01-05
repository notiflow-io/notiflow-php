<?php

declare(strict_types=1);

namespace Notiflow\Http;

interface HttpClient
{
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed> $body
     */
    public function post(string $url, array $headers, array $body, int $timeout): HttpResponse;
}
