<?php declare(strict_types=1);

namespace CodeReview\Service;

class ClaudeApiConfig
{
    public const DEFAULT_MODEL = 'claude-sonnet-4-5-20250929';
    public const DEFAULT_MAX_TOKENS = 4096;
    public const DEFAULT_TEMPERATURE = 0.3;
    public const DEFAULT_TIMEOUT = 60;

    public const API_VERSION = '2023-06-01';
    public const BASE_URI = 'https://api.anthropic.com/v1/';
    public const MESSAGES_ENDPOINT = 'messages';

    public const MAX_CODE_SIZE = 500000;
    public const LARGE_FILE_WARNING_THRESHOLD = 100000;
    public const JSON_DEPTH_LIMIT = 64;

    private const MIN_MAX_TOKENS = 1;
    private const MAX_MAX_TOKENS = 200000;
    private const MIN_TEMPERATURE = 0.0;
    private const MAX_TEMPERATURE = 1.0;
    private const MIN_TIMEOUT = 1;
    private const MAX_TIMEOUT = 600;

    /** @throws \InvalidArgumentException If validation fails */
    public function __construct(
        private readonly string $apiKey,
        private readonly string $model = self::DEFAULT_MODEL,
        private readonly int $maxTokens = self::DEFAULT_MAX_TOKENS,
        private readonly float $temperature = self::DEFAULT_TEMPERATURE,
        private readonly int $timeout = self::DEFAULT_TIMEOUT,
    ) {
        $this->validateApiKey($apiKey);
        $this->validateModel($model);
        $this->validateMaxTokens($maxTokens);
        $this->validateTemperature($temperature);
        $this->validateTimeout($timeout);
    }

    public function getApiKey(): string
    {
        return $this->apiKey;
    }

    public function getModel(): string
    {
        return $this->model;
    }

    public function getMaxTokens(): int
    {
        return $this->maxTokens;
    }

    public function getTemperature(): float
    {
        return $this->temperature;
    }

    public function getTimeout(): int
    {
        return $this->timeout;
    }

    /** @throws \InvalidArgumentException If API key is empty */
    private function validateApiKey(
        string $apiKey
    ): void {
        if (trim($apiKey) === '') {
            throw new \InvalidArgumentException('API key cannot be empty');
        }
    }

    /** @throws \InvalidArgumentException If model is empty */
    private function validateModel(
        string $model
    ): void {
        if (trim($model) === '') {
            throw new \InvalidArgumentException('Model identifier cannot be empty');
        }
    }

    /** @throws \InvalidArgumentException If max tokens is out of range */
    private function validateMaxTokens(
        int $maxTokens
    ): void {
        if ($maxTokens < self::MIN_MAX_TOKENS || $maxTokens > self::MAX_MAX_TOKENS) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Max tokens must be between %d and %d, got %d',
                    self::MIN_MAX_TOKENS,
                    self::MAX_MAX_TOKENS,
                    $maxTokens
                )
            );
        }
    }

    /** @throws \InvalidArgumentException If temperature is out of range */
    private function validateTemperature(
        float $temperature
    ): void {
        if ($temperature < self::MIN_TEMPERATURE || $temperature > self::MAX_TEMPERATURE) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Temperature must be between %.1f and %.1f, got %.2f',
                    self::MIN_TEMPERATURE,
                    self::MAX_TEMPERATURE,
                    $temperature
                )
            );
        }
    }

    /** @throws \InvalidArgumentException If timeout is out of range */
    private function validateTimeout(
        int $timeout
    ): void {
        if ($timeout < self::MIN_TIMEOUT || $timeout > self::MAX_TIMEOUT) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Timeout must be between %d and %d seconds, got %d',
                    self::MIN_TIMEOUT,
                    self::MAX_TIMEOUT,
                    $timeout
                )
            );
        }
    }
}
