<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyHoneypot
{
    public const FIELD_NAME = '_hp_website';

    public function handle(Request $request, Closure $next): Response
    {
        // Only automated clients fill this hidden off-screen input.
        if ($request->filled(self::FIELD_NAME)) {
            $message = __('app.errors.honeypot_triggered');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            return back()
                ->withInput($request->except(['password', 'password_confirmation', self::FIELD_NAME]))
                ->withErrors([self::FIELD_NAME => $message]);
        }

        return $next($request);
    }
}
