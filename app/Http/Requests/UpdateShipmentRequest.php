<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateShipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'carrier_id' => ['sometimes', 'integer', 'exists:carriers,id'],
            'cargo_type' => ['sometimes', 'string', 'in:ELECTRONICS,PERISHABLE,TEXTILES,MACHINERY,GENERAL'],
            'weight' => ['sometimes', 'numeric', 'min:0.01'],
            'volume' => ['sometimes', 'numeric', 'min:0.01'],
            'expected_departure' => ['sometimes', 'date'],
            'expected_arrival' => ['sometimes', 'date', 'after:expected_departure'],
            'estimated_arrival' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
