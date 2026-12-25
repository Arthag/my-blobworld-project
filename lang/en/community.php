<?php

// Server-side messages about community breeding offers. Keys match App\Exceptions\OfferException constants.
return [
    'errors' => [
        'not_owner' => 'This Blob does not belong to you.',
        'limit_reached' => 'You can have at most :max active offers. Withdraw one first.',
        'already_offered' => 'This Blob already has an active offer.',
        'invalid_fee' => 'The fee must be between :min and :fee_max coins.',
        'already_withdrawn' => 'This offer has already been withdrawn.',
    ],
];
