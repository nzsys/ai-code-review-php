# アーキテクチャパターン

## Controller Pattern
- **責務**: I/Oのみ（認可、UseCaseの呼び出し、レスポンス）
- **制約**: 30-50行以内
- **禁止事項**: ビジネスロジック、計算、データ組み立て

### 良い例
```php
public function index(GetUserListAction $action): Response
{
    $filters = ['status' => request()->get('status')];
    $data = $action($this->tenantId, $filters);
    return Inertia::render('User/Index', $data);
}
```

### 悪い例
```php
public function index(): Response
{
    // ❌ ビジネスロジックがControllerにある
    $users = User::where('status', $this->status)
        ->with(['orders' => function ($q) {
            $q->where('created_at', '>=', now()->subDays(30));
        }])
        ->get()
        ->map(function ($user) {
            return [
                'id' => $user->id,
                'name' => $user->name,
            ];
        });

    return Inertia::render('User/Index', ['users' => $users]);
}
```

## UseCase Pattern
- **責務**: ビジネスフローのオーケストレーション、トランザクション管理
- **構造**: 単一の`__invoke()`メソッド
- **戻り値**: `Result`（成功/失敗）または配列

### 良い例
```php
class CreateOrderAction
{
    public function __invoke(array $data): Result
    {
        try {
            DB::beginTransaction();

            $order = Order::create([
                'order_number' => $data['order_number'],
                'customer_id' => $data['customer_id'],
            ]);

            DB::commit();
            return Result::success(['order' => $order]);
        } catch (\Exception $e) {
            DB::rollBack();
            return Result::failure(['error' => $e->getMessage()]);
        }
    }
}
```

## Domain Service Pattern
- **責務**: 複雑な計算、ドメインロジック
- **特徴**: 副作用なし、純粋関数

### 良い例
```php
class PriceCalculator
{
    public function calculate(
        float $basePrice,
        float $taxRate,
        float $discount
    ): float {
        // 計算ロジック
        $subtotal = $basePrice * (1 - $discount);
        return $subtotal * (1 + $taxRate);
    }
}
```
