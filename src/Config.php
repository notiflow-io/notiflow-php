<?php

declare(strict_types=1);

namespace Notiflow;

final readonly class Config
{
    public function __construct(
        public string $apiKey,
        public string $baseUrl = 'https://api.notiflow.io',
        public int $timeout = 5,
        public int $retries = 0,
    ) {}
}
