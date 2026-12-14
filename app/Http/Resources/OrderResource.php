<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'order_id' => $this->id,
            'customer' => $this->customer->only(['id', 'name', 'mobile']),
            ...$this->resource->only([
                'sector', 'service', 'benefit_type', 'daily_meal_count', 'meal_period',
                'menu_type', 'people_count', 'lamb_count', 'lamb_type', 'lamb_cooking_method',
                'menu_category', 'extra_service', 'deposit_status', 'created_at',
            ]),
        ];
    }
}
