<?php

// Server-side messages about releasing Blobs. Keys match App\Exceptions\BlobReleaseException constants.
return [
    'errors' => [
        'not_owner' => 'This Blob does not belong to you.',
        'already_released' => 'This Blob has already been released.',
        'breeding' => 'This Blob is currently breeding and cannot be released.',
        'not_adult' => 'Only adult Blobs can be released.',
    ],
];
