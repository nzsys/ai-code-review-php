<?php declare(strict_types=1);

namespace CodeReview\Service;

class CodeAnalyzer
{
    private const DEFAULT_CONTEXT_LINES = 3;
    private const LINE_NUMBER_FORMAT = '%4d: %s';
    private const CREDENTIAL_PATTERN = '/(password|api_key|secret)\s*=\s*["\']([^"\']+)["\']/i';
    private const DEBUG_FUNCTION_PATTERN = '/(var_dump|dd|dump)\s*\(/';
    private const LANGUAGE_EXTENSIONS = [
        'php' => 'php',
        'js' => 'javascript',
        'jsx' => 'javascript',
        'ts' => 'typescript',
        'tsx' => 'typescript',
        'py' => 'python',
        'rb' => 'ruby',
        'go' => 'go',
        'rs' => 'rust',
        'java' => 'java',
        'cs' => 'csharp',
    ];

    /** @throws \InvalidArgumentException If file path is empty */
    public function detectLanguage(
        string $filePath
    ): string {
        if (trim($filePath) === '') {
            throw new \InvalidArgumentException('File path cannot be empty');
        }

        $extension = pathinfo($filePath, PATHINFO_EXTENSION);

        return self::LANGUAGE_EXTENSIONS[$extension] ?? 'unknown';
    }

    /** @throws \InvalidArgumentException If line number is invalid or context is negative */
    public function extractCodeContext(
        string $code,
        int $line,
        int $context = self::DEFAULT_CONTEXT_LINES
    ): string {
        if ($line < 1) {
            throw new \InvalidArgumentException(
                sprintf('Line number must be positive, got %d', $line)
            );
        }

        if ($context < 0) {
            throw new \InvalidArgumentException(
                sprintf('Context must be non-negative, got %d', $context)
            );
        }

        $lines = explode("\n", $code);
        $totalLines = count($lines);

        $start = max(0, $line - $context - 1);
        $end = min($totalLines, $line + $context);

        $contextLines = array_slice($lines, $start, $end - $start);

        return implode("\n", array_map(
            static fn($lineContent, $index) => sprintf(
                self::LINE_NUMBER_FORMAT,
                $start + $index + 1,
                $lineContent
            ),
            $contextLines,
            array_keys($contextLines)
        ));
    }

    public function countLines(
        string $code
    ): int {
        return count(explode("\n", $code));
    }

    /**
     * @return array<int, array{type: string, severity: string, description: string, match: string}> List of detected issues
     * @throws \InvalidArgumentException If language is empty
     */
    public function detectIssues(
        string $code,
        string $language
    ): array {
        if (trim($language) === '') {
            throw new \InvalidArgumentException('Language cannot be empty');
        }

        $issues = [];

        if ($language === 'php') {
            if (preg_match_all(self::CREDENTIAL_PATTERN, $code, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $issues[] = [
                        'type' => 'security',
                        'severity' => 'critical',
                        'description' => 'Hardcoded credential detected',
                        'match' => $match[0],
                    ];
                }
            }

            if (preg_match_all(self::DEBUG_FUNCTION_PATTERN, $code, $matches, PREG_SET_ORDER)) {
                foreach ($matches as $match) {
                    $issues[] = [
                        'type' => 'code-quality',
                        'severity' => 'warning',
                        'description' => 'Debug function found',
                        'match' => $match[0],
                    ];
                }
            }
        }

        return $issues;
    }
}
