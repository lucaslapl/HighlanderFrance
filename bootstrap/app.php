<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withEvents()
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => \App\Http\Middleware\EnsureAdmin::class,
            'overlay-tools' => \App\Http\Middleware\EnsureOverlayTools::class,
        ]);

        // Hôtes de confiance : l'en-tête Host de la requête est validé contre
        // l'hôte de APP_URL (+ APP_TRUSTED_HOSTS, séparés par des virgules).
        // site_url() s'appuie sur cet en-tête (URL de retour OpenID Steam,
        // canonicals) : un hôte non listé reçoit une 400, ce qui bloque
        // l'injection d'en-tête Host. Les hôtes locaux restent autorisés
        // pour le dev (WAMP / Docker sur 127.0.0.1).
        $appUrlHost = (string) parse_url((string) env('APP_URL', ''), PHP_URL_HOST);
        $trustedHosts = array_values(array_unique(array_filter(array_map(
            static fn (string $host): string => mb_strtolower(trim($host)),
            array_merge(
                [$appUrlHost, 'localhost', '127.0.0.1'],
                explode(',', (string) env('APP_TRUSTED_HOSTS', ''))
            )
        ))));
        $middleware->trustHosts(at: $trustedHosts);

        // Les webhooks serveurs (plugin SourceMod) et bot Discord sont
        // authentifiés par token partagé, sans session : pas de CSRF.
        $middleware->validateCsrfTokens(except: [
            'api/server/*',
            'api/discord/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
