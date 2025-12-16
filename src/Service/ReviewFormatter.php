<?php declare(strict_types=1);

namespace CodeReview\Service;

class ReviewFormatter
{
    public const FORMAT_JSON = 'json';
    public const FORMAT_MARKDOWN = 'markdown';
    public const FORMAT_TEXT = 'text';
    private const SEVERITY_EMOJI = [
        'critical' => '🔴',
        'warning' => '🟡',
        'info' => '🔵',
        'suggestion' => '💡',
    ];
    private const DEFAULT_EMOJI = '⚪';
    private const DEFAULT_CATEGORY = 'other';
    private const DEFAULT_LINE = 'N/A';
    private const JSON_FLAGS = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE;

    /**
     * @param array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int} $reviewResult Review data
     * @throws \InvalidArgumentException If format is not supported
     */
    public function format(
        array $reviewResult,
        string $format
    ): string {
        return match ($format) {
            self::FORMAT_JSON => $this->formatJson($reviewResult),
            self::FORMAT_MARKDOWN => $this->formatMarkdown($reviewResult),
            self::FORMAT_TEXT => $this->formatText($reviewResult),
            default => throw new \InvalidArgumentException("Unknown format: {$format}"),
        };
    }

    /**
     * @param array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int} $reviewResult Review data
     * @throws \RuntimeException If JSON encoding fails
     */
    private function formatJson(
        array $reviewResult
    ): string {
        $encoded = json_encode($reviewResult, self::JSON_FLAGS);
        if ($encoded === false) {
            throw new \RuntimeException('Failed to encode review result as JSON: ' . json_last_error_msg());
        }
        return $encoded;
    }

    /** @param array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int} $reviewResult Review data */
    private function formatMarkdown(
        array $reviewResult
    ): string {
        $md = "# Code Review Report\n\n";
        $md .= "## Summary\n\n";
        $md .= $reviewResult['summary'] . "\n\n";
        $md .= "**Overall Score**: {$reviewResult['overall_score']}/100\n\n";

        if (!empty($reviewResult['positive_points'])) {
            $md .= "## Positive Points\n\n";
            foreach ($reviewResult['positive_points'] as $point) {
                $md .= "- ✅ {$point}\n";
            }
            $md .= "\n";
        }

        if (!empty($reviewResult['issues'])) {
            $md .= "## Issues\n\n";

            $grouped = $this->groupByCategory($reviewResult['issues']);

            foreach ($grouped as $category => $issues) {
                $md .= "### " . $this->formatCategoryTitle($category) . "\n\n";

                foreach ($issues as $issue) {
                    $md .= $this->formatMarkdownIssue($issue);
                }
            }
        }

        return $md;
    }

    /** @param array<string, mixed> $issue Issue data */
    private function formatMarkdownIssue(
        array $issue
    ): string {
        $severity = $issue['severity'] ?? '';
        $emoji = self::SEVERITY_EMOJI[$severity] ?? self::DEFAULT_EMOJI;
        $line = $issue['line'] ?? self::DEFAULT_LINE;

        $md = "{$emoji} **{$severity}** (Line {$line})\n\n";
        $md .= "{$issue['description']}\n\n";

        if (!empty($issue['suggestion'])) {
            $md .= "**Suggestion**: {$issue['suggestion']}\n\n";
        }

        if (!empty($issue['example'])) {
            $md .= "```php\n{$issue['example']}\n```\n\n";
        }

        $md .= "---\n\n";

        return $md;
    }

    /** @param array{summary: string, issues: array<int, mixed>, positive_points: array<int, string>, overall_score: int} $reviewResult Review data */
    private function formatText(
        array $reviewResult
    ): string {
        $text = "=== CODE REVIEW REPORT ===\n\n";
        $text .= "Summary: {$reviewResult['summary']}\n";
        $text .= "Overall Score: {$reviewResult['overall_score']}/100\n\n";

        if (!empty($reviewResult['positive_points'])) {
            $text .= "Positive Points:\n";
            foreach ($reviewResult['positive_points'] as $point) {
                $text .= "  ✓ {$point}\n";
            }
            $text .= "\n";
        }

        if (!empty($reviewResult['issues'])) {
            $text .= "Issues Found: " . count($reviewResult['issues']) . "\n\n";

            foreach ($reviewResult['issues'] as $i => $issue) {
                $line = $issue['line'] ?? self::DEFAULT_LINE;
                $category = $issue['category'] ?? self::DEFAULT_CATEGORY;
                $severity = $issue['severity'] ?? 'unknown';

                $text .= ($i + 1) . ". [{$severity}] Line {$line} - {$category}\n";
                $text .= "   {$issue['description']}\n";

                if (!empty($issue['suggestion'])) {
                    $text .= "   → {$issue['suggestion']}\n";
                }

                $text .= "\n";
            }
        }

        return $text;
    }

    /**
     * @param array<int, array<string, mixed>> $issues List of issues
     * @return array<string, array<int, array<string, mixed>>> Issues grouped by category
     */
    private function groupByCategory(
        array $issues
    ): array {
        $grouped = [];

        foreach ($issues as $issue) {
            $category = $issue['category'] ?? self::DEFAULT_CATEGORY;
            $grouped[$category][] = $issue;
        }

        return $grouped;
    }

    private function formatCategoryTitle(
        string $category
    ): string {
        return ucfirst(str_replace('-', ' ', $category));
    }
}
