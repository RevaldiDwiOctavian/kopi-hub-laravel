<?php

namespace App\Http\Middleware;

use App\Domains\Ordering\GuestTableSessions;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveGuestTableSession
{
    public const ATTRIBUTE = 'guest_table_session';

    public function __construct(private readonly GuestTableSessions $sessions) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $request->attributes->set(self::ATTRIBUTE, $this->sessions->current(
            $request->session(), refreshActivity: ! $request->isMethod('GET') || ! $request->headers->has('X-KopiHub-Refresh'),
        ));
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
