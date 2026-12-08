<?php

declare(strict_types=1);

namespace WordRules\Tests;

use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestWith;
use WordRules\MinWords;

final class MinWordsTest extends TestCase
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

    /** Exactly its words: enough at that count, refused one above it. */
    #[DataProvider('messages')]
    public function test_a_message_holds_exactly_its_words(string $message, int $words): void
    {
        $this->assertTrue($this->passes($message, $words), "{$message}: fewer than {$words} words");
        $this->assertFalse($this->passes($message, $words + 1), "{$message}: more than {$words} words");
    }

    /** Not a string: left for `string` to refuse. */
    #[TestWith([null])]
    #[TestWith([['a', 'b']])]
    #[TestWith([42])]
    public function test_any_other_value_passes(mixed $value): void
    {
        $this->assertTrue(Validator::make(['message' => $value], ['message' => [new MinWords(5)]])->passes());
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
    public function test_the_refusal_names_the_minimum_in_the_plural_form_its_language_needs(string $locale, int $min, string $line): void
    {
        App::setLocale($locale);

        $validator = Validator::make(['message' => '...'], ['message' => [new MinWords($min)]]);

        $this->assertSame([$line], $validator->errors()->get('message'));
    }

    private function passes(string $message, int $min): bool
    {
        return Validator::make(['message' => $message], ['message' => [new MinWords($min)]])->passes();
    }
}
