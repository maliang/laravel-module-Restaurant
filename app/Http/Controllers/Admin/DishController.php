<?php

namespace Modules\Restaurant\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;
use Lartrix\Controllers\CrudController;
use Lartrix\Schema\Components\NaiveUI\{Input, Select, SwitchC, Button, Space, Popconfirm, InputNumber, Tag};
use Lartrix\Schema\Components\Business\{CrudPage, OptForm};
use Lartrix\Schema\Actions\{SetAction, CallAction, FetchAction};
use Modules\Restaurant\Models\Dish;
use Modules\Restaurant\Models\Restaurant;
use Modules\Restaurant\Models\DishCategory;

class DishController extends CrudController
{
    protected function getModelClass(): string
    {
        return Dish::class;
    }

    protected function getResourceName(): string
    {
        return '菜品';
    }

    protected function getDefaultOrder(): array
    {
        return ['sort' => 'asc', 'id' => 'desc'];
    }

    protected function getListWith(): array
    {
        return ['restaurant', 'category'];
    }

    protected function applySearch(Builder $query, Request $request): void
    {
        if ($request->filled('restaurant_id')) {
            $query->where('restaurant_id', $request->input('restaurant_id'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->input('category_id'));
        }

        if ($request->filled('keyword')) {
            $query->where('name', 'like', "%{$request->input('keyword')}%");
        }

        if ($request->filled('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }
    }

    protected function getStoreRules(): array
    {
        return [
            'restaurant_id' => 'required|exists:restaurants,id',
            'category_id' => 'nullable|exists:restaurant_dish_categories,id',
            'name' => 'required|string|max:200',
            'slug' => 'required|string|max:200',
            'description' => 'nullable|string',
            'cover' => 'nullable|string',
            'images' => 'nullable|array',
            'price' => 'required|numeric|min:0',
            'original_price' => 'nullable|numeric|min:0',
            'specs' => 'nullable|array',
            'attributes' => 'nullable|array',
            'stock' => 'integer|min:0',
            'sort' => 'integer|min:0',
            'is_active' => 'boolean',
            'is_recommend' => 'boolean',
            'is_new' => 'boolean',
        ];
    }

    protected function getUpdateRules(int $id): array
    {
        return $this->getStoreRules();
    }

    protected function getRestaurantOptions(): array
    {
        return Restaurant::platform()->active()->ordered()
            ->get(['id', 'name'])
            ->map(fn($r) => ['label' => $r->name, 'value' => $r->id])
            ->toArray();
    }

    protected function listUi(): array
    {
        $restaurantOptions = $this->getRestaurantOptions();

        $form = OptForm::make('formData')
            ->labelWidth(80)
            ->fields([
                ['餐厅', 'restaurant_id', Select::make()->props([
                    'placeholder' => '请选择餐厅',
                    'options' => $restaurantOptions,
                ])],
                ['名称', 'name', Input::make()->props(['placeholder' => '请输入菜品名称'])],
                ['标识', 'slug', Input::make()->props(['placeholder' => 'URL标识'])],
                ['价格', 'price', InputNumber::make()->props(['min' => 0, 'precision' => 2])],
                ['原价', 'original_price', InputNumber::make()->props(['min' => 0, 'precision' => 2])],
                ['库存', 'stock', InputNumber::make()->props(['min' => 0]), 999],
                ['封面图', 'cover', Input::make()->props(['placeholder' => '封面图URL'])],
                ['描述', 'description', Input::make()->props(['type' => 'textarea', 'rows' => 3])],
                ['排序', 'sort', InputNumber::make()->props(['min' => 0]), 0],
                ['启用', 'is_active', SwitchC::make(), true],
                ['推荐', 'is_recommend', SwitchC::make(), false],
                ['新品', 'is_new', SwitchC::make(), false],
            ])
            ->buttons([
                Button::make()->on('click', SetAction::make('formVisible', false))->text('取消'),
                Button::make()->type('primary')->on('click', ['call' => 'handleSubmit'])->text('确定'),
            ]);

        $schema = CrudPage::make('菜品管理')
            ->apiPrefix('/api/admin/restaurant/dishes')
            ->columns([
                ['key' => 'id', 'title' => 'ID', 'width' => 80],
                ['key' => 'restaurant.name', 'title' => '餐厅', 'width' => 150],
                ['key' => 'category.name', 'title' => '分类', 'width' => 100],
                ['key' => 'name', 'title' => '菜品', 'width' => 150],
                ['key' => 'price', 'title' => '价格', 'width' => 100, 'slot' => [
                    Tag::make()->props(['type' => 'warning'])->children('¥{{ slotData.row.price }}'),
                ]],
                ['key' => 'stock', 'title' => '库存', 'width' => 80],
                ['key' => 'sales_count', 'title' => '销量', 'width' => 80],
                ['key' => 'is_recommend', 'title' => '推荐', 'width' => 80, 'slot' => [
                    Tag::make()
                        ->props(['type' => '{{ slotData.row.is_recommend ? "success" : "default" }}'])
                        ->children('{{ slotData.row.is_recommend ? "是" : "否" }}'),
                ]],
                ['key' => 'is_active', 'title' => '状态', 'width' => 80, 'slot' => [
                    SwitchC::make()
                        ->props(['value' => '{{ slotData.row.is_active }}'])
                        ->on('update:value',
                            FetchAction::make('/api/admin/restaurant/dishes/{{ slotData.row.id }}')
                                ->put()
                                ->body(['is_active' => '{{ $event }}'])
                                ->then([CallAction::make('loadData')])
                        ),
                ]],
                ['key' => 'actions', 'title' => '操作', 'width' => 150, 'fixed' => 'right', 'slot' => [
                    Space::make()->children([
                        Button::make()->size('small')->on('click', [
                            SetAction::make('formData', '{{ slotData.row }}'),
                            SetAction::make('editingId', '{{ slotData.row.id }}'),
                            SetAction::make('formVisible', true),
                        ])->text('编辑'),
                        Popconfirm::make()->props(['positive-text' => '确定', 'negative-text' => '取消'])
                            ->on('positive-click',
                                FetchAction::make('/api/admin/restaurant/dishes/{{ slotData.row.id }}')
                                    ->delete()
                                    ->then([CallAction::make('$message.success', ['删除成功']), CallAction::make('loadData')])
                            )
                            ->children([
                                Button::make()->size('small')->type('error')->text('删除'),
                            ]),
                    ]),
                ]],
            ])
            ->scrollX(1200)
            ->search([
                ['餐厅', 'restaurant_id', Select::make()->props([
                    'placeholder' => '选择餐厅',
                    'clearable' => true,
                    'options' => $restaurantOptions,
                ])],
                ['关键词', 'keyword', Input::make()->props(['placeholder' => '菜品名称', 'clearable' => true])],
            ])
            ->toolbarLeft([
                Button::make()->type('primary')->on('click', [
                    SetAction::make('formData', $form->getDefaultData()),
                    SetAction::make('editingId', null),
                    SetAction::make('formVisible', true),
                ])->text('新增菜品'),
            ])
            ->data([
                'formData' => $form->getDefaultData(),
                'editingId' => null,
            ])
            ->methods([
                'handleSubmit' => [
                    ['if' => 'editingId', 'then' => [
                        FetchAction::make('/api/admin/restaurant/dishes/{{ editingId }}')
                            ->put()
                            ->body('{{ formData }}')
                            ->then([
                                CallAction::make('$message.success', ['更新成功']),
                                SetAction::make('formVisible', false),
                                CallAction::make('loadData'),
                            ]),
                    ], 'else' => [
                        FetchAction::make('/api/admin/restaurant/dishes')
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
            ->modal('form', '{{ editingId ? "编辑菜品" : "新增菜品" }}', $form);

        return success($schema->build());
    }
}
