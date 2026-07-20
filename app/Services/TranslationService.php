<?php

namespace App\Services;

use App\Models\Translation;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use OpenAI\Client;

class TranslationService
{
    protected Client $openai;
    protected string $defaultLanguage;
    protected array $supportedLanguages;
    protected int $cacheDuration;

    public function __construct(Client $openai)
    {
        $this->openai = $openai;
        $this->defaultLanguage = config('languages.default', 'en');
        $this->supportedLanguages = array_keys(config('languages.supported', []));
        $this->cacheDuration = config('languages.cache_duration', 60 * 24 * 7);
    }

    /**
     * Translate text to target language.
     */
    public function translate(
        string $text,
        string $targetLanguage,
        ?string $sourceLanguage = null,
        ?string $context = null
    ): string {
        if ($targetLanguage === $sourceLanguage || $targetLanguage === $this->defaultLanguage) {
            return $text;
        }

        if (!in_array($targetLanguage, $this->supportedLanguages)) {
            Log::warning("Unsupported language: {$targetLanguage}");
            return $text;
        }

        $cacheKey = $this->getCacheKey($text, $targetLanguage, $context);
        
        return Cache::remember($cacheKey, $this->cacheDuration, function () use ($text, $targetLanguage, $sourceLanguage, $context) {
            return $this->translateWithOpenAI($text, $targetLanguage, $sourceLanguage, $context);
        });
    }

    /**
     * Translate model field.
     */
    public function translateModelField(
        $model,
        string $field,
        string $targetLanguage,
        ?string $sourceLanguage = null
    ): string {
        $originalText = $model->$field ?? '';
        
        if (empty($originalText)) {
            return '';
        }

        // Check for existing translation in database
        $translation = $this->getCachedTranslation($model, $field, $targetLanguage);
        
        if ($translation && $translation->is_approved) {
            return $translation->translation;
        }

        // Generate new translation
        $translatedText = $this->translate(
            $originalText,
            $targetLanguage,
            $sourceLanguage,
            get_class($model) . '.' . $field
        );

        // Store translation in database
        $this->storeTranslation($model, $field, $targetLanguage, $originalText, $translatedText);

        return $translatedText;
    }

    /**
     * Translate with OpenAI API.
     */
    protected function translateWithOpenAI(
        string $text,
        string $targetLanguage,
        ?string $sourceLanguage,
        ?string $context
    ): array {
        try {
            $languageNames = config('languages.supported');
            $targetLanguageName = $languageNames[$targetLanguage]['name'] ?? $targetLanguage;
            $sourceLanguageName = $sourceLanguage 
                ? ($languageNames[$sourceLanguage]['name'] ?? $sourceLanguage)
                : 'auto-detect';

            $systemPrompt = $this->buildSystemPrompt($targetLanguageName, $context);
            $userPrompt = $this->buildUserPrompt($text, $sourceLanguageName, $targetLanguageName);

            $response = $this->openai->chat()->create([
                'model' => config('languages.openai.model', 'gpt-4'),
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => $userPrompt],
                ],
                'temperature' => config('languages.openai.temperature', 0.3),
                'max_tokens' => config('languages.openai.max_tokens', 2000),
                'response_format' => ['type' => 'json_object'],
            ]);

            $result = json_decode($response->choices[0]->message->content, true);

