<?php

use App\Http\Middleware\HandleInertiaRequests;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;

it('menyertakan prop csrf_token yang sama dengan token session pada respons penuh dan partial reload Inertia', function () {
    $this->get('/login')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/login')
            ->where('csrf_token', session()->token())
        );

    $headers = [
        'X-Inertia' => 'true',
        'X-Inertia-Partial-Component' => 'auth/login',
        'X-Inertia-Partial-Data' => 'name',
    ];

    if ($version = app(HandleInertiaRequests::class)->version(request())) {
        $headers['X-Inertia-Version'] = $version;
    }

    $this->withHeaders($headers)
        ->get('/login')
        ->assertOk()
        ->assertJsonPath('props.csrf_token', session()->token());
});

it('memprioritaskan header X-CSRF-TOKEN meskipun header X-XSRF-TOKEN berisi cookie aplikasi lain', function () {
    $middleware = new class(app(), app('encrypter')) extends VerifyCsrfToken
    {
        protected function runningUnitTests(): bool
        {
            return false;
        }
    };

    $session = app('session')->driver();
    $session->start();

    $request = Request::create('/pengumpulan/muzakki', 'POST');
    $request->setLaravelSession($session);
    $request->headers->set('X-CSRF-TOKEN', $session->token());
    $request->headers->set('X-XSRF-TOKEN', 'eyJpdiI6IitHbFZqb20wWXdpZEdnZVJZcUo5NVE9PSIsInZhbHVlIjoiU0lTRk9fTEFJTiIsIm1hYyI6IjAwMDAifQ==');

    $response = $middleware->handle($request, fn () => response('ok', 200));

    expect($response->getStatusCode())->toBe(200);

    $requestCookieAsing = Request::create('/pengumpulan/muzakki', 'POST');
    $requestCookieAsing->setLaravelSession($session);
    $requestCookieAsing->headers->set('X-XSRF-TOKEN', 'eyJpdiI6IitHbFZqb20wWXdpZEdnZVJZcUo5NVE9PSIsInZhbHVlIjoiU0lTRk9fTEFJTiIsIm1hYyI6IjAwMDAifQ==');

    expect(fn () => $middleware->handle($requestCookieAsing, fn () => response('ok', 200)))
        ->toThrow(TokenMismatchException::class);
});

it('mengembalikan redirect 303 beserta pesan peringatan ketika terjadi 419 pada permintaan Inertia', function () {
    Route::middleware('web')->post('/_test/csrf-expired', function () {
        throw new TokenMismatchException('CSRF token mismatch.');
    });

    $response = $this->from('/pengumpulan/muzakki')
        ->withHeader('X-Inertia', 'true')
        ->post('/_test/csrf-expired');

    $response->assertStatus(303)
        ->assertRedirect('/pengumpulan/muzakki')
        ->assertSessionHas('peringatan');
});

it('memaksa skema https saat APP_URL diawali https://', function () {
    $urlAsal = config('app.url');

    try {
        config(['app.url' => 'https://demo.baznaskabcianjur.com']);
        (new AppServiceProvider(app()))->boot();

        expect(url('/pengumpulan/muzakki'))->toStartWith('https://');
    } finally {
        URL::forceScheme(null);
        config(['app.url' => $urlAsal]);
    }
});
