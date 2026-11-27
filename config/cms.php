<?php

return [

    /* Roles (by slug) that automatically receive the CMS permissions when seeding.
       `super-admin` already has every permission through User::hasPermission(). */
    'admin_role_slugs' => ['admin'],

    'cache' => [
        'enabled' => env('CMS_CACHE_ENABLED', true),
        'ttl'     => env('CMS_CACHE_TTL', 3600),
    ],

    'permissions' => [
        ['slug' => 'services.view',   'name' => 'View services',   'group' => 'Services'],
        ['slug' => 'services.create', 'name' => 'Create services', 'group' => 'Services'],
        ['slug' => 'services.edit',   'name' => 'Edit services',   'group' => 'Services'],
        ['slug' => 'services.delete', 'name' => 'Delete services', 'group' => 'Services'],
        ['slug' => 'settings.view',   'name' => 'View site settings', 'group' => 'Settings'],
        ['slug' => 'settings.edit',   'name' => 'Edit site settings', 'group' => 'Settings'],
    ],

    /*
    | Site settings schema. Adding a new setting = adding a line here (Open/Closed).
    | group => [ key => validation rules ]
    */
    'settings' => [
        'general' => [
            'site_name'   => ['required', 'string', 'max:80'],
            'tagline'     => ['nullable', 'string', 'max:160'],
            'footer_text' => ['nullable', 'string', 'max:255'],
        ],
        'contact' => [
            'email'    => ['nullable', 'email', 'max:120'],
            'phone'    => ['nullable', 'string', 'max:40'],
            'whatsapp' => ['nullable', 'string', 'max:40'],
            'address'  => ['nullable', 'string', 'max:255'],
        ],
        'social' => [
            'linkedin'  => ['nullable', 'url', 'max:255'],
            'facebook'  => ['nullable', 'url', 'max:255'],
            'github'    => ['nullable', 'url', 'max:255'],
            'x'         => ['nullable', 'url', 'max:255'],
            'instagram' => ['nullable', 'url', 'max:255'],
            'youtube'   => ['nullable', 'url', 'max:255'],
        ],
        'seo' => [
            'meta_title'       => ['nullable', 'string', 'max:70'],
            'meta_description' => ['nullable', 'string', 'max:160'],
        ],
    ],
];
