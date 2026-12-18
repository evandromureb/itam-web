<?php

declare(strict_types=1);

return [

    'config' => [
        'layout_boxed' => false,
        'pwa_mode' => true,
        'content_centralizer' => false,
    ],

    'sidebar' => [
        [
            'type' => 'item',
            'title' => 'Dashboard',
            'heading' => 'Dashboard',
            'description' => 'Overview of your workspace.',
            'icon' => 'home',
            'route' => 'dashboard',
        ],
        [
            'type' => 'group',
            'title' => 'APP',
            'items' => [
                [
                    'type' => 'drop',
                    'title' => 'APP',
                    'items' => [
                        [
                            'type' => 'drop-item',
                            'title' => 'App 1',
                            'route' => 'app1',
                            'description' => 'APP 2',
                        ],
                        [
                            'type' => 'drop-item',
                            'title' => 'App 2',
                            'route' => 'app2',
                            'description' => 'APP 3',
                        ],
                    ],
                ],
            ],
        ],
        [
            'type' => 'spacer',
        ],
        [
            'type' => 'item',
            'title' => 'Settings',
            'heading' => 'Configurações do sistema',
            'description' => 'Gerencie as preferências gerais, aparência, segurança e operação do sistema.',
            'icon' => 'cog-6-tooth',
            'route' => 'settings',
        ],
        [
            'type' => 'item',
            'title' => 'Help',
            'icon' => 'information-circle',
        ],
    ],

    'otp' => [
        'enabled' => true,
        'length' => 6,
        'expires_in' => 5,
        'max_attempts' => 5,
    ],

    'auth' => [
        'login' => [
            'route' => 'login',
            'title' => 'Sign in',
            'heading' => 'Access your account',
            'description' => 'Sign in with your email and password.',
        ],
        'login-otp' => [
            'route' => 'login.otp',
            'title' => 'Verification code',
            'heading' => 'Confirm your identity',
            'description' => 'Enter the code we sent to your email.',
        ],
        'register' => [
            'route' => 'register',
            'title' => 'Create account',
            'heading' => 'Create your account',
            'description' => 'Sign up to access the dashboard.',
        ],
        'forgot-password' => [
            'route' => 'password.request',
            'title' => 'Recover password',
            'heading' => 'Forgot your password?',
            'description' => 'Enter your email and we will send you a link to reset your password.',
        ],
        'reset-password' => [
            'route' => 'password.reset',
            'title' => 'Reset password',
            'heading' => 'Reset password',
            'description' => 'Create a new password to access your account.',
        ],
        'change-password' => [
            'route' => 'password.change',
            'title' => 'Change password',
            'heading' => 'Change password',
            'description' => 'Set a new password for your account.',
        ],
        'confirm-password' => [
            'route' => 'password.confirm',
            'title' => 'Confirm password',
            'heading' => 'Confirm your password',
            'description' => 'This is a secure area. Please confirm your password before continuing.',
        ],
        'logout' => [
            'route' => 'logout',
            'title' => 'Sign out',
            'heading' => 'Sign out of the system',
            'description' => 'Do you want to end your session on this device?',
        ],
    ],
];
