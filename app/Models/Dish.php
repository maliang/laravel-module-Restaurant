<?php

namespace Modules\Restaurant\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dish extends Model
{
    use SoftDeletes;

    protected $table = 'restaurant_dishes';

    protected $fillable = [
        'restaurant_id',
        'category_id',
        'name',
        'slug',
        'description',
        'cover',
        'images',
        'price',
        'original_price',
        'specs',
        'attributes',
        'stock',
        'sales_count',
        'sort',
        'is_active',
        'is_recommend',
        'is_new',
    ];

    protected $casts = [
        'images' => 'array',
        'specs' => 'array',
        'attributes' => 'array',
        'price' => 'decimal:2',
        'original_price' => 'decimal:2',
        'is_active' => 'boolean',
        'is_recommend' => 'boolean',
        'is_new' => 'boolean',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DishCategory::class, 'category_id');
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeRecommend($query)
    {
        return $query->where('is_recommend', true);
    }

    public function scopeNew($query)
    {
        return $query->where('is_new', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort')->orderBy('id');
    }

    public function scopeInStock($query)
    {
        return $query->where('stock', '>', 0);
    }

    public function hasDiscount(): bool
    {
        return $this->original_price && $this->original_price > $this->price;
    }

    public function getDiscountRate(): ?int
    {
        if (!$this->hasDiscount()) {
            return null;
        }

        return (int) round(($this->price / $this->original_price) * 10);
    }

    public function calculatePrice(?array $specs = null): float
    {
        $price = (float) $this->price;

        if ($specs && $this->specs) {
            foreach ($this->specs as $specGroup) {
                $specName = $specGroup['name'] ?? '';
                if (isset($specs[$specName])) {
                    foreach ($specGroup['options'] ?? [] as $option) {
                        if ($option['name'] === $specs[$specName] && isset($option['price_add'])) {
                            $price += (float) $option['price_add'];
                        }
                    }
                }
            }
        }

        return $price;
    }
}
