<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PreventBrowserCache
{
    /**
     * Prevent browsers from caching HTML/form pages in memory or bfcache.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response instanceof BinaryFileResponse || $response instanceof StreamedResponse) {
            return $response;
        }

        $disposition = strtolower((string) $response->headers->get('Content-Disposition', ''));
        if (str_contains($disposition, 'attachment')) {
            return $response;
        }

        $contentType = strtolower((string) $response->headers->get('Content-Type', 'text/html'));
        if (str_contains($contentType, 'text/html') || $contentType === '') {
            $response->headers->set('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0, private');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
        }

        return $response;
    }
}
