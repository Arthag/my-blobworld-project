<?php

// Meldungen des Servers zu Gemeinschafts-Angeboten. Die Schlüssel entsprechen App\Exceptions\OfferException.
return [
    'errors' => [
        'not_owner' => 'Dieser Blob gehört dir nicht.',
        'limit_reached' => 'Du kannst höchstens :max aktive Angebote haben. Ziehe zuerst eines zurück.',
        'already_offered' => 'Für diesen Blob gibt es bereits ein aktives Angebot.',
        'invalid_fee' => 'Die Gebühr muss zwischen :min und :fee_max Münzen liegen.',
        'already_withdrawn' => 'Dieses Angebot wurde bereits zurückgezogen.',
    ],
];
