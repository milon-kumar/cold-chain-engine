<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use App\Models\WebhookDelivery;
use Illuminate\Validation\Rule;

class WebhookDeliveryReportRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
         return $this->user()->can('viewAny', WebhookDelivery::class);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'endpoint_id' => ['nullable', 'integer'],
            'status'      => ['nullable', Rule::in(['pending', 'success', 'failed'])],
            'event_type'  => ['nullable', Rule::in(['alert.triggered', 'alert.resolved', 'sensor.offline'])],
            'from'        => ['nullable', 'date'],
            'to'          => ['nullable', 'date', 'after_or_equal:from'],
            'per_page'    => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
