<?php

namespace App\Http\Requests;

use App\Enums\ClaimStatus;
use App\Models\Claim;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validates the optional `status` filter of the officer claim list.
 */
class ListClaimsRequest extends FormRequest
{
    /**
     * Officers only.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', Claim::class) ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(ClaimStatus::class)],
        ];
    }
}
