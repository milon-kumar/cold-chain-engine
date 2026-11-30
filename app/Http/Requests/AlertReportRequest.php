<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\Alert;
use Illuminate\Validation\Rule;

class AlertReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('viewAny', Alert::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'from'      => ['nullable', 'date'],
            'to'        => ['nullable', 'date', 'after_or_equal:from'],
            'sensor_id' => ['nullable', 'integer'],
            'state'     => ['nullable', Rule::in(['ALERTING', 'RESOLVED'])],
            'per_page'  => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
