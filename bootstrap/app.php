<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            \App\Http\Middleware\PreventBackHistory::class,
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
        $middleware->alias([
            'role' => \App\Http\Middleware\RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $e): bool {
            if (getenv('VERCEL') || isset($_ENV['VERCEL'])) {
                $prev = $e->getPrevious();
                $summary = sprintf(
                    '[VERCEL_ERROR] %s: %s @ %s:%d%s',
                    get_class($e),
                    $e->getMessage(),
                    $e->getFile(),
                    $e->getLine(),
                    $prev ? sprintf(' | Caused by %s: %s', get_class($prev), $prev->getMessage()) : ''
                );
                error_log(mb_substr($summary, 0, 2000));

                // Prevent Laravel's full 60+ frame trace from pushing the error message
                // past Vercel's stderr truncation limit.
                return false;
            }

            return true;
        });
    })->create();

if (getenv('VERCEL') || isset($_ENV['VERCEL'])) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
