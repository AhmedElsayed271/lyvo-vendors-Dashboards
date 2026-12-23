<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Resolves the saved appearance settings into CSS variables, body classes and
 * Google Fonts URLs so every dashboard screen (and the login screen) follows
 * the same theme customizer.
 */
class Appearance
{
    /** @var array|null */
    protected static $cached = null;

    public static function config(): array
    {
        return config('appearance', []);
    }

    public static function defaults(): array
    {
        return self::config()['defaults'] ?? [
            'preset'  => 'indigo',
            'primary' => '#4f46e5',
            'sidebar' => 'dark',
            'style'   => 'modern',
            'font_en' => 'inter',
            'font_ar' => 'cairo',
        ];
    }

    /**
     * Normalised appearance settings for the current request.
     */
    public static function settings(bool $fresh = false): array
    {
        if (! $fresh && self::$cached !== null) {
            return self::$cached;
        }

        $defaults = self::defaults();
        $presets = self::config()['presets'] ?? [];
        $sidebarStyles = array_keys(self::config()['sidebar_styles'] ?? []);
        $styles = array_keys(self::config()['styles'] ?? []);
        $fontEn = array_keys(self::config()['fonts']['en'] ?? []);
        $fontAr = array_keys(self::config()['fonts']['ar'] ?? []);

        $setting = null;
        try {
            $setting = Setting::query()->first();
        } catch (\Throwable $e) {
            // Fresh installs (or during migrations) may not have the table yet.
        }

        $preset = $setting->appearance_preset ?? $defaults['preset'];
        if (! isset($presets[$preset]) && $preset !== 'custom') {
            $preset = $defaults['preset'];
        }

        $presetPrimary = $preset !== 'custom' && isset($presets[$preset])
            ? $presets[$preset]['primary']
            : $defaults['primary'];

        $primary = $setting->appearance_primary ?? $presetPrimary;
        if (! self::isHex($primary)) {
            $primary = $presetPrimary;
        }
        $primary = strtolower($primary);

        $sidebar = $setting->appearance_sidebar ?? $defaults['sidebar'];
        if ($sidebarStyles && ! in_array($sidebar, $sidebarStyles, true)) {
            $sidebar = $defaults['sidebar'];
        }

        $style = $setting->appearance_style ?? $defaults['style'];
        if ($styles && ! in_array($style, $styles, true)) {
            $style = $defaults['style'];
        }

        $fontEnKey = $setting->appearance_font_en ?? $defaults['font_en'];
        if ($fontEn && ! in_array($fontEnKey, $fontEn, true)) {
            $fontEnKey = $defaults['font_en'];
        }

        $fontArKey = $setting->appearance_font_ar ?? $defaults['font_ar'];
        if ($fontAr && ! in_array($fontArKey, $fontAr, true)) {
            $fontArKey = $defaults['font_ar'];
        }

        $sidebar = self::normalizeSidebar($sidebar);
        $style = self::normalizeStyle($style);

        $resolved = [
            'preset'  => $preset,
            'primary' => $primary,
            'sidebar' => $sidebar,
            'style'   => $style,
            'font_en' => $fontEnKey,
            'font_ar' => $fontArKey,
        ];

        return self::$cached = $resolved;
    }

    public static function flush(): void
    {
        self::$cached = null;
    }

    public static function isHex(?string $value): bool
    {
        return is_string($value) && (bool) preg_match('/^#[0-9a-fA-F]{6}$/', $value);
    }

    public static function normalizeSidebar(?string $value): string
    {
        $allowed = array_keys(self::config()['sidebar_styles'] ?? []);
        return $allowed && in_array($value, $allowed, true) ? $value : self::defaults()['sidebar'];
    }

    public static function normalizeStyle(?string $value): string
    {
        $allowed = array_keys(self::config()['styles'] ?? []);
        return $allowed && in_array($value, $allowed, true) ? $value : self::defaults()['style'];
    }

