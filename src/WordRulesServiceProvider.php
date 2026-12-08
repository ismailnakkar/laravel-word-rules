<?php

declare(strict_types=1);

namespace WordRules;

use Illuminate\Support\ServiceProvider;

/** @internal */
final class WordRulesServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../lang', 'word-rules');
    }
}
