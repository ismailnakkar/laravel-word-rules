<?php

declare(strict_types=1);

namespace WordRules\Tests;

use Illuminate\Support\Arr;
use Illuminate\Translation\MessageSelector;

final class TranslationsTest extends TestCase
{
    public function test_every_language_has_the_english_keys_in_order(): void
    {
        $english = $this->lines('en');

        foreach ($this->languages() as $language) {
            $this->assertSame(array_keys($english), array_keys($this->lines($language)), $language);
        }
    }

    /** One form per plural form Laravel picks for the language, so no count falls back to the first. */
    public function test_every_line_has_each_plural_form_of_its_language(): void
    {
        $selector = new MessageSelector;

        foreach ($this->languages() as $language) {
            $forms = 1 + max(array_map(fn (int $count): int => $selector->getPluralIndex($language, $count), range(0, 200)));

            foreach ($this->lines($language) as $key => $line) {
                $this->assertCount($forms, explode('|', $line), "{$language}: {$key}");
            }
        }
    }

    /** @return array<string, string> each line by its dotted key */
    private function lines(string $language): array
    {
        return Arr::dot(require __DIR__ . "/../lang/{$language}/validation.php");
    }

    /** @return list<string> */
    private function languages(): array
    {
        $languages = array_map(basename(...), glob(__DIR__ . '/../lang/*', GLOB_ONLYDIR) ?: []);
        $this->assertSame(['ar', 'en', 'es', 'fr'], $languages);

        return $languages;
    }
}
