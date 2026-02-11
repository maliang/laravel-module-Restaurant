<?php

namespace Modules\Restaurant\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Restaurant extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'merchant_id',
        'name',
        'slug',
        'logo',
        'cover',
        'images',
        'description',
        'categories',
        'province',
        'city',
        'district',
        'address',
        'latitude',
        'longitude',
        'phone',
        'business_hours',
        'delivery_fee',
        'min_order_amount',
        'delivery_time',
        'rating',
        'review_count',
        'monthly_sales',
        'sort',
        'is_active',
        'is_open',
        'is_recommend',
    ];

    protected $casts = [
        'images' => 'array',
        'categories' => 'array',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'delivery_fee' => 'decimal:2',
        'min_order_amount' => 'decimal:2',
        'rating' => 'decimal:2',
        'is_active' => 'boolean',
        'is_open' => 'boolean',
        'is_recommend' => 'boolean',
    ];

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(config('restaurant.models.merchant', \Modules\Commerce\Models\Merchant::class), 'merchant_id');
    }

    public function dishCategories(): HasMany
    {
        return $this->hasMany(DishCategory::class);
    }

    public function dishes(): HasMany
    {
        return $this->hasMany(Dish::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOpen($query)
    {
        return $query->where('is_open', true);
    }

    public function scopeRecommend($query)
    {
        return $query->where('is_recommend', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort')->orderBy('id', 'desc');
    }

    public function scopeByCity($query, string $city)
    {
        return $query->where('city', $city);
    }

    public function scopePlatform($query)
    {
        return $query->whereNull('merchant_id');
    }

    public function scopeByMerchant($query, int $merchantId)
    {
        return $query->where('merchant_id', $merchantId);
    }

    public function getFullAddressAttribute(): string
    {
        return $this->province . $this->city . $this->district . $this->address;
    }

    public function calculateDeliveryFee(float $orderAmount): float
    {
        $freeDeliveryAmount = config('restaurant.delivery.free_delivery_amount', 30);

        if ($orderAmount >= $freeDeliveryAmount) {
            return 0;
        }

        return (float) $this->delivery_fee;
    }

    public function isOpenNow(): bool
    {
        if (!$this->is_open) {
            return false;
        }

        if (!$this->business_hours) {
            return true;
        }

        $now = now()->format('H:i');
        $hours = explode('-', $this->business_hours);

        if (count($hours) !== 2) {
            return true;
        }

        return $now >= trim($hours[0]) && $now <= trim($hours[1]);
    }
}
