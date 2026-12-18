<?php

namespace App\Services;

use App\Enums\MemberType;
use App\Enums\Role;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use App\Notifications\ApiVerifyEmail;
use App\Rules\LiuEmail;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Registration and API token handling, shared by the web (Fortify) and API entry points.
 */
class AccountService
{
    /**
     * Validation rules for self-registration (FR-01).
     *
     * `role` is intentionally absent: it is never read from input.
     *
     * @return array<string, array<int, mixed>>
     */
    public function registrationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            // FR-01: university email only.
            'email' => ['required', 'string', 'email', 'max:255', new LiuEmail, Rule::unique(User::class)],
            'member_type' => ['required', Rule::enum(MemberType::class)],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ];
    }

    /**
     * Create a member account from already validated input.
     *
     * Sends no email: Fortify fires the Registered event itself on the web,
     * and the API controller calls sendVerification() explicitly.
     *
     * @param  array{name: string, email: string, member_type: string, password: string}  $data
     */
    public function register(array $data): User
    {
        $user = new User([
            'name' => $data['name'],
            'email' => Str::lower($data['email']),
            'password' => $data['password'],
        ]);

        // FR-01: new users are always members, whatever the request says.
        $user->role = Role::Member;
        $user->member_type = MemberType::from($data['member_type']);
        $user->save();

        return $user;
    }

    /**
     * Email the API verification link (signed GET /api/email/verify/{id}/{hash}) to a newly registered user.
     */
    public function sendVerification(User $user): void
    {
        $user->notify(new ApiVerifyEmail);
    }

    /**
     * Verify an email address from the link in the registration email (FR-01).
     *
     * Safe to call twice: an already verified user is returned unchanged.
     *
     * @throws BusinessRuleException When the hash does not match the user's email address.
     */
    public function verifyEmail(int $id, string $hash): User
    {
        $user = User::findOrFail($id);

        if (! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            throw new BusinessRuleException('This verification link is not valid.', 403);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return $user;
    }

    /**
     * Check credentials and issue a Sanctum token.
     *
     * @return array{0: User, 1: string} The user and the plain-text token.
     *
     * @throws BusinessRuleException When the email address is not verified yet.
     * @throws AuthenticationException When the credentials are wrong.
     */
    public function login(string $email, string $password, string $deviceName): array
    {
        $user = User::where('email', Str::lower($email))->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw new AuthenticationException('Invalid email or password.');
        }

        // Email verification is required before any access.
        if (! $user->hasVerifiedEmail()) {
            throw new BusinessRuleException('Please verify your email address before logging in.', 403);
        }

        return [$user, $user->createToken($deviceName)->plainTextToken];
    }
}
