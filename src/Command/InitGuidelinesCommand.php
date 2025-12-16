<?php declare(strict_types=1);

namespace CodeReview\Command;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class InitGuidelinesCommand extends Command
{
    protected static $defaultName = 'init:guidelines';
    private const GUIDELINES_DIR_PERMISSIONS = 0755;

    protected function configure(): void
    {
        $this->setDescription('Initialize guideline files with default templates');
    }

    protected function execute(
        InputInterface $input,
        OutputInterface $output
    ): int {
        $io = new SymfonyStyle($input, $output);

        $io->title('Initializing Guidelines');

        $guidelinesDir = __DIR__ . '/../../guidelines';

        if (!is_dir($guidelinesDir)) {
            if (!mkdir($guidelinesDir, self::GUIDELINES_DIR_PERMISSIONS, true)) {
                $io->error("Failed to create guidelines directory: {$guidelinesDir}");
                return Command::FAILURE;
            }
        }

        $guidelines = $this->getGuidelineTemplates();
        $createdCount = 0;
        $skippedCount = 0;

        foreach ($guidelines as $filename => $content) {
            $filePath = "{$guidelinesDir}/{$filename}";

            if (file_exists($filePath)) {
                $io->text("Skipping <comment>{$filename}</comment> (already exists)");
                $skippedCount++;
                continue;
            }

            $written = file_put_contents($filePath, $content);
            if ($written === false) {
                $io->warning("Failed to create {$filename}");
                continue;
            }

            $io->text("Created <info>{$filename}</info>");
            $createdCount++;
        }

        $io->success(sprintf(
            'Guidelines initialized successfully! (Created: %d, Skipped: %d)',
            $createdCount,
            $skippedCount
        ));

        return Command::SUCCESS;
    }

    /** @return array<string, string> Filename => content mapping */
    private function getGuidelineTemplates(): array
    {
        return [
            'architecture.md' => $this->getArchitectureGuideline(),
            'code-quality.md' => $this->getCodeQualityGuideline(),
            'database.md' => $this->getDatabaseGuideline(),
            'security.md' => $this->getSecurityGuideline(),
            'error-handling.md' => $this->getErrorHandlingGuideline(),
            'testing.md' => $this->getTestingGuideline(),
            'php.md' => $this->getPhpGuideline(),
        ];
    }

    private function getArchitectureGuideline(): string
    {
        return <<<'MARKDOWN'
# アーキテクチャパターン

## Controller Pattern
- **責務**: I/Oのみ（認可、UseCaseの呼び出し、レスポンス）
- **制約**: 30-50行以内
- **禁止事項**: ビジネスロジック、計算、データ組み立て

### 良い例
```php
public function index(GetBatchListAction $action): Response
{
    $filters = ['status' => request()->get('status')];
    $data = $action($this->workspaceId, $filters);
    return Inertia::render('Batch/Index', $data);
}
```

### 悪い例
```php
public function index(): Response
{
    // ❌ ビジネスロジックがControllerにある
    $batches = Batch::where('workspace_id', $this->workspaceId)
        ->with(['operations' => function ($q) {
            $q->where('date', '>=', now()->subDays(30));
        }])
        ->get()
        ->map(function ($batch) {
            return [
                'id' => $batch->id,
                'name' => $batch->name,
                'vintage_year' => $this->calculateVintage($batch),
            ];
        });

    return Inertia::render('Batch/Index', ['batches' => $batches]);
}
```

## UseCase Pattern
- **責務**: ビジネスフローのオーケストレーション、トランザクション管理
- **構造**: 単一の`__invoke()`メソッド
- **戻り値**: `ActionResult`（成功/失敗）または配列

### 良い例
```php
class StoreBatchAction
{
    public function __invoke(int $workspaceId, array $data): ActionResult
    {
        try {
            DB::beginTransaction();

            $batch = Batch::create([
                'workspace_id' => $workspaceId,
                'batch_number' => $data['batch_number'],
            ]);

            DB::commit();
            return ActionResult::success(['batch' => $batch]);
        } catch (\Exception $e) {
            DB::rollBack();
            return ActionResult::failure(['error' => $e->getMessage()]);
        }
    }
}
```

## Domain Service Pattern
- **責務**: 複雑な計算、ドメインロジック
- **特徴**: 副作用なし、純粋関数

### 良い例
```php
class TankVolumeCalculator
{
    public function calculateVolumeFromDepth(
        float $capacity,
        array $measurementPoints,
        float $depthMm
    ): float {
        // 計算ロジック
    }
}
```
MARKDOWN;
    }

