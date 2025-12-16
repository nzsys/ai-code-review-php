<?php declare(strict_types=1);

namespace CodeReview\Service;

class ReviewResult
{
    public const VALID_SEVERITIES = ['critical', 'warning', 'info', 'suggestion'];
    private const MIN_SCORE = 0;
    private const MAX_SCORE = 100;

    /**
     * @param array<int, array{severity: string, line: int, category: string, description: string, suggestion: string, example?: string}> $issues List of issues found
     * @param array<int, string> $positivePoints List of positive aspects
     * @throws \InvalidArgumentException If validation fails
     */
    public function __construct(
        private readonly string $summary,
        private readonly array $issues,
        private readonly array $positivePoints,
        private readonly int $overallScore,
    ) {
        $this->validateSummary($summary);
        $this->validateScore($overallScore);
        $this->validateIssues($issues);
        $this->validatePositivePoints($positivePoints);
    }

    public function getSummary(): string
    {
        return $this->summary;
    }

    /** @return array<int, array{severity: string, line: int, category: string, description: string, suggestion: string, example?: string}> */
    public function getIssues(): array
    {
        return $this->issues;
    }

    /** @return array<int, string> */
    public function getPositivePoints(): array
    {
        return $this->positivePoints;
    }

    public function getOverallScore(): int
    {
        return $this->overallScore;
    }

    /** @return array{summary: string, issues: array<int, array{severity: string, line: int, category: string, description: string, suggestion: string, example?: string}>, positive_points: array<int, string>, overall_score: int} */
    public function toArray(): array
    {
        return [
            'summary' => $this->summary,
            'issues' => $this->issues,
            'positive_points' => $this->positivePoints,
            'overall_score' => $this->overallScore,
        ];
    }

    /**
     * @param array<string, mixed> $data Raw array data
     * @throws \InvalidArgumentException If required keys are missing or types are invalid
     */
    public static function fromArray(
        array $data
    ): self {
        $requiredKeys = ['summary', 'issues', 'positive_points', 'overall_score'];
        foreach ($requiredKeys as $key) {
            if (!array_key_exists($key, $data)) {
                throw new \InvalidArgumentException("Missing required key: {$key}");
            }
        }

        if (!is_string($data['summary'])) {
            throw new \InvalidArgumentException('Summary must be a string');
        }

        if (!is_array($data['issues'])) {
            throw new \InvalidArgumentException('Issues must be an array');
        }

        if (!is_array($data['positive_points'])) {
            throw new \InvalidArgumentException('Positive points must be an array');
        }

        $score = filter_var($data['overall_score'], FILTER_VALIDATE_INT);
        if ($score === false) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Overall score must be an integer, got: %s',
                    var_export($data['overall_score'], true)
                )
            );
        }

        return new self(
            summary: $data['summary'],
            issues: $data['issues'],
            positivePoints: $data['positive_points'],
            overallScore: $score,
        );
    }

    /** @throws \InvalidArgumentException If summary is empty */
    private function validateSummary(
        string $summary
    ): void {
        if (trim($summary) === '') {
            throw new \InvalidArgumentException('Summary cannot be empty');
        }
    }

    /** @throws \InvalidArgumentException If score is out of range */
    private function validateScore(
        int $score
    ): void {
        if ($score < self::MIN_SCORE || $score > self::MAX_SCORE) {
            throw new \InvalidArgumentException(
                sprintf(
                    'Overall score must be between %d and %d, got %d',
                    self::MIN_SCORE,
                    self::MAX_SCORE,
                    $score
                )
            );
        }
    }

    /**
     * @param array<int, mixed> $issues Issues array
     * @throws \InvalidArgumentException If issue structure is invalid
     */
    private function validateIssues(
        array $issues
    ): void {
        foreach ($issues as $index => $issue) {
            if (!is_array($issue)) {
                throw new \InvalidArgumentException("Issue at index {$index} must be an array");
            }

            $requiredFields = ['severity', 'line', 'category', 'description', 'suggestion'];
            foreach ($requiredFields as $field) {
                if (!array_key_exists($field, $issue)) {
                    throw new \InvalidArgumentException(
                        "Issue at index {$index} is missing required field: {$field}"
                    );
                }
            }

            if (!in_array($issue['severity'], self::VALID_SEVERITIES, true)) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'Invalid severity "%s" at issue index %d. Valid values: %s',
                        $issue['severity'],
                        $index,
                        implode(', ', self::VALID_SEVERITIES)
                    )
                );
            }

            if (!is_int($issue['line']) || $issue['line'] <= 0) {
                throw new \InvalidArgumentException(
                    sprintf(
                        'Issue line at index %d must be a positive integer, got: %s',
                        $index,
                        var_export($issue['line'], true)
                    )
                );
            }

            if (!is_string($issue['category']) || trim($issue['category']) === '') {
                throw new \InvalidArgumentException("Issue category at index {$index} must be a non-empty string");
            }

            if (!is_string($issue['description']) || trim($issue['description']) === '') {
                throw new \InvalidArgumentException("Issue description at index {$index} must be a non-empty string");
            }

            if (!is_string($issue['suggestion'])) {
                throw new \InvalidArgumentException("Issue suggestion at index {$index} must be a string");
            }

            if (isset($issue['example']) && !is_string($issue['example'])) {
                throw new \InvalidArgumentException("Issue example at index {$index} must be a string");
            }
        }
    }

    /**
     * @param array<int, mixed> $positivePoints Positive points array
     * @throws \InvalidArgumentException If any point is not a string
     */
    private function validatePositivePoints(
        array $positivePoints
    ): void {
        foreach ($positivePoints as $index => $point) {
            if (!is_string($point)) {
                throw new \InvalidArgumentException("Positive point at index {$index} must be a string");
            }

            if (trim($point) === '') {
                throw new \InvalidArgumentException("Positive point at index {$index} cannot be empty");
            }
        }
    }
}
