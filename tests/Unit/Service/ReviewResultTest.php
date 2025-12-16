<?php

namespace CodeReview\Tests\Unit\Service;

use CodeReview\Service\ReviewResult;
use PHPUnit\Framework\TestCase;

class ReviewResultTest extends TestCase
{
    private function getValidReviewData(): array
    {
        return [
            'summary' => 'Good code quality',
            'issues' => [
                [
                    'severity' => 'warning',
                    'line' => 10,
                    'category' => 'code-quality',
                    'description' => 'Variable name could be more descriptive',
                    'suggestion' => 'Use $userCount instead of $n',
                ],
                [
                    'severity' => 'critical',
                    'line' => 25,
                    'category' => 'security',
                    'description' => 'SQL injection vulnerability',
                    'suggestion' => 'Use prepared statements',
                    'example' => '$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");',
                ],
            ],
            'positive_points' => [
                'Good use of type hints',
                'Well documented code',
            ],
            'overall_score' => 85,
        ];
    }

    public function testConstructorWithValidData(): void
    {
        $data = $this->getValidReviewData();

        $result = new ReviewResult(
            summary: $data['summary'],
            issues: $data['issues'],
            positivePoints: $data['positive_points'],
            overallScore: $data['overall_score']
        );

        $this->assertSame($data['summary'], $result->getSummary());
        $this->assertSame($data['issues'], $result->getIssues());
        $this->assertSame($data['positive_points'], $result->getPositivePoints());
        $this->assertSame($data['overall_score'], $result->getOverallScore());
    }

    public function testFromArrayWithValidData(): void
    {
        $data = $this->getValidReviewData();

        $result = ReviewResult::fromArray($data);

        $this->assertSame($data['summary'], $result->getSummary());
        $this->assertSame($data['issues'], $result->getIssues());
        $this->assertSame($data['positive_points'], $result->getPositivePoints());
        $this->assertSame($data['overall_score'], $result->getOverallScore());
    }

    public function testToArray(): void
    {
        $data = $this->getValidReviewData();
        $result = ReviewResult::fromArray($data);

        $arrayResult = $result->toArray();

        $this->assertEquals($data, $arrayResult);
    }

    public function testConstructorWithEmptySummaryThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Summary cannot be empty');

