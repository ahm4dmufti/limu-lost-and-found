<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Services\AccountService;
use Illuminate\Http\JsonResponse;

/**
 * Confirms an email address from the signed link sent at API registration.
 */
class VerifyEmailController extends Controller
{
    /**
     * Mark the user as verified. The `signed` middleware has already checked the signature.
     */
    public function __invoke(AccountService $accounts, int $id, string $hash): JsonResponse
    {
        $user = $accounts->verifyEmail($id, $hash);

        return response()->json([
            'message' => 'Email verified. You can now log in.',
            'user' => new UserResource($user),
        ]);
    }
}
