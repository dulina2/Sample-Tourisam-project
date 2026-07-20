<?php

namespace App\Http\Middleware;

use App\Models\ChatRateLimit;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChatRateLimitMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, int $maxMessages = 30, int $windowMinutes = 60)
    {
        $identifier = Auth::check() ? 'user_' . Auth::id() : 'session_' . $request->session()->get('chat_session_id');

        if (!ChatRateLimit::checkRateLimit($identifier, $maxMessages, $windowMinutes)) {
            return response()->json([
                'error' => 'Rate limit exceeded',
                'message' => "You have exceeded the message limit of {$maxMessages} messages per {$windowMinutes} minutes.",
                'remaining' => 0,
                'reset_at' => ChatRateLimit::getResetTime($identifier),
            ], 429);
        }

        return $next($request);
    }
}
