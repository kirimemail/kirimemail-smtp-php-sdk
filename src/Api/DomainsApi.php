<?php

declare(strict_types=1);

namespace KirimEmail\Smtp\Api;

use KirimEmail\Smtp\Client\SmtpClient;
use KirimEmail\Smtp\Model\Domain;
use KirimEmail\Smtp\Model\Pagination;
use KirimEmail\Smtp\Exception\ApiException;

class DomainsApi
{
    private SmtpClient $client;

    public function __construct(SmtpClient $client)
    {
        $this->client = $client;
    }

    /**
     * List user domains
     *
     * @param array $params Query parameters (limit, page, search)
     * @return array{data: Domain[], pagination: Pagination}
     * @throws ApiException
     */
    public function listDomains(array $params = []): array
    {
        $response = $this->client->get('/api/domains', $params);

        $domains = [];
        foreach ($response['data'] ?? [] as $domainData) {
            $domains[] = new Domain($domainData);
        }

        $pagination = isset($response['pagination']) ? new Pagination($response['pagination']) : null;

        return [
            'data' => $domains,
            'pagination' => $pagination,
        ];
    }

    /**
     * Create a new domain
     *
     * @param string $domain Domain name
     * @param int $dkimKeyLength DKIM key length (1024 or 2048)
     * @return array{success: bool, message: string, data: array}
     * @throws ApiException
     */
    public function createDomain(string $domain, int $dkimKeyLength = 2048): array
    {
        $data = [
            'domain' => $domain,
            'dkim_key_length' => $dkimKeyLength,
        ];

        return $this->client->post('/api/domains', $data);
    }

    /**
     * Get domain details
     *
     * @param string $domain Domain name
     * @return array{success: bool, data: Domain}
     * @throws ApiException
     */
    public function getDomain(string $domain): array
    {
        $response = $this->client->get("/api/domains/{$domain}");

        return [
            'success' => true,
            'data' => new Domain($response['data']),
        ];
    }

    /**
     * Update domain configuration
     *
     * @param string $domain Domain name
     * @param array $config Configuration (open_track, click_track, unsub_track)
     * @return array{success: bool, data: array}
     * @throws ApiException
     */
    public function updateDomain(string $domain, array $config): array
    {
        $response = $this->client->put("/api/domains/{$domain}", $config);

        return [
            'success' => true,
            'data' => $response['data'],
        ];
    }

    /**
     * Delete a domain
     *
     * @param string $domain Domain name
     * @return void
     * @throws ApiException
     */
    public function deleteDomain(string $domain): void
    {
        $this->client->delete("/api/domains/{$domain}");
    }

    /**
     * Setup authentication domain
     *
     * @param string $domain Domain name
     * @param array $config Configuration (auth_domain, dkim_key_length)
     * @return array{success: bool, data: array}
     * @throws ApiException
     */
    public function setupAuthDomain(string $domain, array $config): array
    {
        return $this->client->post("/api/domains/{$domain}/setup-auth-domain", $config);
    }

    /**
     * Verify mandatory DNS records
     *
     * @param string $domain Domain name
     * @return array{success: bool, records: array}
     * @throws ApiException
     */
    public function verifyMandatoryRecords(string $domain): array
    {
        return $this->client->post("/api/domains/{$domain}/verify-mandatory");
    }

    /**
     * Verify authentication domain DNS records
     *
     * @param string $domain Domain name
     * @return array{success: bool, records: array}
     * @throws ApiException
     */
    public function verifyAuthDomainRecords(string $domain): array
    {
        return $this->client->post("/api/domains/{$domain}/verify-auth-domain");
    }

    /**
     * Setup tracking domain
     *
     * @param string $domain Domain name
     * @param string $trackingDomain Tracking domain for click and open tracking
     * @return array{success: bool, data: array}
     * @throws ApiException
     */
    public function setupTracklink(string $domain, string $trackingDomain): array
    {
        $data = [
            'tracking_domain' => $trackingDomain,
        ];

        return $this->client->post("/api/domains/{$domain}/setup-tracklink", $data);
    }

    /**
     * Verify tracking domain DNS records
     *
     * @param string $domain Domain name
     * @return array{success: bool, records: array}
     * @throws ApiException
     */
    public function verifyTracklink(string $domain): array
    {
        return $this->client->post("/api/domains/{$domain}/verify-tracklink");
    }

    /**
     * Read the ed25519 DKIM status of a domain
     *
     * @param string $domain Domain name
     * @return array{success: bool, data: array{configured: bool, selector: ?string, record: ?string}}
     * @throws ApiException
     */
    public function getEd25519Status(string $domain): array
    {
        return $this->client->get("/api/domains/{$domain}/ed25519");
    }

    /**
     * Generate (or return the existing) ed25519 DKIM keypair for a domain
     *
     * Publish the returned TXT record, then run verification.
     *
     * @param string $domain Domain name
     * @return array{success: bool, message: string, data: array{selector: string, record: string}}
     * @throws ApiException
     */
    public function generateEd25519Keys(string $domain): array
    {
        return $this->client->post("/api/domains/{$domain}/ed25519");
    }

    /**
     * Rotate the primary RSA DKIM keypair for a domain
     *
     * @param string $domain Domain name
     * @param int|null $dkimKeyLength Optional key length (1024 or 2048)
     * @return array{success: bool, message: string, data: array{domain: string, selector: string, dns_record: string, key_length: int}}
     * @throws ApiException
     */
    public function regenerateDkimKey(string $domain, ?int $dkimKeyLength = null): array
    {
        if ($dkimKeyLength !== null) {
            return $this->client->post("/api/domains/{$domain}/rsa/generate", ['dkim_key_length' => $dkimKeyLength]);
        }

        return $this->client->post("/api/domains/{$domain}/rsa/generate");
    }

    /**
     * Rotate the domain ownership verification code
     *
     * @param string $domain Domain name
     * @return array{success: bool, message: string, data: array{domain: string, verification_code: string}}
     * @throws ApiException
     */
    public function regenerateVerificationCode(string $domain): array
    {
        return $this->client->post("/api/domains/{$domain}/verification-code/generate");
    }

    /**
     * Delete authentication domain
     *
     * @param string $domain Domain name
     * @return void
     * @throws ApiException
     */
    public function deleteAuthDomain(string $domain): void
    {
        $this->client->delete("/api/domains/{$domain}/auth-domain");
    }

    /**
     * Delete tracking domain
     *
     * @param string $domain Domain name
     * @return void
     * @throws ApiException
     */
    public function deleteTrackingDomain(string $domain): void
    {
        $this->client->delete("/api/domains/{$domain}/tracklink");
    }
}
