<?php

declare(strict_types=1);

namespace KirimEmail\Smtp\Api;

use KirimEmail\Smtp\Client\SmtpClient;
use KirimEmail\Smtp\Exception\ApiException;
use KirimEmail\Smtp\Model\UserApiToken;
use InvalidArgumentException;

class UserApi
{
    private SmtpClient $client;

    public function __construct(SmtpClient $client)
    {
        $this->client = $client;
    }

    /**
     * Get user quota information
     *
     * @return array{success: bool, data: array{current_quota: int, max_quota: int, usage_percentage: float}}
     * @throws ApiException
     */
    public function getQuota(): array
    {
        $response = $this->client->get('/api/quota');

        return [
            'success' => true,
            'data' => [
                'current_quota' => $response['data']['current_quota'],
                'max_quota' => $response['data']['max_quota'],
                'usage_percentage' => $response['data']['usage_percentage'],
            ],
        ];
    }

    /**
     * List the additional API tokens of the authenticated user
     *
     * Secrets are never included, only the identifying prefix.
     *
     * @return array{success: bool, data: UserApiToken[]}
     * @throws ApiException
     */
    public function listApiTokens(): array
    {
        $response = $this->client->get('/api/user/api-tokens');

        $tokens = [];
        foreach ($response['data'] ?? [] as $tokenData) {
            $tokens[] = new UserApiToken($tokenData);
        }

        return [
            'success' => $response['success'] ?? true,
            'data' => $tokens,
        ];
    }

    /**
     * Create a new API token and return its secret once
     *
     * @param array $options Token options (name: string, scopes: string[]|null,
     *                       domains: string[]|null, expires_at: string|null)
     * @return array{success: bool, message?: string, token: string, data: UserApiToken}
     * @throws ApiException
     * @throws InvalidArgumentException When the name is missing
     */
    public function createApiToken(array $options): array
    {
        if (!isset($options['name']) || $options['name'] === '') {
            throw new InvalidArgumentException('createApiToken() requires a non-empty "name" option.');
        }

        $response = $this->client->post('/api/user/api-tokens', $options);

        return [
            'success' => $response['success'] ?? true,
            'message' => $response['message'] ?? null,
            'token' => $response['token'] ?? '',
            'data' => new UserApiToken($response['data'] ?? []),
        ];
    }

    /**
     * Replace the permission scopes and/or domain allowlist of an API token
     *
     * Passing scopes null restores unrestricted access; an empty array denies
     * every scoped endpoint. Omitting domains leaves the allowlist unchanged,
     * while domains null restores all-domains access.
     *
     * @param int $id Token ID
     * @param array $options Options (scopes: string[]|null, domains: string[]|null)
     * @return array{success: bool, message?: string, data: UserApiToken}
     * @throws ApiException
     * @throws InvalidArgumentException When neither option is provided
     */
    public function updateApiTokenScopes(int $id, array $options = []): array
    {
        if (!array_key_exists('scopes', $options) && !array_key_exists('domains', $options)) {
            throw new InvalidArgumentException(
                'updateApiTokenScopes() requires at least one of "scopes" or "domains"; '
                . 'an empty body would leave the token unchanged.'
            );
        }

        $response = $this->client->put("/api/user/api-tokens/{$id}/scopes", $options);

        return [
            'success' => $response['success'] ?? true,
            'message' => $response['message'] ?? null,
            'data' => new UserApiToken($response['data'] ?? []),
        ];
    }

    /**
     * Issue a new secret for a token, keeping its name, scopes, domains and expiry
     *
     * The raw secret is returned once, in the `token` key.
     *
     * @param int $id Token ID
     * @return array{success: bool, message?: string, token: string, data: UserApiToken}
     * @throws ApiException
     */
    public function regenerateApiToken(int $id): array
    {
        $response = $this->client->post("/api/user/api-tokens/{$id}/regenerate");

        return [
            'success' => $response['success'] ?? true,
            'message' => $response['message'] ?? null,
            'token' => $response['token'] ?? '',
            'data' => new UserApiToken($response['data'] ?? []),
        ];
    }

    /**
     * Revoke an API token
     *
     * The record is kept for auditing but the secret stops working immediately.
     *
     * @param int $id Token ID
     * @return array{success: bool, message?: string}
     * @throws ApiException
     */
    public function revokeApiToken(int $id): array
    {
        return $this->client->delete("/api/user/api-tokens/{$id}");
    }
}
