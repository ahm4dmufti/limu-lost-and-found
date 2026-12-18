<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * Thrown by services when an action is not allowed in the current state
 * (for example editing a report that is already in custody).
 *
 * Rendered as `{"message": "..."}`, HTTP 409 by default, so API clients get a
 * consistent error shape. Authorization failures stay 403, validation 422.
 */
class BusinessRuleException extends RuntimeException
{
    /**
     * @param  string  $message  Human-readable reason shown to the client.
     * @param  int  $status  HTTP status to answer with.
     */
    public function __construct(string $message, public readonly int $status = 409)
    {
        parent::__construct($message);
    }

    /**
     * Render the exception as an HTTP response.
     */
    public function render(Request $request): JsonResponse|Response
    {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json(['message' => $this->getMessage()], $this->status);
        }

        return response($this->getMessage(), $this->status);
    }
}
