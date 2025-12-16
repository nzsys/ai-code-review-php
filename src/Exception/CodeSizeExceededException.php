<?php declare(strict_types=1);

namespace CodeReview\Exception;

class CodeSizeExceededException extends ClaudeApiResponseException
{
    public function __construct(
        int $actualSize,
        int $maxSize,
        ?\Throwable $previous = null
    ) {
        parent::__construct(
            sprintf(
                'Code size (%d bytes) exceeds maximum allowed size (%d bytes)',
                $actualSize,
                $maxSize
            ),
            0,
            $previous
        );
    }
}
