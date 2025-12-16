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