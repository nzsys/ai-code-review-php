<?php

namespace CodeReview\Tests\Unit\Service;

use CodeReview\Exception\ClaudeApiResponseException;
use CodeReview\Service\ClaudeResponseParser;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

class ClaudeResponseParserTest extends TestCase
{
    private ClaudeResponseParser $parser;
    private LoggerInterface $logger;

    protected function setUp(): void
    {
        $this->logger = $this->createMock(LoggerInterface::class);
        $this->parser = new ClaudeResponseParser($this->logger);
    }

    public function testParseValidJsonInCodeBlock(): void
    {
        $response = [
            'content' => [
                [
                    'text' => '```json
                    {
                        "summary": "Test summary",
                        "issues": [{"severity": "warning", "line": 10}],
                        "positive_points": ["Good structure"],
                        "overall_score": 85
                    }
                    ```',
                ],
            ],
        ];

        $result = $this->parser->parse($response);

        $this->assertEquals('Test summary', $result['summary']);
        $this->assertCount(1, $result['issues']);
        $this->assertEquals(['Good structure'], $result['positive_points']);
        $this->assertEquals(85, $result['overall_score']);
    }

    public function testParseValidJsonWithoutCodeBlock(): void
    {
        $response = [
            'content' => [
                [
                    'text' => 'Here is the review: {"summary": "Test", "issues": [], "positive_points": [], "overall_score": 100}',
                ],
            ],
        ];

        $result = $this->parser->parse($response);

        $this->assertEquals('Test', $result['summary']);
        $this->assertIsArray($result['issues']);
        $this->assertEquals(100, $result['overall_score']);
    }

    public function testParseWithMissingFields(): void
    {
        $response = [
            'content' => [
                ['text' => '```json{"summary": "Partial data"}```'],
            ],
        ];

        $result = $this->parser->parse($response);

        $this->assertEquals('Partial data', $result['summary']);
        $this->assertEquals([], $result['issues']);
        $this->assertEquals([], $result['positive_points']);
        $this->assertEquals(0, $result['overall_score']);
    }

    public function testParseWithControlCharacters(): void
    {
        $jsonWithControlChars = '```json
        {
            "summary": "Code with\nnewline and\ttab",
            "issues": [],
            "positive_points": [],
            "overall_score": 75
        }
        ```';

        $response = [
            'content' => [
                ['text' => $jsonWithControlChars],
            ],
        ];

        $result = $this->parser->parse($response);

        $this->assertStringContainsString('newline', $result['summary']);
        $this->assertEquals(75, $result['overall_score']);
    }

    public function testParseEmptyContent(): void
    {
        $response = [
            'content' => [
                ['text' => ''],
            ],
        ];

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with('Empty content in Claude API response');

        $this->expectException(ClaudeApiResponseException::class);
        $this->expectExceptionMessage('Empty content in Claude API response');

        $this->parser->parse($response);
    }

    public function testParseNoJsonFound(): void
    {
        $response = [
            'content' => [
                ['text' => 'This is just plain text without JSON'],
            ],
        ];

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with('No JSON found in Claude response');

        $this->expectException(ClaudeApiResponseException::class);
        $this->expectExceptionMessage('Failed to parse Claude response: no JSON found');

        $this->parser->parse($response);
    }

    public function testParseInvalidJson(): void
    {
        $response = [
            'content' => [
                ['text' => '```json{invalid json}```'],
            ],
        ];

        $this->logger
            ->expects($this->once())
            ->method('error')
            ->with(
                'Failed to decode JSON from Claude response',
                $this->anything()
            );

        $this->expectException(ClaudeApiResponseException::class);
        $this->expectExceptionMessage('Failed to decode JSON from Claude response');

        $this->parser->parse($response);
    }

    public function testParseMultibyteCharacters(): void
    {
        $response = [
            'content' => [
                [
                    'text' => '```json
                    {
                        "summary": "日本語のサマリー",
                        "issues": [],
                        "positive_points": ["素晴らしい"],
                        "overall_score": 90
                    }
                    ```',
                ],
            ],
        ];

        $result = $this->parser->parse($response);

        $this->assertEquals('日本語のサマリー', $result['summary']);
        $this->assertEquals(['素晴らしい'], $result['positive_points']);
        $this->assertEquals(90, $result['overall_score']);
    }
}
