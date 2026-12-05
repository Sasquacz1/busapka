<?php

return [

    /*
    | Argon2id: odporny na łamanie na GPU (dużo pamięci na jedno sprawdzenie).
    | Testy przełączają na bcrypt (phpunit.xml), żeby były szybkie.
    | Przy logowaniu stary skrót jest przeliczany na bieżące ustawienia.
    */
    'driver' => env('HASH_DRIVER', 'argon2id'),

    'bcrypt' => [
        'rounds' => (int) env('BCRYPT_ROUNDS', 12),
        'verify' => env('HASH_VERIFY', true),
        'limit' => env('BCRYPT_LIMIT', null),
    ],

    'argon' => [
        'memory' => (int) env('ARGON_MEMORY', 65536), // KiB = 64 MiB
        'threads' => (int) env('ARGON_THREADS', 1),
        'time' => (int) env('ARGON_TIME', 4),
        'verify' => env('HASH_VERIFY', true),
    ],

    'rehash_on_login' => true,

];
