<?php

namespace App\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * The verification email for accounts registered through the API.
 *
 * Same mail as Laravel's default, but the button points at the signed
 * GET /api/email/verify/{id}/{hash} route, which needs no login session.
 */
class ApiVerifyEmail extends VerifyEmail
{
    /**
     * Build the signed API verification URL.
     *
     * @param  mixed  $notifiable
     */
    protected function verificationUrl($notifiable): string
    {
        return URL::temporarySignedRoute(
            'api.verification.verify',
            Carbon::now()->addMinutes((int) config('auth.verification.expire', 60)),
            [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ],
        );
    }
}
