<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class HandleIdempotencyKey
{
    public const ATTRIBUTE = 'idempotency_key';

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || preg_match('/\A[A-Za-z0-9._:-]{1,128}\z/', $key) !== 1) {
            throw ValidationException::withMessages([
                'idempotency_key' => 'An Idempotency-Key of 1–128 characters is required.',
            ]);
        }

        $request->attributes->set(self::ATTRIBUTE, $key);

        return $next($request);
    }
}
