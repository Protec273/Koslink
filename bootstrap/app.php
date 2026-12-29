<?php

use App\Http\Middleware\Access;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [Access::class]);
        $middleware->alias(['role' => Access::class]);
        $middleware->redirectUsersTo('/dashboard');
    })->withExceptions()->create();
