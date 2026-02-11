<?php

namespace Modules\Restaurant\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cart extends Model
{
    protected $table = 'restaurant_carts';

    protected $fillable = [
        'user_id',
        'restaurant_id',
        'dish_id',
        'specs',
        'attributes',
        'quantity',
    ];

    protected $casts = [
        'specs' => 'array',
        'attributes' => 'array',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function dish(): BelongsTo
    {
        return $this->belongsTo(Dish::class);
    }

    public function getSubtotalAttribute(): float
    {
        $price = $this->dish->calculatePrice($this->specs);
        return $price * $this->quantity;
    }
}
