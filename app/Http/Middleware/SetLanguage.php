<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetLanguage
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        $language = $this->determineLanguage($request);
        
        // Set application locale
        App::setLocale($language);
        
        // Store in session for persistence
        Session::put('locale', $language);
        
        return $next($request);
    }

    /**
     * Determine the user's preferred language.
     */
    protected function determineLanguage(Request $request): string
    {
        // Priority 1: Explicit language parameter in request
        if ($request->has('lang') && $this->isValidLanguage($request->lang)) {
            return $request->lang;
        }

        // Priority 2: User's saved preference (if authenticated)
        if (auth()->check() && auth()->user()->preferred_language) {
            $userLang = auth()->user()->preferred_language;
            if ($this->isValidLanguage($userLang)) {
                return $userLang;
            }
        }

        // Priority 3: Session preference
        if (Session::has('locale') && $this->isValidLanguage(Session::get('locale'))) {
            return Session::get('locale');
        }

        // Priority 4: Browser language detection (if enabled)
        if (config('languages.auto_detect', true)) {
            $browserLang = $this->detectBrowserLanguage($request);
            if ($browserLang && $this->isValidLanguage($browserLang)) {
                return $browserLang;
            }
        }

        // Fallback to default language
        return config('languages.default', 'en');
    }

    /**
     * Detect language from browser Accept-Language header.
     */
    protected function detectBrowserLanguage(Request $request): ?string
    {
        $acceptLanguage = $request->header('Accept-Language');
        
        if (!$acceptLanguage) {
            return null;
        }

        // Parse Accept-Language header
        $languages = [];
        $parts = explode(',', $acceptLanguage);
        
        foreach ($parts as $part) {
            $part = trim($part);
            if (preg_match('/^([a-z]{2})(?:-[A-Z]{2})?(?:;q=([0-9.]+))?$/i', $part, $matches)) {
                $lang = strtolower($matches[1]);
                $quality = isset($matches[2]) ? (float) $matches[2] : 1.0;
                $languages[$lang] = $quality;
            }
        }

        // Sort by quality
        arsort($languages);
        
        // Check supported languages in order of preference
        $supportedLanguages = array_keys(config('languages.supported', []));
        
        foreach (array_keys($languages) as $lang) {
            if (in_array($lang, $supportedLanguages)) {
                return $lang;
            }
        }

        return null;
    }

    /**
     * Check if language is supported.
     */
    protected function isValidLanguage(?string $language): bool
    {
        if (!$language) {
            return false;
        }

        return in_array($language, array_keys(config('languages.supported', [])));
    }
}
