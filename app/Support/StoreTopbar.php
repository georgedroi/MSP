<?php

namespace App\Support;

/**
 * The scrolling messages and social links shown in the storefront's top bar, read from the admin settings
 * under Configure > General > Content. A link the admin leaves empty is not shown.
 */
class StoreTopbar
{
    public const CONFIG_KEY = 'general.content.manpleasure_topbar';

    public const MAX_MESSAGES = 10;

    public const SPEEDS = [
        'slow' => 30,
        'normal' => 50,
        'fast' => 80,
    ];

    public const CHARACTER_WIDTH = 7;

    public const BAR_WIDTH = 1200;

    public const MIN_DURATION = 12;

    public const DEFAULT_TEXT_COLOR = '#f6f4f5';

    public const DEFAULT_BACKGROUND_COLOR = '#2a0a17';

    public const SIZES = ['small', 'medium', 'large'];

    public const FLASHING = ['off', 'slow', 'fast'];

    public const ICONS = [
        'facebook' => '<path fill="currentColor" d="M22 12a10 10 0 1 0-11.56 9.88v-6.99H7.9V12h2.54V9.8c0-2.5 1.49-3.89 3.78-3.89 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.77-1.63 1.56V12h2.78l-.44 2.89h-2.34v6.99A10 10 0 0 0 22 12z"/>',
        'whatsapp' => '<path fill="currentColor" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .1-3.3-.8-2.8-1.1-4.5-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2.1 1-2.4c.3-.3.6-.3.8-.3h.6c.2 0 .4 0 .6.5l.9 2.1c.1.2.1.4 0 .6l-.4.6-.4.5c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.7-.1l2 1c.3.1.5.2.5.3.1.2.1.7-.1 1.3z"/>',
        'email' => '<rect x="3" y="5" width="18" height="14" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m4 7 8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>',
        'x' => '<path fill="currentColor" d="M17.75 3h3.07l-6.71 7.67L22 21h-6.18l-4.84-6.33L5.44 21H2.37l7.18-8.2L2 3h6.34l4.37 5.78L17.75 3zm-1.08 16.2h1.7L7.4 4.72H5.58L16.67 19.2z"/>',
    ];

    /**
     * Whether the admin left the top bar switched on.
     */
    public function enabled(): bool
    {
        return (bool) ($this->setting('enabled') ?? true);
    }

    /**
     * The welcome line, or the default one when the admin left it empty.
     */
    public function welcome(): string
    {
        return trim((string) $this->setting('welcome_text')) ?: trans('manpleasure.topbar.welcome');
    }

    /**
     * The messages that loop across the bar: one per line the admin entered, or the welcome line when none.
     *
     * @return array<int, string>
     */
    public function messages(): array
    {
        $messages = collect(preg_split('/\R/u', (string) $this->setting('messages')) ?: [])
            ->map(fn ($line) => trim((string) preg_replace('/\s+/u', ' ', (string) $line)))
            ->filter(fn ($line) => $line !== '')
            ->take(self::MAX_MESSAGES)
            ->values()
            ->all();

        return $messages ?: [$this->welcome()];
    }

    /**
     * How fast the messages move, in pixels per second.
     */
    public function speed(): int
    {
        return self::SPEEDS[(string) $this->setting('scroll_speed')] ?? self::SPEEDS['normal'];
    }

    /**
     * Seconds the text takes to enter at the right edge and leave at the left, estimated from its length
     * and a typical bar width until the page measures the real ones.
     */
    public function duration(): int
    {
        $characters = collect($this->messages())->sum(fn ($message) => mb_strlen($message) + 8);

        return max(self::MIN_DURATION, (int) ceil(($characters * self::CHARACTER_WIDTH + self::BAR_WIDTH) / $this->speed()));
    }

    /**
     * The text and background colours as CSS custom properties for the bar's style attribute; a transparent
     * background takes the place of the background colour when the admin switched it on.
     */
    public function colorStyle(): string
    {
        $background = $this->flag('transparent_background')
            ? 'transparent'
            : $this->color('background_color', self::DEFAULT_BACKGROUND_COLOR);

        return '--mp-topbar-text: '.$this->color('text_color', self::DEFAULT_TEXT_COLOR).'; --mp-topbar-bg: '.$background;
    }

    /**
     * The classes that apply the admin's text size, weight, style, glow and flashing to the moving text.
     */
    public function textClasses(): string
    {
        $size = (string) $this->setting('text_size');

        $flashing = (string) $this->setting('flashing');

        return collect([
            'is-size-'.(in_array($size, self::SIZES, true) ? $size : 'small'),
            $this->flag('bold') ? 'is-bold' : null,
            $this->flag('italic') ? 'is-italic' : null,
            $this->flag('uppercase') ? 'is-uppercase' : null,
            $this->flag('glow') ? 'is-glow' : null,
            in_array($flashing, self::FLASHING, true) && $flashing !== 'off' ? 'is-flash-'.$flashing : null,
        ])->filter()->implode(' ');
    }

    /**
     * The social links the admin filled in, in display order.
     *
     * @return array<string, array{url: string, label: string, external: bool}>
     */
    public function links(): array
    {
        $whatsapp = preg_replace('/\D+/', '', (string) $this->setting('whatsapp'));

        $email = trim((string) $this->setting('email'));

        $urls = [
            'facebook' => $this->webUrl($this->setting('facebook_url')),
            'whatsapp' => $whatsapp ? 'https://wa.me/'.$whatsapp : null,
            'email' => filter_var($email, FILTER_VALIDATE_EMAIL) ? 'mailto:'.$email : null,
            'x' => $this->webUrl($this->setting('x_url')),
        ];

        return collect($urls)
            ->filter()
            ->map(fn ($url, $network) => [
                'url' => $url,
                'label' => trans('manpleasure.topbar.'.$network),
                'external' => $network !== 'email',
            ])
            ->all();
    }

    /**
     * The inline SVG shapes of a network's icon.
     */
    public function icon(string $network): string
    {
        return self::ICONS[$network] ?? '';
    }

    /**
     * A top bar setting for the current channel.
     */
    protected function setting(string $field): mixed
    {
        return core()->getConfigData(self::CONFIG_KEY.'.'.$field);
    }

    /**
     * Whether a yes/no setting is switched on.
     */
    protected function flag(string $field): bool
    {
        return (bool) $this->setting($field);
    }

    /**
     * A colour setting when it is a six-digit hex colour, otherwise the fallback, so nothing else reaches the style attribute.
     */
    protected function color(string $field, string $fallback): string
    {
        $color = trim((string) $this->setting($field));

        return preg_match('/^#[0-9a-f]{6}$/i', $color) ? strtolower($color) : $fallback;
    }

    /**
     * The address when it is a web address, so no other kind of link reaches the page.
     */
    protected function webUrl(mixed $url): ?string
    {
        $url = trim((string) $url);

        return preg_match('#^https?://[^\s]+$#i', $url) ? $url : null;
    }
}
