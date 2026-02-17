<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        if (request()->header("Accept") === "application/json") {
            $exceptions->render(function (NotFoundHttpException $e) {
                return response()->json([
                    'message' => 'Route not found',
                    'exception' => $e,
                ], 404);
            });
        }
        
        $exceptions->respond(function ($response, Throwable $exception, Request $request) {
            if ($request->header("Accept") === "application/json") {
                return $response;
            }

            $errors = [
                "500" => [
                    "code" => 500,
                    "title" => "Internal Server Error",
                    "message" => "Something went wrong on the server. Please try again later.",
                ],
                "403" => [
                    "code" => 403,
                    "title" => "Forbidden Access",
                    "message" => "You are unauthorized to access this resource.",
                ],
                "404" => [
                    "code" => 404,
                    "title" => "Oops. Page not found",
                    "message" => "The page you are looking for has not been found.",
                ],
                "503" => [
                    "code" => 503,
                    "title" => "Oops. Under Maintenance",
                    "message" => "Sorry, we are under maintenance. Please try again later.",
                ],
            ];


            if ($response->getStatusCode() === 419) {
                return back()->with([
                    'message' => 'The page expired, please try again.',
                ]);
            }

            return $response;
        });

    })->create();
