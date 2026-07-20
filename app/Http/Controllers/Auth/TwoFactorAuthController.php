<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthController extends Controller
{
    protected Google2FA $google2fa;

    public function __construct(Google2FA $google2fa)
    {
        $this->google2fa = $google2fa;
    }

    /**
     * Show the 2FA setup form.
     */
    public function showSetupForm()
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            abort(403);
        }

        $user = auth()->user();

        // If already set up, show QR code again
        if ($user->two_factor_secret) {
            $qrCodeUrl = $this->google2fa->getQRCodeUrl(
                config('app.name'),
                $user->email,
                $user->two_factor_secret
            );

            return view('auth.2fa.setup', [
                'qrCodeUrl' => $qrCodeUrl,
                'secret' => $user->two_factor_secret,
                'alreadyEnabled' => true
            ]);
        }

        // Generate new secret
        $secret = $this->google2fa->generateSecretKey();
        $qrCodeUrl = $this->google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $secret
        );

        // Store secret in session temporarily
        session(['2fa_secret' => $secret]);

        return view('auth.2fa.setup', [
            'qrCodeUrl' => $qrCodeUrl,
            'secret' => $secret,
            'alreadyEnabled' => false
        ]);
    }

    /**
     * Enable 2FA for the user.
     */
    public function enable(Request $request)
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'code' => 'required|string',
        ]);

        $user = auth()->user();
        $secret = session('2fa_secret') ?? $user->two_factor_secret;

        if (!$secret) {
            return back()->with('error', 'Session expired. Please try again.');
        }

        $valid = $this->google2fa->verifyKey($secret, $request->code);

        if (!$valid) {
            return back()->with('error', 'Invalid verification code. Please try again.');
        }

        // Generate recovery codes
        $recoveryCodes = [];
        for ($i = 0; $i < 8; $i++) {
            $recoveryCodes[] = str()->random(8) . '-' . str()->random(4);
        }

        $user->update([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => json_encode($recoveryCodes),
            'two_factor_confirmed_at' => now(),
        ]);

        session()->forget('2fa_secret');

        return redirect()->route('admin.dashboard')
            ->with('success', 'Two-factor authentication enabled successfully.')
            ->with('recovery_codes', $recoveryCodes);
    }

    /**
     * Show the 2FA verification form.
     */
    public function showVerifyForm()
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            abort(403);
        }

        if (!auth()->user()->hasTwoFactorAuthEnabled()) {
            return redirect()->route('admin.dashboard');
        }

        return view('auth.2fa.verify');
    }

    /**
     * Verify 2FA code during login.
     */
    public function verify(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
        ]);

        $user = auth()->user();

        if (!$user->hasTwoFactorAuthEnabled()) {
            return redirect()->route('admin.dashboard');
        }

        // Check if it's a recovery code
        $recoveryCodes = json_decode($user->two_factor_recovery_codes, true) ?? [];
        
        if (in_array($request->code, $recoveryCodes)) {
            // Remove used recovery code
            $recoveryCodes = array_diff($recoveryCodes, [$request->code]);
            $user->update(['two_factor_recovery_codes' => json_encode(array_values($recoveryCodes))]);
            
            $request->session()->put(['auth.2fa_verified' => true]);
            
            return redirect()->route('admin.dashboard')
                ->with('warning', 'You used a recovery code. Please generate new ones.');
        }

        // Verify TOTP code
        $valid = $this->google2fa->verifyKey($user->two_factor_secret, $request->code);

        if (!$valid) {
            return back()->with('error', 'Invalid verification code.');
        }

        $request->session()->put(['auth.2fa_verified' => true]);

        return redirect()->route('admin.dashboard');
    }

    /**
     * Disable 2FA for the user.
     */
    public function disable(Request $request)
    {
        if (!auth()->check() || !auth()->user()->isAdmin()) {
            abort(403);
        }

        $request->validate([
            'password' => 'required|string',
        ]);

        $user = auth()->user();

        if (!Hash::check($request->password, $user->password)) {
            return back()->with('error', 'Incorrect password.');
        }

        $user->update([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ]);

        return redirect()->route('admin.dashboard')
            ->with('success', 'Two-factor authentication disabled.');
    }
}
