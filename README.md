# laravel-word-rules

A Laravel validation rule that counts words the Unicode way, in any script. `Words` refuses text with fewer or more words
than you allow, so "asdfgh" or "help!!!" can't stand in for a message.

Words are found by Unicode's word boundaries (UAX #29) through PHP's intl extension, not a regex, so Arabic, Chinese,
Japanese and Thai count as their readers would.

## Install

Needs PHP 8.4+, Laravel 13 and the `intl` extension (Composer checks all three).

```bash
composer require ismailnakkar/laravel-word-rules
```

Laravel discovers the service provider, which only loads the translations. There is nothing to publish.

## Usage

```php
use WordRules\Words;

public function rules(): array
{
    return [
        'message' => ['bail', 'required', 'string', 'max:5000', new Words(min: 5)],
        'summary' => ['bail', 'required', 'string', 'max:3000', new Words(max: 300)],
        'bio'     => ['bail', 'nullable', 'string', 'max:3000', new Words(min: 5, max: 300)],
    ];
}
```

Put a length cap (`max:`) and `bail` before `Words`: the rule reads the whole value, and Laravel runs every rule on a
field unless `bail` stops it at the first failure.

Give a `min`, a `max` or both; each end is allowed (`min: 5` takes 5 words). The constructor throws an
`InvalidArgumentException` without a bound, with a negative one or with `min` above `max`.

A value that isn't a string passes, so pair the rule with `string`. Like most rules it doesn't run on an empty field:
add `required` when the field must be filled.

## What counts as a word

The boundaries are ICU's root word rules, the same on every server whatever its default locale. A word is a run between
two boundaries that holds a letter, a digit, kana or an ideograph:

| Text                                        | Words |
|---------------------------------------------|------:|
| `¿Dónde está mi archivo hoy?`               |     5 |
| `لم أستلم دفعتي بعد يومين`                  |     5 |
| `مُحَمَّدٌ` (marks stay in their word)       |     1 |
| `aujourd'hui`, `l’adresse` (an apostrophe joins) | 1 each |
| `rendez-vous` (a hyphen splits)             |     2 |
| `3.14`, `1,000`                             | 1 each |
| `我喜欢学习中文`                             |     4 |
| `私は学生です`                               |     4 |
| `ฉันรักเธอ`                                 |     3 |
| `😀 ❤️ ✔️`, `!!! ... ¿?`                     |     0 |

Chinese, Japanese and Thai have no spaces between words, so ICU splits them with its dictionaries. An ICU upgrade may
split an uncommon phrase differently, by a word either way.

## Translations

The refusal is one of three lines in `word-rules::validation.words`, in en, fr, es and ar, with each language's plural
forms (Arabic's six included), so it reads right for any count:

| Key       | Given                  | Reads                                                |
|-----------|------------------------|------------------------------------------------------|
| `min`     | `min` only             | The message field must have at least 5 words.        |
| `max`     | `max` only             | The message field must not have more than 300 words. |
| `between` | both, too few or many  | The message field must have between 5 and 300 words. |

`between` takes its plural form from `:max`, as a range's noun follows its last number.

`:attribute` is the field's name from your `validation.attributes`, as for Laravel's own rules. To reword one, put
its key under `words` in `lang/vendor/word-rules/{locale}/validation.php`, every plural form of the language separated
by `|`; the other keys and languages keep the package's lines. Add a language the same way.

## Testing your app

Nothing to set up: the rule has no config, storage or I/O.

## Upgrading

### From 1.0

Require `^2.0`. `MinWords` is gone: one rule, `Words`, takes a min, a max or both.

1. **The rule.** `new MinWords(5)` becomes `new Words(min: 5)`.
2. **Its message.** `word-rules::validation.min-words` becomes `word-rules::validation.words.min`, beside the new
   `words.max` and `words.between`. A rewording of yours in `lang/vendor/word-rules` moves to the new key, with every
   plural form of its language.

## Development

`composer check` runs Pint (`--test`), PHPStan and PHPUnit. It needs no database.

## Licence

MIT, see [LICENSE](LICENSE).
