<?php

namespace App\Http\Requests;

use App\Models\AlertRule;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAlertRuleRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('update', AlertRule::findOrFail($this->route('id')));
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'condition' => ['sometimes', Rule::in(['>', '<'])],
            'threshold' => ['sometimes', 'numeric'],
            'duration_minutes' => ['sometimes', 'integer', 'min:0', 'max:10080'],
        ];
    }
}
