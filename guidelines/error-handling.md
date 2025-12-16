# エラーハンドリングガイドライン

## ビジネス例外
ドメイン固有のカスタム例外を使用すること。

### 良い例
```php
class InsufficientStockException extends DomainException
{
    public static function forProduct(Product $product, int $requested): self
    {
        return new self(
            "Product {$product->code} has insufficient stock. Requested: {$requested}, Available: {$product->stock}"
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
Log::info('Order created', [
    'order_id' => $order->id,
    'tenant_id' => $tenantId,
    'user_id' => auth()->id(),
]);
```