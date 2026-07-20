<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        foreach ($roles as $role) {
            if ($user->role === $role) {
                return $next($request);
            }
        }

        // Redirect to appropriate dashboard based on user's role
        return match($user->role) {
            'Admin' => redirect()->route('admin.dashboard')->with('info', 'You are being redirected to your admin dashboard.'),
            'Vendor' => redirect()->route('vendor.dashboard')->with('info', 'You are being redirected to your vendor dashboard.'),
            'Customer' => redirect()->route('customer.dashboard')->with('info', 'You are being redirected to your customer dashboard.'),
            default => redirect()->route('login')->with('error', 'Invalid user role.')
        };
    }
}
