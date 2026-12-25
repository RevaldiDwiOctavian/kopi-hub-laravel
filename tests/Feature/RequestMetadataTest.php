<?php

use App\Http\Middleware\HandleIdempotencyKey;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

it('returns a valid correlation id on failed requests as well as successful requests', function () {
    $id = (string) Str::uuid();

    $this->withHeader('X-Correlation-Id', $id)
        ->get('/missing-route')
        ->assertNotFound()
        ->assertHeader('X-Correlation-Id', $id);

    $response = $this->withHeader('X-Correlation-Id', 'malformed')->get('/');

    $response->assertOk();
    expect(Str::isUuid((string) $response->headers->get('X-Correlation-Id')))->toBeTrue();
});

it('validates and exposes the idempotency key on routes that require one', function () {
    Route::post('/test/request-metadata', fn (Request $request) => [
        'key' => $request->attributes->get(HandleIdempotencyKey::ATTRIBUTE),
    ])->middleware('idempotent');

    $this->postJson('/test/request-metadata')->assertUnprocessable();
    $this->postJson('/test/request-metadata', [], ['Idempotency-Key' => str_repeat('a', 129)])
        ->assertUnprocessable();
    $this->postJson('/test/request-metadata', [], ['Idempotency-Key' => 'checkout:01'])
        ->assertOk()
        ->assertJsonPath('key', 'checkout:01');
});
