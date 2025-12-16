<?php

namespace CodeReview\Tests\Unit\Service;

use CodeReview\Service\ReviewFormatter;
use PHPUnit\Framework\TestCase;

class ReviewFormatterTest extends TestCase
{
    private ReviewFormatter $formatter;

    /** @var array<string, mixed> */
    private array $sampleReview;

    protected function setUp(): void
    {
        $this->formatter = new ReviewFormatter();
        $this->sampleReview = [
            'summary' => 'Test summary',
            'overall_score' => 85,
            'positive_points' => ['Good code structure', 'Well documented'],
            'issues' => [
                [
                    'severity' => 'critical',
                    'line' => 42,
                    'category' => 'security',
                    'description' => 'SQL injection vulnerability',
                    'suggestion' => 'Use prepared statements',
                    'example' => '$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");',
                ],
                [
                    'severity' => 'warning',
                    'line' => 15,
                    'category' => 'code-quality',
                    'description' => 'Missing type hint',
                    'suggestion' => 'Add type declarations',
                ],
            ],
        ];
    }

    public function testFormatJson(): void
    {
        $result = $this->formatter->format($this->sampleReview, 'json');

        $this->assertJson($result);
        $decoded = json_decode($result, true);
        $this->assertIsArray($decoded);
        $this->assertSame('Test summary', $decoded['summary']);
        $this->assertSame(85, $decoded['overall_score']);
    }

    public function testFormatMarkdown(): void
    {
        $result = $this->formatter->format($this->sampleReview, 'markdown');

        $this->assertStringContainsString('# Code Review Report', $result);
        $this->assertStringContainsString('## Summary', $result);
        $this->assertStringContainsString('Test summary', $result);
        $this->assertStringContainsString('**Overall Score**: 85/100', $result);
        $this->assertStringContainsString('## Positive Points', $result);
        $this->assertStringContainsString('Good code structure', $result);
        $this->assertStringContainsString('## Issues', $result);
        $this->assertStringContainsString('### Security', $result);
        $this->assertStringContainsString('SQL injection vulnerability', $result);
    }

    public function testFormatMarkdownWithEmoji(): void
    {
        $result = $this->formatter->format($this->sampleReview, 'markdown');

        $this->assertStringContainsString('🔴', $result); // critical
        $this->assertStringContainsString('🟡', $result); // warning
        $this->assertStringContainsString('✅', $result); // positive points
    }

    public function testFormatText(): void
    {
        $result = $this->formatter->format($this->sampleReview, 'text');

        $this->assertStringContainsString('=== CODE REVIEW REPORT ===', $result);
        $this->assertStringContainsString('Summary: Test summary', $result);
        $this->assertStringContainsString('Overall Score: 85/100', $result);
        $this->assertStringContainsString('Positive Points:', $result);
        $this->assertStringContainsString('Issues Found: 2', $result);
        $this->assertStringContainsString('[critical] Line 42 - security', $result);
    }

    public function testFormatWithEmptyIssues(): void
    {
        $review = [
            'summary' => 'Perfect code',
            'overall_score' => 100,
            'positive_points' => ['Excellent'],
            'issues' => [],
        ];

        $result = $this->formatter->format($review, 'text');

        $this->assertStringContainsString('Perfect code', $result);
        $this->assertStringNotContainsString('Issues Found', $result);
    }

    public function testFormatWithEmptyPositivePoints(): void
    {
        $review = [
            'summary' => 'Needs work',
            'overall_score' => 50,
            'positive_points' => [],
            'issues' => [
                [
                    'severity' => 'warning',
                    'line' => 10,
                    'category' => 'code-quality',
                    'description' => 'Improve this',
                    'suggestion' => 'Use better approach',
                ],
            ],
        ];

        $result = $this->formatter->format($review, 'markdown');

        $this->assertStringContainsString('Needs work', $result);
        $this->assertStringNotContainsString('## Positive Points', $result);
    }

    public function testFormatInvalidFormat(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown format: invalid');

        $this->formatter->format($this->sampleReview, 'invalid');
    }

    public function testFormatMarkdownGroupsByCategory(): void
    {
        $review = [
            'summary' => 'Test',
            'overall_score' => 70,
            'positive_points' => [],
            'issues' => [
                ['severity' => 'critical', 'line' => 1, 'category' => 'security', 'description' => 'Security issue 1', 'suggestion' => 'Fix it'],
                ['severity' => 'warning', 'line' => 2, 'category' => 'security', 'description' => 'Security issue 2', 'suggestion' => 'Fix it'],
                ['severity' => 'info', 'line' => 3, 'category' => 'code-quality', 'description' => 'Quality issue', 'suggestion' => 'Improve'],
            ],
        ];

        $result = $this->formatter->format($review, 'markdown');

        $this->assertStringContainsString('### Security', $result);
        $this->assertStringContainsString('### Code quality', $result); // Note: only first letter is capitalized
        $this->assertStringContainsString('Security issue 1', $result);
        $this->assertStringContainsString('Security issue 2', $result);
        $this->assertStringContainsString('Quality issue', $result);
    }

    public function testFormatTextWithMissingLineAndCategory(): void
    {
        $review = [
            'summary' => 'Test',
            'overall_score' => 80,
            'positive_points' => [],
            'issues' => [
                [
                    'severity' => 'info',
                    'description' => 'General issue without line or category',
                ],
            ],
        ];

        $result = $this->formatter->format($review, 'text');

        $this->assertStringContainsString('Line N/A', $result);
        $this->assertStringContainsString('other', $result);
    }
}
