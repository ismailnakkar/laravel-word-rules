<?php

declare(strict_types=1);

namespace WordRules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use IntlBreakIterator;
use IntlRuleBasedBreakIterator;
use InvalidArgumentException;
use RuntimeException;

/**
 * Refuses text with fewer than $min or more than $max words, split by Unicode's word boundaries (UAX #29, through ICU):
 * a run of letters, digits, kana or ideographs is a word, so are dictionary words in Chinese, Japanese and Thai;
 * punctuation, spaces and emoji are not. Any other value passes, for `string` to refuse.
 */
final readonly class Words implements ValidationRule
{
    /** @throws InvalidArgumentException without a bound, with a negative one, or with $min above $max */
    public function __construct(private ?int $min = null, private ?int $max = null)
    {
        if ($min === null && $max === null) {
            throw new InvalidArgumentException('Words needs a min, a max or both.');
        }

        if (($min !== null && $min < 0) || ($max !== null && $max < 0)) {
            throw new InvalidArgumentException('Words takes no negative bound.');
        }

        if ($min !== null && $max !== null && $min > $max) {
            throw new InvalidArgumentException("Words' min ({$min}) is above its max ({$max}).");
        }
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            return;
        }

        $words = self::count($value);

        if ($words >= ($this->min ?? 0) && $words <= ($this->max ?? PHP_INT_MAX)) {
            return;
        }

        if ($this->min !== null && $this->max !== null) {
            $fail('word-rules::validation.words.between')->translateChoice($this->max, ['min' => $this->min, 'max' => $this->max]);
        } elseif ($this->min !== null) {
            $fail('word-rules::validation.words.min')->translateChoice($this->min, ['min' => $this->min]);
        } elseif ($this->max !== null) {
            $fail('word-rules::validation.words.max')->translateChoice($this->max, ['max' => $this->max]);
        }
    }

    /** @throws RuntimeException when ICU has no word break iterator or can't read the text */
    private static function count(string $text): int
    {
        // The root rules, so a count never depends on the server's default locale.
        $boundaries = IntlBreakIterator::createWordInstance('root');

        if (! $boundaries instanceof IntlRuleBasedBreakIterator) {
            throw new RuntimeException('ICU has no rule-based word break iterator.');
        }

        // Invalid UTF-8 is read as U+FFFD, so ICU refuses only a text over 2 GiB or one it has no memory for. Refused,
        // never counted as 0 words, which any max would let through.
        if (! $boundaries->setText($text)) {
            throw new RuntimeException('ICU could not read the text: ' . $boundaries->getErrorMessage());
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
