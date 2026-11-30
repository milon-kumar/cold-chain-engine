<?php

namespace App\Http\Requests;

use App\Models\AlertRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAlertRuleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create', AlertRule::class);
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
                'required', 'integer',
                Rule::exists('sensors', 'id')->where('tenant_id', app('tenant')->id),
            ],
            'condition'        => ['required', Rule::in(['>', '<'])],
            'threshold'        => ['required', 'numeric'],
            'duration_minutes' => ['required', 'integer', 'min:0', 'max:10080'],
        ];
    }
}
