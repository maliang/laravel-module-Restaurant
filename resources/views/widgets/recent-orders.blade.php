<div class="bg-white rounded-lg shadow p-4">
    <h3 class="text-lg font-semibold mb-4">{{ $title ?? '最近外卖' }}</h3>

    @if($orders->isEmpty())
    <p class="text-gray-500 text-center py-4">暂无外卖订单</p>
    @else
    <div class="space-y-3">
        @foreach($orders as $order)
        <a href="{{ route('restaurant.order.show', $order->order_no) }}" class="block p-3 border rounded-lg hover:bg-gray-50 transition">
            <div class="flex justify-between items-start">
                <div>
                    <h4 class="font-medium">{{ $order->restaurant->name }}</h4>
                    <p class="text-gray-500 text-sm">
                        {{ $order->items->count() }}件商品 · ¥{{ $order->total_amount }}
                    </p>
                    <p class="text-gray-400 text-xs mt-1">
                        {{ $order->created_at->format('m-d H:i') }}
                    </p>
                </div>
                <span class="text-xs px-2 py-1 rounded {{ [
                    'pending' => 'bg-gray-100 text-gray-700',
                    'paid' => 'bg-yellow-100 text-yellow-700',
                    'confirmed' => 'bg-blue-100 text-blue-700',
                    'preparing' => 'bg-purple-100 text-purple-700',
                    'delivering' => 'bg-green-100 text-green-700',
                    'completed' => 'bg-gray-100 text-gray-700',
                    'cancelled' => 'bg-red-100 text-red-700',
                ][$order->status] }}">
                    {{ [
                        'pending' => '待支付',
                        'paid' => '已支付',
                        'confirmed' => '已确认',
                        'preparing' => '制作中',
                        'delivering' => '配送中',
                        'completed' => '已完成',
                        'cancelled' => '已取消',
                    ][$order->status] }}
                </span>
            </div>
        </a>
        @endforeach
    </div>

    <a href="/member/restaurant-orders" class="block text-center text-blue-500 text-sm mt-4 hover:underline">
        查看全部订单
    </a>
    @endif
</div>
