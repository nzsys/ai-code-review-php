<?php

namespace CodeReview\Tests\Unit\Service;

use CodeReview\Service\ClaudeApiConfig;
use PHPUnit\Framework\TestCase;

class ClaudeApiConfigTest extends TestCase
{
    public function testConstructorWithAllParameters(): void
    {
        $config = new ClaudeApiConfig(
            apiKey: 'test-key',
            model: 'custom-model',
            maxTokens: 2048,
            temperature: 0.5,
            timeout: 30
        );

        $this->assertEquals('test-key', $config->getApiKey());
        $this->assertEquals('custom-model', $config->getModel());
        $this->assertEquals(2048, $config->getMaxTokens());
        $this->assertEquals(0.5, $config->getTemperature());
        $this->assertEquals(30, $config->getTimeout());
    }

    public function testConstructorWithDefaultValues(): void
    {
        $config = new ClaudeApiConfig(apiKey: 'test-key');

        $this->assertEquals('test-key', $config->getApiKey());
        $this->assertEquals(ClaudeApiConfig::DEFAULT_MODEL, $config->getModel());
        $this->assertEquals(ClaudeApiConfig::DEFAULT_MAX_TOKENS, $config->getMaxTokens());
        $this->assertEquals(ClaudeApiConfig::DEFAULT_TEMPERATURE, $config->getTemperature());
        $this->assertEquals(ClaudeApiConfig::DEFAULT_TIMEOUT, $config->getTimeout());
    }

    public function testConstructorThrowsExceptionOnEmptyApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('API key cannot be empty');

        new ClaudeApiConfig(apiKey: '');
    }

    public function testConstants(): void
    {
        $this->assertEquals('claude-sonnet-4-5-20250929', ClaudeApiConfig::DEFAULT_MODEL);
        $this->assertEquals(4096, ClaudeApiConfig::DEFAULT_MAX_TOKENS);
        $this->assertEquals(0.3, ClaudeApiConfig::DEFAULT_TEMPERATURE);
        $this->assertEquals(60, ClaudeApiConfig::DEFAULT_TIMEOUT);
        $this->assertEquals('2023-06-01', ClaudeApiConfig::API_VERSION);
        $this->assertEquals('https://api.anthropic.com/v1/', ClaudeApiConfig::BASE_URI);
    }

    public function testConstructorThrowsExceptionOnWhitespaceApiKey(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('API key cannot be empty');

        new ClaudeApiConfig(apiKey: '   ');
    }

    public function testConstructorThrowsExceptionOnEmptyModel(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Model identifier cannot be empty');

        new ClaudeApiConfig(apiKey: 'test-key', model: '');
    }

    public function testConstructorThrowsExceptionOnWhitespaceModel(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Model identifier cannot be empty');

        new ClaudeApiConfig(apiKey: 'test-key', model: '   ');
    }

    public function testConstructorThrowsExceptionOnTooLowMaxTokens(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Max tokens must be between 1 and 200000, got 0');

        new ClaudeApiConfig(apiKey: 'test-key', maxTokens: 0);
    }

    public function testConstructorThrowsExceptionOnNegativeMaxTokens(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Max tokens must be between 1 and 200000, got -100');

        new ClaudeApiConfig(apiKey: 'test-key', maxTokens: -100);
    }

    public function testConstructorThrowsExceptionOnTooHighMaxTokens(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Max tokens must be between 1 and 200000, got 200001');

        new ClaudeApiConfig(apiKey: 'test-key', maxTokens: 200001);
    }

    public function testConstructorWithMinMaxTokens(): void
    {
        $config = new ClaudeApiConfig(apiKey: 'test-key', maxTokens: 1);
        $this->assertEquals(1, $config->getMaxTokens());
    }

    public function testConstructorWithMaxMaxTokens(): void
    {
        $config = new ClaudeApiConfig(apiKey: 'test-key', maxTokens: 200000);
        $this->assertEquals(200000, $config->getMaxTokens());
    }

    public function testConstructorThrowsExceptionOnNegativeTemperature(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Temperature must be between 0.0 and 1.0');

        new ClaudeApiConfig(apiKey: 'test-key', temperature: -0.1);
    }

    public function testConstructorThrowsExceptionOnTooHighTemperature(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Temperature must be between 0.0 and 1.0');

        new ClaudeApiConfig(apiKey: 'test-key', temperature: 1.1);
    }

    public function testConstructorWithMinTemperature(): void
    {
        $config = new ClaudeApiConfig(apiKey: 'test-key', temperature: 0.0);
        $this->assertEquals(0.0, $config->getTemperature());
    }

    public function testConstructorWithMaxTemperature(): void
    {
        $config = new ClaudeApiConfig(apiKey: 'test-key', temperature: 1.0);
        $this->assertEquals(1.0, $config->getTemperature());
    }

    public function testConstructorThrowsExceptionOnZeroTimeout(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Timeout must be between 1 and 600 seconds, got 0');

        new ClaudeApiConfig(apiKey: 'test-key', timeout: 0);
    }

    public function testConstructorThrowsExceptionOnNegativeTimeout(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Timeout must be between 1 and 600 seconds, got -10');

        new ClaudeApiConfig(apiKey: 'test-key', timeout: -10);
    }

    public function testConstructorThrowsExceptionOnTooHighTimeout(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Timeout must be between 1 and 600 seconds, got 601');

        new ClaudeApiConfig(apiKey: 'test-key', timeout: 601);
    }

    public function testConstructorWithMinTimeout(): void
    {
        $config = new ClaudeApiConfig(apiKey: 'test-key', timeout: 1);
        $this->assertEquals(1, $config->getTimeout());
    }

    public function testConstructorWithMaxTimeout(): void
    {
        $config = new ClaudeApiConfig(apiKey: 'test-key', timeout: 600);
        $this->assertEquals(600, $config->getTimeout());
    }
}
