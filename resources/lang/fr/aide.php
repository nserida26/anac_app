<?php

return [
    'link'     => 'Guide d\'utilisation',
    'title'    => 'Guide d\'utilisation',
    'subtitle' => 'De la création de votre compte au dépôt d\'une demande d\'autorisation, étape par étape.',
    'contents' => 'Sommaire',
    'video'    => 'Voir la vidéo de démonstration',

    'browser_outdated' => 'Votre navigateur est obsolète : certaines fonctions de l\'application peuvent ne pas marcher. Utilisez une version récente de Chrome, Firefox ou Edge.',
    'close'            => 'Fermer',

    // Visite guidée de l'espace demandeur
    'visite' => [
        'replay'   => 'Revoir la visite',
        'progress' => 'Étape :n sur :total',
        'previous' => 'Précédent',
        'next'     => 'Suivant',
        'skip'     => 'Passer',
        'finish'   => 'Terminer',
        'steps'    => [
            'profil'  => ['title' => 'Complétez votre profil', 'text' => 'C\'est la première étape : vous pourrez ensuite créer une demande.'],
            'ajouter' => ['title' => 'Créez une demande', 'text' => 'Cliquez ici pour commencer. Vous pourrez la compléter avant de l\'envoyer.'],
            'statut'  => ['title' => 'Suivez vos demandes', 'text' => 'Toutes vos demandes sont dans cette liste. La colonne « Statut » indique leur avancement.'],
            'actions' => ['title' => 'Agissez sur une demande', 'text' => 'Ces boutons permettent de consulter, compléter, envoyer ou imprimer une demande. Ils changent selon son avancement.'],
            'menu'    => ['title' => 'Votre compte', 'text' => 'Retrouvez ici votre profil, votre mot de passe, le guide d\'utilisation et la déconnexion.'],
        ],
    ],

    'sections' => [
        'inscription' => [
            'icon'  => 'fas fa-user-plus',
            'title' => 'Créer un compte',
            'steps' => [
                'Depuis l\'accueil, ouvrez « Inscription ».',
                'Choisissez l\'indicatif de votre pays et saisissez votre numéro WhatsApp.',
                'Saisissez une adresse e-mail que vous consultez, puis un mot de passe d\'au moins 8 caractères (majuscule, minuscule, chiffre et symbole), deux fois.',
                'Choisissez le type de compte « Demandeur d\'autorisation », puis validez.',
            ],
        ],
        'confirmation' => [
            'icon'  => 'fas fa-envelope-open-text',
            'title' => 'Confirmer votre adresse e-mail',
            'steps' => [
                'Ouvrez l\'e-mail envoyé par l\'ANAC et cliquez sur le bouton de vérification. Le lien est valable 60 minutes.',
                'Si vous ne trouvez pas l\'e-mail, regardez dans les courriers indésirables (spam).',
                'Si le lien a expiré, connectez-vous : la page affichée permet d\'en demander un nouveau.',
            ],
        ],
        'connexion' => [
            'icon'  => 'fas fa-sign-in-alt',
            'title' => 'Se connecter et se déconnecter',
            'steps' => [
                'Ouvrez « Connexion », puis saisissez votre adresse e-mail et votre mot de passe.',
                'Après :minutes minutes sans activité, vous êtes déconnecté automatiquement et devez vous reconnecter.',
                'Sur un poste partagé, déconnectez-vous toujours depuis le menu de votre compte.',
            ],
        ],
        'mot-de-passe' => [
            'icon'  => 'fas fa-key',
            'title' => 'Retrouver l\'accès en cas de mot de passe oublié',
            'steps' => [
                'Sur la page de connexion, cliquez sur « Mot de passe oublié ? ».',
                'Saisissez l\'adresse e-mail de votre compte.',
                'Ouvrez l\'e-mail reçu, cliquez sur le lien et choisissez un nouveau mot de passe.',
            ],
        ],
        'demande' => [
            'icon'  => 'fas fa-plane-departure',
            'title' => 'Déposer une demande d\'autorisation',
            'steps' => [
                'Complétez d\'abord votre profil, depuis le menu de votre compte.',
                'Dans la liste de vos demandes, cliquez sur « Ajouter une demande », puis renseignez le type d\'autorisation, l\'opérateur, le type de vol et les dates.',
                'Ouvrez la demande avec le bouton en forme de crayon, puis ajoutez les vols, les avions et les documents demandés.',
                'Cliquez sur le bouton d\'envoi (avion en papier). Il n\'apparaît que lorsque la demande est complète. Une fois envoyée, elle n\'est plus modifiable.',
                'Suivez l\'avancement dans la colonne « Statut ». Lorsque l\'autorisation est délivrée, un bouton permet de l\'imprimer.',
            ],
        ],
    ],
];
