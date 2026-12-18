<?php

namespace App\Http\Requests;

use App\Models\Claim;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the hand-over of an item (FR-12).
 */
class ReturnClaimRequest extends FormRequest
{
    /**
     * Officers only.
     */
    public function authorize(): bool
    {
        /** @var Claim $claim */
        $claim = $this->route('claim');

        return $this->user()?->can('return', $claim) ?? false;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            // FR-12: the officer must confirm the claimant's ID was checked.
            'id_checked' => ['required', 'accepted'],
        ];
    }
}
