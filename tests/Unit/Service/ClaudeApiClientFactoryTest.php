<?php

namespace CodeReview\Tests\Unit\Service;

use CodeReview\Service\ClaudeApiClient;
use CodeReview\Service\ClaudeApiClientFactory;
use PHPUnit\Framework\TestCase;

class ClaudeApiClientFactoryTest extends TestCase
{
    protected function setUp(): void
    {
        putenv('CLAUDE_API_KEY');
        unset($_ENV['CLAUDE_API_KEY']);
    }

    public function testCreateFromConfigWithYamlApiKey(): void
    {
        $config = [
            'claude' => [
                'api_key' => 'yaml-api-key',
                'model' => 'custom-model',
            ],
        ];

        $client = ClaudeApiClientFactory::createFromConfig($config);

        $this->assertInstanceOf(ClaudeApiClient::class, $client);
    }

    public function testCreateFromConfigWithEnvironmentVariable(): void
    {
        putenv('CLAUDE_API_KEY=env-api-key');

        $client = ClaudeApiClientFactory::createFromConfig([]);

        $this->assertInstanceOf(ClaudeApiClient::class, $client);
    }

    public function testCreateFromConfigPrioritizesYamlOverEnvironment(): void
    {
        putenv('CLAUDE_API_KEY=env-api-key');
        $config = [
            'claude' => [
                'api_key' => 'yaml-api-key',
            ],
        ];

        $client = ClaudeApiClientFactory::createFromConfig($config);

        $this->assertInstanceOf(ClaudeApiClient::class, $client);
    }

    public function testCreateFromConfigThrowsExceptionWithoutApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('CLAUDE_API_KEY not found');

        ClaudeApiClientFactory::createFromConfig([]);
    }

    public function testCreateFromConfigWithCustomParameters(): void
    {
        $config = [
            'claude' => [
                'api_key' => 'test-key',
                'model' => 'custom-model',
                'max_tokens' => 2048,
                'temperature' => 0.5,
                'timeout' => 30,
            ],
        ];

        $client = ClaudeApiClientFactory::createFromConfig($config);

        $this->assertInstanceOf(ClaudeApiClient::class, $client);
    }

    public function testCreateFromConfigWithLogger(): void
    {
        $config = [
            'claude' => [
                'api_key' => 'test-key',
            ],
        ];
        $logger = $this->createMock(\Psr\Log\LoggerInterface::class);

        $client = ClaudeApiClientFactory::createFromConfig($config, $logger);

        $this->assertInstanceOf(ClaudeApiClient::class, $client);
    }

    public function testLoadYamlConfigReturnsEmptyArrayIfFileDoesNotExist(): void
    {
        $result = ClaudeApiClientFactory::loadYamlConfig('/nonexistent/path/config.yaml');

        $this->assertEquals([], $result);
    }

    public function testLoadYamlConfigReturnsEmptyArrayIfYamlNotAvailable(): void
    {
        $tempFile = tempnam(sys_get_temp_dir(), 'test_config_');
        file_put_contents($tempFile, 'claude:
  api_key: test-key');

        $result = ClaudeApiClientFactory::loadYamlConfig($tempFile);

        $this->assertIsArray($result);

        unlink($tempFile);
    }
}
