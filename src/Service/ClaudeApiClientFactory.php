<?php declare(strict_types=1);

namespace CodeReview\Service;

use GuzzleHttp\Client;
use Psr\Log\LoggerInterface;

class ClaudeApiClientFactory
{
    /**
     * @param array<string, mixed> $yamlConfig Configuration from YAML file
     * @throws \InvalidArgumentException If API key is missing
     */
    public static function createFromConfig(
        array $yamlConfig = [],
        ?LoggerInterface $logger = null
    ): ClaudeApiClient {
        $apiKey = $yamlConfig['claude']['api_key']
            ?? $_ENV['CLAUDE_API_KEY']
            ?? getenv('CLAUDE_API_KEY')
            ?: '';

        if (empty($apiKey)) {
            throw new \InvalidArgumentException(
                'CLAUDE_API_KEY not found. Please set it in environment or config.yaml'
            );
        }

        $model = $yamlConfig['claude']['model'] ?? ClaudeApiConfig::DEFAULT_MODEL;
        $maxTokens = $yamlConfig['claude']['max_tokens'] ?? ClaudeApiConfig::DEFAULT_MAX_TOKENS;
        $temperature = $yamlConfig['claude']['temperature'] ?? ClaudeApiConfig::DEFAULT_TEMPERATURE;
        $timeout = $yamlConfig['claude']['timeout'] ?? ClaudeApiConfig::DEFAULT_TIMEOUT;

        $config = new ClaudeApiConfig(
            apiKey: $apiKey,
            model: $model,
            maxTokens: $maxTokens,
            temperature: $temperature,
            timeout: $timeout,
        );

        $httpClient = new Client([
            'base_uri' => ClaudeApiConfig::BASE_URI,
            'headers' => [
                'x-api-key' => $config->getApiKey(),
                'anthropic-version' => ClaudeApiConfig::API_VERSION,
                'content-type' => 'application/json',
            ],
            'timeout' => $config->getTimeout(),
        ]);

        $promptBuilder = new ReviewPromptBuilder();
        $responseParser = new ClaudeResponseParser($logger ?? new \Psr\Log\NullLogger());

        return new ClaudeApiClient(
            httpClient: $httpClient,
            config: $config,
            promptBuilder: $promptBuilder,
            responseParser: $responseParser,
            logger: $logger,
        );
    }

    /** @return array<string, mixed> Configuration data */
    public static function loadYamlConfig(
        string $configPath
    ): array {
        if (!file_exists($configPath)) {
            return [];
        }

        if (!class_exists('\Symfony\Component\Yaml\Yaml')) {
            return [];
        }

        try {
            $config = \Symfony\Component\Yaml\Yaml::parseFile($configPath);
            return is_array($config) ? $config : [];
        } catch (\Exception $e) {
            return [];
        }
    }
}
