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