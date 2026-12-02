<?php

declare(strict_types=1);

namespace KirimEmail\Smtp\Api;

use KirimEmail\Smtp\Client\SmtpClient;
use KirimEmail\Smtp\Exception\ApiException;
use KirimEmail\Smtp\Model\DomainApiKey;

/**
 * Domain API key management.
 *
 * The secret is only ever returned by createKey(); store it securely, it cannot
 * be retrieved afterwards.
 */
class ApiKeysApi
{
    private SmtpClient $client;

    public function __construct(SmtpClient $client)
    {
        $this->client = $client;
    }

    /**
     * Get the API key status of a domain (never returns the secret)
     *
     * @param string $domain Domain name
     * @return array{success: bool, data: DomainApiKey}
     * @throws ApiException
     */
    public function getKey(string $domain): array
    {
        $response = $this->client->get("/api/domains/{$domain}/api-key");

        return [
            'success' => $response['success'] ?? true,
            'data' => new DomainApiKey($response['data'] ?? []),
        ];
    }

    /**
     * Generate a new API key for a domain and return its secret once
     *
     * @param string $domain Domain name
     * @param array $options Generation options (scopes: string[]|null)
     * @return array{success: bool, message?: string, api_key: string, api_secret: string, api_scopes: string[]|null}
     * @throws ApiException
     */
    public function createKey(string $domain, array $options = []): array
    {
        // Omitting scopes and passing null both mean "legacy unrestricted key".
        // Send an explicit null so the body is always a JSON object.
        $body = $options === [] ? ['scopes' => null] : $options;

        return $this->client->post("/api/domains/{$domain}/api-key", $body);
    }

    /**
     * Replace the permission scopes of the domain API key
     *
     * Passing null (or omitting scopes) restores unrestricted access. An empty
     * array denies every scoped endpoint while the key stays valid for
     * authentication.
     *
     * @param string $domain Domain name
     * @param array $options Options (scopes: string[]|null)
     * @return array{success: bool, message?: string, api_scopes: string[]|null}
     * @throws ApiException
     */
    public function updateKeyScopes(string $domain, array $options = []): array
    {
        $body = $options === [] ? ['scopes' => null] : $options;

        return $this->client->put("/api/domains/{$domain}/api-key/scopes", $body);
    }

    /**
     * Revoke the API key of a domain
     *
     * @param string $domain Domain name
     * @return array{success: bool, message?: string}
     * @throws ApiException
     */
    public function revokeKey(string $domain): array
    {
        return $this->client->delete("/api/domains/{$domain}/api-key");
    }
}
