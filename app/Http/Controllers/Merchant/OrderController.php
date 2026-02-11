<?php

namespace Modules\Restaurant\Http\Controllers\Merchant;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, Button, Space, Tag};
use Lartrix\Schema\Components\Business\{CrudPage};
use Lartrix\Schema\Actions\{CallAction, FetchAction};
use Modules\Restaurant\Models\Order;
use Modules\Restaurant\Models\Restaurant;

class OrderController extends CrudController
{
    protected function getModelClass(): string
    {
        return Order::class;
    }

    protected function getResourceName(): string
    {
        return '订单';
    }

    protected function getDefaultOrder(): array
    {
        return ['id' => 'desc'];
    }

    protected function getListWith(): array
    {
        return ['restaurant', 'items'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        $merchantId = $request->user()->merchant_id ?? $request->user()->id;
        $restaurantIds = Restaurant::where('merchant_id', $merchantId)->pluck('id');
        $query->whereIn('restaurant_id', $restaurantIds);

        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $q->where('order_no', 'like', "%{$request->input('keyword')}%")
                    ->orWhere('contact_name', 'like', "%{$request->input('keyword')}%")
                    ->orWhere('contact_phone', 'like', "%{$request->input('keyword')}%");
            });
        }

        if ($request->filled('restaurant_id')) {
            $query->where('restaurant_id', $request->input('restaurant_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
    }

    protected function getMerchantRestaurantOptions(): array
    {
        $merchantId = request()->user()->merchant_id ?? request()->user()->id;
        return Restaurant::where('merchant_id', $merchantId)
            ->get(['id', 'name'])
            ->map(fn($r) => ['label' => $r->name, 'value' => $r->id])
            ->toArray();
    }

    protected function findMerchantOrder(int $id): Order
    {
        $merchantId = request()->user()->merchant_id ?? request()->user()->id;
        $restaurantIds = Restaurant::where('merchant_id', $merchantId)->pluck('id');

        return Order::whereIn('restaurant_id', $restaurantIds)->findOrFail($id);
    }

    public function confirm(Request $request, int $id)
    {
        $order = $this->findMerchantOrder($id);

        if (!$order->confirm()) {
            return error('确认失败');
        }

        return success('确认成功');
    }

    public function startPreparing(Request $request, int $id)
    {
        $order = $this->findMerchantOrder($id);

        if (!$order->startPreparing()) {
            return error('操作失败');
        }

        return success('开始制作');
    }

    public function startDelivering(Request $request, int $id)
    {
        $order = $this->findMerchantOrder($id);

        if (!$order->startDelivering()) {
            return error('操作失败');
        }

        return success('开始配送');
    }

    public function complete(Request $request, int $id)
    {
        $order = $this->findMerchantOrder($id);

        if (!$order->complete()) {
            return error('操作失败');
        }

        return success('订单完成');
    }

    protected function listUi(): array
    {
        $restaurantOptions = $this->getMerchantRestaurantOptions();

        $statusOptions = [
            ['label' => '待支付', 'value' => 'pending'],
            ['label' => '已支付', 'value' => 'paid'],
            ['label' => '已确认', 'value' => 'confirmed'],
            ['label' => '制作中', 'value' => 'preparing'],
            ['label' => '配送中', 'value' => 'delivering'],
            ['label' => '已完成', 'value' => 'completed'],
            ['label' => '已取消', 'value' => 'cancelled'],
        ];

        $schema = CrudPage::make('订单管理')
            ->apiPrefix('/api/merchant/restaurant/orders')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'order_no', 'title' => '订单号', 'width' => 180],
                ['key' => 'restaurant.name', 'title' => '餐厅', 'width' => 120],
                ['key' => 'contact_name', 'title' => '联系人', 'width' => 100],
                ['key' => 'contact_phone', 'title' => '电话', 'width' => 120],
                ['key' => 'delivery_type', 'title' => '配送', 'width' => 80, 'slot' => [
                    Tag::make()
                        ->props(['type' => '{{ slotData.row.delivery_type === "delivery" ? "info" : "success" }}'])
                        ->children('{{ slotData.row.delivery_type === "delivery" ? "外卖" : "自取" }}'),
                ]],
                ['key' => 'total_amount', 'title' => '总金额', 'width' => 100, 'slot' => [
                    Tag::make()->props(['type' => 'warning'])->children('¥{{ slotData.row.total_amount }}'),
                ]],
                ['key' => 'status', 'title' => '状态', 'width' => 100, 'slot' => [
                    Tag::make()
                        ->props(['type' => '{{ {pending:"default",paid:"warning",confirmed:"info",preparing:"primary",delivering:"success",completed:"success",cancelled:"error"}[slotData.row.status] }}'])
                        ->children('{{ {pending:"待支付",paid:"已支付",confirmed:"已确认",preparing:"制作中",delivering:"配送中",completed:"已完成",cancelled:"已取消"}[slotData.row.status] }}'),
                ]],
                ['key' => 'created_at', 'title' => '下单时间', 'width' => 180],
                ['key' => 'actions', 'title' => '操作', 'width' => 250, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->type('primary')
                            ->if('slotData.row.status === "paid"')
                            ->on('click',
                                FetchAction::make('/api/merchant/restaurant/orders/{{ slotData.row.id }}/confirm')
                                    ->post()
                                    ->then([CallAction::make('$message.success', ['已确认']), CallAction::make('loadData')])
                            )->text('确认'),
                        Button::make()->size('small')->type('warning')
                            ->if('slotData.row.status === "confirmed"')
                            ->on('click',
                                FetchAction::make('/api/merchant/restaurant/orders/{{ slotData.row.id }}/preparing')
                                    ->post()
                                    ->then([CallAction::make('$message.success', ['开始制作']), CallAction::make('loadData')])
                            )->text('制作'),
                        Button::make()->size('small')->type('info')
                            ->if('slotData.row.status === "preparing"')
                            ->on('click',
                                FetchAction::make('/api/merchant/restaurant/orders/{{ slotData.row.id }}/delivering')
                                    ->post()
                                    ->then([CallAction::make('$message.success', ['开始配送']), CallAction::make('loadData')])
                            )->text('配送'),
                        Button::make()->size('small')->type('success')
                            ->if('slotData.row.status === "delivering"')
                            ->on('click',
                                FetchAction::make('/api/merchant/restaurant/orders/{{ slotData.row.id }}/complete')
                                    ->post()
                                    ->then([CallAction::make('$message.success', ['订单完成']), CallAction::make('loadData')])
                            )->text('完成'),
                    ]),
                ]],
            ])
            ->scrollX(1400)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '订单号/联系人/电话', 'clearable' => true])],
                ['餐厅', 'restaurant_id', Select::make()->props([
                    'placeholder' => '选择餐厅',
                    'clearable' => true,
                    'options' => $restaurantOptions,
                ])],
                ['状态', 'status', Select::make()->props([
                    'placeholder' => '选择状态',
                    'clearable' => true,
                    'options' => $statusOptions,
                ])],
            ]);

        return success($schema->build());
    }
}
