<?php

namespace App\Support;

/**
 * The colours of the storefront's category menu bar under the header, read from Configure > General > Content >
 * Menu bar. The link colours follow the background, dark on a light bar and light on a dark one, so the menu stays
 * readable whatever colour the admin picks.
 */
class StoreMenuBar
{
    public const CONFIG_KEY = 'general.content.manpleasure_menu_bar';

    public const DEFAULT_BACKGROUND_COLOR = '#87ceeb';

    /**
     * Link and highlight colours on a light bar.
     */
    public const ON_LIGHT = ['text' => '#0e0d0c', 'accent' => '#6b1e2a'];

    /**
     * Link and highlight colours on a dark bar.
     */
    public const ON_DARK = ['text' => '#cfc8bc', 'accent' => '#c9a24b'];

    /**
     * Relative luminance above which a background counts as light.
     */
    public const LIGHT_LUMINANCE = 0.18;

    /**
     * The bar's background colour: the admin's six-digit hex colour, otherwise the default.
     */
    public function background(): string
    {
        $color = trim((string) core()->getConfigData(self::CONFIG_KEY.'.background_color'));

        return preg_match('/^#[0-9a-f]{6}$/i', $color) ? strtolower($color) : self::DEFAULT_BACKGROUND_COLOR;
    }

    /**
     * Whether the background is light enough to need dark links.
     */
    public function isLight(): bool
    {
        return $this->luminance($this->background()) > self::LIGHT_LUMINANCE;
    }

    /**
     * The CSS custom properties for the bar's style attribute.
     */
    public function style(): string
    {
        $colors = $this->isLight() ? self::ON_LIGHT : self::ON_DARK;

        return '--msp-menu-bg: '.$this->background().'; --msp-menu-text: '.$colors['text'].'; --msp-menu-accent: '.$colors['accent'];
    }

    /**
     * The WCAG relative luminance of a six-digit hex colour.
     */
    protected function luminance(string $hex): float
    {
        $channels = array_map(function (string $pair) {
            $value = hexdec($pair) / 255;

            return $value <= 0.03928 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