            return [
                'translation' => $result['translation'] ?? $text,
                'confidence' => $result['confidence'] ?? 0.8,
            ];

        } catch (\Exception $e) {
            Log::error('OpenAI translation error: ' . $e->getMessage());
            return [
                'translation' => $text,
                'confidence' => 0.0,
            ];
        }
    }

    /**
     * Build system prompt for translation.
     */
    protected function buildSystemPrompt(string $targetLanguage, ?string $context): string
    {
        $prompt = "You are a professional translator specializing in tourism and travel content. ";
        $prompt .= "Translate the given text to {$targetLanguage}. ";
        
        if ($context) {
            $prompt .= "Context: {$context}. ";
        }

        $prompt .= "
        
Requirements:
- Provide culturally appropriate translations, not literal word-for-word translations
- Maintain the tone and style appropriate for tourism content
- Preserve formatting (HTML tags, line breaks, etc.)
- For place names, keep the original name if it's a proper noun
- For currency, convert to appropriate format if mentioned
- Return response as JSON with 'translation' and 'confidence' (0.0 to 1.0) fields
- Confidence should reflect how certain you are about the translation quality";

        return $prompt;
    }

    /**
     * Build user prompt for translation.
     */
    protected function buildUserPrompt(string $text, string $sourceLanguage, string $targetLanguage): string
    {
        return "Translate the following text from {$sourceLanguage} to {$targetLanguage}:\n\n{$text}";
    }

    /**
     * Get cached translation from database.
     */
    protected function getCachedTranslation($model, string $field, string $language): ?Translation
    {
        return Translation::where('translatable_type', get_class($model))
            ->where('translatable_id', $model->id)
            ->where('field', $field)
            ->where('language', $language)
            ->approved()
            ->first();
    }

    /**
     * Store translation in database.
     */
    protected function storeTranslation(
        $model,
        string $field,
        string $language,
        string $originalText,
        string $translatedText,
        float $confidence = 0.8
    ): void {
        $result = is_array($translatedText) ? $translatedText : ['translation' => $translatedText, 'confidence' => $confidence];
        
        Translation::updateOrCreate(
            [
                'translatable_type' => get_class($model),
                'translatable_id' => $model->id,
                'field' => $field,
                'language' => $language,
            ],
            [
                'translation' => $result['translation'],
                'original_text' => $originalText,
                'confidence_score' => $result['confidence'],
                'is_approved' => $result['confidence'] >= config('languages.openai.min_confidence', 0.7),
            ]
        );
    }

    /**
     * Generate cache key for translation.
     */
    protected function getCacheKey(string $text, string $language, ?string $context): string
    {
        $hash = md5($text . ($context ?? ''));
        return "translation:{$language}:{$hash}";
    }

    /**
     * Clear translation cache for a model.
     */
    public function clearModelCache($model): void
    {
        Translation::where('translatable_type', get_class($model))
            ->where('translatable_id', $model->id)
            ->delete();
    }

    /**
     * Get translation statistics.
     */
    public function getStatistics(): array
    {
        return [
            'total_translations' => Translation::count(),
            'approved_translations' => Translation::approved()->count(),
            'manual_translations' => Translation::manual()->count(),
            'low_confidence' => Translation::where('confidence_score', '<', 0.7)->count(),
            'flagged_translations' => Translation::where('quality_flags', '>', 0)->count(),
        ];
    }

    /**
     * Batch translate model fields.
     */
    public function batchTranslate($model, array $fields, string $targetLanguage): array
    {
        $results = [];
        
        foreach ($fields as $field) {
            $results[$field] = $this->translateModelField($model, $field, $targetLanguage);
        }

        return $results;
    }

    /**
     * Format currency for locale.
     */
    public function formatCurrency(float $amount, string $language, ?string $currency = null): string
    {
        $currency = $currency ?? config("languages.supported.{$language}.currency", 'USD');
        $locale = config("languages.supported.{$language}.locale", 'en_US');
        
        $formatter = new \NumberFormatter($locale, \NumberFormatter::CURRENCY);
        return $formatter->formatCurrency($amount, $currency);
    }

    /**
     * Format date for locale.
     */
    public function formatDate($date, string $language): string
    {
        if (is_string($date)) {
            $date = new \DateTime($date);
        }
        
        $dateFormat = config("languages.supported.{$language}.date_format", 'F j, Y');
        $locale = config("languages.supported.{$language}.locale", 'en_US');
        
        $formatter = new \IntlDateFormatter(
            $locale,
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::NONE,
            null,
            \IntlDateFormatter::GREGORIAN,
            $dateFormat
        );
        
        return $formatter->format($date);
    }

    /**
     * Format time for locale.
     */
    public function formatTime($time, string $language): string
    {
        if (is_string($time)) {
            $time = new \DateTime($time);
        }
        
        $timeFormat = config("languages.supported.{$language}.time_format", 'g:i A');
        $locale = config("languages.supported.{$language}.locale", 'en_US');
        
        $formatter = new \IntlDateFormatter(
            $locale,
            \IntlDateFormatter::NONE,
            \IntlDateFormatter::SHORT,
            null,
            \IntlDateFormatter::GREGORIAN,
            $timeFormat
        );
        
        return $formatter->format($time);
    }

    /**
     * Format datetime for locale.
     */
    public function formatDateTime($datetime, string $language): string
    {
        if (is_string($datetime)) {
            $datetime = new \DateTime($datetime);
        }
        
        return $this->formatDate($datetime, $language) . ' ' . $this->formatTime($datetime, $language);
    }
}
