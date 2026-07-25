<?php

namespace App\Support;

use App\Models\HubModuleSetting;

/**
 * Reads the current tenant's Hub Digital theme (background/button color),
 * with a safe fallback for tenants that never visited /admin/hub-settings
 * yet (no HubModuleSetting row exists).
 */
class HubTheme
{
    protected const DEFAULT_BACKGROUND = '#0a0a0b';

    protected const DEFAULT_BUTTON = '#f5f5f5';

    public static function current(): array
    {
        $settings = HubModuleSetting::query()->first();

        $background = $settings->background_color ?? self::DEFAULT_BACKGROUND;
        $button = $settings->button_color ?? self::DEFAULT_BUTTON;
        $foreground = self::contrastTextColor($background);

        return [
            'background' => $background,
            'button' => $button,
            'text' => self::contrastTextColor($button),
            // Contrast color for body text against $background itself --
            // without this, text stays hardcoded light and disappears the
            // moment the lojista picks a light background color.
            'foreground' => $foreground,
            'isDark' => $foreground === '#ffffff',
        ];
    }

    /**
     * Simple relative-luminance approximation (not the full WCAG formula --
     * this is a UI nicety for readable button labels, not an accessibility
     * compliance target) to decide black or white text over $hex.
     */
    public static function contrastTextColor(string $hex): string
    {
        $hex = ltrim($hex, '#');

        if (strlen($hex) !== 6) {
            return '#000000';
        }

        [$r, $g, $b] = [
            hexdec(substr($hex, 0, 2)),
            hexdec(substr($hex, 2, 2)),
            hexdec(substr($hex, 4, 2)),
        ];

        $luminance = ($r * 299 + $g * 587 + $b * 114) / 1000;

        return $luminance >= 128 ? '#000000' : '#ffffff';
    }
}
