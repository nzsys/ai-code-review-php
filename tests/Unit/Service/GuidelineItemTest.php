<?php

namespace CodeReview\Tests\Unit\Service;

use CodeReview\Service\GuidelineItem;
use PHPUnit\Framework\TestCase;

class GuidelineItemTest extends TestCase
{
    public function testConstructorWithValidData(): void
    {
        $item = new GuidelineItem(
            title: 'Security Guidelines',
            content: '# Security\n\nAlways validate user input.'
        );

        $this->assertSame('Security Guidelines', $item->getTitle());
        $this->assertSame('# Security\n\nAlways validate user input.', $item->getContent());
    }

    public function testToArray(): void
    {
        $item = new GuidelineItem(
            title: 'Code Quality',
            content: 'Follow PSR-12'
        );

        $array = $item->toArray();

        $this->assertSame([
            'title' => 'Code Quality',
            'content' => 'Follow PSR-12',
        ], $array);
    }

    public function testFromArrayWithValidData(): void
    {
        $data = [
            'title' => 'Testing Guidelines',
            'content' => 'Write comprehensive tests',
        ];

        $item = GuidelineItem::fromArray($data);

        $this->assertSame('Testing Guidelines', $item->getTitle());
        $this->assertSame('Write comprehensive tests', $item->getContent());
    }

    public function testFromArrayAndToArrayRoundTrip(): void
    {
        $data = [
            'title' => 'Architecture',
            'content' => 'Use dependency injection',
        ];

        $item = GuidelineItem::fromArray($data);
        $result = $item->toArray();

        $this->assertSame($data, $result);
    }

    public function testConstructorWithEmptyTitleThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guideline title cannot be empty');

        new GuidelineItem(
            title: '   ',
            content: 'Some content'
        );
    }

    public function testConstructorWithEmptyContentThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guideline content cannot be empty');

        new GuidelineItem(
            title: 'Valid Title',
            content: '   '
        );
    }

    public function testFromArrayWithMissingTitleKeyThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required key: title');

        GuidelineItem::fromArray([
            'content' => 'Some content',
        ]);
    }

    public function testFromArrayWithMissingContentKeyThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Missing required key: content');

        GuidelineItem::fromArray([
            'title' => 'Some title',
        ]);
    }

    public function testFromArrayWithNonStringTitleThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Title must be a string');

        GuidelineItem::fromArray([
            'title' => 123,
            'content' => 'Some content',
        ]);
    }

    public function testFromArrayWithNonStringContentThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Content must be a string');

        GuidelineItem::fromArray([
            'title' => 'Some title',
            'content' => ['not', 'a', 'string'],
        ]);
    }

    public function testFromArrayWithEmptyTitleAfterTrimThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guideline title cannot be empty');

        GuidelineItem::fromArray([
            'title' => '   ',
            'content' => 'Some content',
        ]);
    }

    public function testFromArrayWithEmptyContentAfterTrimThrowsException(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Guideline content cannot be empty');

        GuidelineItem::fromArray([
            'title' => 'Some title',
            'content' => '   ',
        ]);
    }

    public function testConstructorWithWhitespaceInTitleIsValid(): void
    {
        $item = new GuidelineItem(
            title: '  Security Guidelines  ',
            content: 'Content'
        );

        $this->assertSame('  Security Guidelines  ', $item->getTitle());
    }

    public function testConstructorWithMultilineContent(): void
    {
        $content = <<<'MARKDOWN'
# Security Guidelines

## SQL Injection
Always use prepared statements.

## XSS
Escape all user input.
MARKDOWN;

        $item = new GuidelineItem(
            title: 'Security',
            content: $content
        );

        $this->assertSame($content, $item->getContent());
    }
}
