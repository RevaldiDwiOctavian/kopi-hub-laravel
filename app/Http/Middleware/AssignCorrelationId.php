<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AssignCorrelationId
{
    public const HEADER = 'X-Correlation-Id';

    public const ATTRIBUTE = 'correlation_id';

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $id = $request->header(self::HEADER);
        $id = is_string($id) && Str::isUuid($id) ? strtolower($id) : (string) Str::uuid();

        $request->attributes->set(self::ATTRIBUTE, $id);
        Context::add(self::ATTRIBUTE, $id);

        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }
}
