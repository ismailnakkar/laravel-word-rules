# laravel-word-rules

Laravel validation rules that count words the Unicode way, in any script. `MinWords` refuses text with fewer words than
you ask for, so "asdfgh" or "help!!!" can't stand in for a message.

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
use WordRules\MinWords;

public function rules(): array
{
    return [
        'message' => ['required', 'string', new MinWords(5), 'max:5000'],
    ];
}
```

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

The refusal is `word-rules::validation.min-words`, in en, fr, es and ar, with each language's plural forms (Arabic's
six included), so it reads right for any minimum:

> The message field must have at least 5 words.

`:attribute` is the field's name from your `validation.attributes`, as for Laravel's own rules. To reword it, put the
key in `lang/vendor/word-rules/{locale}/validation.php`, every plural form of the language separated by `|`; the other
languages keep the package's line. Add a language the same way.

## Testing your app

Nothing to set up: the rule has no config, storage or I/O.

## Upgrading

1.0 is the first release: there is nothing to upgrade from. Each later release adds its `### From X.Y` here, newest
first.

## Development

`composer check` runs Pint (`--test`), PHPStan and PHPUnit. It needs no database.

## Licence

MIT, see [LICENSE](LICENSE).
