<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Lyvo Dashboard — Appearance defaults & options
    |--------------------------------------------------------------------------
    | Stored on the settings table and injected as CSS variables in the
    | dashboard header (and the login screen) by App\Support\Appearance.
    */

    'defaults' => [
        'preset'  => 'indigo',
        'primary' => '#4f46e5',
        'sidebar' => 'dark',
        'style'   => 'modern',
        'font_en' => 'inter',
        'font_ar' => 'cairo',
    ],

    'presets' => [
        'indigo'  => ['label' => 'appearance.preset.indigo',  'primary' => '#4f46e5'],
        'ocean'   => ['label' => 'appearance.preset.ocean',   'primary' => '#0284c7'],
        'emerald' => ['label' => 'appearance.preset.emerald', 'primary' => '#059669'],
        'violet'  => ['label' => 'appearance.preset.violet',  'primary' => '#7c3aed'],
        'rose'    => ['label' => 'appearance.preset.rose',    'primary' => '#e11d48'],
        'amber'   => ['label' => 'appearance.preset.amber',   'primary' => '#d97706'],
        'slate'   => ['label' => 'appearance.preset.slate',   'primary' => '#475569'],
    ],

    'sidebar_styles' => [
        'dark'  => 'appearance.sidebar.dark',
        'light' => 'appearance.sidebar.light',
        'brand' => 'appearance.sidebar.brand',
    ],

    'styles' => [
        'modern'  => ['label' => 'appearance.style.modern',  'desc' => 'appearance.style.modern_desc'],
        'soft'    => ['label' => 'appearance.style.soft',    'desc' => 'appearance.style.soft_desc'],
        'flat'    => ['label' => 'appearance.style.flat',    'desc' => 'appearance.style.flat_desc'],
        'compact' => ['label' => 'appearance.style.compact', 'desc' => 'appearance.style.compact_desc'],
    ],

    'fonts' => [
        'en' => [
            'inter'        => [
                'label'  => 'Inter',
                'google' => 'Inter:wght@400;500;600;700;800',
                'stack'  => '"Inter", "Segoe UI", system-ui, -apple-system, sans-serif',
            ],
            'plus-jakarta' => [
                'label'  => 'Plus Jakarta Sans',
                'google' => 'Plus+Jakarta+Sans:wght@400;500;600;700;800',
                'stack'  => '"Plus Jakarta Sans", "Inter", "Segoe UI", system-ui, sans-serif',
            ],
            'poppins'      => [
                'label'  => 'Poppins',
                'google' => 'Poppins:wght@400;500;600;700;800',
                'stack'  => '"Poppins", "Inter", "Segoe UI", system-ui, sans-serif',
            ],
            'dm-sans'      => [
                'label'  => 'DM Sans',
                'google' => 'DM+Sans:wght@400;500;600;700;800',
                'stack'  => '"DM Sans", "Inter", "Segoe UI", system-ui, sans-serif',
            ],
        ],
        'ar' => [
            'cairo' => [
                'label'  => 'Cairo',
                'google' => 'Cairo:wght@400;500;600;700;800',
                'stack'  => '"Cairo", "Segoe UI", Tahoma, system-ui, sans-serif',
            ],
            'tajawal' => [
                'label'  => 'Tajawal',
                'google' => 'Tajawal:wght@400;500;700;800',
                'stack'  => '"Tajawal", "Cairo", "Segoe UI", Tahoma, sans-serif',
            ],
            'almarai' => [
                'label'  => 'Almarai',
                'google' => 'Almarai:wght@400;700;800',
                'stack'  => '"Almarai", "Cairo", "Segoe UI", Tahoma, sans-serif',
            ],
            'ibm-plex-sans-arabic' => [
                'label'  => 'IBM Plex Sans Arabic',
                'google' => 'IBM+Plex+Sans+Arabic:wght@400;500;600;700',
                'stack'  => '"IBM Plex Sans Arabic", "Cairo", "Segoe UI", Tahoma, sans-serif',
            ],
        ],
    ],
];
