<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReadingRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
         return [
            'sensor_id' => [
                'required', 'string', 'max:100',
                Rule::exists('sensors', 'sensor_uid')->where('tenant_id', app('tenant')->id),
            ],
            'value'     => ['required', 'numeric', 'between:-100,1000'],
            'timestamp' => ['required', 'date', 'before_or_equal:' . now()->addMinutes(5)->toDateTimeString()],
        ];
    }
}
