<?php

return [
    'failed'   => 'Adresse e-mail ou mot de passe incorrect. Vérifiez votre saisie ou utilisez « Mot de passe oublié ».',
    'password' => 'Le mot de passe fourni est incorrect.',
    'throttle' => 'Tentatives de connexion trop nombreuses. Veuillez réessayer dans :seconds secondes.',
    'success'  => 'Connexion réussie.',
    'logout_success' => 'Déconnexion réussie.',

    'session_expired' => 'Votre session a expiré après une période d\'inactivité. Veuillez vous reconnecter.',
    'compte_desactive' => 'Votre compte est désactivé. Contactez l\'ANAC pour plus d\'informations.',
    'email_non_confirme' => 'Confirmez votre adresse e-mail avant de vous connecter : ouvrez une session sur le site pour recevoir un nouveau lien.',
    'verification_link_invalid' => 'Ce lien de confirmation est invalide ou a expiré. Connectez-vous pour en recevoir un nouveau.',
    'verification_send_failed' => 'L\'e-mail de confirmation n\'a pas pu être envoyé. Veuillez réessayer dans quelques minutes.',

    // Avertissement affiché avant l'expiration de la session
    'expiration' => [
        'title'   => 'Êtes-vous toujours là ?',
        'message' => 'Sans action de votre part, votre session se fermera dans :',
        'help'    => 'Les informations non enregistrées seront perdues.',
        'stay'    => 'Rester connecté',
    ],

    // Textes d'aide affichés sous les champs
    'hints' => [
        'login_email'           => 'L\'adresse utilisée lors de la création de votre compte.',
        'login_password'        => 'Attention aux majuscules et aux minuscules.',
        'register_email'        => 'Saisissez une adresse que vous consultez : un lien de confirmation y sera envoyé.',
        'strong_password'       => '8 caractères minimum, avec une majuscule, une minuscule, un chiffre et un symbole.',
        'password_confirmation' => 'Saisissez à nouveau le même mot de passe.',
        'user_type'             => 'Autorisation : demandes d\'autorisation de vol. Licence : licences du personnel aéronautique.',
        'forgot_email'          => 'L\'adresse utilisée lors de la création de votre compte.',
        'reset_email'           => 'L\'adresse à laquelle vous avez reçu le lien.',
    ],

    // Instructions affichées en tête de formulaire
    'instructions' => [
        'register' => 'Après l\'inscription, ouvrez l\'e-mail reçu et cliquez sur le lien pour activer votre compte. Tous les champs sont obligatoires.',
        'forgot'   => 'Vous recevrez par e-mail un lien pour choisir un nouveau mot de passe. Pensez à vérifier vos courriers indésirables.',
        'reset'    => 'Choisissez un nouveau mot de passe, puis connectez-vous avec celui-ci.',
    ],

    'verify' => [
        'sent_to'       => 'Adresse à confirmer : :email.',
        'check_spam'    => 'Rien reçu ? Vérifiez vos courriers indésirables, puis demandez un nouveau lien.',
        'wrong_address' => 'Adresse erronée ? Déconnectez-vous et recréez un compte avec la bonne adresse. Si votre compte contient déjà des demandes, contactez l\'ANAC.',
    ],

    // Messages d'erreur du formulaire d'inscription (clés « champ.règle »)
    'register' => [
        'whatsapp.required'     => 'Le numéro WhatsApp est obligatoire.',
        'whatsapp.max'          => 'Le numéro WhatsApp est trop long.',
        'country_code.required' => 'Veuillez choisir l\'indicatif du pays.',
        'email.required'        => 'L\'adresse e-mail est obligatoire.',
        'email.email'           => 'Cette adresse e-mail n\'est pas valide (exemple : nom@domaine.com).',
        'email.unique'          => 'Un compte existe déjà avec cette adresse. Connectez-vous ou réinitialisez votre mot de passe.',
        'password.required'     => 'Le mot de passe est obligatoire.',
        'password.min'          => 'Le mot de passe doit contenir au moins 8 caractères.',
        'password.confirmed'    => 'Les deux mots de passe ne sont pas identiques.',
        'user_type.required'    => 'Veuillez choisir un type de compte.',
        'user_type.in'          => 'Le type de compte choisi n\'est pas valide.',
    ],
];
