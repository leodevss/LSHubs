<?php

use App\Http\Middleware\EnsureAdminBelongsToTenant;
use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\ForceHttps;
use App\Http\Middleware\RedirectWwwToApex;
use App\Http\Middleware\ResolveTenant;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            // Nivel 1 -- Area do Dev (LewSoft). Fixed reserved subdomain,
            // never resolved as a tenant.
            Route::domain(config('ardesk.dev_subdomain').'.'.config('ardesk.base_domain'))
                ->middleware('web')
                ->group(base_path('routes/dev.php'));

            // Public showcase page ("lshubs.{base_domain}") -- compact demo
            // links for sharing outside the app (Instagram bio etc.). Same
            // reserved-subdomain treatment as the Dev panel above.
            Route::domain('lshubs.'.config('ardesk.base_domain'))
                ->middleware('web')
                ->group(base_path('routes/showcase.php'));

            // Nivel 2 & 3 -- tenant hosts are dynamic (subdomain or verified
            // custom domain), so they can't be declared via Route::domain()
            // at boot time. ResolveTenant middleware 404s if no tenant
            // resolves for the current host, so these groups can't be
            // reached from the Dev subdomain or an unknown host.
            Route::middleware(['web', 'resolve.tenant'])->group(function () {
                Route::prefix('admin')->group(base_path('routes/admin.php'));
                Route::prefix('profissional')->group(base_path('routes/professional.php'));
                Route::group([], base_path('routes/portal.php'));
            });
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Must run after TrustProxies (global, always first -- otherwise
        // $request->isSecure() ignores X-Forwarded-Proto and this loops
        // forever) but before StartSession within the 'web' group (which
        // issues Secure-flagged cookies).
        $middleware->web(prepend: [ForceHttps::class]);

        // www.lshubs.com -> lshubs.com, antes de qualquer rota (inclusive as de loja).
        $middleware->append(RedirectWwwToApex::class);

        $middleware->alias([
            'resolve.tenant' => ResolveTenant::class,
            'ensure.admin.tenant' => EnsureAdminBelongsToTenant::class,
            'subscription.active' => EnsureSubscriptionActive::class,
        ]);

        // Traffic arrives via Cloudflare (Flexible SSL): the browser<->CF
        // hop is HTTPS but CF<->this VM stays plain HTTP. Without this,
        // $request->isSecure() would be false and secure-cookie/URL
        // generation would be wrong even though the visitor is on HTTPS.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        // Four guards, four login routes: send an unauthenticated visitor
        // to the login screen for the tier they're actually on, rather than
        // a single guard-agnostic 'login' route name.
        $middleware->redirectGuestsTo(function (Request $request) {
            return match (true) {
                $request->is('admin*') => route('admin.login'),
                $request->is('profissional*') => route('professional.login'),
                $request->getHost() === config('ardesk.dev_subdomain').'.'.config('ardesk.base_domain') => route('dev.login'),
                default => route('portal.login'),
            };
        });

        $middleware->redirectUsersTo(function (Request $request) {
            return match (true) {
                $request->is('admin*') => route('admin.dashboard'),
                $request->is('profissional*') => route('professional.schedule'),
                $request->getHost() === config('ardesk.dev_subdomain').'.'.config('ardesk.base_domain') => route('dev.dashboard'),
                default => route('portal.dashboard'),
            };
        });

        // Asaas posts here with no browser/session, so it can't carry a CSRF
        // token -- the asaas-access-token header (checked in the controller)
        // is what proves the call is legitimate instead.
        $middleware->validateCsrfTokens(except: [
            'webhooks/asaas',
            'webhooks/platform-asaas',
            'api/portfolio-chat',
        ]);

        // Laravel's default middleware priority list reorders 'auth'/'guest'
        // ahead of any custom middleware not listed in it, regardless of
        // registration order in the route group. Without this, an
        // unauthenticated request to an unknown/suspended tenant host would
        // hit the 'auth' guard's redirect-to-login before ResolveTenant
        // ever gets to 404/403 it.
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: ResolveTenant::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
