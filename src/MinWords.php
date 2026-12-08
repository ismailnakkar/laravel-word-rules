<?php

declare(strict_types=1);

namespace WordRules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use IntlBreakIterator;
use IntlRuleBasedBreakIterator;
use RuntimeException;

/**
 * Refuses text with fewer than $min words, split by Unicode's word boundaries (UAX #29, through ICU): a run of letters,
 * digits, kana or ideographs is a word, so are dictionary words in Chinese, Japanese and Thai; punctuation, spaces and
 * emoji are not. Any other value passes, for `string` to refuse.
 */
final readonly class MinWords implements ValidationRule
{
    public function __construct(private int $min) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && self::count($value) < $this->min) {
            $fail('word-rules::validation.min-words')->translateChoice($this->min, ['min' => $this->min]);
        }
    }

    private static function count(string $text): int
    {
        // The root rules, so a count never depends on the server's default locale.
        $boundaries = IntlBreakIterator::createWordInstance('root');

        if (! $boundaries instanceof IntlRuleBasedBreakIterator) {
            throw new RuntimeException('ICU has no rule-based word break iterator.');
        }

        if (! $boundaries->setText($text)) {
            return 0;
        }

        $words = 0;

        // Each boundary's rule status describes the run it closes: WORD_NONE (below WORD_NONE_LIMIT) for spaces,
        // punctuation and emoji, a word status (letter, number, kana, ideo) otherwise.
        foreach ($boundaries as $boundary) {
            if ($boundaries->getRuleStatus() >= IntlBreakIterator::WORD_NONE_LIMIT) {
                $words++;
            }
        }

        return $words;
    }
}
