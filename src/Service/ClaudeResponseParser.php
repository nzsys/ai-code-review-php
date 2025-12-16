<?php declare(strict_types=1);

namespace CodeReview\Service;

use CodeReview\Exception\ClaudeApiResponseException;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

class ClaudeResponseParser
{
    private const JSON_CODE_BLOCK_MARKER = '```json';
    private const JSON_CODE_BLOCK_MARKER_LENGTH = 7;
    private const LOG_PREVIEW_MAX_LENGTH = 200;

    public function __construct(
        private readonly LoggerInterface $logger = new NullLogger(),
    ) {}

    /**
     * @param array<string, mixed> $response Raw API response
     * @return array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int} Parsed review data
     * @throws ClaudeApiResponseException If response cannot be parsed
     */
    public function parse(
        array $response
    ): array {
        if (!isset($response['content']) || !is_array($response['content'])) {
            $this->logger->error('Invalid response structure: missing content array', [
                'response_keys' => array_keys($response),
            ]);
            throw new ClaudeApiResponseException('Invalid Claude API response structure: missing content');
        }

        if (!isset($response['content'][0]['text'])) {
            $this->logger->error('Invalid response structure: missing text in content', [
                'content' => $response['content'],
            ]);
            throw new ClaudeApiResponseException('Invalid Claude API response structure: missing text');
        }

        $content = $response['content'][0]['text'];

        if (empty($content)) {
            $this->logger->error('Empty content in Claude API response');
            throw new ClaudeApiResponseException('Empty content in Claude API response');
        }

        $json = $this->extractJson($content);
        $decoded = $this->decodeJson($json, $content);

        return $this->normalizeResponse($decoded);
    }

    /** @throws ClaudeApiResponseException If JSON cannot be extracted */
    private function extractJson(
        string $content
    ): string {
        if (preg_match('/```json\s*([\s\S]*?)```/m', $content, $matches)) {
            return trim($matches[1]);
        }

        $jsonStart = strpos($content, self::JSON_CODE_BLOCK_MARKER);
        if ($jsonStart !== false) {
            $jsonStart += self::JSON_CODE_BLOCK_MARKER_LENGTH;
            $jsonEnd = strrpos($content, '```');
            if ($jsonEnd !== false && $jsonEnd > $jsonStart) {
                return trim(substr($content, $jsonStart, $jsonEnd - $jsonStart));
            }
        }

        $firstBrace = strpos($content, '{');
        if ($firstBrace !== false) {
            $lastBrace = strrpos($content, '}');
            if ($lastBrace !== false && $lastBrace > $firstBrace) {
                $extracted = substr($content, $firstBrace, $lastBrace - $firstBrace + 1);
                if (str_contains($extracted, '"')) {
                    $this->logger->warning('Used brace-matching extraction', [
                        'content_preview' => mb_substr($content, 0, self::LOG_PREVIEW_MAX_LENGTH),
                    ]);
                    return trim($extracted);
                }
            }
        }

        if (preg_match('/\{[\s\S]*\}/U', $content, $matches)) {
            $this->logger->warning('Used fallback JSON extraction - may be unreliable', [
                'content_preview' => mb_substr($content, 0, self::LOG_PREVIEW_MAX_LENGTH),
            ]);
            return $matches[0];
        }

        $this->logger->error('No JSON found in Claude response', [
            'content_preview' => mb_substr($content, 0, self::LOG_PREVIEW_MAX_LENGTH),
        ]);

        $contentPreview = mb_substr($content, 0, 1000);
        throw new ClaudeApiResponseException(
            "Failed to parse Claude response: no JSON found\n\nContent preview:\n" . $contentPreview
        );
    }

    /**
     * @return array<string, mixed> Decoded data
     * @throws ClaudeApiResponseException If JSON cannot be decoded
     */
    private function decodeJson(
        string $json,
        string $originalContent
    ): array {
        $decoded = json_decode($json, true);
        $jsonError = json_last_error();

        if ($jsonError === JSON_ERROR_NONE && is_array($decoded)) {
            return $decoded;
        }

        if ($jsonError !== JSON_ERROR_NONE) {
            $cleanedJson = $this->cleanJsonString($json);
            $decoded = json_decode($cleanedJson, true);
            $jsonError = json_last_error();

            if ($jsonError === JSON_ERROR_NONE && is_array($decoded)) {
                $this->logger->info('Successfully decoded JSON after cleaning');
                return $decoded;
            }
        }

        $this->logger->error('Failed to decode JSON from Claude response', [
            'error' => json_last_error_msg(),
            'error_code' => $jsonError,
            'json_preview' => mb_substr($json, 0, self::LOG_PREVIEW_MAX_LENGTH),
            'original_content_preview' => mb_substr($originalContent, 0, self::LOG_PREVIEW_MAX_LENGTH),
        ]);

        $jsonPreview = mb_substr($json, 0, 500);
        $errorDetails = sprintf(
            "Failed to decode JSON from Claude response: %s\n\nJSON Preview (first 500 chars):\n%s",
            json_last_error_msg(),
            $jsonPreview
        );

        throw new ClaudeApiResponseException($errorDetails);
    }

    private function cleanJsonString(
        string $json
    ): string {
        $result = '';
        $inString = false;
        $prevChar = '';
        $length = strlen($json);

        for ($i = 0; $i < $length; $i++) {
            $char = $json[$i];

            if ($char === '"' && $prevChar !== '\\') {
                $inString = !$inString;
                $result .= $char;
                $prevChar = $char;
                continue;
            }

            if (!$inString) {
                $result .= $char;
                $prevChar = $char;
                continue;
            }

            if ($prevChar === '\\') {
                $result .= $char;
                $prevChar = ($char === '\\') ? '\\' : '';
                continue;
            }

            $ord = ord($char);
            if ($ord < 32) {
                $result .= match ($char) {
                    "\n" => '\\n',
                    "\r" => '\\r',
                    "\t" => '\\t',
                    "\b" => '\\b',
                    "\f" => '\\f',
                    default => sprintf('\\u%04x', $ord),
                };
            } else {
                $result .= $char;
            }

            $prevChar = $char;
        }

        return $result;
    }

    /**
     * @param array<string, mixed> $decoded Decoded response data
     * @return array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int} Normalized data
     */
    private function normalizeResponse(
        array $decoded
    ): array {
        return [
            'summary' => isset($decoded['summary']) && is_string($decoded['summary'])
                ? $decoded['summary']
                : 'No summary provided',
            'issues' => isset($decoded['issues']) && is_array($decoded['issues'])
                ? $decoded['issues']
                : [],
            'positive_points' => isset($decoded['positive_points']) && is_array($decoded['positive_points'])
                ? $decoded['positive_points']
                : [],
            'overall_score' => isset($decoded['overall_score']) && is_numeric($decoded['overall_score'])
                ? (int)$decoded['overall_score']
                : 0,
        ];
    }
}
