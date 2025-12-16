# データベース・クエリガイドライン

## tenant_idスコープ（最重要）
すべてのクエリで**必ず**`tenant_id`でフィルタすること。

### ✅ 正しい例
```php
$orders = Order::where('tenant_id', $tenantId)
    ->where('status', 'active')
    ->get();
```

### ❌ 危険な例
```php
// データ漏洩の危険！
$orders = Order::where('status', 'active')->get();
```

## N+1問題の回避
必ず`with()`でEager Loadingを使用すること。

### ✅ 正しい例
```php
$orders = Order::where('tenant_id', $tenantId)
    ->with(['items', 'customer'])
    ->get();

foreach ($orders as $order) {
    $items = $order->items; // クエリ発行なし
}
```

### ❌ N+1問題
```php
$orders = Order::where('tenant_id', $tenantId)->get();

foreach ($orders as $order) {
    $items = $order->items()->get(); // オーダー数分クエリ発行！
}
```

## クエリ最適化
- `select()`で必要なカラムのみ取得
- `chunk()`で大量データを処理
- インデックスの活用

### 良い例
```php
Order::where('tenant_id', $tenantId)
    ->select('id', 'order_number', 'status')
    ->with(['items:id,order_id,quantity,price'])
    ->get();
```