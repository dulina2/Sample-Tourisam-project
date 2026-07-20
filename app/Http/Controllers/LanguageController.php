<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LanguageController extends Controller
{
    /**
     * Switch language.
     */
    public function switch(Request $request, string $language)
    {
        $supportedLanguages = array_keys(config('languages.supported', []));
        
        if (!in_array($language, $supportedLanguages)) {
            return back()->with('error', 'Unsupported language.');
        }

        // Store in session
        session()->put('locale', $language);

        // Update user preference if authenticated
        if (Auth::check()) {
            Auth::user()->update(['preferred_language' => $language]);
        }

        return back()->with('success', 'Language changed successfully.');
    }

    /**
     * Update user language preference.
     */
    public function updatePreference(Request $request)
    {
        $request->validate([
            'preferred_language' => 'required|string|in:' . implode(',', array_keys(config('languages.supported', []))),
            'preferred_currency' => 'nullable|string|size:3',
        ]);

        if (Auth::check()) {
            Auth::user()->update([
                'preferred_language' => $request->preferred_language,
                'preferred_currency' => $request->preferred_currency ?? Auth::user()->preferred_currency,
            ]);

            session()->put('locale', $request->preferred_language);

            return back()->with('success', 'Preferences updated successfully.');
        }

        return back()->with('error', 'You must be logged in to save preferences.');
    }

    /**
     * Get available languages.
     */
    public function getAvailableLanguages()
    {
        return response()->json(config('languages.supported', []));
    }

    /**
     * Get current language info.
     */
    public function getCurrentLanguage()
    {
        $currentLocale = app()->getLocale();
        $languageInfo = config("languages.supported.{$currentLocale}", []);
        
        return response()->json([
            'code' => $currentLocale,
            'info' => $languageInfo,
        ]);
    }
}
