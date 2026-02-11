<?php

namespace Modules\Restaurant\Adapters;

use Modules\Commerce\Contracts\Purchasable;
use Modules\Restaurant\Models\Dish;

class DishPurchasableAdapter implements Purchasable
{
    public function __construct(
        protected Dish $dish,
        protected int $quantity = 1,
        protected ?array $specs = null,
        protected ?array $attributes = null
    ) {}

    public function getPurchasableId(): int
    {
        return $this->dish->id;
    }

    public function getPurchasableType(): string
    {
        return 'restaurant_dish';
    }

    public function getPurchasableName(): string
    {
        $name = $this->dish->name;

        if ($this->specs) {
            $specStr = implode('/', array_values($this->specs));
            $name .= " ({$specStr})";
        }

        return $name;
    }

    public function getPurchasablePrice(): float
    {
        return $this->dish->calculatePrice($this->specs) * $this->quantity;
    }

    public function getPurchasableImage(): ?string
    {
        return $this->dish->cover;
    }

    public function getPurchasableAttributes(): array
    {
        return [
            'restaurant_id' => $this->dish->restaurant_id,
            'restaurant_name' => $this->dish->restaurant->name,
            'dish_id' => $this->dish->id,
            'dish_name' => $this->dish->name,
            'specs' => $this->specs,
            'attributes' => $this->attributes,
            'unit_price' => $this->dish->calculatePrice($this->specs),
            'quantity' => $this->quantity,
        ];
    }

    public function checkPurchasable(int $quantity = 1): bool
    {
        return $this->dish->is_active
            && $this->dish->restaurant->is_active
            && $this->dish->restaurant->is_open
            && $this->dish->stock >= $quantity;
    }

    public function getMerchantId(): ?int
    {
        return $this->dish->restaurant->merchant_id;
    }

    public function getBusinessType(): string
    {
        return 'restaurant';
    }

    public function getDish(): Dish
    {
        return $this->dish;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getSpecs(): ?array
    {
        return $this->specs;
    }

    public function getAttributes(): ?array
    {
        return $this->attributes;
    }
}
