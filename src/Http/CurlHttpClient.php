<?php

declare(strict_types=1);

namespace Notiflow\Http;

final class CurlHttpClient implements HttpClient
{
    public function post(string $url, array $headers, array $body, int $timeout): HttpResponse
    {
        $ch = curl_init();

        if ($ch === false) {
            throw new \RuntimeException('Failed to initialize cURL');
        }

        try {
            $headerLines = [];
            foreach ($headers as $name => $value) {
                $headerLines[] = "{$name}: {$value}";
            }

            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => json_encode($body, JSON_THROW_ON_ERROR),
                CURLOPT_HTTPHEADER => $headerLines,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $timeout,
                CURLOPT_CONNECTTIMEOUT => $timeout,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 3,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ]);

            $response = curl_exec($ch);
            $statusCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);

            if ($response === false || $error !== '') {
                throw new \RuntimeException('cURL error: ' . ($error ?: 'Unknown error'));
            }

            $decodedBody = json_decode($response, true, 512, JSON_THROW_ON_ERROR);

            return new HttpResponse(
                statusCode: (int) $statusCode,
                body: is_array($decodedBody) ? $decodedBody : [],
            );
        } finally {
            curl_close($ch);
        }
    }
}
