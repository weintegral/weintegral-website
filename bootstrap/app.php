<?php

use App\Exceptions\Handler;
use App\Http\Kernel;
use App\Http\Middleware\CountPageView;
use App\Http\Middleware\EndRevokedSessions;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Contracts\Mail\Factory;
use Illuminate\Contracts\Mail\MailQueue;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Mail\Mailer;
use Illuminate\Mail\MailManager;
use Illuminate\Mail\MailServiceProvider;
use Sentry\Laravel\Integration;

/*
|--------------------------------------------------------------------------
| Create The Application
|--------------------------------------------------------------------------
|
| The first thing we will do is create a new Laravel application instance
| which serves as the "glue" for all the components of Laravel, and is
| the IoC container for the system binding all the various parts.
|
*/

$app = Application::configure(basePath: $_ENV['APP_BASE_PATH'] ?? dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up'
    )
    ->withMiddleware(function (Middleware $middleware) {
        // These groups replace App\Http\Kernel::$middlewareGroups, so web
        // middleware is added here. Ends sessions revoked by deactivation,
        // before any `auth` middleware decides who is signed in.
        $middleware->web(append: [
            EndRevokedSessions::class,
            CountPageView::class,
        ]);
        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: EndRevokedSessions::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // This integrates Sentry with the exception handler
        Integration::handles($exceptions);
    })
    ->create();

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

$app->singleton(
    Illuminate\Contracts\Http\Kernel::class,
    Kernel::class
);

$app->singleton(
    Illuminate\Contracts\Console\Kernel::class,
    App\Console\Kernel::class
);

$app->singleton(
    ExceptionHandler::class,
    Handler::class
);

$app->register(MailServiceProvider::class);
$app->alias('mail.manager', MailManager::class);
$app->alias('mail.manager', Factory::class);
$app->alias('mailer', Mailer::class);
$app->alias('mailer', Illuminate\Contracts\Mail\Mailer::class);
$app->alias('mailer', MailQueue::class);

/*
|--------------------------------------------------------------------------
| Return The Application
|--------------------------------------------------------------------------
|
| This script returns the application instance. The instance is given to
| the calling script so we can separate the building of the instances
| from the actual running of the application and sending responses.
|
*/

return $app;
