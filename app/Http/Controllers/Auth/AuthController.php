<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();
        $request->session()->regenerate();

        $user = Auth::user();

        if ($user->isAdmin() && $user->hasTwoFactorAuthEnabled()) {
            $request->session()->put('auth.2fa_verified', false);

            return redirect()->route('2fa.verify');
        }

        if ($user->isVendor() && ! $user->isApproved()) {
            return redirect()->route('vendor.pending');
        }

        return redirect()->intended(route($this->dashboardRoute($user->role)));
    }

    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    /**
     * Register a new user.
     *
     * IMPORTANT: this deliberately does NOT auto-login the new user.
     * It creates the account and sends them to the login page with a
     * success message, so registration never depends on a dashboard
     * controller/view existing or working yet.
     */
    public function register(RegisterRequest $request): RedirectResponse
    {
        $user = User::create($request->userData());

        event(new Registered($user));

        $message = $user->isVendor()
            ? 'Registration successful! Your vendor account is pending admin approval. You can log in now, but you\'ll see a pending screen until an admin approves you.'
            : 'Registration successful! Please log in with your new account.';

        return redirect()
            ->route('login')
            ->with('status', $message);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'You have been logged out.');
    }

    protected function dashboardRoute(string $role): string
    {
        return match ($role) {
            'Admin' => 'admin.dashboard',
            'Vendor' => 'vendor.dashboard',
            'Customer' => 'customer.dashboard',
            default => 'home',
        };
    }
}