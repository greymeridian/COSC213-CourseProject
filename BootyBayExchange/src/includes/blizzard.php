<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

/**
 * Authenticated client for the Blizzard Forever API.
 */
class BlizzardClient
{
    private array $config;
    private ?string $token = null;
    private int $expiresAt = 0;

    public function __construct()
    {
        $this->config = appConfig();
    }

    /**
     * Obtains or reuses an OAuth client credentials token.
     */
    private function accessToken(): string
    {
        if ($this->token !== null && time() < $this->expiresAt) {
            return $this->token;
        }

        $ch = curl_init('https://oauth.battle.net/token');

        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
            CURLOPT_USERPWD =>
                $this->config['BNET_CLIENT_ID'] . ':' .
                $this->config['BNET_CLIENT_SECRET'],
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30
        ]);

        $response = curl_exec($ch);
        $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            throw new RuntimeException(
                'Blizzard OAuth connection failed: ' . curl_error($ch)
            );
        }

        if ($status !== 200) {
            throw new RuntimeException(
                "Blizzard OAuth returned HTTP $status."
            );
        }

        $data = json_decode(
            $response,
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        if (empty($data['access_token'])) {
            throw new RuntimeException(
                'Blizzard OAuth token is missing.'
            );
        }

        $this->token = $data['access_token'];

        $this->expiresAt = time() + max(
            0,
            (int) ($data['expires_in'] ?? 0) - 60
        );

        return $this->token;
    }

    /**
     * Downloads an API response to a temporary file stream.
     */
    public function download(
        string $path,
        string $namespace = 'dynamic',
        ?string $ifModifiedSince = null
    ): array {
        if (!in_array($namespace, ['dynamic', 'static'], true)) {
            throw new InvalidArgumentException(
                'Invalid Blizzard API namespace.'
            );
        }

        if (!str_starts_with($path, '/data/wow/')) {
            throw new InvalidArgumentException(
                'Invalid Blizzard API path.'
            );
        }

        $region = $this->config['BNET_REGION'];
        $locale = $this->config['BNET_LOCALE'];

        $query = http_build_query([
            'namespace' => "$namespace-forever-$region",
            'locale' => $locale
        ]);

        $url = "https://$region.api.blizzard.com$path?$query";

        $token = $this->accessToken();
        $stream = tmpfile();

        if ($stream === false) {
            throw new RuntimeException(
                'Unable to create temporary API response file.'
            );
        }

        $headers = [];
        $requestHeaders = [
            'Authorization: Bearer ' . $token,
            'Accept: application/json'
        ];

        if ($ifModifiedSince !== null) {
            $requestHeaders[] =
                'If-Modified-Since: ' . $ifModifiedSince;
        }

        $ch = curl_init($url);

        try {
            curl_setopt_array($ch, [
                CURLOPT_FILE => $stream,
                CURLOPT_ENCODING => '',
                CURLOPT_HTTPHEADER => $requestHeaders,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_TIMEOUT => 120,
                CURLOPT_HEADERFUNCTION =>
                    function ($ch, string $line) use (&$headers): int {
                        $parts = explode(':', $line, 2);

                        if (count($parts) === 2) {
                            $headers[strtolower(trim($parts[0]))]
                                = trim($parts[1]);
                        }

                        return strlen($line);
                    }
            ]);

            if (curl_exec($ch) === false) {
                throw new RuntimeException(
                    'Blizzard API connection failed: ' . curl_error($ch)
                );
            }

            $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);

            rewind($stream);

            return [
                'status' => $status,
                'headers' => $headers,
                'stream' => $stream
            ];
        } catch (Throwable $error) {
            fclose($stream);
            throw $error;
        }
    }

    /**
     * Retrieves and decodes smaller API responses.
     *
     * Large auction inventories must use download() instead.
     */
    public function getJson(
        string $path,
        string $namespace = 'dynamic'
    ): array {
        $response = $this->download($path, $namespace);

        try {
            $body = stream_get_contents($response['stream']);

            if ($body === false) {
                throw new RuntimeException(
                    'Unable to read Blizzard API response.'
                );
            }

            return [
                'status' => $response['status'],
                'headers' => $response['headers'],
                'data' => json_decode(
                    $body,
                    true,
                    512,
                    JSON_THROW_ON_ERROR
                )
            ];
        } finally {
            fclose($response['stream']);
        }
    }
}
