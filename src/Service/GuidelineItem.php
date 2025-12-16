<?php declare(strict_types=1);

namespace CodeReview\Service;

class GuidelineItem
{
    /** @throws \InvalidArgumentException If validation fails */
    public function __construct(
        private readonly string $title,
        private readonly string $content,
    ) {
        $this->validateTitle($title);
        $this->validateContent($content);
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function getContent(): string
    {
        return $this->content;
    }

    /** @return array{title: string, content: string} */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'content' => $this->content,
        ];
    }

    /**
     * @param array<string, mixed> $data Raw array data
     * @throws \InvalidArgumentException If required keys are missing or types are invalid
     */
    public static function fromArray(
        array $data
    ): self {
        if (!array_key_exists('title', $data)) {
            throw new \InvalidArgumentException('Missing required key: title');
        }

        if (!array_key_exists('content', $data)) {
            throw new \InvalidArgumentException('Missing required key: content');
        }

        if (!is_string($data['title'])) {
            throw new \InvalidArgumentException('Title must be a string');
        }

        if (!is_string($data['content'])) {
            throw new \InvalidArgumentException('Content must be a string');
        }

        return new self(
            title: $data['title'],
            content: $data['content'],
        );
    }

    /** @throws \InvalidArgumentException If title is empty */
    private function validateTitle(
        string $title
    ): void {
        if (trim($title) === '') {
            throw new \InvalidArgumentException('Guideline title cannot be empty');
        }
    }

    /** @throws \InvalidArgumentException If content is empty */
    private function validateContent(
        string $content
    ): void {
        if (trim($content) === '') {
            throw new \InvalidArgumentException('Guideline content cannot be empty');
        }
    }
}
