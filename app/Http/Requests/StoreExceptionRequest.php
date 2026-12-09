<?php

namespace App\Http\Requests;

use App\Enums\ExceptionSeverity;
use App\Enums\ExceptionType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreExceptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ExceptionType::class)],
            'severity' => ['required', Rule::enum(ExceptionSeverity::class)],
            'description' => ['required', 'string', 'max:2000'],
            'detected_at' => ['nullable', 'date'],
            'estimated_arrival' => ['nullable', 'date'],
        ];
    }
}
