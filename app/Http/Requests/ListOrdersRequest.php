<?php

namespace App\Http\Requests;

use App\Support\MobileNumber;
use Illuminate\Foundation\Http\FormRequest;

class ListOrdersRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('getMobile')) {
            $this->merge(['getMobile' => MobileNumber::normalize($this->input('getMobile'))]);
        }
    }

    public function rules(): array
    {
        return [
            'getMobile' => ['sometimes', 'required', 'string', MobileNumber::PATTERN],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
