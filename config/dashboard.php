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
            'icon' => 'cog-6-tooth',
        ],
        [
            'type' => 'item',
            'title' => 'Help',
            'icon' => 'information-circle',
        ],
    ],

    'auth' => [
        'login' => [
            'route' => 'login',
            'title' => 'Sign in',
            'heading' => 'Access your account',
            'description' => 'Sign in with your email and password.',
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
        'verify-email' => [
            'route' => 'verification.*',
            'title' => 'Confirm your email',
            'heading' => 'Confirm your email',
            'description' => 'We sent a confirmation link to your email.',
        ],
        'change-password' => [
            'route' => 'password.change',
            'title' => 'Change password',
            'heading' => 'Change password',
            'description' => 'Enter your current password and set a new one.',
        ],
        'logout' => [
            'route' => 'logout',
            'title' => 'Sign out',
            'heading' => 'Sign out of the system',
            'description' => 'Do you want to end your session on this device?',
        ],
    ],
];
