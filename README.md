# AI Code Review Tool

Claude APIを使用したAI駆動のコードレビューCLIツール

## 特徴

- **AI駆動**: Claude Sonnet 4.5による高品質なコードレビュー
- **カスタマイズ可能なガイドライン**: プロジェクト固有のレビュー基準を定義
- **複数の出力形式**: Text、JSON、Markdown形式をサポート
- **Git統合**: Git差分を直接レビュー可能
- **軽量**: Symfony Console Componentベースのシンプルな実装

## レビュー観点

このツールは以下の観点でコードをレビューします：

1. **アーキテクチャパターン**: Controller/UseCase/Serviceの責務分離
2. **コード品質**: PSR-12準拠、型宣言、命名規則
3. **データベース**: workspace_idスコープ、N+1問題の回避
4. **セキュリティ**: SQLインジェクション、XSS、データ漏洩対策
5. **エラーハンドリング**: 例外処理、ログ記録
6. **テスト**: カバレッジ、エッジケースのテスト

## 必要要件

- PHP 8.2以上
- Composer
- Claude API Key

## インストール

```bash
# リポジトリのクローン
cd review

# 依存関係のインストール
composer install

# 実行権限の付与
chmod +x bin/review

# Claude APIキーの設定
export CLAUDE_API_KEY="your-api-key-here"

# または config.yamlに設定
cp config/config.yaml.example config/config.yaml
# config.yaml内のapi_keyを編集

# ガイドラインの初期化
./bin/review init:guidelines
```

## 使い方

### 1. 単一ファイルのレビュー

```bash
# 基本的な使い方（テキスト形式で出力）
./bin/review review:file path/to/file.php

# Markdown形式で出力
./bin/review review:file path/to/file.php --format=markdown

# JSON形式で出力
./bin/review review:file path/to/file.php --format=json

# ファイルに保存
./bin/review review:file path/to/file.php --output=review-result.md
```

### 2. Git差分のレビュー

```bash
# 最新コミットとの差分をレビュー
./bin/review review:diff

# 特定の範囲をレビュー
./bin/review review:diff HEAD~3..HEAD

# ブランチ間の差分をレビュー
./bin/review review:diff main..feature-branch

# Markdown形式で保存
./bin/review review:diff --format=markdown --output=review.md
```

### 3. ガイドラインの管理

```bash
# ガイドラインの初期化（デフォルトのガイドラインを生成）
./bin/review init:guidelines

# ガイドラインファイルの場所
# guidelines/architecture.md
# guidelines/code-quality.md
# guidelines/database.md
# guidelines/security.md
# guidelines/error-handling.md
# guidelines/testing.md
# guidelines/php.md
```

## ガイドラインのカスタマイズ

`guidelines/` ディレクトリ内のMarkdownファイルを編集することで、プロジェクト固有のレビュー基準を定義できます。

### ガイドラインファイルの構造

```markdown
# ガイドラインタイトル

## セクション1

説明文...

### 良い例
\`\`\`php
// 良いコード例
\`\`\`

### 悪い例
\`\`\`php
// 悪いコード例
\`\`\`
```

### 新しいガイドラインの追加

1. `guidelines/` ディレクトリに新しい `.md` ファイルを作成
2. ファイル名は `カテゴリ名.md` （例: `custom-rules.md`）
3. `GuidelineLoader.php` を編集して読み込み対象に追加

## 設定

`config/config.yaml` で以下の設定が可能です：

```yaml
claude:
  api_key: ${CLAUDE_API_KEY}  # 環境変数から取得
  model: claude-sonnet-4-5-20250929
  max_tokens: 4096
  temperature: 0.3

review:
  guidelines_dir: guidelines
  output_format: markdown
  severity_levels:
    - critical
    - warning
    - info
    - suggestion
```

## 出力形式

### Text形式（デフォルト）

