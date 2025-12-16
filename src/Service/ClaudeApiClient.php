<?php declare(strict_types=1);

namespace CodeReview\Service;

use CodeReview\Exception\ClaudeApiConnectionException;
use CodeReview\Exception\ClaudeApiResponseException;
use CodeReview\Exception\CodeSizeExceededException;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Log\LoggerInterface;

class ClaudeApiClient implements ClaudeApiClientInterface
{
    public function __construct(
        private readonly Client $httpClient,
        private readonly ClaudeApiConfig $config,
        private readonly ReviewPromptBuilder $promptBuilder,
        private readonly ClaudeResponseParser $responseParser,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    /**
     * @param array<int, array{title: string, content: string}> $guidelines Review guidelines (consider using GuidelineItem DTO)
     * @return array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int} Review results
     * @throws CodeSizeExceededException If code size exceeds MAX_CODE_SIZE limit
     * @throws ClaudeApiConnectionException If API communication fails (network, timeout, HTTP errors)
     * @throws ClaudeApiResponseException If response parsing fails
     */
    public function reviewCode(
        string $filePath,
        string $code,
        array $guidelines
    ): array {
        $codeLength = strlen($code);

        if ($codeLength > ClaudeApiConfig::MAX_CODE_SIZE) {
            throw new CodeSizeExceededException($codeLength, ClaudeApiConfig::MAX_CODE_SIZE);
        }

        $this->logger?->info('Starting code review', [
            'file_path' => $filePath,
            'code_length' => $codeLength,
            'guidelines_count' => count($guidelines),
        ]);

        if ($codeLength > ClaudeApiConfig::LARGE_FILE_WARNING_THRESHOLD) {
            $this->logger?->warning('Large code file detected', [
                'file_path' => $filePath,
                'code_length' => $codeLength,
            ]);
        }

        try {
            $prompt = $this->promptBuilder->build($filePath, $code, $guidelines);

            $response = $this->httpClient->post(
                ClaudeApiConfig::MESSAGES_ENDPOINT,
                ['json' => $this->buildRequestBody($prompt)]
            );

            $responseBody = $response->getBody()->getContents();

            try {
                $result = json_decode(
                    $responseBody,
                    true,
                    ClaudeApiConfig::JSON_DEPTH_LIMIT,
                    JSON_THROW_ON_ERROR
                );

                if (!is_array($result)) {
                    throw new ClaudeApiResponseException('JSON decode returned non-array result');
                }
            } catch (\JsonException $e) {
                $this->logger?->error('Failed to decode Claude API response', [
                    'error' => $e->getMessage(),
                    'response_preview' => mb_substr($responseBody, 0, 100) . '...',
                ]);
                throw new ClaudeApiResponseException(
                    'Failed to decode Claude API response: ' . $e->getMessage(),
                    0,
                    $e
                );
            }

            $parsedResult = $this->responseParser->parse($result);

            $this->logger?->info('Code review completed successfully', [
                'file_path' => $filePath,
                'issues_count' => count($parsedResult['issues']),
                'overall_score' => $parsedResult['overall_score'],
            ]);

            return $parsedResult;
        } catch (\GuzzleHttp\Exception\ConnectException $e) {
            $this->logApiError('Failed to connect to Claude API', $filePath, $e);
            throw new ClaudeApiConnectionException(
                'Cannot connect to Claude API: ' . $e->getMessage(),
                0,
                $e
            );
        } catch (\GuzzleHttp\Exception\RequestException $e) {
            $response = $e->getResponse();
            $statusCode = $response?->getStatusCode() ?? 0;
            $responseBody = $response ? $this->getSafeResponseBody($response) : null;

            $this->logger?->error('Claude API request failed', [
                'file_path' => $filePath,
                'status_code' => $statusCode,
                'error' => $e->getMessage(),
                'response_preview' => $responseBody,
            ]);

            throw new ClaudeApiConnectionException(
                sprintf('Claude API request failed with status %d: %s', $statusCode, $e->getMessage()),
                0,
                $e
            );
        } catch (GuzzleException $e) {
            $this->logApiError('HTTP request to Claude API failed', $filePath, $e);
            throw new ClaudeApiConnectionException(
                'Failed to communicate with Claude API: ' . $e->getMessage(),
                0,
                $e
            );
        }
    }

    /** @return array{model: string, max_tokens: int, temperature: float, messages: array<int, array{role: string, content: string}>} Request body structure */
    private function buildRequestBody(
        string $prompt
    ): array {
        return [
            'model' => $this->config->getModel(),
            'max_tokens' => $this->config->getMaxTokens(),
            'temperature' => $this->config->getTemperature(),
            'messages' => [
                ['role' => 'user', 'content' => $prompt],
            ],
        ];
    }

    private function logApiError(
        string $message,
        string $filePath,
        \Throwable $exception
    ): void {
        $this->logger?->error($message, [
            'file_path' => $filePath,
            'error' => $exception->getMessage(),
            'exception_class' => get_class($exception),
        ]);
    }

    private function getSafeResponseBody(
        \Psr\Http\Message\ResponseInterface $response
    ): ?string {
        try {
            $body = $response->getBody()->getContents();
            return mb_substr($body, 0, 100) . (strlen($body) > 100 ? '...' : '');
        } catch (\RuntimeException $e) {
            return null;
        }
    }

}
