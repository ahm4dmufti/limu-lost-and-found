<?php

namespace App\Http\Requests;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates an edit of a report (FR-05). The type cannot be changed.
 */
class UpdateReportRequest extends FormRequest
{
    /**
     * Only the owner may edit.
     */
    public function authorize(): bool
    {
        /** @var Report $report */
        $report = $this->route('report');

        return $this->user()?->can('update', $report) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        /** @var Report $report */
        $report = $this->route('report');

        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'description' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:100'],
            'event_date' => ['required', 'date', 'before_or_equal:today'],
            'photo' => ['nullable', 'file', 'mimes:jpg,jpeg,png', 'max:5120'],
            // FR-04: found reports always keep their hidden details.
            'hidden_details' => [
                Rule::requiredIf($report->type->requiresHiddenDetails()),
                'nullable', 'string', 'max:2000',
            ],
        ];
    }
}
