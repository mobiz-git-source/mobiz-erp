<?php

namespace App\Exceptions;

use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpFoundation\Response;

class Handler extends ExceptionHandler
{
    /**
     * A list of exception types with their corresponding custom log levels.
     *
     * @var array<class-string<\Throwable>, \Psr\Log\LogLevel::*>
     */
    protected $levels = [
        //
    ];

    /**
     * A list of the exception types that are not reported.
     *
     * @var array<int, class-string<\Throwable>>
     */
    protected $dontReport = [
        //
    ];

    /**
     * A list of the inputs that are never flashed to the session on validation exceptions.
     *
     * @var array<int, string>
     */
    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    /**
     * Register the exception handling callbacks for the application.
     *
     * @return void
     */
    public function register()
    {
        $this->reportable(function (Throwable $e) {
            //
        });
    }

    /**
     * Render an exception into an HTTP response.
     */
    public function render($request, Throwable $exception)
    {
        // (2026-11-18) mobile app API: Laravel's own responses (JSON for the app), as in the API project --
        // not the ERP's HTML error pages and login redirects below
        if (\App\Mobile\Http\Middleware\UseMobileGuard::isMobile($request)) {
            return parent::render($request, $exception);
        }

        // (2026-11-18) admin site: Laravel's own error pages (the ERP's use the ERP layout); an expired form goes back
        if (\App\Admin\Http\Middleware\UseAdminSite::isAdmin($request)) {
            if ($exception instanceof \Illuminate\Session\TokenMismatchException && !$request->expectsJson()) {
                return redirect()->route('admin.login')->withErrors(['email' => 'The page was open for a long time. Please sign in again.']);
            }
            return parent::render($request, $exception);
        }

        // (2026-11-16) expired form token (419 Page Expired): a page with a message instead of the bare 419 screen.
        // Done here because the router turns exceptions into responses stage by stage, so no middleware can catch it.
        if ($exception instanceof \Illuminate\Session\TokenMismatchException) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'message'  => 'Your session expired. Please reload the page and try again.',
                    'redirect' => route('login'),
                ], 419);
            }
            if ($request->is('login')) {
                return redirect()->route('login')
                    ->withInput($request->only('email'))
                    ->with('error', 'The sign-in page was open for a long time. Please sign in again.');
            }
            return redirect()->back()
                ->withInput($request->except(['_token', 'password', 'password_confirmation', 'current_password']))
                ->with('error', 'Your session expired while this page was open, so nothing was saved. Please submit again.');
        }

        // Handle Model Not Found Exception (e.g., when find() fails)
        if ($exception instanceof ModelNotFoundException) {
            return response()->view('errors.404', [], Response::HTTP_NOT_FOUND);
        }

        // Handle Not Found (404) Errors
        if ($exception instanceof NotFoundHttpException) {
            return response()->view('errors.404', [], Response::HTTP_NOT_FOUND);
        }

        // Handle Method Not Allowed (405) Errors
        if ($exception instanceof MethodNotAllowedHttpException) {
            return response()->view('errors.405', [], Response::HTTP_METHOD_NOT_ALLOWED);
        }

        // Handle Unauthorized (403) Errors
        if ($exception instanceof \Illuminate\Auth\Access\AuthorizationException) {
            return response()->view('errors.403', [], Response::HTTP_FORBIDDEN);
        }

        // Handle Internal Server Error (500)
        if ($exception instanceof \ErrorException) {
            return response()->view('errors.500', ['message' => $exception->getMessage()], Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        if ($exception instanceof \ErrorException) {
            if (str_contains($exception->getMessage(), 'Attempt to read property')) {
                return response()->view('errors.404', [], Response::HTTP_INTERNAL_SERVER_ERROR);
            }
        }
        return parent::render($request, $exception);
    }
}
