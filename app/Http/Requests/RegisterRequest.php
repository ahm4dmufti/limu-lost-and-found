<?php

namespace App\Http\Requests;

use App\Services\AccountService;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates API self-registration (FR-01).
 */
class RegisterRequest extends FormRequest
{
    /**
     * Registration is open to guests.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(AccountService $accounts): array
    {
        return $accounts->registrationRules();
    }
}
