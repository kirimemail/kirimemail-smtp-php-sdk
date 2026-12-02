<?php

declare(strict_types=1);

namespace KirimEmail\Smtp\Model;

use JsonSerializable;

/**
 * Status of the API key configured for a domain.
 *
 * The secret itself is only ever returned when the key is generated; this model
 * exposes the prefix so an existing key can be identified.
 */
class DomainApiKey implements JsonSerializable
{
    private ?bool $hasKey = null;
    private ?string $apiKeyPrefix = null;
    /** @var string[]|null Null means unrestricted (legacy full access) */
    private ?array $apiScopes = null;
    private ?bool $fullAccess = null;
    /** @var string[] */
    private array $availableScopes = [];

    /**
     * @param array{
     *     has_key?: bool,
     *     api_key_prefix?: string|null,
     *     api_scopes?: string[]|null,
     *     full_access?: bool,
     *     available_scopes?: string[]
     * } $data
     */
    public function __construct(array $data = [])
    {
        $this->hasKey = $data['has_key'] ?? null;
        $this->apiKeyPrefix = $data['api_key_prefix'] ?? null;
        $this->apiScopes = $data['api_scopes'] ?? null;
        $this->fullAccess = $data['full_access'] ?? ($this->apiScopes === null);
        $this->availableScopes = $data['available_scopes'] ?? [];
    }

    public function hasKey(): ?bool
    {
        return $this->hasKey;
    }

    public function setHasKey(?bool $hasKey): DomainApiKey
    {
        $this->hasKey = $hasKey;
        return $this;
    }

    public function getApiKeyPrefix(): ?string
    {
        return $this->apiKeyPrefix;
    }

    public function setApiKeyPrefix(?string $apiKeyPrefix): DomainApiKey
    {
        $this->apiKeyPrefix = $apiKeyPrefix;
        return $this;
    }

    /**
     * @return string[]|null Null means unrestricted (legacy full access)
     */
    public function getApiScopes(): ?array
    {
        return $this->apiScopes;
    }

    /**
     * @param string[]|null $apiScopes
     */
    public function setApiScopes(?array $apiScopes): DomainApiKey
    {
        $this->apiScopes = $apiScopes;
        return $this;
    }

    /**
     * True when the key has unrestricted access (null scopes)
     */
    public function hasFullAccess(): ?bool
    {
        return $this->fullAccess;
    }

    public function setFullAccess(?bool $fullAccess): DomainApiKey
    {
        $this->fullAccess = $fullAccess;
        return $this;
    }

    /**
     * @return string[] Every scope that can be assigned
     */
    public function getAvailableScopes(): array
    {
        return $this->availableScopes;
    }

    /**
     * @param string[] $availableScopes
     */
    public function setAvailableScopes(array $availableScopes): DomainApiKey
    {
        $this->availableScopes = $availableScopes;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'has_key' => $this->hasKey,
            'api_key_prefix' => $this->apiKeyPrefix,
            'api_scopes' => $this->apiScopes,
            'full_access' => $this->fullAccess,
            'available_scopes' => $this->availableScopes,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
