<?php

use App\Http\Middleware\CachePublicPages;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackPageView;
use App\Support\DatabaseUnavailable;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Global: vale também para o /console e para as respostas 503.
        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            TrackPageView::class,
            CachePublicPages::class,
        ]);

        // O cache precisa responder antes do route-model binding consultar o banco.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: CachePublicPages::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // MySQL da hospedagem recusando conexão: 503 temporário (o Googlebot
        // tenta de novo), sem layout nenhum, porque o layout consulta o banco.
        $exceptions->render(function (Throwable $e) {
            return DatabaseUnavailable::matches($e) ? DatabaseUnavailable::response() : null;
        });
    })->create();
