<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Models\Sensor;

class StoreSensorRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
         return $this->user()->can('create', Sensor::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
         return [
            'sensor_uid' => [
                'required', 'string', 'max:100',
                Rule::unique('sensors')->where('tenant_id', app('tenant')->id),
            ],
            'name'                  => ['required', 'string', 'max:255'],
            'location'              => ['nullable', 'string', 'max:255'],
            'unit'                  => ['nullable', 'string', 'max:10'],
            'offline_after_minutes' => ['nullable', 'integer', 'min:1', 'max:1440'],
        ];
    }
}
