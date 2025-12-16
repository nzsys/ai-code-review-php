# テストガイドライン

## カバレッジ目標
- Unit Tests: 70%
- Integration Tests: 20%
- Feature Tests: 10%

## エッジケースのテスト
境界値や例外ケースを必ずテストすること。

### 良い例
```php
public function test_calculate_price_with_zero_amount()
{
    $calculator = new PriceCalculator();
    $result = $calculator->calculate(0, 0.1, 0.05);

    $this->assertEquals(0, $result);
}

public function test_calculate_price_with_negative_amount()
{
    $calculator = new PriceCalculator();

    $this->expectException(\InvalidArgumentException::class);
    $calculator->calculate(-100, 0.1, 0.05);
}
```

## ドメインロジックのテスト
ビジネスルールが正しく実装されているかテストすること。

### 良い例
```php
public function test_total_price_includes_all_items()
{
    $order = Order::factory()->create();
    $item1 = OrderItem::factory()->create(['order_id' => $order->id, 'price' => 100]);
    $item2 = OrderItem::factory()->create(['order_id' => $order->id, 'price' => 200]);

    $total = $order->calculateTotal();

    $this->assertEquals(300, $total);
}
```