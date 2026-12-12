<?php

use Composer\Autoload\ClassLoader;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;
use Webkul\Installer\Http\Middleware\CanInstall;

// Load the local package on checkouts that already have their Composer dependencies.
$vendorDirectory = realpath(__DIR__.'/../vendor');
$loader = ClassLoader::getRegisteredLoaders()[$vendorDirectory] ?? null;

if ($loader && ! isset($loader->getPrefixesPsr4()['Webkul\\Business\\'])) {
    $loader->addPsr4('Webkul\\Business\\', __DIR__.'/../packages/Webkul/Business/src');
}

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->append(CanInstall::class);

        $middleware->encryptCookies(except: [
            'dark_mode',
            'sidebar_collapsed',
        ]);

        /**
         * The admin path is configurable, so these exemptions have to follow it. Hard
         * coding "admin/" left the inbound parse webhook and the web form endpoint
         * behind CSRF on any installation that sets APP_ADMIN_PATH, where they answer
         * 419 instead of working.
         */
        $adminPath = trim(env('APP_ADMIN_PATH', 'admin'), '/');

        $middleware->validateCsrfTokens(except: [
            $adminPath.'/mail/inbound-parse',
            $adminPath.'/web-forms/forms/*',
        ]);

        $middleware->api(prepend: [
            EnsureFrontendRequestsAreStateful::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
