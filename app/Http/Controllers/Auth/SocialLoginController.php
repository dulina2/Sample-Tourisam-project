<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Laravel\Socialite\Facades\Socialite;
use Exception;

class SocialLoginController extends Controller
{
    /**
     * Redirect the user to the provider authentication page.
     */
    public function redirectToProvider(string $provider)
    {
        if (!in_array($provider, ['google', 'facebook'])) {
            abort(404);
        }

        if (!$this->providerIsConfigured($provider)) {
            return redirect()->route('login')->with(
                'error',
                ucfirst($provider) . ' login is not configured yet. Please add the ' .
                strtoupper($provider) . '_CLIENT_ID, ' . strtoupper($provider) .
                '_CLIENT_SECRET, and ' . strtoupper($provider) . '_REDIRECT_URI values in your .env file.'
            );
        }

        return Socialite::driver($provider)->redirect();
    }

    /**
     * Obtain the user information from the provider.
     */
    public function handleProviderCallback(string $provider)
    {
        if (!in_array($provider, ['google', 'facebook'])) {
            abort(404);
        }

        try {
            $socialUser = Socialite::driver($provider)->user();
            
            $user = User::where('provider', $provider)
                ->where('provider_id', $socialUser->getId())
                ->first();

            if ($user) {
                Auth::login($user);
                return redirect()->route($this->getDashboardRoute($user->role));
            }

            // Check if email already exists
            $existingUser = User::where('email', $socialUser->getEmail())->first();
            
            if ($existingUser) {
                // Link social account to existing user
                $existingUser->update([
                    'provider' => $provider,
                    'provider_id' => $socialUser->getId(),
                    'provider_token' => $socialUser->token,
                    'provider_refresh_token' => $socialUser->refreshToken,
                    'avatar' => $socialUser->getAvatar(),
                ]);
                
                Auth::login($existingUser);
                return redirect()->route($this->getDashboardRoute($existingUser->role));
            }

            // Create new user (default to Customer role for social login)
            $user = User::create([
                'name' => $socialUser->getName(),
                'email' => $socialUser->getEmail(),
                'role' => 'Customer',
                'approval_status' => 'approved',
                'approved_at' => now(),
                'provider' => $provider,
                'provider_id' => $socialUser->getId(),
                'provider_token' => $socialUser->token,
                'provider_refresh_token' => $socialUser->refreshToken,
                'avatar' => $socialUser->getAvatar(),
                'password' => bcrypt(str()->random(16)), // Random password for social users
            ]);

            Auth::login($user);
            return redirect()->route('customer.dashboard');

        } catch (Exception $e) {
            return redirect()->route('login')
                ->with('error', 'Unable to login using ' . ucfirst($provider) . '. Please try again.');
        }
    }

    /**
     * Get the dashboard route based on user role.
     */
    protected function getDashboardRoute(string $role): string
    {
        return match($role) {
            'Admin' => 'admin.dashboard',
            'Vendor' => 'vendor.dashboard',
            'Customer' => 'customer.dashboard',
            default => 'home'
        };
    }

    /**
     * Check whether the OAuth provider has all required credentials.
     */
    protected function providerIsConfigured(string $provider): bool
    {
        $config = Config::get("services.{$provider}", []);

        return !empty($config['client_id'])
            && !str_starts_with((string) $config['client_id'], 'your-')
            && !empty($config['client_secret'])
            && !str_starts_with((string) $config['client_secret'], 'your-')
            && !empty($config['redirect']);
    }
}
