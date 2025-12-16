<?php declare(strict_types=1);

namespace CodeReview\Service;

class GuidelineLoader
{
    private const COMMON_GUIDELINES = [
        'architecture',
        'code-quality',
        'database',
        'security',
        'error-handling',
        'testing',
    ];
    private const TITLE_PATTERN = '/^#\s+(.+)$/m';
    private const MARKDOWN_EXTENSION = 'md';

    /** @throws \InvalidArgumentException If guidelines directory path is empty */
    public function __construct(
        private readonly string $guidelinesDir = __DIR__ . '/../../guidelines'
    ) {
        if (trim($guidelinesDir) === '') {
            throw new \InvalidArgumentException('Guidelines directory path cannot be empty');
        }
    }

    /**
     * @return array<int, array{title: string, content: string}> List of guideline items
     * @throws \InvalidArgumentException If language is empty
     */
    public function loadForLanguage(
        string $language
    ): array {
        if (trim($language) === '') {
            throw new \InvalidArgumentException('Language cannot be empty');
        }

        $guidelines = [];

        foreach (self::COMMON_GUIDELINES as $name) {
            $guideline = $this->loadGuideline($name);
            if ($guideline !== null) {
                $guidelines[] = $guideline;
            }
        }

        $languageGuideline = $this->loadGuideline($language);
        if ($languageGuideline !== null) {
            $guidelines[] = $languageGuideline;
        }

        return $guidelines;
    }

    /** @return array{title: string, content: string}|null Guideline data or null if not found */
    private function loadGuideline(
        string $name
    ): ?array {
        $filePath = "{$this->guidelinesDir}/{$name}." . self::MARKDOWN_EXTENSION;

        if (!file_exists($filePath)) {
            return null;
        }

        $content = file_get_contents($filePath);

        if ($content === false) {
            return null;
        }

        $title = $this->extractTitle($content, $name);

        return [
            'title' => $title,
            'content' => $content,
        ];
    }

    private function extractTitle(
        string $content,
        string $fallbackName
    ): string {
        if (preg_match(self::TITLE_PATTERN, $content, $matches)) {
            return $matches[1];
        }

        return ucfirst(str_replace('-', ' ', $fallbackName));
    }

    /** @return array<int, string> List of guideline names */
    public function listAvailableGuidelines(): array
    {
        if (!is_dir($this->guidelinesDir)) {
            return [];
        }

        $files = scandir($this->guidelinesDir);

        if ($files === false) {
            return [];
        }

        $guidelines = [];

        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === self::MARKDOWN_EXTENSION) {
                $guidelines[] = pathinfo($file, PATHINFO_FILENAME);
            }
        }

        return $guidelines;
    }
}
