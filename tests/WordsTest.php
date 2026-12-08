<?php

declare(strict_types=1);

namespace WordRules\Tests;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;
use Locale;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use WordRules\Words;

final class WordsTest extends TestCase
{
    /** @return array<string, array{string, int}> a message and the words it holds */
    public static function messages(): array
    {
        return [
            'one run of letters'                               => ['Ksdijfjdjsjsnsj', 1],
            'two words'                                        => ['hello there', 2],
            'Spanish, its accents and inverted mark'           => ['¿Dónde está mi archivo hoy?', 5],
            'Arabic'                                           => ['لم أستلم دفعتي بعد يومين', 5],
            'an apostrophe joins a word, a hyphen splits one'  => ["aujourd'hui rendez-vous est annulé demain", 6],
            'a typographic apostrophe joins a word'            => ['l’adresse n’existe plus', 3],
            'marks stay inside their word'                     => ['مُحَمَّدٌ', 1],
            'digits are words'                                 => ['Link 12 got 300 views', 5],
            'a decimal and a grouped number are one word each' => ['3.14 and 1,000', 3],
            'Chinese, by its dictionary'                       => ['我喜欢学习中文', 4],
            'Japanese, by its dictionary'                      => ['私は学生です', 4],
            'Thai, by its dictionary'                          => ['ฉันรักเธอ', 3],
            'emoji, colour ones included'                      => ['😀 ❤️ ☺️ ✔️ ⚠️ ☀️', 0],
            'punctuation only'                                 => ['!!! ... ¿? — « » ؟ 。', 0],
        ];
    }

    /** Exactly its words: enough for a min at that count and refused one above it, the reverse for a max. */
    #[DataProvider('messages')]
    public function test_a_message_holds_exactly_its_words(string $message, int $words): void
    {
        $this->assertTrue($this->passes($message, new Words(min: $words)), "{$message}: fewer than {$words} words");
        $this->assertFalse($this->passes($message, new Words(min: $words + 1)), "{$message}: more than {$words} words");
        $this->assertTrue($this->passes($message, new Words(max: $words)), "{$message}: more than {$words} words");
        $this->assertTrue($this->passes($message, new Words(min: $words, max: $words)), "{$message}: not {$words} words");

        if ($words > 0) {
            $this->assertFalse($this->passes($message, new Words(max: $words - 1)), "{$message}: fewer than {$words} words");
        }
    }

    /** Both ends of a range are inside it, one word past either is out. */
    #[TestWith([1, false])]
    #[TestWith([2, true])]
    #[TestWith([3, true])]
    #[TestWith([4, true])]
    #[TestWith([5, false])]
    public function test_a_range_takes_both_its_ends(int $words, bool $passes): void
    {
        $this->assertSame($passes, $this->passes(self::wordsOf($words), new Words(min: 2, max: 4)));
    }

    /** Not a string: left for `string` to refuse. */
    #[TestWith([null])]
    #[TestWith([['a', 'b']])]
    #[TestWith([42])]
    public function test_any_other_value_passes(mixed $value): void
    {
        $this->assertTrue($this->passes($value, new Words(min: 5)));
        $this->assertTrue($this->passes($value, new Words(max: 0)));
        $this->assertTrue($this->passes($value, new Words(min: 5, max: 300)));
    }

    #[TestWith([null, null, 'Words needs a min, a max or both.'])]
    #[TestWith([-1, null, 'Words takes no negative bound.'])]
    #[TestWith([null, -1, 'Words takes no negative bound.'])]
    #[TestWith([-5, -1, 'Words takes no negative bound.'])]
    #[TestWith([6, 5, "Words' min (6) is above its max (5)."])]
    public function test_a_rule_without_a_sound_bound_is_refused(?int $min, ?int $max, string $reason): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage($reason);

