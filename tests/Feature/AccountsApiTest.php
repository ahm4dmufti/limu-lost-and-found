<?php

use App\Enums\Role;
use App\Models\User;
use App\Notifications\ApiVerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

function registrationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Sara Test',
        'email' => 'sara@limu.edu.ly',
        'member_type' => 'student',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ], $overrides);
}

it('registers a member with a university email and sends a verification link (FR-01)', function () {
    Notification::fake();

    $this->postJson('/api/register', registrationPayload())
        ->assertCreated()
        ->assertJsonPath('user.role', 'member');

    $user = User::where('email', 'sara@limu.edu.ly')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, ApiVerifyEmail::class);
});

it('rejects emails outside the university domain (FR-01)', function (string $email) {
    $this->postJson('/api/register', registrationPayload(['email' => $email]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('email');
})->with(['gmail' => 'sara@gmail.com', 'look-alike' => 'sara@limu.edu.ly.evil.com', 'sub-domain' => 'sara@mail.limu.edu.ly']);

it('requires a member type', function () {
    $this->postJson('/api/register', registrationPayload(['member_type' => null]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('member_type');
});

it('never lets a registration choose the officer role (FR-01)', function () {
    $this->postJson('/api/register', registrationPayload(['role' => 'officer']))->assertCreated();

    expect(User::firstWhere('email', 'sara@limu.edu.ly')->role)->toBe(Role::Member);
});

it('registers through the web Fortify action with the same rules', function () {
    $this->post('/register', registrationPayload(['email' => 'sara@gmail.com']))
        ->assertSessionHasErrors('email');

    $this->post('/register', registrationPayload())->assertRedirect('/');

    expect(User::firstWhere('email', 'sara@limu.edu.ly')->role)->toBe(Role::Member);
});

it('issues a token to a verified user', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertOk()
        ->assertJsonStructure(['token', 'token_type', 'user']);
});

it('refuses login with 403 until the email is verified', function () {
    $user = User::factory()->unverified()->create();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])
        ->assertForbidden();
});

it('refuses wrong credentials with 401', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong-password'])
        ->assertUnauthorized();
});

it('returns the current user and logs out by revoking the token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->getJson('/api/me')->assertOk()->assertJsonPath('data.email', $user->email);

    $this->withToken($token)->postJson('/api/logout')->assertOk();
    expect($user->tokens()->count())->toBe(0);
});

it('sends members to / and officers to /officer after web login', function () {
    $member = User::factory()->create();
    $officer = User::factory()->officer()->create();

    $this->post('/login', ['email' => $member->email, 'password' => 'password'])->assertRedirect('/');
    $this->post('/logout');
    $this->post('/login', ['email' => $officer->email, 'password' => 'password'])->assertRedirect('/officer');
});

it('keeps officer routes closed to members with 403', function () {
    $this->actingAs(User::factory()->create(), 'sanctum')
        ->getJson('/api/officer/dashboard')
        ->assertForbidden();
});

it('requires authentication with 401 JSON', function () {
    $this->getJson('/api/me')->assertUnauthorized()->assertJsonStructure(['message']);
});

it('verifies an email from the signed API link without a login session', function () {
    $user = User::factory()->unverified()->create();
    $url = URL::temporarySignedRoute('api.verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->getJson($url)->assertOk()->assertJsonPath('user.email', $user->email);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'password'])->assertOk();
});

it('puts the API verification link in the registration email', function () {
    Notification::fake();

    $this->postJson('/api/register', registrationPayload())->assertCreated();

    $user = User::firstWhere('email', 'sara@limu.edu.ly');
    Notification::assertSentTo($user, ApiVerifyEmail::class, function (ApiVerifyEmail $notification) use ($user) {
        $url = $notification->toMail($user)->actionUrl;

        return str_contains($url, '/api/email/verify/'.$user->id.'/'.sha1($user->email)) && str_contains($url, 'signature=');
    });
});

it('refuses unsigned, tampered or wrong-hash verification links', function () {
    $user = User::factory()->unverified()->create();

    $this->getJson("/api/email/verify/{$user->id}/".sha1($user->email))->assertForbidden();

    $signed = URL::temporarySignedRoute('api.verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->getJson($signed.'x')->assertForbidden();

    $wrongHash = URL::temporarySignedRoute('api.verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1('someone@else.com')]);
    $this->getJson($wrongHash)->assertForbidden()->assertJsonPath('message', 'This verification link is not valid.');

    $expired = URL::temporarySignedRoute('api.verification.verify', now()->subMinute(), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->getJson($expired)->assertForbidden();

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

it('answers 404 JSON for an unknown user and is harmless when verified twice', function () {
    $signed = URL::temporarySignedRoute('api.verification.verify', now()->addHour(), ['id' => 99999, 'hash' => sha1('x')]);
    $this->getJson($signed)->assertNotFound();

    $user = User::factory()->create();
    $url = URL::temporarySignedRoute('api.verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
    $this->getJson($url)->assertOk();
});

it('shows the placeholder login, register and verify-email screens', function () {
    $this->get('/login')->assertOk()->assertSee('Log in');
    $this->get('/register')->assertOk()->assertSee('@limu.edu.ly');

    $this->actingAs(User::factory()->unverified()->create())->get('/email/verify')->assertOk()->assertSee('Verify your email');
});

it('serves the officer placeholder only to verified officers (no 404 after login)', function () {
    $this->get('/officer')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/officer')->assertForbidden();
    $this->actingAs(User::factory()->officer()->create())->get('/officer')->assertOk()->assertSee('Officer dashboard');
});
