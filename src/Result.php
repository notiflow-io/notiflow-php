<?php

declare(strict_types=1);

namespace Notiflow;

final readonly class Result
{
    private function __construct(
        public bool $success,
        public ?string $eventId,
        public ?string $receivedAt,
        public ?string $error,
        public int $errorCode,
    ) {}

    public static function success(?string $eventId = null, ?string $receivedAt = null): self
    {
        return new self(
            success: true,
            eventId: $eventId,
            receivedAt: $receivedAt,
            error: null,
            errorCode: 0,
        );
    }

    public static function failure(string $message, int $code = 0): self
    {
        return new self(
            success: false,
            eventId: null,
            receivedAt: null,
            error: $message,
            errorCode: $code,
        );
    }

    public function isSuccess(): bool
    {
        return $this->success;
    }

    public function isFailure(): bool
    {
        return !$this->success;
    }
}
