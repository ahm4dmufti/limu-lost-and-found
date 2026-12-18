<?php

namespace App\Actions\Fortify;

use App\Models\User;
use App\Services\AccountService;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Web registration through Fortify. Uses the same rules and creation logic as the API (FR-01).
 */
class CreateNewUser implements CreatesNewUsers
{
    public function __construct(private AccountService $accounts) {}

    /**
     * Validate and create a newly registered member.
     *
     * @param  array<string, string>  $input
     *
     * @throws ValidationException
     */
    public function create(array $input): User
    {
        $validated = Validator::make($input, $this->accounts->registrationRules())->validate();

        return $this->accounts->register($validated);
    }
}
