<?php

namespace App\Traits;

use App\Services\TranslationService;
use Illuminate\Database\Eloquent\Relations\MorphMany;

trait Translatable
{
    /**
     * Get all translations for this model.
     */
    public function translations(): MorphMany
    {
        return $this->morphMany(\App\Models\Translation::class, 'translatable');
    }

    /**
     * Get translated attribute value.
     */
    public function getTranslated(string $attribute, ?string $language = null): string
    {
        $language = $language ?? app()->getLocale();
        $defaultLanguage = config('languages.default', 'en');

        // Return original if language is default
        if ($language === $defaultLanguage) {
            return $this->$attribute ?? '';
        }

        // Try to get cached translation
        $translation = $this->translations()
            ->where('field', $attribute)
            ->where('language', $language)
            ->approved()
            ->first();

        if ($translation) {
            return $translation->translation;
        }

        // Generate translation on-the-fly using AI
        $translationService = app(TranslationService::class);
        return $translationService->translateModelField($this, $attribute, $language);
    }

    /**
     * Get translated attribute or fallback to original.
     */
    public function getTranslatedOrOriginal(string $attribute, ?string $language = null): string
    {
        $translated = $this->getTranslated($attribute, $language);
        return $translated ?: ($this->$attribute ?? '');
    }

    /**
     * Translate multiple attributes at once.
     */
    public function getTranslatedAttributes(array $attributes, ?string $language = null): array
    {
        $language = $language ?? app()->getLocale();
        $results = [];

        foreach ($attributes as $attribute) {
            $results[$attribute] = $this->getTranslated($attribute, $language);
        }

        return $results;
    }

    /**
     * Check if attribute has translation.
     */
    public function hasTranslation(string $attribute, ?string $language = null): bool
    {
        $language = $language ?? app()->getLocale();
        
        return $this->translations()
            ->where('field', $attribute)
            ->where('language', $language)
            ->approved()
            ->exists();
    }

    /**
     * Get all available translations for a specific attribute.
     */
    public function getAttributeTranslations(string $attribute): array
    {
        return $this->translations()
            ->where('field', $attribute)
            ->approved()
            ->pluck('translation', 'language')
            ->toArray();
    }

    /**
     * Clear all translations for this model.
     */
    public function clearTranslations(): void
    {
        $this->translations()->delete();
    }

    /**
     * Clear translations for a specific attribute.
     */
    public function clearAttributeTranslations(string $attribute): void
    {
        $this->translations()->where('field', $attribute)->delete();
    }

    /**
     * Get translation statistics for this model.
     */
    public function getTranslationStatistics(): array
    {
        return [
            'total' => $this->translations()->count(),
            'approved' => $this->translations()->approved()->count(),
            'by_language' => $this->translations()
                ->selectRaw('language, COUNT(*) as count')
                ->groupBy('language')
                ->pluck('count', 'language')
                ->toArray(),
        ];
    }

    /**
     * Magic method to handle dynamic translated attribute access.
     */
    public function __get($key)
    {
        // Check if it's a translated attribute request
        if (str_starts_with($key, 'translated_')) {
            $attribute = substr($key, 11); // Remove 'translated_' prefix
            return $this->getTranslated($attribute);
        }

        return parent::__get($key);
    }
}