```
=== CODE REVIEW REPORT ===

Summary: 全体的に非常に高品質なコードです。Domain Service Patternに準拠し、適切な例外処理、詳細なドキュメント、セキュリティ対策が実装されています。PHP 8.2+の機能（Constructor Property Promotion、Readonly Properties）を活用し、型安全性も確保されています。いくつかの軽微な改善提案がありますが、本番環境で使用可能なレベルです。
Overall Score: 92/100

Positive Points:
  ✓ 型宣言が適切に使用されています
  ✓ コードの可読性が高い
  ...

Issues Found: 3

1. [warning] Line 99 - error-handling
   例外キャッチの順序は正しいですが、ConnectExceptionとRequestExceptionの関係性についてのコメントが若干冗長です。また、RequestExceptionのキャッチで$response?->getStatusCode()を使用していますが、nullの場合の 処理が0になっています。
   → ステータスコードが0の場合の意味を明確にするか、より具体的なエラーメッセージを提供してください。
...
```

### Markdown形式

```markdown
# Code Review Report

## Summary

コードは全体的に良好ですが、いくつか改善点があります。

**Overall Score**: 75/100

## Positive Points

- ✅ 型宣言が適切に使用されています
- ✅ コードの可読性が高い

## Issues

### Security

🔴 **critical** (Line 45)

SQLインジェクションの脆弱性があります

**Suggestion**: プリペアドステートメントを使用してください
```

### JSON形式

```json
{
  "summary": "コードは全体的に良好ですが、いくつか改善点があります。",
  "issues": [
    {
      "severity": "critical",
      "line": 45,
      "category": "security",
      "description": "SQLインジェクションの脆弱性があります",
      "suggestion": "プリペアドステートメントを使用してください"
    }
  ],
  "positive_points": [
    "型宣言が適切に使用されています",
    "コードの可読性が高い"
  ],
  "overall_score": 75
}
```

## CI/CDへの統合

### GitHub Actions

```yaml
name: AI Code Review

on:
  pull_request:
    types: [opened, synchronize]

jobs:
  review:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
        with:
          fetch-depth: 0

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.2'

      - name: Install dependencies
        run: |
          cd review
          composer install

      - name: Run AI Review
        env:
          CLAUDE_API_KEY: ${{ secrets.CLAUDE_API_KEY }}
        run: |
          cd review
          ./bin/review review:diff origin/${{ github.base_ref }}..HEAD --format=markdown --output=review.md

      - name: Comment PR
        uses: actions/github-script@v6
        with:
          script: |
            const fs = require('fs');
            const review = fs.readFileSync('review/review.md', 'utf8');
            github.rest.issues.createComment({
              issue_number: context.issue.number,
              owner: context.repo.owner,
              repo: context.repo.repo,
              body: review
            });
```

## トラブルシューティング

### APIキーが見つからない

```
Error: CLAUDE_API_KEY not found
```

**解決方法**:
1. 環境変数を設定: `export CLAUDE_API_KEY="your-key"`
2. または `config/config.yaml` に直接設定

### Composer依存関係エラー

```bash
# 依存関係を再インストール
rm -rf vendor composer.lock
composer install
```

### ガイドラインが読み込まれない

```bash
# ガイドラインを再初期化
./bin/review init:guidelines
```

## 開発

### 新しいコマンドの追加

1. `src/Command/` に新しいコマンドクラスを作成
2. `Symfony\Component\Console\Command\Command` を継承
3. `bin/review` に登録

```php
<?php
// src/Command/MyCommand.php

namespace CodeReview\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class MyCommand extends Command
{
    protected static $defaultName = 'my:command';

    protected function configure(): void
    {
        $this->setDescription('My custom command');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln('Hello!');
        return Command::SUCCESS;
    }
}
```

```php
// bin/review に追加
$application->add(new MyCommand());
```

## ライセンス

MIT License

## 参考資料

- [Claude API Documentation](https://docs.anthropic.com/)
- [Symfony Console Component](https://symfony.com/doc/current/components/console.html)
- [PSR-12: Extended Coding Style](https://www.php-fig.org/psr/psr-12/)

## サポート

問題が発生した場合は、Issueを作成してください。
