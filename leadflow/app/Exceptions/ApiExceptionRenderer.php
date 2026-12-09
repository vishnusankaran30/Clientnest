<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * One error shape for everything under /api:
 *   {"message": "..."}                       most errors
 *   {"message": "...", "errors": {...}}      validation (422)
 * Messages are fixed, so class names, SQL and stack traces never leak.
 */
class ApiExceptionRenderer
{
    private const MESSAGES = [
        401 => 'Unauthenticated.',
        403 => 'You are not allowed to do this.',
        404 => 'Resource not found.',
        405 => 'Method not allowed.',
        429 => 'Too many requests.',
    ];

    public function __invoke(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*') || $e instanceof ValidationException) {
            return null; // let Laravel handle it (its validation format already matches)
        }

        $status = match (true) {
            $e instanceof AuthenticationException => 401,
            $e instanceof HttpExceptionInterface => $e->getStatusCode(),
            default => 500,
        };

        // Headers such as Retry-After are kept.
        $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

        return response()->json(
            ['message' => self::MESSAGES[$status] ?? ($status >= 500 ? 'Server error.' : 'Request failed.')],
            $status,
            $headers,
        );
    }
}
