<?php

return [
    'name' => 'Restaurant',
    'path' => '/restaurant',

    // 配送设置
    'delivery' => [
        'base_fee' => 5,              // 基础配送费
        'free_delivery_amount' => 30, // 免配送费金额
        'max_distance' => 5,          // 最大配送距离(km)
    ],

    // 订单设置
    'order' => [
        'min_amount' => 15,           // 最低起送金额
        'auto_confirm_minutes' => 30, // 自动确认时间(分钟)
        'auto_complete_minutes' => 60,// 自动完成时间(分钟)
    ],

    // 营业时间
    'business_hours' => [
        'start' => '09:00',
        'end' => '22:00',
    ],
];
