<?php

declare(strict_types=1);

namespace KirimEmail\Smtp\Model;

use JsonSerializable;

/**
 * An additional API token of the authenticated user.
 *
 * The secret is only ever returned when the token is created or regenerated;
 * this model exposes the prefix so an existing token can be identified.
 */
class UserApiToken implements JsonSerializable
{
    private ?int $id = null;
    private ?string $name = null;
    private ?string $tokenPrefix = null;
    /** @var string[]|null Null means unrestricted */
    private ?array $scopes = null;
    /** @var string[]|null Null means all of the user's domains */
    private ?array $domains = null;
    private ?bool $fullDomainAccess = null;
    private ?bool $fullAccess = null;
    private ?bool $isActive = null;
    private ?string $expiresAt = null;
    private ?string $lastUsedAt = null;
    /** @var string[] */
    private array $availableScopes = [];

    /**
     * @param array{
     *     id?: int,
     *     name?: string,
     *     token_prefix?: string,
     *     scopes?: string[]|null,
     *     domains?: string[]|null,
     *     full_domain_access?: bool,
     *     full_access?: bool,
     *     is_active?: bool,
     *     expires_at?: string|null,
     *     last_used_at?: string|null,
     *     available_scopes?: string[]
     * } $data
     */
    public function __construct(array $data = [])
    {
        $this->id = $data['id'] ?? null;
        $this->name = $data['name'] ?? null;
        $this->tokenPrefix = $data['token_prefix'] ?? null;
        $this->scopes = $data['scopes'] ?? null;
        $this->domains = $data['domains'] ?? null;
        $this->fullDomainAccess = $data['full_domain_access'] ?? ($this->domains === null);
        $this->fullAccess = $data['full_access'] ?? false;
        $this->isActive = $data['is_active'] ?? true;
        $this->expiresAt = $data['expires_at'] ?? null;
        $this->lastUsedAt = $data['last_used_at'] ?? null;
        $this->availableScopes = $data['available_scopes'] ?? [];
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): UserApiToken
    {
        $this->id = $id;
        return $this;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(?string $name): UserApiToken
    {
        $this->name = $name;
        return $this;
    }

    public function getTokenPrefix(): ?string
    {
        return $this->tokenPrefix;
    }

    public function setTokenPrefix(?string $tokenPrefix): UserApiToken
    {
        $this->tokenPrefix = $tokenPrefix;
        return $this;
    }

    /**
     * @return string[]|null Null means unrestricted
     */
    public function getScopes(): ?array
    {
        return $this->scopes;
    }

    /**
     * @param string[]|null $scopes
     */
    public function setScopes(?array $scopes): UserApiToken
    {
        $this->scopes = $scopes;
        return $this;
    }

    /**
     * @return string[]|null Null means all of the user's domains
     */
    public function getDomains(): ?array
    {
        return $this->domains;
    }

    /**
     * @param string[]|null $domains
     */
    public function setDomains(?array $domains): UserApiToken
    {
        $this->domains = $domains;
        return $this;
    }

    /**
     * True when the token may access all domains
     */
    public function hasFullDomainAccess(): ?bool
    {
        return $this->fullDomainAccess;
    }

    public function setFullDomainAccess(?bool $fullDomainAccess): UserApiToken
    {
        $this->fullDomainAccess = $fullDomainAccess;
        return $this;
    }

    public function hasFullAccess(): ?bool
    {
        return $this->fullAccess;
    }

    public function setFullAccess(?bool $fullAccess): UserApiToken
    {
        $this->fullAccess = $fullAccess;
        return $this;
    }

    public function isActive(): ?bool
    {
        return $this->isActive;
    }

    public function setIsActive(?bool $isActive): UserApiToken
    {
        $this->isActive = $isActive;
        return $this;
    }

    public function getExpiresAt(): ?string
    {
        return $this->expiresAt;
    }

    public function setExpiresAt(?string $expiresAt): UserApiToken
    {
        $this->expiresAt = $expiresAt;
        return $this;
    }

    public function getLastUsedAt(): ?string
    {
        return $this->lastUsedAt;
    }

    public function setLastUsedAt(?string $lastUsedAt): UserApiToken
    {
        $this->lastUsedAt = $lastUsedAt;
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
    public function setAvailableScopes(array $availableScopes): UserApiToken
    {
        $this->availableScopes = $availableScopes;
        return $this;
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'token_prefix' => $this->tokenPrefix,
            'scopes' => $this->scopes,
            'domains' => $this->domains,
            'full_domain_access' => $this->fullDomainAccess,
            'full_access' => $this->fullAccess,
            'is_active' => $this->isActive,
            'expires_at' => $this->expiresAt,
            'last_used_at' => $this->lastUsedAt,
            'available_scopes' => $this->availableScopes,
        ];
    }

    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