    public static function fontStack(string $type, string $key): string
    {
        $fonts = self::config()['fonts'][$type] ?? [];
        return $fonts[$key]['stack'] ?? ($fonts[self::defaults()['font_'.$type]]['stack'] ?? 'sans-serif');
    }

    /**
     * Build a single Google Fonts URL for the selected English + Arabic fonts.
     */
    public static function googleFontsUrl(array $settings): string
    {
        $families = [];
        $fonts = self::config()['fonts'] ?? [];

        foreach (['en', 'ar'] as $type) {
            $key = $settings['font_'.$type] ?? self::defaults()['font_'.$type];
            if (isset($fonts[$type][$key]['google'])) {
                $families[] = 'family=' . $fonts[$type][$key]['google'];
            }
        }

        if (! $families) {
            return '';
        }

        return 'https://fonts.googleapis.com/css2?' . implode('&', array_unique($families)) . '&display=swap';
    }

    /**
     * CSS custom properties overriding the theme defaults with the saved theme.
     */
    public static function cssVariables(?array $settings = null): string
    {
        $settings = $settings ?: self::settings();
        $primary = $settings['primary'];
        [$r, $g, $b] = self::hexToRgb($primary);
        $rgb = $r . ', ' . $g . ', ' . $b;

        $dark    = self::darken($primary, 0.14);
        $light   = self::mix($primary, '#ffffff', 0.91);
        $light2  = self::mix($primary, '#ffffff', 0.82);
        $grad1   = self::mix($primary, '#ffffff', 0.10);
        $grad2   = self::mix($primary, '#ffffff', 0.24);

        $fontEn = self::fontStack('en', $settings['font_en']);
        $fontAr = self::fontStack('ar', $settings['font_ar']);

        $vars = [
            '--color-primary'        => $primary,
            '--color-primary-dark'   => $dark,
            '--color-primary-light'  => $light,
            '--color-primary-100'    => $light2,
            '--color-primary-rgb'    => $rgb,
            '--gradient-primary'     => 'linear-gradient(135deg, ' . $primary . ' 0%, ' . $grad1 . ' 58%, ' . $grad2 . ' 100%)',
            '--gradient-primary-solid' => 'linear-gradient(135deg, ' . $primary . ', ' . $dark . ')',
            '--shadow-glow'          => '0 12px 28px -12px rgba(' . $rgb . ', .55)',
            '--ring'                 => '0 0 0 3px rgba(' . $rgb . ', .24)',
            '--ring-danger'          => '0 0 0 3px rgba(239, 68, 68, .20)',
            '--font-en'              => $fontEn,
            '--font-ar'              => $fontAr,
            '--sidebar-accent-rgb'   => $rgb,
        ];

        $out = ':root{';
        foreach ($vars as $name => $value) {
            $out .= $name . ':' . $value . ';';
        }
        return $out . '}';
    }

    public static function bodyClass(?array $settings = null): string
    {
        $settings = $settings ?: self::settings();
        return 'sidebar-style-' . $settings['sidebar'] . ' ui-style-' . $settings['style'];
    }

    public static function hexToRgb(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        if (strlen($hex) !== 6 || ! ctype_xdigit($hex)) {
            return [79, 70, 229];
        }
        return [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];
    }

    public static function mix(string $color, string $with, float $amount): string
    {
        $a = self::hexToRgb($color);
        $b = self::hexToRgb($with);
        $amount = max(0, min(1, $amount));
        $out = '#';
        for ($i = 0; $i < 3; $i++) {
            $out .= str_pad(dechex((int) round($a[$i] + ($b[$i] - $a[$i]) * $amount)), 2, '0', STR_PAD_LEFT);
        }
        return $out;
    }

    public static function darken(string $color, float $amount): string
    {
        return self::mix($color, '#000000', $amount);
    }

    public static function lighten(string $color, float $amount): string
    {
        return self::mix($color, '#ffffff', $amount);
    }
}
