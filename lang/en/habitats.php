<?php

// Server-side messages about moving Blobs. Keys match App\Exceptions\BlobMoveException constants.
return [
    'errors' => [
        'not_owner' => 'This habitat does not belong to you.',
        'released' => 'Released Blobs cannot be moved.',
        'breeding' => 'This Blob is currently breeding and cannot be moved.',
        'offered' => 'This Blob is offered to the community. Withdraw the offer first.',
        'nursery_not_adult' => 'Blobs can leave the Nursery once they are adults.',
        'invalid_target' => 'Blobs cannot be moved into this habitat.',
        'habitat_full' => 'That habitat is full.',
    ],
];
