# AI-Powered Multi-Language Translation System

Complete automatic multi-language support using OpenAI for your Laravel tourism application.

## Features

- **AI-Powered Translations**: Uses OpenAI GPT-4 for high-quality, culturally appropriate translations
- **Automatic Language Detection**: Detects user browser language and remembers preferences
- **Database Caching**: Stores translations to reduce API calls and costs
- **Quality Assurance**: Confidence scoring, user reporting, and admin approval workflow
- **Currency & Date Localization**: Automatic formatting based on user's locale
- **Manual Overrides**: Admin can edit and approve translations
- **Supported Languages**: English, Sinhala, Tamil, French, German, Russian (easily extensible)

## Installation

### 1. Run Database Migrations

```bash
php artisan migrate
```

This creates:
- `translations` table - Stores all translations
- `translation_reports` table - Stores user-reported translation issues
- Adds `preferred_language` and `preferred_currency` to `users` table

### 2. Configure Environment Variables

Add these to your `.env` file:

```env
# OpenAI API Configuration
OPENAI_API_KEY=your_openai_api_key_here
OPENAI_TRANSLATION_MODEL=gpt-4
OPENAI_TRANSLATION_TEMPERATURE=0.3
OPENAI_TRANSLATION_MAX_TOKENS=2000
```

**Important**: Get your OpenAI API key from https://platform.openai.com/api-keys

### 3. Configure Supported Languages

Edit `config/languages.php` to customize:
- Add/remove languages
- Change currency symbols
- Modify date/time formats
- Adjust quality thresholds

### 4. Register Service Provider (Already Done)

The `TranslationServiceProvider` is already registered in `config/app.php`.

### 5. Middleware (Already Done)

The `SetLanguage` middleware is already added to the web middleware group in `app/Http/Kernel.php`.

## Usage

### In Blade Templates

#### Simple Text Translation

```blade
@translate('Welcome to our platform')
```

#### Model Field Translation

```blade
@translateModel($package, 'title')
@translateModel($package, 'description')
```

#### Currency Formatting

```blade
@currency($price)
```

#### Date Formatting

```blade
@localizedDate($package->start_date)
```

#### Language Switcher Component

```blade
<x-language-switcher position="top-right" :showFlags="true" :showNames="true" />
```

### In PHP Code

#### Using the Translation Service

```php
use App\Services\TranslationService;

$translationService = app(TranslationService::class);

// Translate simple text
$translated = $translationService->translate('Hello World', 'si');

// Translate model field
$translatedTitle = $translationService->translateModelField($package, 'title', 'ta');

// Format currency
$price = $translationService->formatCurrency(100.50, 'fr');

// Format date
$date = $translationService->formatDate($package->created_at, 'de');
```

#### Using the Translatable Trait

Add the trait to your models:

```php
use App\Traits\Translatable;

class Package extends Model
{
    use Translatable;
    
    protected $translatable = ['title', 'description', 'itinerary'];
}
```

Then use it:

```php
// Get translated attribute
$translatedTitle = $package->getTranslated('title', 'si');

// Or use magic method
$translatedTitle = $package->translated_title;

// Get multiple translated attributes
$translations = $package->getTranslatedAttributes(['title', 'description'], 'ta');

// Check if translation exists
if ($package->hasTranslation('title', 'fr')) {
    // ...
}

// Get all translations for an attribute
$allTranslations = $package->getAttributeTranslations('title');
```

### Language Switching

#### Via URL Parameter

```
https://yourapp.com/packages?lang=si
```

#### Via Controller

```php
use App\Http\Controllers\LanguageController;

// Switch language
Route::get('/language/switch/{language}', [LanguageController::class, 'switch']);

// Update user preference (requires auth)
Route::post('/language/preference', [LanguageController::class, 'updatePreference']);
```

## Admin Interface

Access the translation management panel at:

```
/admin/translations
```

### Features

- **View All Translations**: Filter by language, status, confidence, type
- **Edit Translations**: Manually correct AI translations
- **Approve/Reject**: Control which translations are shown to users
- **Re-translate**: Regenerate translations using AI
- **Batch Operations**: Approve or delete multiple translations at once
- **Statistics**: View translation metrics and quality reports
- **Export**: Download translation data

### Quality Assurance

Users can report bad translations via:

```blade
<a href="{{ route('translations.report.create', $translation) }}">Report Issue</a>
```

Admins can view reports at `/admin/translations/reports`.

## Configuration Options

### Language Configuration (`config/languages.php`)