        new ReviewResult(
            summary: '   ',
            issues: [],
            positivePoints: [],
            overallScore: 50
        );
    }

    public function testConstructorWithScoreTooLowThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Overall score must be between 0 and 100, got -1');

        new ReviewResult(
            summary: 'Test',
            issues: [],
            positivePoints: [],
            overallScore: -1
        );
    }

    public function testConstructorWithScoreTooHighThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Overall score must be between 0 and 100, got 101');

        new ReviewResult(
            summary: 'Test',
            issues: [],
            positivePoints: [],
            overallScore: 101
        );
    }

    public function testConstructorWithInvalidIssueStructureThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Issue at index 0 must be an array');

        new ReviewResult(
            summary: 'Test',
            issues: ['not an array'],
            positivePoints: [],
            overallScore: 50
        );
    }

    public function testConstructorWithMissingIssueSeverityThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Issue at index 0 is missing required field: severity');

        new ReviewResult(
            summary: 'Test',
            issues: [
                [
                    'line' => 10,
                    'category' => 'test',
                    'description' => 'test',
                    'suggestion' => 'test',
                ],
            ],
            positivePoints: [],
            overallScore: 50
        );
    }

    public function testConstructorWithInvalidSeverityThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid severity "invalid" at issue index 0');

        new ReviewResult(
            summary: 'Test',
            issues: [
                [
                    'severity' => 'invalid',
                    'line' => 10,
                    'category' => 'test',
                    'description' => 'test',
                    'suggestion' => 'test',
                ],
            ],
            positivePoints: [],
            overallScore: 50
        );
    }

    public function testConstructorWithNonIntegerLineThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Issue line at index 0 must be a positive integer');

        new ReviewResult(
            summary: 'Test',
            issues: [
                [
                    'severity' => 'warning',
                    'line' => 'not-an-int',
                    'category' => 'test',
                    'description' => 'test',
                    'suggestion' => 'test',
                ],
            ],
            positivePoints: [],
            overallScore: 50
        );
    }

    public function testConstructorWithNegativeLineThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Issue line at index 0 must be a positive integer');

        new ReviewResult(
            summary: 'Test',
            issues: [
                [
                    'severity' => 'warning',
                    'line' => -1,
                    'category' => 'test',
                    'description' => 'test',
                    'suggestion' => 'test',
                ],
            ],
            positivePoints: [],
            overallScore: 50
        );
    }

    public function testConstructorWithZeroLineThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Issue line at index 0 must be a positive integer');

        new ReviewResult(
            summary: 'Test',
            issues: [
                [
                    'severity' => 'warning',
                    'line' => 0,
                    'category' => 'test',
                    'description' => 'test',
                    'suggestion' => 'test',
                ],
            ],
            positivePoints: [],
            overallScore: 50
        );
    }

    public function testConstructorWithEmptyCategoryThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Issue category at index 0 must be a non-empty string');

        new ReviewResult(
            summary: 'Test',
            issues: [
                [
                    'severity' => 'warning',
                    'line' => 10,
                    'category' => '  ',
                    'description' => 'test',
                    'suggestion' => 'test',
                ],
            ],
            positivePoints: [],
            overallScore: 50
        );
    }

    public function testConstructorWithEmptyDescriptionThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Issue description at index 0 must be a non-empty string');

        new ReviewResult(
            summary: 'Test',
            issues: [
                [
                    'severity' => 'warning',
                    'line' => 10,
                    'category' => 'test',
                    'description' => '',
                    'suggestion' => 'test',
                ],
            ],
            positivePoints: [],
            overallScore: 50
        );
    }

    public function testConstructorWithNonStringPositivePointThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Positive point at index 0 must be a string');

        new ReviewResult(
            summary: 'Test',
            issues: [],
            positivePoints: [123],
            overallScore: 50
        );
    }

    public function testConstructorWithEmptyPositivePointThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Positive point at index 0 cannot be empty');

        new ReviewResult(
            summary: 'Test',
            issues: [],
            positivePoints: ['  '],
            overallScore: 50
        );
    }

    public function testFromArrayWithMissingSummaryKeyThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required key: summary');

        ReviewResult::fromArray([
            'issues' => [],
            'positive_points' => [],
            'overall_score' => 50,
        ]);
    }

    public function testFromArrayWithMissingIssuesKeyThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required key: issues');

        ReviewResult::fromArray([
            'summary' => 'Test',
            'positive_points' => [],
            'overall_score' => 50,
        ]);
    }

    public function testFromArrayWithNonStringSummaryThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Summary must be a string');

        ReviewResult::fromArray([
            'summary' => 123,
            'issues' => [],
            'positive_points' => [],
            'overall_score' => 50,
        ]);
    }

    public function testFromArrayWithNonArrayIssuesThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Issues must be an array');

        ReviewResult::fromArray([
            'summary' => 'Test',
            'issues' => 'not-an-array',
            'positive_points' => [],
            'overall_score' => 50,
        ]);
    }

    public function testFromArrayWithNonArrayPositivePointsThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Positive points must be an array');

        ReviewResult::fromArray([
            'summary' => 'Test',
            'issues' => [],
            'positive_points' => 'not-an-array',
            'overall_score' => 50,
        ]);
    }

    public function testFromArrayWithNonIntegerScoreThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Overall score must be an integer');

        ReviewResult::fromArray([
            'summary' => 'Test',
            'issues' => [],
            'positive_points' => [],
            'overall_score' => 'not-a-number',
        ]);
    }

    public function testFromArrayWithNumericStringScoreConvertsToInt(): void
    {
        $result = ReviewResult::fromArray([
            'summary' => 'Test',
            'issues' => [],
            'positive_points' => [],
            'overall_score' => '85',
        ]);

        $this->assertSame(85, $result->getOverallScore());
    }

    public function testConstructorWithMinimumScore(): void
    {
        $result = new ReviewResult(
            summary: 'Test',
            issues: [],
            positivePoints: [],
            overallScore: 0
        );

        $this->assertSame(0, $result->getOverallScore());
    }

    public function testConstructorWithMaximumScore(): void
    {
        $result = new ReviewResult(
            summary: 'Test',
            issues: [],
            positivePoints: [],
            overallScore: 100
        );

        $this->assertSame(100, $result->getOverallScore());
    }

    public function testConstructorWithAllValidSeverities(): void
    {
        $validSeverities = ['critical', 'warning', 'info', 'suggestion'];

        $issues = [];
        foreach ($validSeverities as $severity) {
            $issues[] = [
                'severity' => $severity,
                'line' => 1,
                'category' => 'test',
                'description' => 'test',
                'suggestion' => 'test',
            ];
        }

        $result = new ReviewResult(
            summary: 'Test',
            issues: $issues,
            positivePoints: [],
            overallScore: 50
        );

        $this->assertCount(4, $result->getIssues());
    }

    public function testConstructorWithOptionalExampleField(): void
    {
        $result = new ReviewResult(
            summary: 'Test',
            issues: [
                [
                    'severity' => 'warning',
                    'line' => 10,
                    'category' => 'test',
                    'description' => 'test',
                    'suggestion' => 'test',
                    'example' => 'example code',
                ],
            ],
            positivePoints: [],
            overallScore: 50
        );

        $this->assertSame('example code', $result->getIssues()[0]['example']);
    }

    public function testConstructorWithNonStringExampleThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Issue example at index 0 must be a string');

        new ReviewResult(
            summary: 'Test',
            issues: [
                [
                    'severity' => 'warning',
                    'line' => 10,
                    'category' => 'test',
                    'description' => 'test',
                    'suggestion' => 'test',
                    'example' => 123,
                ],
            ],
            positivePoints: [],
            overallScore: 50
        );
    }
}
