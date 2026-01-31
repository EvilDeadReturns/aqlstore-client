<?php

declare(strict_types=1);

namespace Aquilainnovations\Aqlstore\api;

/**
 * AQLStoreClient
 *
 * Minimal client library to interact with AQLStore server API.
 * Fully server-backed; no local storage or proprietary logic exposed.
 */
class AqlStoreClient
{
    private string $apiUrl;

    public function __construct(string $apiUrl)
    {
        $this->apiUrl = rtrim($apiUrl, '/');
    }

    private function request(array $data): array
    {
        $ch = curl_init($this->apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $response = curl_exec($ch);
        if ($response === false) {
            throw new \RuntimeException('cURL error: ' . curl_error($ch));
        }

        curl_close($ch);

        $json = json_decode($response, true);
        if ($json === null || !isset($json['success'])) {
            throw new \RuntimeException('Invalid API response: ' . $response);
        }

        if ($json['success'] === false) {
            $error = $json['error'] ?? 'Unknown error';
            throw new \RuntimeException('API error: ' . $error);
        }

        return $json;
    }

    public function set(string $key, string $value): void
    {
        $this->request(['action' => 'set', 'key' => $key, 'value' => $value]);
    }

    public function get(string $key): ?string
    {
        $resp = $this->request(['action' => 'get', 'key' => $key]);
        return $resp['value'] ?? null;
    }

    public function delete(string $key): void
    {
        $this->request(['action' => 'delete', 'key' => $key]);
    }

    public function getKeysByPrefix(string $prefix = ''): array
    {
        $resp = $this->request(['action' => 'getKeysByPrefix', 'prefix' => $prefix]);
        return $resp['keys'] ?? [];
    }

    public function compact(): void
    {
        $this->request(['action' => 'compact']);
    }
}
