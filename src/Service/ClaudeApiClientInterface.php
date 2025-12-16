<?php declare(strict_types=1);

namespace CodeReview\Service;

use CodeReview\Exception\ClaudeApiConnectionException;
use CodeReview\Exception\ClaudeApiResponseException;

interface ClaudeApiClientInterface
{
    /**
     * @param array<int, array{title: string, content: string}> $guidelines Review guidelines
     * @return array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int} Review results
     * @throws ClaudeApiConnectionException If API communication fails
     * @throws ClaudeApiResponseException If response parsing fails
     */
    public function reviewCode(string $filePath, string $code, array $guidelines): array;
}
