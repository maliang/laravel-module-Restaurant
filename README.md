# Restaurant 餐饮外卖模块

## 模块简介

Restaurant 模块提供完整的餐饮外卖解决方案，支持餐厅管理、菜品管理、外卖订单处理。支持多商户模式。

### 核心功能

- **餐厅管理**：餐厅信息、营业时间、配送范围
- **菜品管理**：菜品分类、菜品信息、规格、价格
- **订单管理**：外卖订单、配送状态跟踪
- **购物车**：菜品加购、规格选择
- **配送管理**：配送费计算、配送时间预估

## 安装

```bash
php artisan module:enable Restaurant
php artisan restaurant:install
```

## 核心模型

### Restaurant（餐厅）
- 餐厅基本信息
- 营业时间
- 配送范围和配送费
- 起送金额

### Dish（菜品）
- 菜品信息
- 价格、库存
- 规格选项
- 所属分类

### DishCategory（菜品分类）
- 分类管理
- 排序

### Order（订单）
- 外卖订单
- 配送地址
- 订单状态

## 使用示例

```php
use Modules\Restaurant\Models\Restaurant;
use Modules\Restaurant\Models\Dish;

// 创建餐厅
$restaurant = Restaurant::create([
    'merchant_id' => 1,
    'name' => '美味餐厅',
    'phone' => '0755-12345678',
    'address' => '深圳市南山区科技园',
    'business_hours' => ['11:00-14:00', '17:00-21:00'],
    'delivery_fee' => 5.00,
    'min_order_amount' => 20.00,
    'is_active' => true,
]);

// 创建菜品
$dish = Dish::create([
    'restaurant_id' => $restaurant->id,
    'category_id' => 1,
    'name' => '宫保鸡丁',
    'price' => 28.00,
    'stock' => 100,
    'is_active' => true,
]);
```

## 配置

### 外部依赖配置

本模块支持外部依赖可配置化，便于独立部署和与不同系统对接。

#### 可配置模型

| 配置键 | 默认值 | 说明 |
|--------|--------|------|
| models.merchant | Modules\Commerce\Models\Merchant | 商户模型 |

#### 环境变量

在 `.env` 文件中配置：

```env
RESTAURANT_MERCHANT_MODEL=App\Models\CustomMerchant
```

#### 配置文件

在 `config/restaurant.php` 中配置：

```php
return [
    'models' => [
        'merchant' => \App\Models\CustomMerchant::class,
    ],
    'fields' => [
        'merchant' => [
            'name' => 'name',
            'display' => 'name',
        ],
    ],
    'features' => [
        'multi_merchant' => true,
    ],
];
```

## 依赖关系

- **Commerce 模块**：订单、支付
- **Payment 模块**：支付处理
- **Review 模块**：餐厅和菜品评价
- **Member 模块**：会员管理

## 注意事项

1. 价格单位为元（decimal）
2. 支持多商户模式
3. 配送范围基于地理位置计算
4. 营业时间外不可下单
