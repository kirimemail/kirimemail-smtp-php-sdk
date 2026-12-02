<?php

declare(strict_types=1);

namespace KirimEmail\Smtp\Tests\Api;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use KirimEmail\Smtp\Client\SmtpClient;
use KirimEmail\Smtp\Api\UserApi;
use KirimEmail\Smtp\Model\UserApiToken;

class UserApiTest extends TestCase
{
    /** @var SmtpClient|\PHPUnit\Framework\MockObject\MockObject */
    private SmtpClient $mockClient;
    private UserApi $userApi;

    protected function setUp(): void
    {
        $this->mockClient = $this->createMock(SmtpClient::class);
        $this->userApi = new UserApi($this->mockClient);
    }

    public function testGetQuota()
    {
        $this->mockClient->expects($this->once())
            ->method('get')
            ->with('/api/quota')
            ->willReturn([
                'data' => [
                    'current_quota' => 42,
                    'max_quota' => 100,
                    'usage_percentage' => 42.0,
                ],
            ]);

        $result = $this->userApi->getQuota();

        $this->assertEquals(42, $result['data']['current_quota']);
        $this->assertEquals(100, $result['data']['max_quota']);
    }

    public function testListApiTokensMapsModelsAndKeepsNullables()
    {
        $this->mockClient->expects($this->once())
            ->method('get')
            ->with('/api/user/api-tokens')
            ->willReturn([
                'success' => true,
                'data' => [
                    [
                        'id' => 1,
                        'name' => 'CI deploy key',
                        'token_prefix' => 'ut_a1b2c3',
                        'scopes' => null,
                        'domains' => ['example.com'],
                        'full_domain_access' => false,
                        'full_access' => false,
                        'is_active' => true,
                        'expires_at' => null,
                        'last_used_at' => '2026-12-01T10:00:00+00:00',
                        'available_scopes' => ['logs:read', 'messages:write'],
                    ],
                ],
            ]);

        $result = $this->userApi->listApiTokens();

        $this->assertCount(1, $result['data']);
        $this->assertInstanceOf(UserApiToken::class, $result['data'][0]);
        $this->assertEquals('CI deploy key', $result['data'][0]->getName());
        $this->assertEquals('ut_a1b2c3', $result['data'][0]->getTokenPrefix());
        $this->assertNull($result['data'][0]->getScopes());
        $this->assertEquals(['example.com'], $result['data'][0]->getDomains());
        $this->assertNull($result['data'][0]->getExpiresAt());
        $this->assertEquals('2026-12-01T10:00:00+00:00', $result['data'][0]->getLastUsedAt());
    }

    public function testListApiTokensReturnsEmptyArray()
    {
        $this->mockClient->expects($this->once())
            ->method('get')
            ->willReturn(['success' => true, 'data' => []]);

        $result = $this->userApi->listApiTokens();

        $this->assertSame([], $result['data']);
    }

    public function testCreateApiTokenReturnsSecretOnce()
    {
        $options = [
            'name' => 'CI deploy key',
            'scopes' => ['logs:read'],
            'domains' => ['example.com'],
        ];

        $this->mockClient->expects($this->once())
            ->method('post')
            ->with('/api/user/api-tokens', $options)
            ->willReturn([
                'success' => true,
                'message' => 'API token created successfully',
                'token' => 'ut_abc123',
                'data' => [
                    'id' => 7,
                    'name' => 'CI deploy key',
                    'token_prefix' => 'ut_a1b2c3',
                    'scopes' => ['logs:read'],
                    'domains' => ['example.com'],
                    'is_active' => true,
                ],
            ]);

        $result = $this->userApi->createApiToken($options);

        $this->assertEquals('ut_abc123', $result['token']);
        $this->assertInstanceOf(UserApiToken::class, $result['data']);
        $this->assertEquals(7, $result['data']->getId());
        $this->assertEquals(['logs:read'], $result['data']->getScopes());
    }

    public function testCreateApiTokenRequiresName()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->userApi->createApiToken(['scopes' => ['logs:read']]);
    }

    public function testUpdateApiTokenScopesPassesOptionsThrough()
    {
        $options = ['scopes' => ['logs:read', 'messages:write'], 'domains' => null];

        $this->mockClient->expects($this->once())
            ->method('put')
            ->with('/api/user/api-tokens/7/scopes', $options)
            ->willReturn([
                'success' => true,
                'message' => 'API token scopes updated successfully',
                'data' => [
                    'id' => 7,
                    'name' => 'CI deploy key',
                    'scopes' => ['logs:read', 'messages:write'],
                    'domains' => null,
                    'full_domain_access' => true,
                ],
            ]);

        $result = $this->userApi->updateApiTokenScopes(7, $options);

        $this->assertEquals(['logs:read', 'messages:write'], $result['data']->getScopes());
        $this->assertNull($result['data']->getDomains());
        $this->assertTrue($result['data']->hasFullDomainAccess());
    }

    public function testUpdateApiTokenScopesRequiresAnOption()
    {
        $this->expectException(InvalidArgumentException::class);

        $this->userApi->updateApiTokenScopes(7);
    }

    public function testRegenerateApiTokenReturnsNewSecret()
    {
        $this->mockClient->expects($this->once())
            ->method('post')
            ->with('/api/user/api-tokens/7/regenerate')
            ->willReturn([
                'success' => true,
                'message' => 'API token regenerated successfully',
                'token' => 'ut_newsecret',
                'data' => [
                    'id' => 7,
                    'name' => 'CI deploy key',
                    'token_prefix' => 'ut_a1b2c3',
                    'scopes' => ['logs:read'],
                    'is_active' => true,
                ],
            ]);

        $result = $this->userApi->regenerateApiToken(7);

        $this->assertEquals('ut_newsecret', $result['token']);
        $this->assertEquals('CI deploy key', $result['data']->getName());
    }

    public function testRevokeApiToken()
    {
        $this->mockClient->expects($this->once())
            ->method('delete')
            ->with('/api/user/api-tokens/7')
            ->willReturn([
                'success' => true,
                'message' => 'API token revoked successfully',
            ]);

        $result = $this->userApi->revokeApiToken(7);

        $this->assertTrue($result['success']);
        $this->assertEquals('API token revoked successfully', $result['message']);
    }
}