```php
'supported' => [
    'en' => [
        'name' => 'English',
        'native_name' => 'English',
        'locale' => 'en_US',
        'flag' => '🇺🇸',
        'direction' => 'ltr',
        'currency' => 'USD',
        'date_format' => 'F j, Y',
        'time_format' => 'g:i A',
    ],
    // ... more languages
],

'default' => 'en',
'auto_detect' => true,
'cache_duration' => 60 * 24 * 7, // 1 week

'openai' => [
    'model' => 'gpt-4',
    'temperature' => 0.3,
    'max_tokens' => 2000,
    'min_confidence' => 0.7,
],

'quality' => [
    'min_confidence' => 0.5,
    'max_flags' => 3,
],
```

## API Endpoints

### Public Endpoints

```
GET  /language/switch/{language}          - Switch language
POST /language/preference                 - Update user preference (auth)
GET  /language/available                  - Get available languages
GET  /language/current                    - Get current language info
```

### Translation Reporting (Auth Required)

```
GET  /translations/{translation}/report   - Show report form
POST /translations/{translation}/report   - Submit report
```

### Admin Endpoints (Admin Role Required)

```
GET    /admin/translations                    - List all translations
GET    /admin/translations/{translation}      - View translation details
GET    /admin/translations/{translation}/edit - Edit translation
PUT    /admin/translations/{translation}      - Update translation
POST   /admin/translations/{translation}/approve - Approve translation
POST   /admin/translations/{translation}/reject - Reject translation
DELETE /admin/translations/{translation}      - Delete translation
POST   /admin/translations/{translation}/retranslate - Re-translate with AI
GET    /admin/translations/reports            - View quality reports
DELETE /admin/translations/reports/{report}  - Dismiss report
POST   /admin/translations/batch-approve      - Batch approve
POST   /admin/translations/batch-delete       - Batch delete
GET    /admin/translations/statistics          - View statistics
GET    /admin/translations/export              - Export translations
```

## Best Practices

### 1. Content Preparation

- Store all content in English (your base language)
- Use clear, concise text for better translations
- Avoid idioms and culture-specific references
- Keep HTML tags simple and well-formed

### 2. Performance Optimization

- Translations are cached in database (1 week default)
- Consider pre-translating popular content
- Monitor OpenAI API usage and costs
- Use queue for bulk translation operations

### 3. Quality Management

- Regularly review low-confidence translations
- Encourage users to report issues
- Manually review important content (titles, descriptions)
- Set appropriate confidence thresholds

### 4. Adding New Languages

1. Add language configuration to `config/languages.php`
2. Update language switcher component if needed
3. Test translations for the new language
4. Monitor quality and adjust prompts if needed

## Troubleshooting

### Translations Not Showing

1. Check that migrations have been run
2. Verify OpenAI API key is set correctly
3. Check logs for errors: `php artisan log:tail`
4. Ensure language is in supported languages list

### Low Quality Translations

1. Adjust `temperature` in config (lower = more consistent)
2. Switch to GPT-4 if using GPT-3.5
3. Add more context to translation prompts
4. Manually edit and approve important translations

### High API Costs

1. Increase cache duration in config
2. Pre-translate and cache popular content
3. Use GPT-3.5 for less critical content
4. Implement rate limiting

### Language Not Switching

1. Check middleware is registered in Kernel
2. Verify session is working correctly
3. Check browser language detection is enabled
4. Clear cache: `php artisan cache:clear`

## Cost Estimation

Based on OpenAI GPT-4 pricing (as of 2024):

- **Input**: $0.03 per 1K tokens
- **Output**: $0.06 per 1K tokens

** Example: Translating a 100-word package description **
- ~150 input tokens = $0.0045
- ~200 output tokens = $0.012
- **Total per translation**: ~$0.0165

**With caching**: Only pay once per translation, then serve from database.

## Security Considerations

1. **API Key Security**: Never commit OpenAI API key to version control
2. **Rate Limiting**: Implement rate limiting on translation endpoints
3. **User Input**: Sanitize user input before translation
4. **Admin Access**: Protect admin translation routes with proper authorization
5. **Data Privacy**: Be aware that content is sent to OpenAI servers

## Extending the System

### Adding Custom Translation Context

Modify `TranslationService::buildSystemPrompt()` to add industry-specific context:

```php
protected function buildSystemPrompt(string $targetLanguage, ?string $context): string
{
    $prompt = "You are a professional translator specializing in tourism...";
    
    // Add custom context based on model type
    if (str_contains($context, 'Package')) {
        $prompt .= " Focus on travel destinations, activities, and experiences.";
    }
    
    return $prompt;
}
```

### Custom Translation Models

Create custom translation services for specific content types:

```php
class PackageTranslationService extends TranslationService
{
    protected function buildSystemPrompt(string $targetLanguage, ?string $context): string
    {
        // Package-specific translation logic
    }
}
```

## Support

For issues or questions:
1. Check Laravel logs: `storage/logs/laravel.log`
2. Review OpenAI API status: https://status.openai.com
3. Consult OpenAI documentation: https://platform.openai.com/docs

## License

This translation system is part of your tourism application. Ensure compliance with OpenAI's terms of service.
