<?php

declare(strict_types=1);

// Arabic's six plural forms, in Laravel's order: 0, 1, 2, then by the last two digits: 3 to 10, 11 to 99, the rest.
// A range's noun follows its last number, so `between` is chosen by :max.
return [
    'words' => [
        'min' => 'يجب أن يحتوي حقل :attribute على :min كلمة على الأقل.'
            . '|يجب أن يحتوي حقل :attribute على كلمة واحدة على الأقل.'
            . '|يجب أن يحتوي حقل :attribute على كلمتين على الأقل.'
            . '|يجب أن يحتوي حقل :attribute على :min كلمات على الأقل.'
            . '|يجب أن يحتوي حقل :attribute على :min كلمة على الأقل.'
            . '|يجب أن يحتوي حقل :attribute على :min كلمة على الأقل.',
        'max' => 'يجب ألا يحتوي حقل :attribute على أكثر من :max كلمة.'
            . '|يجب ألا يحتوي حقل :attribute على أكثر من كلمة واحدة.'
            . '|يجب ألا يحتوي حقل :attribute على أكثر من كلمتين.'
            . '|يجب ألا يحتوي حقل :attribute على أكثر من :max كلمات.'
            . '|يجب ألا يحتوي حقل :attribute على أكثر من :max كلمة.'
            . '|يجب ألا يحتوي حقل :attribute على أكثر من :max كلمة.',
        'between' => 'يجب أن يحتوي حقل :attribute على ما بين :min و:max كلمة.'
            . '|يجب أن يحتوي حقل :attribute على ما بين :min وكلمة واحدة.'
            . '|يجب أن يحتوي حقل :attribute على ما بين :min وكلمتين.'
            . '|يجب أن يحتوي حقل :attribute على ما بين :min و:max كلمات.'
            . '|يجب أن يحتوي حقل :attribute على ما بين :min و:max كلمة.'
            . '|يجب أن يحتوي حقل :attribute على ما بين :min و:max كلمة.',
    ],
];
