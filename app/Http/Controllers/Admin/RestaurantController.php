<?php

namespace Modules\Restaurant\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, SwitchC, Button, Space, Popconfirm, InputNumber, Tag};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Restaurant\Models\Restaurant;

class RestaurantController extends CrudController
{
    protected function getModelClass(): string
    {
        return Restaurant::class;
    }

    protected function getResourceName(): string
    {
        return '餐厅';
    }

    protected function getDefaultOrder(): array
    {
        return ['sort' => 'asc', 'id' => 'desc'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        $query->whereNull('merchant_id');

        if ($request->filled('keyword')) {
            $query->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->input('keyword')}%")
                    ->orWhere('address', 'like', "%{$request->input('keyword')}%");
            });
        }

        if ($request->filled('city')) {
            $query->where('city', $request->input('city'));
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if ($request->filled('is_open')) {
            $query->where('is_open', $request->boolean('is_open'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'name' => 'required|string|max:200',
            'slug' => 'required|string|max:200|unique:restaurants,slug',
            'logo' => 'nullable|string',
            'cover' => 'nullable|string',
            'description' => 'nullable|string',
            'categories' => 'nullable|array',
            'province' => 'nullable|string|max:50',
            'city' => 'nullable|string|max:50',
            'district' => 'nullable|string|max:50',
            'address' => 'nullable|string|max:500',
            'phone' => 'nullable|string|max:50',
            'business_hours' => 'nullable|string|max:100',
            'delivery_fee' => 'numeric|min:0',
            'min_order_amount' => 'numeric|min:0',
            'delivery_time' => 'integer|min:0',
            'sort' => 'integer|min:0',
            'is_active' => 'boolean',
            'is_open' => 'boolean',
            'is_recommend' => 'boolean',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        $rules = $this->getStoreRules();
        $rules['slug'] = "required|string|max:200|unique:restaurants,slug,{$id}";
        return $rules;
    }

    protected function listUi(): array
    {
        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['名称', 'name', Input::make()->props(['placeholder' => '请输入餐厅名称'])],
                ['标识', 'slug', Input::make()->props(['placeholder' => 'URL标识'])],
                ['省份', 'province', Input::make()->props(['placeholder' => '省份'])],
                ['城市', 'city', Input::make()->props(['placeholder' => '城市'])],
                ['区县', 'district', Input::make()->props(['placeholder' => '区县'])],
                ['地址', 'address', Input::make()->props(['placeholder' => '详细地址'])],
                ['电话', 'phone', Input::make()->props(['placeholder' => '联系电话'])],
                ['营业时间', 'business_hours', Input::make()->props(['placeholder' => '如 09:00-22:00'])],
                ['配送费', 'delivery_fee', InputNumber::make()->props(['min' => 0, 'precision' => 2]), 0],
                ['起送金额', 'min_order_amount', InputNumber::make()->props(['min' => 0, 'precision' => 2]), 0],
                ['配送时间', 'delivery_time', InputNumber::make()->props(['min' => 0]), 30],
                ['Logo', 'logo', Input::make()->props(['placeholder' => 'Logo URL'])],
                ['封面图', 'cover', Input::make()->props(['placeholder' => '封面图URL'])],
                ['描述', 'description', Input::make()->props(['type' => 'textarea', 'rows' => 3])],
                ['排序', 'sort', InputNumber::make()->props(['min' => 0]), 0],
                ['启用', 'is_active', SwitchC::make(), true],
                ['营业', 'is_open', SwitchC::make(), true],
                ['推荐', 'is_recommend', SwitchC::make(), false],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('餐厅管理')
            ->apiPrefix('/api/admin/restaurant/restaurants')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'name', 'title' => '名称', 'width' => 180],
                ['key' => 'city', 'title' => '城市', 'width' => 100],
                ['key' => 'delivery_fee', 'title' => '配送费', 'width' => 80, 'slot' => [
                    Tag::make()->children('¥{{ slotData.row.delivery_fee }}'),
                ]],
                ['key' => 'min_order_amount', 'title' => '起送', 'width' => 80, 'slot' => [
                    Tag::make()->props(['type' => 'warning'])->children('¥{{ slotData.row.min_order_amount }}'),
                ]],
                ['key' => 'rating', 'title' => '评分', 'width' => 80],
                ['key' => 'monthly_sales', 'title' => '月销', 'width' => 80],
                ['key' => 'is_open', 'title' => '营业', 'width' => 80, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_open }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/restaurant/restaurants/{{ slotData.row.id }}')
                                ->put()
                                ->body(['is_open' => '{{ $event }}'])
                                ->then([CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'is_active', 'title' => '状态', 'width' => 80, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_active }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/restaurant/restaurants/{{ slotData.row.id }}')
                                ->put()
                                ->body(['is_active' => '{{ $event }}'])
                                ->then([CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'actions', 'title' => '操作', 'width' => 200, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Button::make()->size('small')->type('info')->on('click', [
                            ['call' => 'navigateTo', 'args' => ['/admin/restaurant/restaurants/{{ slotData.row.id }}/dishes']],
                        ])->text('菜品'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/restaurant/restaurants/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1300)
            ->search([
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '餐厅名称/地址', 'clearable' => true])],
                ['城市', 'city', Input::make()->props(['placeholder' => '城市', 'clearable' => true])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增餐厅'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/restaurant/restaurants/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/restaurant/restaurants')
                            ->post()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['创建成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ]],
                ],
            ])
            ->modal('form', '{{ editingId ? "编辑餐厅" : "新增餐厅" }}', $form);

        return success($schema->build());
    }
}
