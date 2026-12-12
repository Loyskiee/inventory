<?php

namespace App\Http\Requests;

use App\Enums\MovementType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInventoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('user_id', $this->user()->id)],
            'type' => ['required', Rule::enum(MovementType::class)->except(MovementType::Initial)],
            'quantity' => ['required_unless:type,adjustment', 'nullable', 'integer', 'min:1', 'max:2147483647'],
            'reason' => ['required', 'string', 'max:1000'],
            'corrected_quantity' => ['required_if:type,adjustment', 'nullable', 'integer', 'min:0', 'max:2147483647'],
        ];
    }
}