        new Words(min: $min, max: $max);
    }

    #[TestWith([0, null])]
    #[TestWith([null, 0])]
    #[TestWith([0, 0])]
    #[TestWith([5, 5])]
    public function test_zero_and_a_single_count_are_sound_bounds(?int $min, ?int $max): void
    {
        // Not blank, which Laravel never hands to the rule.
        $message = ($min ?? 0) === 0 ? '...' : self::wordsOf($min);

        $this->assertTrue($this->passes($message, new Words(min: $min, max: $max)));
    }

    /** The root rules: a default locale that splits 'e.g.' and a host name at their dots changes nothing. */
    public function test_the_count_is_the_same_whatever_the_default_locale(): void
    {
        $default = Locale::getDefault();

        try {
            Locale::setDefault('en_US_POSIX');

            $this->assertTrue($this->passes('e.g. www.example.com', new Words(min: 2, max: 2)));
        } finally {
            Locale::setDefault($default);
        }
    }

    #[TestWith(['en', 1, 'The message field must have at least 1 word.'])]
    #[TestWith(['en', 5, 'The message field must have at least 5 words.'])]
    #[TestWith(['fr', 1, 'Le champ message doit contenir au moins 1 mot.'])]
    #[TestWith(['fr', 5, 'Le champ message doit contenir au moins 5 mots.'])]
    #[TestWith(['es', 1, 'El campo message debe tener al menos 1 palabra.'])]
    #[TestWith(['es', 5, 'El campo message debe tener al menos 5 palabras.'])]
    #[TestWith(['ar', 1, 'يجب أن يحتوي حقل message على كلمة واحدة على الأقل.'])]
    #[TestWith(['ar', 2, 'يجب أن يحتوي حقل message على كلمتين على الأقل.'])]
    #[TestWith(['ar', 5, 'يجب أن يحتوي حقل message على 5 كلمات على الأقل.'])]
    #[TestWith(['ar', 103, 'يجب أن يحتوي حقل message على 103 كلمات على الأقل.'])]
    #[TestWith(['ar', 11, 'يجب أن يحتوي حقل message على 11 كلمة على الأقل.'])]
    #[TestWith(['ar', 100, 'يجب أن يحتوي حقل message على 100 كلمة على الأقل.'])]
    public function test_too_few_words_names_the_minimum_in_the_plural_form_its_language_needs(string $locale, int $min, string $line): void
    {
        $this->assertSame([$line], $this->errors($locale, '...', new Words(min: $min)));
    }

    #[TestWith(['en', 1, 'The message field must not have more than 1 word.'])]
    #[TestWith(['en', 300, 'The message field must not have more than 300 words.'])]
    #[TestWith(['fr', 1, 'Le champ message ne doit pas contenir plus de 1 mot.'])]
    #[TestWith(['fr', 300, 'Le champ message ne doit pas contenir plus de 300 mots.'])]
    #[TestWith(['es', 1, 'El campo message no debe tener más de 1 palabra.'])]
    #[TestWith(['es', 300, 'El campo message no debe tener más de 300 palabras.'])]
    #[TestWith(['ar', 0, 'يجب ألا يحتوي حقل message على أكثر من 0 كلمة.'])]
    #[TestWith(['ar', 1, 'يجب ألا يحتوي حقل message على أكثر من كلمة واحدة.'])]
    #[TestWith(['ar', 2, 'يجب ألا يحتوي حقل message على أكثر من كلمتين.'])]
    #[TestWith(['ar', 3, 'يجب ألا يحتوي حقل message على أكثر من 3 كلمات.'])]
    #[TestWith(['ar', 5, 'يجب ألا يحتوي حقل message على أكثر من 5 كلمات.'])]
    #[TestWith(['ar', 11, 'يجب ألا يحتوي حقل message على أكثر من 11 كلمة.'])]
    #[TestWith(['ar', 100, 'يجب ألا يحتوي حقل message على أكثر من 100 كلمة.'])]
    #[TestWith(['ar', 103, 'يجب ألا يحتوي حقل message على أكثر من 103 كلمات.'])]
    public function test_too_many_words_names_the_maximum_in_the_plural_form_its_language_needs(string $locale, int $max, string $line): void
    {
        $this->assertSame([$line], $this->errors($locale, self::wordsOf($max + 1), new Words(max: $max)));
    }

    /** Too few or too many, a range says both its ends, its noun agreeing with the maximum. */
    #[TestWith(['en', 0, 1, 'The message field must have between 0 and 1 word.'])]
    #[TestWith(['en', 5, 300, 'The message field must have between 5 and 300 words.'])]
    #[TestWith(['fr', 0, 1, 'Le champ message doit contenir entre 0 et 1 mot.'])]
    #[TestWith(['fr', 5, 300, 'Le champ message doit contenir entre 5 et 300 mots.'])]
    #[TestWith(['es', 0, 1, 'El campo message debe tener entre 0 y 1 palabra.'])]
    #[TestWith(['es', 5, 300, 'El campo message debe tener entre 5 y 300 palabras.'])]
    #[TestWith(['ar', 0, 0, 'يجب أن يحتوي حقل message على ما بين 0 و0 كلمة.'])]
    #[TestWith(['ar', 0, 1, 'يجب أن يحتوي حقل message على ما بين 0 وكلمة واحدة.'])]
    #[TestWith(['ar', 1, 2, 'يجب أن يحتوي حقل message على ما بين 1 وكلمتين.'])]
    #[TestWith(['ar', 3, 10, 'يجب أن يحتوي حقل message على ما بين 3 و10 كلمات.'])]
    #[TestWith(['ar', 5, 20, 'يجب أن يحتوي حقل message على ما بين 5 و20 كلمة.'])]
    #[TestWith(['ar', 5, 300, 'يجب أن يحتوي حقل message على ما بين 5 و300 كلمة.'])]
    #[TestWith(['ar', 50, 103, 'يجب أن يحتوي حقل message على ما بين 50 و103 كلمات.'])]
    public function test_a_range_names_both_ends_in_the_plural_form_its_maximum_needs(string $locale, int $min, int $max, string $line): void
    {
        $rule = new Words(min: $min, max: $max);

        $this->assertSame([$line], $this->errors($locale, self::wordsOf($max + 1), $rule), 'too many');

        if ($min > 0) {
            $this->assertSame([$line], $this->errors($locale, '...', $rule), 'too few');
        }
    }

    private function passes(mixed $message, Words $rule): bool
    {
        return Validator::make(['message' => $message], ['message' => [$rule]])->passes();
    }

    /** @return list<string> */
    private function errors(string $locale, string $message, Words $rule): array
    {
        App::setLocale($locale);

        return Validator::make(['message' => $message], ['message' => [$rule]])->errors()->get('message');
    }

    private static function wordsOf(int $count): string
    {
        return trim(str_repeat('word ', $count));
    }
}
