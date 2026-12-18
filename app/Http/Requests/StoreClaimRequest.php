<?php

namespace App\Http\Requests;

use App\Models\Report;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates a claim on a found item (FR-09).
 */
class StoreClaimRequest extends FormRequest
{
    /**
     * Members only, and not on their own report.
     */
    public function authorize(): bool
    {
        /** @var Report $report */
        $report = $this->route('report');

        return $this->user()?->can('claim', $report) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:2000'],
            'lost_location' => ['required', 'string', 'max:100'],
            'lost_date' => ['required', 'date', 'before_or_equal:today'],
        ];
    }
}
