<?php

declare(strict_types=1);

// Arabic's six plural forms, in Laravel's order: 0, 1, 2, then by the last two digits: 3 to 10, 11 to 99, the rest.
return [
    'min-words' => 'يجب أن يحتوي حقل :attribute على :min كلمة على الأقل.'
        . '|يجب أن يحتوي حقل :attribute على كلمة واحدة على الأقل.'
        . '|يجب أن يحتوي حقل :attribute على كلمتين على الأقل.'
        . '|يجب أن يحتوي حقل :attribute على :min كلمات على الأقل.'
        . '|يجب أن يحتوي حقل :attribute على :min كلمة على الأقل.'
        . '|يجب أن يحتوي حقل :attribute على :min كلمة على الأقل.',
];
