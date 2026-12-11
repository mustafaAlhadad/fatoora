<?php

namespace App\Providers;

use Anthropic\Client;
use App\Services\ClaudeReceiptReader;
use App\Services\GeminiReceiptReader;
use App\Services\ReceiptReader;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // AI_PROVIDER in .env picks the implementation; the rest of the app only sees ReceiptReader
        $this->app->bind(ReceiptReader::class, fn () => match (config('services.ai_provider')) {
            'gemini' => new GeminiReceiptReader(
                config('services.gemini.key'),
                config('services.gemini.model'),
            ),
            default => new ClaudeReceiptReader(
                new Client(apiKey: config('services.anthropic.key')),
                config('services.anthropic.model'),
            ),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
