<?php

namespace CodeReview\Tests\Unit\Service;

use CodeReview\Service\ReviewPromptBuilder;
use PHPUnit\Framework\TestCase;

class ReviewPromptBuilderTest extends TestCase
{
    private ReviewPromptBuilder $builder;

    protected function setUp(): void
    {
        $this->builder = new ReviewPromptBuilder();
    }

    public function testBuildPromptWithGuidelines(): void
    {
        $filePath = 'src/Example.php';
        $code = '<?php echo "Hello";';
        $guidelines = [
            ['title' => 'PSR-12', 'content' => 'Follow PSR-12 coding standards'],
            ['title' => 'Security', 'content' => 'Check for security vulnerabilities'],
        ];

        $prompt = $this->builder->build($filePath, $code, $guidelines);

        $this->assertStringContainsString('経験豊富なコードレビュアー', $prompt);
        $this->assertStringContainsString($filePath, $prompt);
        $this->assertStringContainsString($code, $prompt);
        $this->assertStringContainsString('PSR-12', $prompt);
        $this->assertStringContainsString('Follow PSR-12 coding standards', $prompt);
        $this->assertStringContainsString('Security', $prompt);
        $this->assertStringContainsString('Check for security vulnerabilities', $prompt);
        $this->assertStringContainsString('JSON', $prompt);
    }

    public function testBuildPromptWithEmptyGuidelines(): void
    {
        $filePath = 'src/Example.php';
        $code = '<?php echo "Hello";';
        $guidelines = [];

        $prompt = $this->builder->build($filePath, $code, $guidelines);

        $this->assertStringContainsString($filePath, $prompt);
        $this->assertStringContainsString($code, $prompt);
        $this->assertStringContainsString('経験豊富なコードレビュアー', $prompt);
    }

    public function testBuildPromptContainsReviewCriteria(): void
    {
        $prompt = $this->builder->build('test.php', '<?php', []);

        $this->assertStringContainsString('アーキテクチャパターン', $prompt);
        $this->assertStringContainsString('コード品質', $prompt);
        $this->assertStringContainsString('セキュリティ', $prompt);
        $this->assertStringContainsString('エラーハンドリング', $prompt);
        $this->assertStringContainsString('テスト', $prompt);
    }

    public function testBuildPromptContainsOutputFormat(): void
    {
        $prompt = $this->builder->build('test.php', '<?php', []);

        $this->assertStringContainsString('出力形式', $prompt);
        $this->assertStringContainsString('summary', $prompt);
        $this->assertStringContainsString('issues', $prompt);
        $this->assertStringContainsString('positive_points', $prompt);
        $this->assertStringContainsString('overall_score', $prompt);
    }

    public function testBuildPromptWithMultibyteCharacters(): void
    {
        $filePath = 'テスト/ファイル.php';
        $code = '<?php echo "こんにちは";';
        $guidelines = [
            ['title' => '日本語ガイドライン', 'content' => 'マルチバイト文字の処理'],
        ];

        $prompt = $this->builder->build($filePath, $code, $guidelines);

        $this->assertStringContainsString($filePath, $prompt);
        $this->assertStringContainsString($code, $prompt);
        $this->assertStringContainsString('日本語ガイドライン', $prompt);
        $this->assertStringContainsString('マルチバイト文字の処理', $prompt);
    }

    public function testBuildThrowsExceptionOnEmptyFilePath(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('File path cannot be empty');

        $this->builder->build('', '<?php', []);
    }

    public function testBuildThrowsExceptionOnWhitespaceFilePath(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('File path cannot be empty');

        $this->builder->build('   ', '<?php', []);
    }

    public function testBuildThrowsExceptionOnEmptyCode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Code content cannot be empty');

        $this->builder->build('test.php', '', []);
    }

    public function testBuildThrowsExceptionOnWhitespaceCode(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Code content cannot be empty');

        $this->builder->build('test.php', '   ', []);
    }

    public function testBuildThrowsExceptionOnNonArrayGuideline(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guideline at index 0 must be an array');

        $this->builder->build('test.php', '<?php', ['not-an-array']);
    }

    public function testBuildThrowsExceptionOnGuidelineMissingTitle(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Guideline at index 0 is missing 'title' key");

        $this->builder->build('test.php', '<?php', [
            ['content' => 'Some content'],
        ]);
    }

    public function testBuildThrowsExceptionOnGuidelineMissingContent(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage("Guideline at index 0 is missing 'content' key");

        $this->builder->build('test.php', '<?php', [
            ['title' => 'Some title'],
        ]);
    }

    public function testBuildThrowsExceptionOnEmptyGuidelineTitle(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guideline title at index 0 must be a non-empty string');

        $this->builder->build('test.php', '<?php', [
            ['title' => '  ', 'content' => 'Some content'],
        ]);
    }

    public function testBuildThrowsExceptionOnEmptyGuidelineContent(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guideline content at index 0 must be a non-empty string');

        $this->builder->build('test.php', '<?php', [
            ['title' => 'Some title', 'content' => '  '],
        ]);
    }

    public function testBuildThrowsExceptionOnNonStringGuidelineTitle(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guideline title at index 0 must be a non-empty string');

        $this->builder->build('test.php', '<?php', [
            ['title' => 123, 'content' => 'Some content'],
        ]);
    }

    public function testBuildThrowsExceptionOnNonStringGuidelineContent(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guideline content at index 0 must be a non-empty string');

        $this->builder->build('test.php', '<?php', [
            ['title' => 'Some title', 'content' => ['array']],
        ]);
    }
}
