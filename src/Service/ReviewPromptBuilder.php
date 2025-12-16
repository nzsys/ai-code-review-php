<?php declare(strict_types=1);

namespace CodeReview\Service;

class ReviewPromptBuilder
{
    /**
     * @param array<int, array{title: string, content: string}> $guidelines Review guidelines (validated at runtime)
     * @throws \InvalidArgumentException If validation fails
     */
    public function build(
        string $filePath,
        string $code,
        array $guidelines
    ): string {
        $this->validateFilePath($filePath);
        $this->validateCode($code);
        $this->validateGuidelines($guidelines);

        $guidelinesText = $this->formatGuidelines($guidelines);

        return <<<PROMPT
あなたは経験豊富なコードレビュアーです。以下のコードをレビューしてください。

## レビューガイドライン
{$guidelinesText}

## レビュー対象コード
ファイル: {$filePath}

```
{$code}
```

## レビュー観点
1. **アーキテクチャパターン**: Controller/UseCase/Serviceパターンの遵守
2. **コード品質**: PSR-12準拠、型宣言、命名規則
3. **データベース**: workspace_idスコープ、Eager Loading
4. **セキュリティ**: SQLインジェクション、XSS、データ漏洩
5. **エラーハンドリング**: 例外処理、ログ記録
6. **テスト**: テストカバレッジ、エッジケース

## 出力形式
以下のJSON形式で回答してください:
```json
{
  "summary": "レビュー全体の要約",
  "issues": [
    {
      "severity": "critical|warning|info|suggestion",
      "line": 行番号,
      "category": "architecture|code-quality|database|security|error-handling|testing",
      "description": "問題の説明",
      "suggestion": "改善案",
      "example": "修正例のコード（オプション）"
    }
  ],
  "positive_points": ["良い点のリスト"],
  "overall_score": 0-100
}
```
PROMPT;
    }

    /** @param array<int, mixed> $guidelines */
    private function formatGuidelines(
        array $guidelines
    ): string {
        return implode("\n\n", array_map(
            static function (array $guideline): string {
                if (!isset($guideline['title']) || !isset($guideline['content'])) {
                    throw new \InvalidArgumentException(
                        'Each guideline must have both "title" and "content" keys'
                    );
                }

                return "## {$guideline['title']}\n{$guideline['content']}";
            },
            $guidelines
        ));
    }

    /** @throws \InvalidArgumentException If file path is empty */
    private function validateFilePath(
        string $filePath
    ): void {
        if (trim($filePath) === '') {
            throw new \InvalidArgumentException('File path cannot be empty');
        }
    }

    /** @throws \InvalidArgumentException If code is empty */
    private function validateCode(
        string $code
    ): void {
        if (trim($code) === '') {
            throw new \InvalidArgumentException('Code content cannot be empty');
        }
    }

    /**
     * @param array<int, mixed> $guidelines Guidelines array
     * @throws \InvalidArgumentException If guidelines structure is invalid
     */
    private function validateGuidelines(
        array $guidelines
    ): void {
        foreach ($guidelines as $index => $guideline) {
            if (!is_array($guideline)) {
                throw new \InvalidArgumentException(
                    "Guideline at index {$index} must be an array"
                );
            }

            if (!isset($guideline['title'])) {
                throw new \InvalidArgumentException(
                    "Guideline at index {$index} is missing 'title' key"
                );
            }

            if (!isset($guideline['content'])) {
                throw new \InvalidArgumentException(
                    "Guideline at index {$index} is missing 'content' key"
                );
            }

            if (!is_string($guideline['title']) || trim($guideline['title']) === '') {
                throw new \InvalidArgumentException(
                    "Guideline title at index {$index} must be a non-empty string"
                );
            }

            if (!is_string($guideline['content']) || trim($guideline['content']) === '') {
                throw new \InvalidArgumentException(
                    "Guideline content at index {$index} must be a non-empty string"
                );
            }
        }
    }
}
