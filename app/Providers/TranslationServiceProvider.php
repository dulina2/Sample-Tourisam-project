<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Blade;
use App\Services\TranslationService;

class TranslationServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton(TranslationService::class, function ($app) {
            return new TranslationService($app->make('openai'));
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // @translate directive for simple text translation
        Blade::directive('translate', function ($expression) {
            return "<?php echo app('translation')->translate({$expression}, app()->getLocale()); ?>";
        });

        // @translateModel directive for model field translation
        Blade::directive('translateModel', function ($expression) {
            return "<?php echo app('translation')->translateModelField({$expression}, app()->getLocale()); ?>";
        });

        // @langName directive to get language name
        Blade::directive('langName', function ($expression) {
            return "<?php echo config('languages.supported.' . {$expression} . '.name', {$expression}); ?>";
        });

        // @langFlag directive to get language flag emoji
        Blade::directive('langFlag', function ($expression) {
            return "<?php echo config('languages.supported.' . {$expression} . '.flag', ''); ?>";
        });

        // @currency directive for currency formatting
        Blade::directive('currency', function ($expression) {
            return "<?php echo app('translation')->formatCurrency({$expression}, app()->getLocale()); ?>";
        });

        // @date directive for localized date formatting
        Blade::directive('localizedDate', function ($expression) {
            return "<?php echo app('translation')->formatDate({$expression}, app()->getLocale()); ?>";
        });
    }
}
