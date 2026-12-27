<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],
    'ultramsg' => [
        // À passer à false si l'abonnement est suspendu : aucun appel n'est alors émis.
        // Une variable absente ou vide laisse le service actif.
        'enabled' => ! in_array(env('WHATSAPP_ENABLED'), [false, 0, '0'], true),

        'base_url' => env('ULTRAMSG_BASE_URL', 'https://api.ultramsg.com'),

        // Canal utilisé quand aucun processus n'est précisé
        'default' => 'licences',

        // Une instance UltraMsg par processus métier
        'channels' => [
            'licences' => [
                'instance_id' => env('ULTRAMSG_INSTANCE_ID'),
                'token'       => env('ULTRAMSG_TOKEN'),
            ],
            // Repli sur l'instance licences tant que la nouvelle n'est pas configurée
            // (`?:` car une variable déclarée vide dans .env vaut '' et non null)
            'autorisations' => [
                'instance_id' => env('ULTRAMSG_AUTORISATIONS_INSTANCE_ID') ?: env('ULTRAMSG_INSTANCE_ID'),
                'token'       => env('ULTRAMSG_AUTORISATIONS_TOKEN') ?: env('ULTRAMSG_TOKEN'),
            ],
        ],
    ],

];
