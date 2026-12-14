<?php

namespace App\Models;

use App\DepositStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'sector', 'service', 'benefit_type', 'daily_meal_count', 'meal_period', 'menu_type',
    'people_count', 'lamb_count', 'lamb_type', 'lamb_cooking_method', 'menu_category', 'extra_service', 'deposit_status',
])]
class Order extends Model
{
    /** @use HasFactory<\Database\Factories\OrderFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'daily_meal_count' => 'integer',
            'people_count' => 'integer',
            'lamb_count' => 'integer',
            'deposit_status' => DepositStatus::class,
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
}
