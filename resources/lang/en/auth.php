<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Authentication Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines are used during authentication for various
    | messages that we need to display to the user. You are free to modify
    | these language lines according to your application's requirements.
    |
    */

    'failed' => 'Incorrect email address or password. Check your entry or use "Forgot password".',
    'password' => 'The provided password is incorrect.',
    'throttle' => 'Too many login attempts. Please try again in :seconds seconds.',

    'session_expired' => 'Your session has expired due to inactivity. Please sign in again.',
    'compte_desactive' => 'Your account is disabled. Please contact ANAC for more information.',
    'email_non_confirme' => 'Confirm your email address before signing in: sign in on the website to receive a new link.',
    'verification_link_invalid' => 'This confirmation link is invalid or has expired. Sign in to receive a new one.',
    'verification_send_failed' => 'The confirmation email could not be sent. Please try again in a few minutes.',

    // Warning displayed before the session expires
    'expiration' => [
        'title'   => 'Are you still there?',
        'message' => 'Unless you respond, your session will close in:',
        'help'    => 'Unsaved information will be lost.',
        'stay'    => 'Stay signed in',
    ],

    // Help texts displayed below the fields
    'hints' => [
        'login_email'           => 'The address you used when creating your account.',
        'login_password'        => 'Passwords are case-sensitive.',
        'register_email'        => 'Enter an address you can access: a confirmation link will be sent to it.',
        'strong_password'       => 'At least 8 characters, with an uppercase letter, a lowercase letter, a number and a symbol.',
        'password_confirmation' => 'Enter the same password again.',
        'user_type'             => 'Authorization: flight authorization requests. License: aviation personnel licenses.',
        'forgot_email'          => 'The address you used when creating your account.',
        'reset_email'           => 'The address at which you received the link.',
    ],

    // Instructions displayed above the forms
    'instructions' => [
        'register' => 'After registering, open the email you receive and click the link to activate your account. All fields are required.',
        'forgot'   => 'You will receive an email with a link to choose a new password. Please also check your spam folder.',
        'reset'    => 'Choose a new password, then use it to sign in.',
    ],

    'verify' => [
        'sent_to'       => 'Address to confirm: :email.',
        'check_spam'    => 'Nothing received? Check your spam folder, then request a new link.',
        'wrong_address' => 'Wrong address? Log out and create an account with the correct one. If your account already contains requests, contact ANAC.',
    ],

    // Registration form error messages ("field.rule" keys)
    'register' => [
        'whatsapp.required'     => 'The WhatsApp number is required.',
        'whatsapp.max'          => 'The WhatsApp number is too long.',
        'country_code.required' => 'Please choose the country code.',
        'email.required'        => 'The email address is required.',
        'email.email'           => 'This email address is not valid (example: name@domain.com).',
        'email.unique'          => 'An account already exists with this address. Sign in or reset your password.',
        'password.required'     => 'The password is required.',
        'password.min'          => 'The password must be at least 8 characters long.',
        'password.confirmed'    => 'The two passwords do not match.',
        'user_type.required'    => 'Please choose an account type.',
        'user_type.in'          => 'The selected account type is not valid.',
    ],
];
