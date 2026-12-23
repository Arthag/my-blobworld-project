<?php

/*
| Balancing values and settings for Blobworld.
|
| Some of these answer questions that are still open in docs/game-design.md section 19; see
| docs/decisions.md before relying on them.
*/

return [

    // Languages with files in lang/. The first one is the default.
    'locales' => ['en', 'de'],

    // Initial player setup (docs/game-design.md section 2). Starting quantities may change.
    'starter' => [
        'blob_boxes' => 3,
        'nurseries' => 1,
        'open_fields' => 1,
    ],

    // Slots per habitat. Blob Box and Open Field values come from the game design.
    // Nursery capacity of 3 is decided in docs/decisions.md 3.1.
    'capacity' => [
        'blob_box' => 1,
        'open_field' => 10,
        'nursery' => 3,
    ],

    // A Blob is a baby until it is this many days old, then a juvenile until the second
    // value, and an adult from then on (docs/game-design.md section 7, proposed rules).
    'growth' => [
        'juvenile_after_days' => 1,
        'adult_after_days' => 3,
    ],

    // Adult size range (docs/game-design.md section 3).
    'size' => [
        'min' => 0.5,
        'max' => 2.0,
    ],

];
