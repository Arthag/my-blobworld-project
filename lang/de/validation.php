<?php

// Nur die Regeln, die Blobworld verwendet. Alles andere fällt auf Englisch zurück.
return [
    'confirmed' => 'Die Bestätigung von :attribute stimmt nicht überein.',
    'email' => ':Attribute muss eine gültige E-Mail-Adresse sein.',
    'in' => 'Der gewählte Wert für :attribute ist ungültig.',
    'lowercase' => ':Attribute muss in Kleinbuchstaben geschrieben sein.',
    'max' => [
        'string' => ':Attribute darf nicht länger als :max Zeichen sein.',
    ],
    'min' => [
        'string' => ':Attribute muss mindestens :min Zeichen lang sein.',
    ],
    'required' => ':Attribute ist erforderlich.',
    'string' => ':Attribute muss ein Text sein.',
    'unique' => ':Attribute ist bereits vergeben.',
    'attributes' => [
        'name' => 'Name',
        'email' => 'E-Mail',
        'password' => 'Passwort',
        'locale' => 'Sprache',
    ],
];
