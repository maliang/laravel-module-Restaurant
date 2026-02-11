<?php

namespace Modules\Restaurant\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use SoftDeletes;

    protected $table = 'restaurant_orders';

    protected $fillable = [
        'order_no',
        'commerce_order_id',
        'user_id',
        'restaurant_id',
        'subtotal',
        'delivery_fee',
        'packing_fee',
        'discount_amount',
        'total_amount',
        'contact_name',
        'contact_phone',
        'delivery_address',
        'delivery_latitude',
        'delivery_longitude',
        'delivery_type',
        'expected_time',
        'remark',
        'tableware_count',
        'status',
        'paid_at',
        'confirmed_at',
        'preparing_at',
        'delivering_at',
        'completed_at',
        'cancelled_at',
        'cancel_reason',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'delivery_fee' => 'decimal:2',
        'packing_fee' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'delivery_latitude' => 'decimal:7',
        'delivery_longitude' => 'decimal:7',
        'expected_time' => 'datetime',
        'paid_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'preparing_at' => 'datetime',
        'delivering_at' => 'datetime',
        'completed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.members.model', 'App\\Models\\User'), 'user_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'order_id');
    }

    public function scopeByUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    public function scopeByRestaurant($query, int $restaurantId)
    {
        return $query->where('restaurant_id', $restaurantId);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public static function generateOrderNo(): string
    {
        return 'RO' . date('YmdHis') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
    }

    public function confirm(): bool
    {
        if ($this->status !== 'paid') {
            return false;
        }

        return $this->update([
            'status' => 'confirmed',
            'confirmed_at' => now(),
        ]);
    }

    public function startPreparing(): bool
    {
        if ($this->status !== 'confirmed') {
            return false;
        }

        return $this->update([
            'status' => 'preparing',
            'preparing_at' => now(),
        ]);
    }

    public function startDelivering(): bool
    {
        if ($this->status !== 'preparing') {
            return false;
        }

        return $this->update([
            'status' => 'delivering',
            'delivering_at' => now(),
        ]);
    }

    public function complete(): bool
    {
        if ($this->status !== 'delivering') {
            return false;
        }

        return $this->update([
            'status' => 'completed',
            'completed_at' => now(),
        ]);
    }

    public function cancel(string $reason = ''): bool
    {
        if (in_array($this->status, ['delivering', 'completed', 'cancelled'])) {
            return false;
        }

        return $this->update([
            'status' => 'cancelled',
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ]);
    }

    public function canCancel(): bool
    {
        return in_array($this->status, ['pending', 'paid', 'confirmed']);
    }
}
