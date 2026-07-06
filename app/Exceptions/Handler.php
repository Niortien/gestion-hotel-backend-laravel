<?php

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontFlash = ['current_password', 'password', 'password_confirmation'];

    public function register(): void
    {
        $this->reportable(function (Throwable $e): void {});
    }

    public function render($request, Throwable $e): \Illuminate\Http\Response|\Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse|\Symfony\Component\HttpFoundation\Response
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return $this->renderApiException($request, $e);
        }

        return parent::render($request, $e);
    }

    public function renderApiException(Request $request, Throwable $e): \Illuminate\Http\JsonResponse
    {
        $statusCode = 500;
        $message    = 'Internal Server Error';
        $error      = 'Internal Server Error';

        if ($e instanceof AuthenticationException) {
            $statusCode = 401;
            $message    = 'Unauthenticated';
            $error      = 'Unauthorized';
        } elseif ($e instanceof ValidationException) {
            $statusCode = 422;
            $message    = $e->getMessage();
            $error      = 'Unprocessable Entity';

            return response()->json([
                'statusCode' => $statusCode,
                'message'    => $message,
                'errors'     => $e->errors(),
                'error'      => $error,
                'path'       => '/' . $request->path(),
                'timestamp'  => now()->toIso8601String(),
            ], $statusCode);
        } elseif ($e instanceof HttpException) {
            $statusCode = $e->getStatusCode();
            $message    = $e->getMessage() ?: (Response::$statusTexts[$statusCode] ?? 'Error');
            $error      = Response::$statusTexts[$statusCode] ?? 'Error';
        }

        return response()->json([
            'statusCode' => $statusCode,
            'message'    => $message,
            'error'      => $error,
            'path'       => '/' . $request->path(),
            'timestamp'  => now()->toIso8601String(),
        ], $statusCode);
    }
}
