# Restaurant 模块 - AI 代理开发指南

## 模块概述

**模块名称**: Restaurant  
**模块类型**: Business（业务模块）  
**优先级**: 0  
**描述**: 餐饮外卖模块，提供餐厅管理、菜品管理和外卖订单处理

## 目录结构

```
Restaurant/
├── app/
│   ├── Models/
│   │   ├── Restaurant.php      # 餐厅模型
│   │   ├── Dish.php            # 菜品模型
│   │   ├── DishCategory.php    # 菜品分类
│   │   ├── Order.php           # 订单模型
│   │   ├── OrderItem.php       # 订单项
│   │   └── Cart.php            # 购物车
│   ├── Http/Controllers/
│   ├── Services/
│   └── Adapters/
├── database/migrations/
└── module.json
```

## 数据模型

### Restaurant（餐厅）

**表名**: `restaurants`

**关键字段**:
- `merchant_id`: 商户 ID
- `name`: 餐厅名称
- `phone`: 联系电话
- `address`: 地址
- `latitude/longitude`: 经纬度
- `business_hours`: 营业时间（JSON）
- `delivery_fee`: 配送费
- `min_order_amount`: 起送金额
- `is_active`: 是否营业

**关联关系**:
- `belongsTo`: Merchant
- `hasMany`: Dish
- `hasMany`: Order

### Dish（菜品）

**表名**: `restaurant_dishes`

**关键字段**:
- `restaurant_id`: 餐厅 ID
- `category_id`: 分类 ID
- `name`: 菜品名称
- `price`: 价格
- `stock`: 库存
- `specs`: 规格（JSON）
- `is_active`: 是否上架

**关联关系**:
- `belongsTo`: Restaurant
- `belongsTo`: DishCategory

### Order（订单）

**表名**: `restaurant_orders`

**关键字段**:
- `order_no`: 订单号
- `user_id`: 用户 ID
- `restaurant_id`: 餐厅 ID
- `delivery_address`: 配送地址（JSON）
- `total_amount`: 总金额
- `delivery_fee`: 配送费
- `status`: 订单状态
- `delivery_status`: 配送状态

## 开发规范

### 1. 营业时间验证

```php
// 检查是否在营业时间内
public function isOpen(): bool
{
    $now = now()->format('H:i');
    foreach ($this->business_hours as $hours) {
        [$start, $end] = explode('-', $hours);
        if ($now >= $start && $now <= $end) {
            return true;
        }
    }
    return false;
}
```

### 2. 配送费计算

```php
// 根据距离计算配送费
public function calculateDeliveryFee(float $distance): float
{
    if ($distance <= 3) {
        return $this->delivery_fee;
    }
    return $this->delivery_fee + ($distance - 3) * 2;
}
```

### 3. 起送金额验证

```php
// 检查是否达到起送金额
if ($subtotal < $restaurant->min_order_amount) {
    throw new \Exception("未达到起送金额 ¥{$restaurant->min_order_amount}");
}
```

## 依赖关系

- **Commerce 模块**：订单管理
- **Payment 模块**：支付处理
- **Review 模块**：评价系统
- **Member 模块**：会员管理

## 常见任务

### 查询附近餐厅

```php
// 基于经纬度查询附近餐厅
$restaurants = Restaurant::active()
    ->selectRaw("*, (6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude)))) AS distance", [$lat, $lng, $lat])
    ->having('distance', '<', 5)
    ->orderBy('distance')
    ->get();
```

### 处理外卖订单

```php
// 订单状态流转
// pending → confirmed → preparing → delivering → completed
$order->update(['status' => 'confirmed']);
$order->update(['status' => 'preparing']);
$order->update(['status' => 'delivering']);
$order->update(['status' => 'completed']);
```

## 外部依赖配置

本模块支持外部依赖可配置化，便于独立部署和与不同系统对接。

### 配置文件

`config/restaurant.php`

### 可配置模型

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| models.merchant | Modules\Commerce\Models\Merchant | 商户模型 |

### 环境变量

| 变量名 | 说明 |
|--------|------|
| RESTAURANT_MERCHANT_MODEL | 自定义商户模型类 |

### 可配置关联的模型

以下模型的 `merchant()` 关联通过 `config()` 配置，支持自定义商户模型：

- `Restaurant` - 餐厅模型的 merchant() 关联可配置

### 配置示例

在 `.env` 文件中自定义商户模型：

```env
RESTAURANT_MERCHANT_MODEL=App\Models\CustomMerchant
```

或在 `config/restaurant.php` 中直接配置：

```php
return [
    'models' => [
        'merchant' => \App\Models\CustomMerchant::class,
    ],
];
```

### 自定义模型要求

自定义的商户模型需要满足以下要求：

1. 实现与 `Modules\Commerce\Models\Merchant` 相同的接口
2. 包含必要的字段：`id`, `name` 等
3. 提供与餐厅的反向关联关系
