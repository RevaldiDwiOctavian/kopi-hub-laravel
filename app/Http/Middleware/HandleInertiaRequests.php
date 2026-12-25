<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user()?->only(['public_id', 'name', 'email', 'role']),
            ],
            'notice' => fn () => $request->session()->get('status'),
            'liveConnection' => fn () => $this->liveConnection($request),
        ];
    }

    /** @return array{key: string, host: string, port: int, secure: bool}|null */
    private function liveConnection(Request $request): ?array
    {
        $key = config('broadcasting.connections.reverb.key');

        if (config('broadcasting.default') !== 'reverb' || ! is_string($key) || $key === '') {
            return null;
        }

        return [
            'key' => $key,
            'host' => (string) (config('live-screen.host') ?: $request->getHost()),
            'port' => (int) (config('live-screen.port') ?: $request->getPort()),
            'secure' => (config('live-screen.scheme') ?: $request->getScheme()) === 'https',
        ];
    }
}
