<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 餐厅表
        Schema::create('restaurants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('merchant_id')->nullable()->index()->comment('商户ID');
            $table->string('name', 200)->comment('餐厅名称');
            $table->string('slug', 200)->unique()->comment('URL标识');
            $table->string('logo')->nullable()->comment('Logo');
            $table->string('cover')->nullable()->comment('封面图');
            $table->json('images')->nullable()->comment('图片集');
            $table->text('description')->nullable()->comment('餐厅描述');
            $table->json('categories')->nullable()->comment('餐厅分类');
            $table->string('province', 50)->nullable()->comment('省份');
            $table->string('city', 50)->nullable()->comment('城市');
            $table->string('district', 50)->nullable()->comment('区县');
            $table->string('address', 500)->nullable()->comment('详细地址');
            $table->decimal('latitude', 10, 7)->nullable()->comment('纬度');
            $table->decimal('longitude', 10, 7)->nullable()->comment('经度');
            $table->string('phone', 50)->nullable()->comment('联系电话');
            $table->string('business_hours', 100)->nullable()->comment('营业时间');
            $table->decimal('delivery_fee', 10, 2)->default(0)->comment('配送费');
            $table->decimal('min_order_amount', 10, 2)->default(0)->comment('起送金额');
            $table->unsignedInteger('delivery_time')->default(30)->comment('预计配送时间(分钟)');
            $table->decimal('rating', 3, 2)->default(0)->comment('评分');
            $table->unsignedInteger('review_count')->default(0)->comment('评价数量');
            $table->unsignedInteger('monthly_sales')->default(0)->comment('月销量');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->boolean('is_active')->default(true)->index()->comment('是否启用');
            $table->boolean('is_open')->default(true)->comment('是否营业');
            $table->boolean('is_recommend')->default(false)->index()->comment('是否推荐');
            $table->timestamps();
            $table->softDeletes();
        });

        // 菜品分类表
        Schema::create('restaurant_dish_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_id')->index()->comment('餐厅ID');
            $table->string('name', 100)->comment('分类名称');
            $table->string('icon')->nullable()->comment('图标');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->boolean('is_active')->default(true)->comment('是否启用');
            $table->timestamps();

            $table->foreign('restaurant_id')->references('id')->on('restaurants')->onDelete('cascade');
        });

        // 菜品表
        Schema::create('restaurant_dishes', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('restaurant_id')->index()->comment('餐厅ID');
            $table->unsignedBigInteger('category_id')->nullable()->index()->comment('分类ID');
            $table->string('name', 200)->comment('菜品名称');
            $table->string('slug', 200)->comment('URL标识');
            $table->text('description')->nullable()->comment('菜品描述');
            $table->string('cover')->nullable()->comment('封面图');
            $table->json('images')->nullable()->comment('图片集');
            $table->decimal('price', 10, 2)->comment('价格');
            $table->decimal('original_price', 10, 2)->nullable()->comment('原价');
            $table->json('specs')->nullable()->comment('规格选项');
            $table->json('attributes')->nullable()->comment('属性(辣度等)');
            $table->unsignedInteger('stock')->default(999)->comment('库存');
            $table->unsignedInteger('sales_count')->default(0)->comment('销量');
            $table->unsignedInteger('sort')->default(0)->comment('排序');
            $table->boolean('is_active')->default(true)->index()->comment('是否启用');
            $table->boolean('is_recommend')->default(false)->comment('是否推荐');
            $table->boolean('is_new')->default(false)->comment('是否新品');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['restaurant_id', 'slug']);
            $table->foreign('restaurant_id')->references('id')->on('restaurants')->onDelete('cascade');
            $table->foreign('category_id')->references('id')->on('restaurant_dish_categories')->onDelete('set null');
        });

        // 外卖订单表
        Schema::create('restaurant_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_no', 64)->unique()->comment('订单号');
            $table->unsignedBigInteger('commerce_order_id')->nullable()->index()->comment('关联Commerce订单ID');
            $table->unsignedBigInteger('user_id')->index()->comment('用户ID');
            $table->unsignedBigInteger('restaurant_id')->index()->comment('餐厅ID');
            $table->decimal('subtotal', 10, 2)->comment('商品小计');
            $table->decimal('delivery_fee', 10, 2)->default(0)->comment('配送费');
            $table->decimal('packing_fee', 10, 2)->default(0)->comment('包装费');
            $table->decimal('discount_amount', 10, 2)->default(0)->comment('优惠金额');
            $table->decimal('total_amount', 10, 2)->comment('总金额');
            $table->string('contact_name', 100)->comment('联系人');
            $table->string('contact_phone', 50)->comment('联系电话');
            $table->string('delivery_address', 500)->comment('配送地址');
            $table->decimal('delivery_latitude', 10, 7)->nullable()->comment('配送纬度');
            $table->decimal('delivery_longitude', 10, 7)->nullable()->comment('配送经度');
            $table->enum('delivery_type', ['delivery', 'pickup'])->default('delivery')->comment('配送方式');
            $table->timestamp('expected_time')->nullable()->comment('期望送达时间');
            $table->text('remark')->nullable()->comment('备注');
            $table->unsignedInteger('tableware_count')->default(1)->comment('餐具数量');
            $table->enum('status', ['pending', 'paid', 'confirmed', 'preparing', 'delivering', 'completed', 'cancelled'])->default('pending')->index()->comment('状态');
            $table->timestamp('paid_at')->nullable()->comment('支付时间');
            $table->timestamp('confirmed_at')->nullable()->comment('确认时间');
            $table->timestamp('preparing_at')->nullable()->comment('备餐时间');
            $table->timestamp('delivering_at')->nullable()->comment('配送时间');
            $table->timestamp('completed_at')->nullable()->comment('完成时间');
            $table->timestamp('cancelled_at')->nullable()->comment('取消时间');
            $table->string('cancel_reason')->nullable()->comment('取消原因');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('restaurant_id')->references('id')->on('restaurants')->onDelete('cascade');
        });

        // 外卖订单明细表
        Schema::create('restaurant_order_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('order_id')->index()->comment('订单ID');
            $table->unsignedBigInteger('dish_id')->comment('菜品ID');
            $table->string('dish_name', 200)->comment('菜品名称');
            $table->string('dish_cover')->nullable()->comment('菜品图片');
            $table->json('specs')->nullable()->comment('规格');
            $table->json('attributes')->nullable()->comment('属性');
            $table->decimal('price', 10, 2)->comment('单价');
            $table->unsignedInteger('quantity')->comment('数量');
            $table->decimal('total', 10, 2)->comment('小计');
            $table->timestamps();

            $table->foreign('order_id')->references('id')->on('restaurant_orders')->onDelete('cascade');
        });

        // 购物车表
        Schema::create('restaurant_carts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->index()->comment('用户ID');
            $table->unsignedBigInteger('restaurant_id')->index()->comment('餐厅ID');
            $table->unsignedBigInteger('dish_id')->index()->comment('菜品ID');
            $table->json('specs')->nullable()->comment('规格');
            $table->json('attributes')->nullable()->comment('属性');
            $table->unsignedInteger('quantity')->default(1)->comment('数量');
            $table->timestamps();

            $table->foreign('restaurant_id')->references('id')->on('restaurants')->onDelete('cascade');
            $table->foreign('dish_id')->references('id')->on('restaurant_dishes')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('restaurant_carts');
        Schema::dropIfExists('restaurant_order_items');
        Schema::dropIfExists('restaurant_orders');
        Schema::dropIfExists('restaurant_dishes');
        Schema::dropIfExists('restaurant_dish_categories');
        Schema::dropIfExists('restaurants');
    }
};
