<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * API registration, login (Sanctum tokens), logout and current user.
 */
class AuthController extends Controller
{
    public function __construct(private AccountService $accounts) {}

    /**
     * Register a member account and send the verification email (FR-01).
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->accounts->register($request->validated());
        $this->accounts->sendVerification($user);

        return response()->json([
            'message' => 'Registered. Please verify your email address before logging in.',
            'user' => new UserResource($user),
        ], 201);
    }

    /**
     * Exchange credentials for an API token. 403 when the email is not verified.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        [$user, $token] = $this->accounts->login(
            $request->validated('email'),
            $request->validated('password'),
            $request->validated('device_name') ?? 'api',
        );

        return response()->json([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user),
        ]);
    }

    /**
     * Revoke the token used for this request.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    /**
     * The authenticated user.
     */
    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }
}
