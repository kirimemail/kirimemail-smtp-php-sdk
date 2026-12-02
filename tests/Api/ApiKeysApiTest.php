<?php

declare(strict_types=1);

namespace KirimEmail\Smtp\Tests\Api;

use PHPUnit\Framework\TestCase;
use KirimEmail\Smtp\Client\SmtpClient;
use KirimEmail\Smtp\Api\ApiKeysApi;
use KirimEmail\Smtp\Model\DomainApiKey;

class ApiKeysApiTest extends TestCase
{
    /** @var SmtpClient|\PHPUnit\Framework\MockObject\MockObject */
    private SmtpClient $mockClient;
    private ApiKeysApi $apiKeysApi;

    protected function setUp(): void
    {
        $this->mockClient = $this->createMock(SmtpClient::class);
        $this->apiKeysApi = new ApiKeysApi($this->mockClient);
    }

    public function testGetKeyReturnsModelWithoutSecret()
    {
        $this->mockClient->expects($this->once())
            ->method('get')
            ->with('/api/domains/example.com/api-key')
            ->willReturn([
                'success' => true,
                'data' => [
                    'has_key' => true,
                    'api_key_prefix' => 'key_a1b2',
                    'api_scopes' => ['logs:read'],
                    'full_access' => false,
                    'available_scopes' => ['messages:write', 'logs:read'],
                ],
            ]);

        $result = $this->apiKeysApi->getKey('example.com');

        $this->assertTrue($result['success']);
        $this->assertInstanceOf(DomainApiKey::class, $result['data']);
        $this->assertTrue($result['data']->hasKey());
        $this->assertEquals('key_a1b2', $result['data']->getApiKeyPrefix());
        $this->assertEquals(['logs:read'], $result['data']->getApiScopes());
        $this->assertFalse($result['data']->hasFullAccess());
        $this->assertArrayNotHasKey('api_secret', $result['data']->toArray());
    }

    public function testGetKeyWithNullScopesMeansUnrestricted()
    {
        $this->mockClient->expects($this->once())
            ->method('get')
            ->willReturn([
                'success' => true,
                'data' => [
                    'has_key' => false,
                    'api_key_prefix' => null,
                    'api_scopes' => null,
                    'available_scopes' => ['messages:write'],
                ],
            ]);

        $result = $this->apiKeysApi->getKey('example.com');

        $this->assertFalse($result['data']->hasKey());
        $this->assertNull($result['data']->getApiKeyPrefix());
        $this->assertNull($result['data']->getApiScopes());
        // full_access is derived from a null scope list when the API omits it
        $this->assertTrue($result['data']->hasFullAccess());
    }

    public function testCreateKeyPassesScopesAndReturnsSecret()
    {
        $this->mockClient->expects($this->once())
            ->method('post')
            ->with('/api/domains/example.com/api-key', ['scopes' => ['messages:write']])
            ->willReturn([
                'success' => true,
                'message' => 'API key generated successfully',
                'api_key' => 'key_abc',
                'api_secret' => 's3cret',
                'api_scopes' => ['messages:write'],
            ]);

        $result = $this->apiKeysApi->createKey('example.com', ['scopes' => ['messages:write']]);

        $this->assertEquals('key_abc', $result['api_key']);
        $this->assertEquals('s3cret', $result['api_secret']);
        $this->assertEquals(['messages:write'], $result['api_scopes']);
    }

    public function testCreateKeySendsNullScopesWhenNoOptionsGiven()
    {
        $this->mockClient->expects($this->once())
            ->method('post')
            ->with('/api/domains/example.com/api-key', ['scopes' => null])
            ->willReturn([
                'success' => true,
                'api_key' => 'key_abc',
                'api_secret' => 's3cret',
                'api_scopes' => null,
            ]);

        $result = $this->apiKeysApi->createKey('example.com');

        $this->assertNull($result['api_scopes']);
    }

    public function testUpdateKeyScopesSendsEmptyArrayToDenyEverything()
    {
        $this->mockClient->expects($this->once())
            ->method('put')
            ->with('/api/domains/example.com/api-key/scopes', ['scopes' => []])
            ->willReturn([
                'success' => true,
                'message' => 'API key scopes updated successfully',
                'api_scopes' => [],
            ]);

        $result = $this->apiKeysApi->updateKeyScopes('example.com', ['scopes' => []]);

        $this->assertEquals([], $result['api_scopes']);
    }

    public function testRevokeKey()
    {
        $this->mockClient->expects($this->once())
            ->method('delete')
            ->with('/api/domains/example.com/api-key')
            ->willReturn([
                'success' => true,
                'message' => 'API key revoked successfully',
            ]);

        $result = $this->apiKeysApi->revokeKey('example.com');

        $this->assertTrue($result['success']);
        $this->assertEquals('API key revoked successfully', $result['message']);
    }
}
