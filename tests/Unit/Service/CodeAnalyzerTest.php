<?php

namespace CodeReview\Tests\Unit\Service;

use CodeReview\Service\CodeAnalyzer;
use PHPUnit\Framework\TestCase;

class CodeAnalyzerTest extends TestCase
{
    private CodeAnalyzer $analyzer;

    protected function setUp(): void
    {
        $this->analyzer = new CodeAnalyzer();
    }

    public function testDetectLanguagePhp(): void
    {
        $this->assertSame('php', $this->analyzer->detectLanguage('test.php'));
        $this->assertSame('php', $this->analyzer->detectLanguage('/path/to/file.php'));
    }

    public function testDetectLanguageJavaScript(): void
    {
        $this->assertSame('javascript', $this->analyzer->detectLanguage('test.js'));
        $this->assertSame('javascript', $this->analyzer->detectLanguage('component.jsx'));
    }

    public function testDetectLanguageTypeScript(): void
    {
        $this->assertSame('typescript', $this->analyzer->detectLanguage('test.ts'));
        $this->assertSame('typescript', $this->analyzer->detectLanguage('component.tsx'));
    }

    public function testDetectLanguagePython(): void
    {
        $this->assertSame('python', $this->analyzer->detectLanguage('script.py'));
    }

    public function testDetectLanguageRuby(): void
    {
        $this->assertSame('ruby', $this->analyzer->detectLanguage('app.rb'));
    }

    public function testDetectLanguageGo(): void
    {
        $this->assertSame('go', $this->analyzer->detectLanguage('main.go'));
    }

    public function testDetectLanguageRust(): void
    {
        $this->assertSame('rust', $this->analyzer->detectLanguage('main.rs'));
    }

    public function testDetectLanguageJava(): void
    {
        $this->assertSame('java', $this->analyzer->detectLanguage('Main.java'));
    }

    public function testDetectLanguageCSharp(): void
    {
        $this->assertSame('csharp', $this->analyzer->detectLanguage('Program.cs'));
    }

    public function testDetectLanguageUnknown(): void
    {
        $this->assertSame('unknown', $this->analyzer->detectLanguage('file.txt'));
        $this->assertSame('unknown', $this->analyzer->detectLanguage('noextension'));
    }

    public function testExtractCodeContext(): void
    {
        $code = "line 1\nline 2\nline 3\nline 4\nline 5\nline 6\nline 7";
        $context = $this->analyzer->extractCodeContext($code, 4, 2);

        $this->assertStringContainsString('line 2', $context);
        $this->assertStringContainsString('line 3', $context);
        $this->assertStringContainsString('line 4', $context);
        $this->assertStringContainsString('line 5', $context);
        $this->assertStringContainsString('line 6', $context);
    }

    public function testExtractCodeContextAtStart(): void
    {
        $code = "line 1\nline 2\nline 3\nline 4\nline 5";
        $context = $this->analyzer->extractCodeContext($code, 1, 2);

        $this->assertStringContainsString('line 1', $context);
        $this->assertStringContainsString('line 2', $context);
        $this->assertStringContainsString('line 3', $context);
    }

    public function testExtractCodeContextAtEnd(): void
    {
        $code = "line 1\nline 2\nline 3\nline 4\nline 5";
        $context = $this->analyzer->extractCodeContext($code, 5, 2);

        $this->assertStringContainsString('line 3', $context);
        $this->assertStringContainsString('line 4', $context);
        $this->assertStringContainsString('line 5', $context);
    }

    public function testCountLines(): void
    {
        $this->assertSame(1, $this->analyzer->countLines('single line'));
        $this->assertSame(3, $this->analyzer->countLines("line 1\nline 2\nline 3"));
        $this->assertSame(1, $this->analyzer->countLines(''));
    }

    public function testDetectIssuesHardcodedCredentials(): void
    {
        $code = <<<'PHP'
<?php
$password = "secret123";
$api_key = 'my-secret-key';
PHP;

        $issues = $this->analyzer->detectIssues($code, 'php');

        $this->assertCount(2, $issues);
        $this->assertSame('security', $issues[0]['type']);
        $this->assertSame('critical', $issues[0]['severity']);
        $this->assertStringContainsString('Hardcoded credential', $issues[0]['description']);
    }

    public function testDetectIssuesDebugFunctions(): void
    {
        $code = <<<'PHP'
<?php
var_dump($data);
dd($result);
dump($value);
PHP;

        $issues = $this->analyzer->detectIssues($code, 'php');

        $this->assertCount(3, $issues);
        foreach ($issues as $issue) {
            $this->assertSame('code-quality', $issue['type']);
            $this->assertSame('warning', $issue['severity']);
            $this->assertStringContainsString('Debug function', $issue['description']);
        }
    }

    public function testDetectIssuesNoIssuesFound(): void
    {
        $code = <<<'PHP'
<?php
class CleanCode
{
    public function doSomething(): void
    {
        echo "Hello World";
    }
}
PHP;

        $issues = $this->analyzer->detectIssues($code, 'php');

        $this->assertIsArray($issues);
        $this->assertEmpty($issues);
    }

    public function testDetectIssuesNonPhpLanguage(): void
    {
        $code = 'console.log("hello");';
        $issues = $this->analyzer->detectIssues($code, 'javascript');

        $this->assertIsArray($issues);
        $this->assertEmpty($issues);
    }

    public function testDetectLanguageThrowsExceptionOnEmptyPath(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('File path cannot be empty');

        $this->analyzer->detectLanguage('');
    }

    public function testDetectLanguageThrowsExceptionOnWhitespacePath(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('File path cannot be empty');

        $this->analyzer->detectLanguage('   ');
    }

    public function testExtractCodeContextThrowsExceptionOnInvalidLine(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Line number must be positive, got 0');

        $this->analyzer->extractCodeContext('test code', 0);
    }

    public function testExtractCodeContextThrowsExceptionOnNegativeLine(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Line number must be positive, got -5');

        $this->analyzer->extractCodeContext('test code', -5);
    }

    public function testExtractCodeContextThrowsExceptionOnNegativeContext(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Context must be non-negative, got -1');

        $this->analyzer->extractCodeContext('test code', 1, -1);
    }

    public function testDetectIssuesThrowsExceptionOnEmptyLanguage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Language cannot be empty');

        $this->analyzer->detectIssues('<?php echo "test";', '');
    }

    public function testDetectIssuesThrowsExceptionOnWhitespaceLanguage(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Language cannot be empty');

        $this->analyzer->detectIssues('<?php echo "test";', '   ');
    }
}
