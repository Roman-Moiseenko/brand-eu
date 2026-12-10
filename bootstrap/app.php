<?php

/*
|--------------------------------------------------------------------------
| Create The Application
|--------------------------------------------------------------------------
|
| The first thing we will do is create a new Laravel application instance
| which serves as the "glue" for all the components of Laravel, and is
| the IoC container for the system binding all of the various parts.
|
*/

use App\Http\Middleware\AdminActivityLoggerMiddleware;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PreventRequestsDuringMaintenance;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\TrimStrings;
use App\Http\Middleware\TrustProxies;
use App\Http\Middleware\ValidateSignature;
use App\Http\Middleware\VerifyCsrfToken;
use App\Modules\Accounting\Presentation\Http\Middlewares\CheckExchangeApiKeyMiddleware;
use App\Modules\Analytics\Presentation\Http\Middlewares\IdentifyVisitorMiddleware;
use App\Modules\Parser\Presentation\Http\Middlewares\CheckScraperApiKeyMiddleware;
use App\Modules\Analytics\Presentation\Http\Middlewares\LinkVisitorToClientMiddleware;
use App\Modules\Analytics\Presentation\Http\Middlewares\TrackPageViewMiddleware;
use App\Modules\Shared\Presentation\Http\Middlewares\LoadUserPermission;
use App\Modules\Shop\Presentation\Http\Middlewares\InjectClientContextMiddleware;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Foundation\Http\Middleware\ValidatePostSize;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/*
|--------------------------------------------------------------------------
| Bind Important Interfaces
|--------------------------------------------------------------------------
|
| Next, we need to bind some important interfaces into the container so
| we will be able to resolve them when needed. The kernels serve the
| incoming requests to this application from both the web and CLI.
|
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        $middleware->preventRequestsDuringMaintenance(except: [
            '/admin',      // Исключает саму страницу /admin
            '/admin/*',    // Исключает все вложенные страницы (например, /admin/users)
        ]);


        $middleware->append([
            TrustProxies::class,
            HandleCors::class,
            PreventRequestsDuringMaintenance::class,
            ValidatePostSize::class,
            TrimStrings::class,
            ConvertEmptyStringsToNull::class,
        ]);

        $middleware->web([
            EncryptCookies::class,
            AddQueuedCookiesToResponse::class,
            StartSession::class,
            LoadUserPermission::class,
            ShareErrorsFromSession::class,
            VerifyCsrfToken::class,
            SubstituteBindings::class,
            HandleInertiaRequests::class,
        ]);

        $middleware->api([
            ThrottleRequests::class.':api',
            SubstituteBindings::class,
        ]);

        // Куки, которые JS ставит на клиенте, не шифруем,
        // иначе Laravel не сможет их прочитать ($request->cookie() вернёт null)
        $middleware->encryptCookies([
            'user_cookie_region',
            'user_cookie_town',
        ]);

        //Группа middleware для клиентских модулей shop, cart, cabinet
        $middleware->group('storefront', [
            'web',
            InjectClientContextMiddleware::class,
            IdentifyVisitorMiddleware::class,
            LinkVisitorToClientMiddleware::class,
            TrackPageViewMiddleware::class,

        ]);

        $middleware->alias([
            'auth' => \App\Http\Middleware\Authenticate::class,
            'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
            'auth.session' => AuthenticateSession::class,
            'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
            'can' => \Illuminate\Auth\Middleware\Authorize::class,
            'guest' => RedirectIfAuthenticated::class,
            'password.confirm' => \Illuminate\Auth\Middleware\RequirePassword::class,
            'precognitive' => \Illuminate\Foundation\Http\Middleware\HandlePrecognitiveRequests::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'signed' => ValidateSignature::class,
            'throttle' => ThrottleRequests::class,
            'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            'logger' => AdminActivityLoggerMiddleware::class,
            'exchange.api.key' => CheckExchangeApiKeyMiddleware::class,
            'scraper.api.key' => CheckScraperApiKeyMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->dontReportDuplicates();

        $exceptions->render(function (\DomainException|\InvalidArgumentException $e, \Illuminate\Http\Request $request) {
            if ($request->inertia()) {
                return redirect()->back()->with('error', $e->getMessage());
            }
            if ($request->ajax() || $request->expectsJson()) {
                return response()->json(['error' => $e->getMessage()], 422);
            }

            return redirect()->back()->with('error', $e->getMessage());
        });

        // Обработка ValidationException для Inertia
        $exceptions->render(function (\Illuminate\Validation\ValidationException $e, \Illuminate\Http\Request $request) {
            // Стандартный редирект назад с ошибками
            if ($request->inertia()) {
                return redirect()->back()->with('error', $e->getMessage());
            } else {
                //TODO сделать для Blade
            }
        });
    })
    ->withSchedule(function (Schedule $schedule) {
        /*
        $schedule->command('cron:promotion')->dailyAt('00:01');
        $schedule->command('cron:reserve')->everyFiveMinutes();
        $schedule->command('cron:reserve-before')->everyFiveMinutes();
        $schedule->command('cron:parser-update')->dailyAt('01:01');
        $schedule->command('cron:cache')->dailyAt('04:01');
        $schedule->command('auth:clear-resets')->everyFifteenMinutes();
        $schedule->command('cron:product-new')->weeklyOn(3, '1:00');
        $schedule->command('cron:currency')->dailyAt('00:02');
        $schedule->command('cron:delivery')->everySixHours();
        $schedule->command('cron:yookassa')->everyFiveMinutes();
*/
    })
    ->create();