    private function getCodeQualityGuideline(): string
    {
        return <<<'MARKDOWN'
# コード品質ガイドライン

## PSR-12準拠
- 4スペースインデント
- 行長120文字以内
- クラス名はPascalCase
- メソッド名はcamelCase

## 型宣言
すべての引数と戻り値に型宣言を付けること。

### 良い例
```php
public function calculate(float $amount, int $quantity): float
{
    return $amount * $quantity;
}
```

### 悪い例
```php
public function calculate($amount, $quantity)
{
    return $amount * $quantity;
}
```

## 厳密な比較
`===` と `!==` を使用すること。

### 良い例
```php
if ($status === 'active') {
    // ...
}
```

### 悪い例
```php
if ($status == 'active') {
    // ...
}
```

## 早期リターン
ネストを減らすために早期リターンを使用すること。

### 良い例
```php
public function process(array $data): bool
{
    if (empty($data)) {
        return false;
    }

    if (!$this->validate($data)) {
        return false;
    }

    $this->save($data);
    return true;
}
```

### 悪い例
```php
public function process(array $data): bool
{
    if (!empty($data)) {
        if ($this->validate($data)) {
            $this->save($data);
            return true;
        }
    }
    return false;
}
```

## 命名規則
- Controllers: `{Entity}Controller`
- UseCases: `{Verb}{Entity}Action`
- Domain Services: `{Entity}{Purpose}`
MARKDOWN;
    }

    private function getDatabaseGuideline(): string
    {
        return <<<'MARKDOWN'
# データベース・クエリガイドライン

## workspace_idスコープ（最重要）
すべてのクエリで**必ず**`workspace_id`でフィルタすること。

### ✅ 正しい例
```php
$batches = Batch::where('workspace_id', $workspaceId)
    ->where('status', 'active')
    ->get();
```

### ❌ 危険な例
```php
// データ漏洩の危険！
$batches = Batch::where('status', 'active')->get();
```

## N+1問題の回避
必ず`with()`でEager Loadingを使用すること。

### ✅ 正しい例
```php
$batches = Batch::where('workspace_id', $workspaceId)
    ->with(['operations', 'tank'])
    ->get();

foreach ($batches as $batch) {
    $operations = $batch->operations; // クエリ発行なし
}
```

### ❌ N+1問題
```php
$batches = Batch::where('workspace_id', $workspaceId)->get();

foreach ($batches as $batch) {
    $operations = $batch->operations()->get(); // バッチ数分クエリ発行！
}
```

## クエリ最適化
- `select()`で必要なカラムのみ取得
- `chunk()`で大量データを処理
- インデックスの活用

### 良い例
```php
Batch::where('workspace_id', $workspaceId)
    ->select('id', 'batch_number', 'status')
    ->with(['operations:id,batch_id,date'])
    ->get();
```
MARKDOWN;
    }

    private function getSecurityGuideline(): string
    {
        return <<<'MARKDOWN'
# セキュリティガイドライン

## SQLインジェクション
**必ず**プリペアドステートメントを使用すること。

### ✅ 安全
```php
Batch::where('batch_number', $userInput)->first();
```

### ❌ 危険
```php
DB::select("SELECT * FROM batches WHERE batch_number = '{$userInput}'");
```

## XSS（クロスサイトスクリプティング）
出力時は必ずエスケープする。

### Blade
```blade
{{ $batch->name }}  <!-- 自動エスケープ -->
{!! $batch->description !!}  <!-- エスケープなし - 最小限に -->
```

## データ漏洩防止
- **workspace_id**スコープの徹底
- 認可チェックの実施
- ログに機密情報を含めない

### 認可チェック
```php
public function update(Batch $batch): Response
{
    // 必ず認可チェック
    $this->authorize('update', $batch);

    // 処理...
}
```

## 機密情報
- APIキーやパスワードのハードコード禁止
- 環境変数の使用

```php
// ✅ 正しい
$apiKey = config('services.claude.key');

// ❌ 危険
$apiKey = 'sk-ant-...';
```
MARKDOWN;
    }

