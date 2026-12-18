<?php

namespace App\Http\Requests;

use App\Enums\ReportType;
use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates a new lost/found report (FR-03, FR-04).
 */
class StoreReportRequest extends FormRequest
{
    /**
     * Only members may file reports.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', Report::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ReportType::class)],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'description' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:100'],
            // FR-03: the date cannot be in the future.
            'event_date' => ['required', 'date', 'before_or_equal:today'],
            // FR-03: optional photo, jpg/png up to 5 MB.
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            // FR-04: found items must carry details only the real owner can describe.
            'hidden_details' => [
                Rule::requiredIf($this->input('type') === ReportType::Found->value),
                'nullable', 'string', 'max:2000',
            ],
        ];
    }
}
