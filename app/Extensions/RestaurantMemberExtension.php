<?php

namespace Modules\Restaurant\Extensions;

use Modules\Member\Contracts\MemberExtension;
use Modules\Restaurant\Models\Order;

class RestaurantMemberExtension implements MemberExtension
{
    public function getIdentifier(): string
    {
        return 'restaurant';
    }

    public function getSidebarMenus(): array
    {
        return [
            ['label' => '外卖订单', 'url' => '/member/restaurant-orders', 'icon' => '🍔', 'order' => 12],
        ];
    }

    public function getProfileWidgets($member): array
    {
        if (!$member) {
            return [];
        }

        return [
            [
                'title' => '最近外卖',
                'view' => 'restaurant::widgets.recent-orders',
                'data' => [
                    'orders' => Order::where('user_id', $member->id)
                        ->with(['restaurant', 'items'])
                        ->orderByDesc('created_at')
                        ->limit(5)
                        ->get(),
                ],
                'order' => 12,
            ],
        ];
    }

    public function getStatistics($member): array
    {
        if (!$member) {
            return [];
        }

        $pendingCount = Order::where('user_id', $member->id)
            ->whereIn('status', ['pending', 'paid'])
            ->count();

        $preparingCount = Order::where('user_id', $member->id)
            ->whereIn('status', ['confirmed', 'preparing'])
            ->count();

        $deliveringCount = Order::where('user_id', $member->id)
            ->where('status', 'delivering')
            ->count();

        return [
            ['label' => '待支付', 'value' => $pendingCount, 'url' => '/member/restaurant-orders?status=pending', 'order' => 12],
            ['label' => '制作中', 'value' => $preparingCount, 'url' => '/member/restaurant-orders?status=preparing', 'order' => 13],
            ['label' => '配送中', 'value' => $deliveringCount, 'url' => '/member/restaurant-orders?status=delivering', 'order' => 14],
        ];
    }
}
