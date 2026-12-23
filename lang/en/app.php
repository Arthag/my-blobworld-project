<?php

// UI strings shared with React (see App\Support\TranslationBundle).
// Keep lang/de/app.php in sync; missing German keys fall back to these.
return [
    'nav' => [
        'nursery' => 'Nursery',
        'boxes' => 'Blob Boxes',
        'field' => 'Open Field',
        'blobs' => 'My Blobs',
        'login' => 'Log in',
        'register' => 'Create account',
        'logout' => 'Log out',
        'language' => 'Language',
    ],
    'welcome' => [
        'tagline' => 'Collect, raise and breed Blobs.',
        'intro' => 'Discover new colors, shapes and surfaces by breeding generation after generation.',
    ],
    'auth' => [
        'login_title' => 'Log in',
        'register_title' => 'Create your account',
        'name' => 'Name',
        'email' => 'Email',
        'password' => 'Password',
        'password_confirmation' => 'Confirm password',
        'remember' => 'Remember me',
        'submit_login' => 'Log in',
        'submit_register' => 'Create account',
        'no_account' => 'No account yet?',
        'has_account' => 'Already have an account?',
    ],
    'blobs' => [
        'title' => 'My Blobs',
        'empty' => 'You do not have any Blobs yet.',
        'born_today' => 'Born today',
        'age_day' => ':count day old',
        'age_days' => ':count days old',
        'size' => 'Size :size',
        'not_placed' => 'Not in a habitat',
        'habitats' => 'Habitats',
    ],
    'habitat' => [
        'blob_box' => 'Blob Box :position',
        'nursery' => 'Nursery',
        'open_field' => 'Open Field',
        'occupancy' => ':occupied / :capacity',
    ],
    'boxes' => [
        'title' => 'Blob Boxes',
        'empty' => 'Empty box',
    ],
    'field' => [
        'title' => 'Open Field',
        'occupancy' => ':occupied / :capacity Blobs',
        'free_spot' => 'Free spot',
    ],
    'nursery' => [
        'title' => 'Nursery',
        'intro' => 'Newborn Blobs grow up here. Adults can move to a Blob Box or the Open Field.',
        'occupancy' => ':occupied / :capacity Blobs',
        'empty' => 'The Nursery is empty. Newborn Blobs will appear here.',
        'free_spot' => 'Free spot',
        'ready' => 'Ready to move',
        'time_left' => 'Adult in :time',
        'size' => 'Size :visual (adult size :adult)',
        'unit_days' => ':count d',
        'unit_hours' => ':count h',
        'unit_minutes' => ':count min',
        'less_than_minute' => 'less than a minute',
    ],
    'lights' => [
        'on' => 'Lights on',
        'off' => 'Lights off',
        'all' => 'All lights',
    ],
    'move' => [
        'label' => 'Move to…',
        'submit' => 'Move',
        'none' => 'No free habitat',
        'full' => 'full',
    ],
    'lock' => [
        'breeding' => 'Currently breeding',
        'nursery_not_adult' => 'Still growing up',
        'released' => 'Released',
    ],
    'gender' => [
        'male' => 'Male',
        'female' => 'Female',
    ],
    'growth' => [
        'baby' => 'Baby',
        'juvenile' => 'Juvenile',
        'adult' => 'Adult',
    ],
    'material' => [
        'smooth' => 'Smooth',
        'barky' => 'Barky',
        'shiny' => 'Shiny',
    ],
];
