# Restaurant 模块 - Claude 开发指令

## 工作流偏好

### 1. 阅读优先原则

```bash
cat Modules/Restaurant/module.json
cat Modules/Restaurant/AGENTS.md
cat Modules/Restaurant/app/Models/Restaurant.php
cat Modules/Restaurant/app/Models/Dish.php
```

### 2. 测试驱动开发

```bash
php artisan test --filter=Restaurant
```

## 特定约束

### 1. 营业时间处理

**规则**: 严格验证营业时间

```php
// ✅ 正确：检查营业时间
if (!$restaurant->isOpen()) {
    throw new \Exception('餐厅未营业');
}

// ❌ 错误：不检查营业时间
$order = Order::create([...]);
```

### 2. 配送范围验证

**规则**: 检查配送距离

```php
// ✅ 正确：计算距离并验证
$distance = $this->calculateDistance($userLat, $userLng);
if ($distance > $restaurant->max_delivery_distance) {
    throw new \Exception('超出配送范围');
}
```

### 3. 起送金额验证

```php
// ✅ 正确：验证起送金额
if ($subtotal < $restaurant->min_order_amount) {
    return ['error' => "未达到起送金额 ¥{$restaurant->min_order_amount}"];
}
```

## 常用命令

```bash
# 安装模块
php artisan restaurant:install

# 运行迁移
php artisan migrate --path=Modules/Restaurant/database/migrations

# 调试
php artisan tinker
>>> $restaurant = \Modules\Restaurant\Models\Restaurant::first();
>>> $restaurant->isOpen();
```

## 代码风格

### 营业时间格式

```php
// 营业时间格式：['HH:mm-HH:mm', ...]
'business_hours' => ['11:00-14:00', '17:00-21:00']
```

### 配送地址格式

```php
// 配送地址 JSON 格式
'delivery_address' => [
    'name' => '张三',
    'phone' => '13800138000',
    'province' => '广东省',
    'city' => '深圳市',
    'district' => '南山区',
    'address' => '科技园南路88号',
    'latitude' => 22.5431,
    'longitude' => 114.0579,
]
```

## 性能优化

### 1. 地理位置查询优化

```php
// 使用空间索引
// 在迁移中添加：
$table->spatialIndex(['latitude', 'longitude']);
```

### 2. 缓存热门餐厅

```php
$hotRestaurants = Cache::remember('restaurant.hot', 1800, function () {
    return Restaurant::active()
        ->orderByDesc('order_count')
        ->limit(10)
        ->get();
});
```

## 故障排查

### 常见问题

1. **配送费计算错误**
   - 检查距离计算公式
   - 检查配送费规则

2. **营业时间判断错误**
   - 检查时区设置
   - 检查时间格式

3. **库存扣减失败**
   - 使用数据库事务
   - 使用行锁防止并发
