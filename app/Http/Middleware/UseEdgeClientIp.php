<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Railway's public edge overwrites X-Real-IP and X-Forwarded-For with the real
 * client address, but a hop on the private network can send its own forwarding
 * headers. Key the request IP on the edge-set X-Real-IP and drop the forwarded-for
 * chain, so rate limiting and the activity log cannot be steered by a spoofed
 * header.
 */
class UseEdgeClientIp
{
    public function handle(Request $request, Closure $next): Response
    {
        $realIp = $request->headers->get('X-Real-IP');

        if (is_string($realIp) && filter_var($realIp, FILTER_VALIDATE_IP)) {
            $request->server->set('REMOTE_ADDR', $realIp);
            $request->headers->remove('X-Forwarded-For');
        }

        return $next($request);
    }
}
