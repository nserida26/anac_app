<?php

return [
    'link'     => 'User guide',
    'title'    => 'User guide',
    'subtitle' => 'From creating your account to submitting an authorization request, step by step.',
    'contents' => 'Contents',
    'video'    => 'Watch the demo video',

    'browser_outdated' => 'Your browser is outdated: some features may not work. Please use a recent version of Chrome, Firefox or Edge.',
    'close'            => 'Close',

    // Guided tour of the applicant area
    'visite' => [
        'replay'   => 'Replay the tour',
        'progress' => 'Step :n of :total',
        'previous' => 'Previous',
        'next'     => 'Next',
        'skip'     => 'Skip',
        'finish'   => 'Finish',
        'steps'    => [
            'profil'  => ['title' => 'Complete your profile', 'text' => 'This is the first step: you will then be able to create a request.'],
            'ajouter' => ['title' => 'Create a request', 'text' => 'Click here to begin. You can complete it before submitting it.'],
            'statut'  => ['title' => 'Track your requests', 'text' => 'All your requests are in this list. The "Status" column shows their progress.'],
            'actions' => ['title' => 'Act on a request', 'text' => 'These buttons let you view, complete, submit or print a request. They change with its progress.'],
            'menu'    => ['title' => 'Your account', 'text' => 'Find your profile, password, user guide and logout here.'],
        ],
    ],

    'sections' => [
        'inscription' => [
            'icon'  => 'fas fa-user-plus',
            'title' => 'Create an account',
            'steps' => [
                'From the home page, open the registration page.',
                'Choose your country code and enter your WhatsApp number.',
                'Enter an email address you can access, then a password of at least 8 characters (uppercase, lowercase, number and symbol), twice.',
                'Choose the authorization account type for flight authorization requests, then submit the form.',
            ],
        ],
        'confirmation' => [
            'icon'  => 'fas fa-envelope-open-text',
            'title' => 'Confirm your email address',
            'steps' => [
                'Open the email sent by ANAC and click the verification button. The link is valid for 60 minutes.',
                'If you cannot find the email, check your spam folder.',
                'If the link has expired, sign in: the page displayed lets you request a new one.',
            ],
        ],
        'connexion' => [
            'icon'  => 'fas fa-sign-in-alt',
            'title' => 'Sign in and log out',
            'steps' => [
                'Open the login page, then enter your email address and password.',
                'After :minutes minutes without activity, you are logged out automatically and must sign in again.',
                'On a shared computer, always log out from your account menu.',
            ],
        ],
        'mot-de-passe' => [
            'icon'  => 'fas fa-key',
            'title' => 'Recover access if you forgot your password',
            'steps' => [
                'On the login page, click the forgotten password link.',
                'Enter the email address of your account.',
                'Open the email you receive, click the link and choose a new password.',
            ],
        ],
        'demande' => [
            'icon'  => 'fas fa-plane-departure',
            'title' => 'Submit an authorization request',
            'steps' => [
                'First complete your profile from your account menu.',
                'In your list of requests, click the button to add a request, then enter the authorization type, operator, flight type and dates.',
                'Open the request with the pencil button, then add the flights, aircraft and required documents.',
                'Click the send button (paper plane). It only appears once the request is complete. After submission, the request can no longer be edited.',
                'Follow the progress in the status column. Once the authorization is issued, a button lets you print it.',
            ],
        ],
    ],
];
