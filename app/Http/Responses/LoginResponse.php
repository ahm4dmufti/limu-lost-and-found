<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

/**
 * Where a user lands after a web login: members go to `/`, officers to `/officer`.
 */
class LoginResponse implements LoginResponseContract
{
    /**
     * Create an HTTP response that represents the object.
     *
     * @param  Request  $request
     */
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        $home = $request->user()->role->homePath();

        return $request->wantsJson()
            ? new JsonResponse(['two_factor' => false, 'redirect' => $home])
            : redirect()->intended($home);
    }
}