    private function getErrorHandlingGuideline(): string
    {
        return <<<'MARKDOWN'
# エラーハンドリングガイドライン

## ビジネス例外
ドメイン固有のカスタム例外を使用すること。

### 良い例
```php
class InsufficientVolumeException extends DomainException
{
    public static function forTransfer(Tank $tank, float $requested): self
    {
        return new self(
            "Tank {$tank->tank_number} has insufficient volume. Requested: {$requested}L"
        );
    }
}
```

## 適切な例外キャッチ
具体的な例外をキャッチし、適切に処理すること。

### 良い例
```php
try {
    $this->processPayment($amount);
} catch (InsufficientFundsException $e) {
    Log::warning('Payment failed: insufficient funds', ['user_id' => $userId]);
    return response()->json(['error' => 'Insufficient funds'], 400);
} catch (\Exception $e) {
    Log::error('Payment processing error', ['error' => $e->getMessage()]);
    return response()->json(['error' => 'Payment failed'], 500);
}
```

## ログ記録
重要な操作やエラーは必ずログに記録すること。

### 良い例
```php
Log::info('Batch created', [
    'batch_id' => $batch->id,
    'workspace_id' => $workspaceId,
    'user_id' => auth()->id(),
]);
```
MARKDOWN;
    }

    private function getTestingGuideline(): string
    {
        return <<<'MARKDOWN'
# テストガイドライン

## カバレッジ目標
- Unit Tests: 70%
- Integration Tests: 20%
- Feature Tests: 10%

## エッジケースのテスト
境界値や例外ケースを必ずテストすること。

### 良い例
```php
public function test_calculate_volume_with_zero_capacity()
{
    $calculator = new TankVolumeCalculator();
    $result = $calculator->calculateVolumeFromDepth(0, [], 100);

    $this->assertEquals(0, $result);
}

public function test_calculate_volume_with_negative_depth()
{
    $calculator = new TankVolumeCalculator();

    $this->expectException(\InvalidArgumentException::class);
    $calculator->calculateVolumeFromDepth(1000, [], -10);
}
```

## ドメインロジックのテスト
ビジネスルールが正しく実装されているかテストすること。

### 良い例
```php
public function test_vintage_year_is_null_for_blended_batches()
{
    $batch = Batch::factory()->create();
    $purchase2022 = Purchase::factory()->create(['vintage_year' => 2022]);
    $purchase2023 = Purchase::factory()->create(['vintage_year' => 2023]);

    $this->createIngredientReceive($batch, [$purchase2022, $purchase2023]);

    $this->assertNull($batch->getVintageYear());
}
```
MARKDOWN;
    }

    private function getPhpGuideline(): string
    {
        return <<<'MARKDOWN'
# PHP固有のガイドライン

## PHP 8.2+ 機能の活用
- Match式の使用
- Named Arguments
- Constructor Property Promotion
- Readonly Properties

### Match式
```php
// ✅ 良い例
$result = match ($status) {
    'active' => 'Active',
    'pending' => 'Pending',
    'cancelled' => 'Cancelled',
    default => 'Unknown',
};

// ❌ 悪い例
switch ($status) {
    case 'active':
        $result = 'Active';
        break;
    case 'pending':
        $result = 'Pending';
        break;
    default:
        $result = 'Unknown';
}
```

### Constructor Property Promotion
```php
// ✅ 良い例
class MyService
{
    public function __construct(
        private readonly Repository $repository,
        private readonly Logger $logger,
    ) {}
}

// ❌ 悪い例
class MyService
{
    private $repository;
    private $logger;

    public function __construct(Repository $repository, Logger $logger)
    {
        $this->repository = $repository;
        $this->logger = $logger;
    }
}
```

## Null安全
Null Coalescing演算子とNull Safe演算子を活用すること。

```php
// ✅ 良い例
$name = $user?->profile?->name ?? 'Guest';

// ❌ 悪い例
$name = 'Guest';
if (isset($user) && isset($user->profile) && isset($user->profile->name)) {
    $name = $user->profile->name;
}
```
MARKDOWN;
    }
}
