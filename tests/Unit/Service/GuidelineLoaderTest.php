<?php

namespace CodeReview\Tests\Unit\Service;

use CodeReview\Service\GuidelineLoader;
use PHPUnit\Framework\TestCase;

class GuidelineLoaderTest extends TestCase
{
    private GuidelineLoader $loader;
    private string $testGuidelinesDir;

    protected function setUp(): void
    {
        $this->testGuidelinesDir = sys_get_temp_dir() . '/test-guidelines-' . uniqid();
        mkdir($this->testGuidelinesDir, 0777, true);
        $this->loader = new GuidelineLoader($this->testGuidelinesDir);
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->testGuidelinesDir);
    }

    public function testListAvailableGuidelinesWhenDirectoryEmpty(): void
    {
        $guidelines = $this->loader->listAvailableGuidelines();

        $this->assertIsArray($guidelines);
        $this->assertEmpty($guidelines);
    }

    public function testListAvailableGuidelinesWithMarkdownFiles(): void
    {
        file_put_contents($this->testGuidelinesDir . '/test1.md', "# Test 1\nContent 1");
        file_put_contents($this->testGuidelinesDir . '/test2.md', "# Test 2\nContent 2");

        $guidelines = $this->loader->listAvailableGuidelines();

        $this->assertCount(2, $guidelines);
        $this->assertContains('test1', $guidelines);
        $this->assertContains('test2', $guidelines);
    }

    public function testListAvailableGuidelinesSkipsNonMarkdownFiles(): void
    {
        file_put_contents($this->testGuidelinesDir . '/test.md', "# Test\nContent");
        file_put_contents($this->testGuidelinesDir . '/test.txt', "Not markdown");
        file_put_contents($this->testGuidelinesDir . '/test.php', "<?php echo 'test';");

        $guidelines = $this->loader->listAvailableGuidelines();

        $this->assertCount(1, $guidelines);
        $this->assertContains('test', $guidelines);
    }

    public function testLoadForLanguagePhp(): void
    {
        file_put_contents($this->testGuidelinesDir . '/security.md', "# Security\nSecurity rules");
        file_put_contents($this->testGuidelinesDir . '/php.md', "# PHP Guidelines\nPHP specific rules");

        $guidelines = $this->loader->loadForLanguage('php');

        $this->assertIsArray($guidelines);
        $this->assertNotEmpty($guidelines);

        $phpGuideline = array_filter($guidelines, fn($g) => str_contains($g['title'], 'PHP'));
        $this->assertNotEmpty($phpGuideline);
    }

    public function testLoadForLanguageJavaScript(): void
    {
        file_put_contents($this->testGuidelinesDir . '/security.md', "# Security\nSecurity rules");
        file_put_contents($this->testGuidelinesDir . '/javascript.md', "# JavaScript Guidelines\nJS rules");

        $guidelines = $this->loader->loadForLanguage('javascript');

        $this->assertIsArray($guidelines);
        $this->assertNotEmpty($guidelines);

        $jsGuideline = array_filter($guidelines, fn($g) => str_contains($g['title'], 'JavaScript'));
        $this->assertNotEmpty($jsGuideline);
    }

    public function testLoadForLanguageUnknown(): void
    {
        file_put_contents($this->testGuidelinesDir . '/security.md', "# Security\nSecurity rules");
        file_put_contents($this->testGuidelinesDir . '/code-quality.md', "# Code Quality\nQuality rules");

        $guidelines = $this->loader->loadForLanguage('unknown');

        $this->assertIsArray($guidelines);
        $this->assertNotEmpty($guidelines);
    }

    public function testExtractTitleFromMarkdown(): void
    {
        $content = "# Main Title\n\nSome content here\n\n## Subsection\n\nMore content";
        file_put_contents($this->testGuidelinesDir . '/security.md', $content);

        $guidelines = $this->loader->loadForLanguage('php');

        $this->assertNotEmpty($guidelines);
        $securityGuideline = array_filter($guidelines, fn($g) => $g['title'] === 'Main Title');
        $this->assertNotEmpty($securityGuideline);
    }

    public function testContentIncludesFullMarkdown(): void
    {
        $content = "# Title\n\nParagraph 1\n\n## Section\n\nParagraph 2";
        file_put_contents($this->testGuidelinesDir . '/testing.md', $content);

        $guidelines = $this->loader->loadForLanguage('php');

        $this->assertNotEmpty($guidelines);
        $testingGuideline = current(array_filter($guidelines, fn($g) => $g['title'] === 'Title'));
        $this->assertNotFalse($testingGuideline);
        $this->assertStringContainsString('Paragraph 1', $testingGuideline['content']);
        $this->assertStringContainsString('Section', $testingGuideline['content']);
        $this->assertStringContainsString('Paragraph 2', $testingGuideline['content']);
    }

    public function testLoadForLanguageIncludesCommonGuidelines(): void
    {
        file_put_contents($this->testGuidelinesDir . '/architecture.md', "# Architecture\nArch rules");
        file_put_contents($this->testGuidelinesDir . '/security.md', "# Security\nSec rules");
        file_put_contents($this->testGuidelinesDir . '/php.md', "# PHP\nPHP rules");
        file_put_contents($this->testGuidelinesDir . '/javascript.md', "# JS\nJS rules");

        $guidelines = $this->loader->loadForLanguage('php');

        $titles = array_map(fn($g) => strtolower($g['title']), $guidelines);
        $this->assertContains('architecture', $titles);
        $this->assertContains('security', $titles);
        $this->assertContains('php', $titles);
        $this->assertNotContains('js', $titles);
    }

    public function testListAvailableGuidelinesWithEmptyFile(): void
    {
        file_put_contents($this->testGuidelinesDir . '/empty.md', '');

        $guidelines = $this->loader->listAvailableGuidelines();

        $this->assertCount(1, $guidelines);
        $this->assertContains('empty', $guidelines);
    }

    public function testConstructorThrowsExceptionOnEmptyDirectory(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guidelines directory path cannot be empty');

        new GuidelineLoader('');
    }

    public function testConstructorThrowsExceptionOnWhitespaceDirectory(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guidelines directory path cannot be empty');

        new GuidelineLoader('   ');
    }

    public function testLoadForLanguageThrowsExceptionOnEmptyLanguage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Language cannot be empty');

        $this->loader->loadForLanguage('');
    }

    public function testLoadForLanguageThrowsExceptionOnWhitespaceLanguage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Language cannot be empty');

        $this->loader->loadForLanguage('   ');
    }

    private function removeDirectory(string $dir): void
    {
        if (!file_exists($dir)) {
            return;
        }

        $files = array_diff(scandir($dir) ?: [], ['.', '..']);
        foreach ($files as $file) {
            $path = $dir . '/' . $file;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }
        rmdir($dir);
    }
}
