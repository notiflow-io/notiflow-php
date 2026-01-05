<?php

declare(strict_types=1);

namespace Notiflow\Http;

final readonly class HttpResponse
{
    /**
     * @param array<string, mixed> $body
     */
    public function __construct(
        public int $statusCode,
        public array $body,
    ) {}
}
