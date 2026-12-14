<?php

namespace App\Http\Controllers;

use App\Http\Requests\ListOrdersRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\OrderResource;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    public function store(StoreOrderRequest $request): JsonResponse
    {
        $order = DB::transaction(function () use ($request): Order {
            $customer = Customer::query()->lockForUpdate()->firstOrCreate(
                ['mobile' => $request->validated('getMobile')],
                ['name' => $request->validated('getName')],
            );

            return $customer->orders()->create($request->orderAttributes())->setRelation('customer', $customer);
        }, attempts: 3);

        Log::channel('orders')->info('order.created', [
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'source' => 'orders_api',
        ]);

        return (new OrderResource($order))->response()->setStatusCode(201);
    }

    public function index(ListOrdersRequest $request): AnonymousResourceCollection
    {
        $orders = Order::query()->with('customer')->latest('id');

        if ($mobile = $request->validated('getMobile')) {
            $orders->whereRelation('customer', 'mobile', $mobile);
        }

        return OrderResource::collection($orders->paginate(25)->withQueryString());
    }
}
