<?php

namespace App\Http\Requests;

use App\DepositStatus;
use App\Support\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['getMobile' => MobileNumber::normalize($this->input('getMobile'))]);

        if (is_int($this->input('getPeriod'))) {
            $this->merge(['getPeriod' => (string) $this->input('getPeriod')]);
        }

        if (is_bool($this->input('getExtraService'))) {
            $this->merge(['getExtraService' => $this->boolean('getExtraService') ? 'yes' : 'no']);
        }
    }

    public function rules(): array
    {
        $count = ['nullable', 'integer', 'min:1', 'max:4294967295'];

        return [
            'getName' => ['required', 'string', 'max:255'],
            'getMobile' => ['required', 'string', MobileNumber::PATTERN],
            'getSector' => ['required', 'string', 'max:255'],
            'getService' => ['required', 'string', 'max:255'],
            'getMealQuantity' => [...$count, 'required_without_all:getPeopleQuantity,getGuestsQuantity,getLambCount'],
            'getBenefitType' => ['required_with:getMealQuantity', 'nullable', 'string', 'max:255'],
            'getPeriod' => ['required_with:getMealQuantity', 'nullable', 'string', 'max:255'],
            'getPeopleQuantity' => [...$count, 'prohibits:getGuestsQuantity'],
            'getGuestsQuantity' => $count,
            'getMenuType' => ['required_with:getMealQuantity,getPeopleQuantity,getGuestsQuantity', 'nullable', 'string', 'max:5000'],
            'getLambCount' => $count,
            'getLambType' => ['required_with:getLambCount', 'nullable', 'string', 'max:255'],
            'getLambCookingMethod' => ['required_with:getLambCount', 'nullable', 'string', 'max:255'],
            'getMenuCategory' => ['required_with:getGuestsQuantity', 'nullable', 'string', 'max:5000'],
            'getExtraService' => ['required_with:getGuestsQuantity', 'nullable', 'string', 'max:255'],
            'deposit_status' => ['sometimes', 'required', Rule::enum(DepositStatus::class)],
        ];
    }

    public function orderAttributes(): array
    {
        $data = $this->validated();

        return [
            'sector' => $data['getSector'],
            'service' => $data['getService'],
            'deposit_status' => $data['deposit_status'] ?? DepositStatus::Pending,
            'benefit_type' => $data['getBenefitType'] ?? null,
            'daily_meal_count' => $data['getMealQuantity'] ?? null,
            'meal_period' => $data['getPeriod'] ?? null,
            'people_count' => $data['getPeopleQuantity'] ?? $data['getGuestsQuantity'] ?? null,
            'menu_type' => $data['getMenuType'] ?? null,
            'lamb_count' => $data['getLambCount'] ?? null,
            'lamb_type' => $data['getLambType'] ?? null,
            'lamb_cooking_method' => $data['getLambCookingMethod'] ?? null,
            'menu_category' => $data['getMenuCategory'] ?? null,
            'extra_service' => $data['getExtraService'] ?? null,
        ];
    }
}
