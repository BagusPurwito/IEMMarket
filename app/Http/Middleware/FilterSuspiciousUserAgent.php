<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class FilterSuspiciousUserAgent
{
    private const BLOCKED_SIGNATURES = [
        'curl/',
        'wget/',
        'python-requests',
        'python-urllib',
        'aiohttp',
        'scrapy',
        'httpie',
        'libwww-perl',
        'go-http-client',
        'java/',
        'nikto',
        'sqlmap',
        'masscan',
        'nmap',
        'zgrab',
        'phantomjs',
        'headlesschrome',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $userAgent = trim((string) $request->userAgent());

        if ($userAgent === '' || $this->isSuspicious($userAgent)) {
            $message = __('app.errors.suspicious_request');

            if ($request->expectsJson()) {
                return response()->json(['message' => $message], Response::HTTP_FORBIDDEN);
            }

            abort(Response::HTTP_FORBIDDEN, $message);
        }

        return $next($request);
    }

    private function isSuspicious(string $userAgent): bool
    {
        $normalized = strtolower($userAgent);

        foreach (self::BLOCKED_SIGNATURES as $signature) {
            if (str_contains($normalized, $signature)) {
                return true;
            }
        }

        return false;
    }
}
