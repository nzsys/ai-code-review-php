# セキュリティガイドライン

## SQLインジェクション
**必ず**プリペアドステートメントを使用すること。

### ✅ 安全
```php
Order::where('order_number', $userInput)->first();
```

### ❌ 危険
```php
DB::select("SELECT * FROM orders WHERE order_number = '{$userInput}'");
```

## XSS（クロスサイトスクリプティング）
出力時は必ずエスケープする。

### Blade
```blade
{{ $product->name }}  <!-- 自動エスケープ -->
{!! $product->description !!}  <!-- エスケープなし - 最小限に -->
```

## データ漏洩防止
- **tenant_id**スコープの徹底
- 認可チェックの実施
- ログに機密情報を含めない

### 認可チェック
```php
public function update(Order $order): Response
{
    // 必ず認可チェック
    $this->authorize('update', $order);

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