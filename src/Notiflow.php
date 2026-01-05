<?php

declare(strict_types=1);

namespace Notiflow;

use Notiflow\Http\HttpClient;
use Notiflow\Http\CurlHttpClient;
use Throwable;

final class Notiflow
{
    private HttpClient $httpClient;
    private Config $config;

    public function __construct(
        string $apiKey,
        ?string $baseUrl = null,
        ?HttpClient $httpClient = null,
    ) {
        $this->config = new Config(
            apiKey: $apiKey,
            baseUrl: $baseUrl ?? 'https://api.notifyhub.dev',
        );
        $this->httpClient = $httpClient ?? new CurlHttpClient();
    }

    /**
     * Send an event to NotifyHub.
     *
     * This method NEVER throws exceptions. All errors are captured in the Result object.
     *
     * @param string $event The event name (e.g., "order.paid", "user.signup")
     * @param array<string, mixed> $data Optional event data/context
     * @param string|null $userId Optional user identifier
     */
    public function event(string $event, array $data = [], ?string $userId = null): Result
    {
        return $this->send($event, $data, $userId);
    }

    /**
     * Trigger an event in Notiflow.
     *
     * This is the primary method for sending events. NEVER throws exceptions.
     * All errors are captured in the Result object.
     *
     * @param string $event The event name (e.g., "order.paid", "user.signup")
     * @param array<string, mixed> $data Event data/context available in templates as {{field}}
     * @param string|null $userId Optional user identifier
     */
    public function trigger(string $event, array $data = [], ?string $userId = null): Result
    {
        return $this->send($event, $data, $userId);
    }

    /**
     * Alias for trigger() - alternative naming.
     */
    public function track(string $event, array $data = [], ?string $userId = null): Result
    {
        return $this->trigger($event, $data, $userId);
    }

    /**
     * Trigger event and ignore the result (fire-and-forget).
     *
     * Useful when you don't care about the response and want minimal overhead.
     * Errors are silently ignored.
     */
    public function triggerAsync(string $event, array $data = [], ?string $userId = null): void
    {
        $this->send($event, $data, $userId);
    }

    /**
     * Alias for triggerAsync().
     */
    public function eventAsync(string $event, array $data = [], ?string $userId = null): void
    {
        $this->triggerAsync($event, $data, $userId);
    }

    private function send(string $event, array $data, ?string $userId): Result
    {
        // Validate input
        if (empty($event)) {
            return Result::failure('Event name is required');
        }

        if (strlen($event) > 255) {
            return Result::failure('Event name must be 255 characters or less');
        }

        if ($userId !== null && strlen($userId) > 255) {
            return Result::failure('User ID must be 255 characters or less');
        }

        // Build payload
        $payload = ['event' => $event];

        if (!empty($data)) {
            $payload['data'] = $data;
        }

        if ($userId !== null) {
            $payload['user_id'] = $userId;
        }

        // Send request
        try {
            $response = $this->httpClient->post(
                url: $this->config->baseUrl . '/api/v1/events',
                headers: [
                    'Authorization' => 'Bearer ' . $this->config->apiKey,
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                    'User-Agent' => 'NotifyHub-PHP/1.0.0',
                ],
                body: $payload,
                timeout: $this->config->timeout,
            );

            if ($response->statusCode >= 200 && $response->statusCode < 300) {
                return Result::success(
                    eventId: $response->body['event_id'] ?? null,
                    receivedAt: $response->body['received_at'] ?? null,
                );
            }

            // Handle error responses
            $errorMessage = $response->body['message']
                ?? $response->body['error']
                ?? "HTTP {$response->statusCode}";

            return Result::failure($errorMessage, $response->statusCode);

        } catch (Throwable $e) {
            // Catch ALL exceptions - never let them propagate
            return Result::failure(
                message: 'Request failed: ' . $e->getMessage(),
            );
        }
    }
}
