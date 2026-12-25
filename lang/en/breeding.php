<?php

// Server-side messages about breeding. Keys match App\Exceptions\BreedingException constants.
return [
    'errors' => [
        'same_blob' => 'A Blob cannot breed with itself.',
        'not_owner' => 'This Blob does not belong to you.',
        'wrong_gender' => 'Breeding needs one female and one male Blob.',
        'released' => 'Released Blobs cannot breed.',
        'not_adult' => 'Only adult Blobs can breed.',
        'not_in_box' => 'Only Blobs in a Blob Box can breed.',
        'already_breeding' => 'This Blob is already in a breeding session.',
        'box_busy' => 'The Breeding Box is busy. Collect the current offspring first.',
        'not_ready' => 'The offspring is not ready yet.',
        'already_collected' => 'This offspring has already been collected.',
        'nursery_full' => 'The Nursery is full. Move an adult out of the Nursery, then collect again.',
        'offer_unavailable' => 'This offer is no longer available.',
        'own_offer' => 'You cannot breed with your own offer. Use the Breeding Box instead.',
        'not_enough_coins' => 'You do not have enough coins for the fee.',
    ],
];
