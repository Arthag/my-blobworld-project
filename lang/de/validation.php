<?php

// Alle Regeln, die Blobworld verwendet (siehe tests/Feature/LocalizationTest.php). Nicht verwendete Regeln des Frameworks
// fallen auf Englisch zurück; sie können in der Oberfläche nicht auftreten.
return [
    'confirmed' => 'Die Bestätigung von :attribute stimmt nicht überein.',
    'email' => ':Attribute muss eine gültige E-Mail-Adresse sein.',
    'in' => 'Der gewählte Wert für :attribute ist ungültig.',
    'integer' => ':Attribute muss eine ganze Zahl sein.',
    'lowercase' => ':Attribute muss in Kleinbuchstaben geschrieben sein.',
    'max' => [
        'numeric' => ':Attribute darf nicht größer als :max sein.',
        'string' => ':Attribute darf nicht länger als :max Zeichen sein.',
    ],
    'min' => [
        'numeric' => ':Attribute muss mindestens :min sein.',
        'string' => ':Attribute muss mindestens :min Zeichen lang sein.',
    ],
    'numeric' => ':Attribute muss eine Zahl sein.',
    'password' => [
        'letters' => ':Attribute muss mindestens einen Buchstaben enthalten.',
        'mixed' => ':Attribute muss mindestens einen Groß- und einen Kleinbuchstaben enthalten.',
        'numbers' => ':Attribute muss mindestens eine Ziffer enthalten.',
        'symbols' => ':Attribute muss mindestens ein Sonderzeichen enthalten.',
        'uncompromised' => ':Attribute ist in einem Datenleck aufgetaucht. Bitte wähle ein anderes.',
    ],
    'required' => ':Attribute ist erforderlich.',
    'string' => ':Attribute muss ein Text sein.',
    'unique' => ':Attribute ist bereits vergeben.',
    'attributes' => [
        'name' => 'Der Name',
        'email' => 'Die E-Mail-Adresse',
        'password' => 'Das Passwort',
        'password_confirmation' => 'Die Passwort-Bestätigung',
        'locale' => 'Die Sprache',
        'blob_id' => 'Der Blob',
        'mother_id' => 'Die Mutter',
        'father_id' => 'Der Vater',
        'habitat_id' => 'Der Lebensraum',
        'fee' => 'Die Gebühr',
        'gender' => 'Das Geschlecht',
        'owner' => 'Der Besitzer',
        'min_community' => 'Die Mindestzahl an Community-Zuchten',
        'purchased' => 'Die Anzahl der gekauften Blob-Boxen',
        'page' => 'Die Seite',
    ],
];
