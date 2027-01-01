<?php
declare(strict_types=1);

namespace Wiki\Services;

use Wiki\Models\Settings;

/**
 * Appearance: accent colour, surface style, light/dark mode and motion.
 *
 * Driven by four settings:
 *   ui.theme_color  accent colour, hex (#rgb or #rrggbb)
 *   ui.dark_mode    auto | light | dark
 *   ui.style        classic | glass
 *   ui.motion       on/off, opt-in motion layer
 *
 * Instead of rewriting every template the service emits a single <style>
 * block that re-points the colour utilities the templates already use at CSS
 * custom properties. The light palette mirrors Tailwind's own values, so the
 * default look is unchanged; the dark palette is applied either by a `dark`
 * class on <html> (explicit mode) or by a prefers-color-scheme media query
 * (auto), which keeps working without JavaScript.
 *
 * `classic` is the plain surface style; `glass` only overrides the surface
 * variables with translucent values and adds the backdrop rules, so both
 * styles share one palette and one set of utility overrides.
 */
class ThemeService
{
    public const DEFAULT_ACCENT = '#3b82f6';

    /** @var array<int,string> */
    private const MODES = ['auto', 'light', 'dark'];

    /** @var array<int,string> */
    private const STYLES = ['classic', 'glass'];

    /** Accent colour, always a valid lowercase #rrggbb value. */
    public static function accent(): string
    {
        return self::normalize((string)Settings::get('ui.theme_color', self::DEFAULT_ACCENT));
    }

    /**
     * Coerce arbitrary input into #rrggbb, falling back to the default accent.
     * Used both when reading the setting and when saving it from the form.
     */
    public static function normalize(string $value): string
    {
        $value = trim($value);

        if (preg_match('/^#?([0-9a-fA-F]{6})$/', $value, $m) === 1) {
            return '#' . strtolower($m[1]);
        }

        if (preg_match('/^#?([0-9a-fA-F]{3})$/', $value, $m) === 1) {
            $c = strtolower($m[1]);
            return '#' . $c[0] . $c[0] . $c[1] . $c[1] . $c[2] . $c[2];
        }

        return self::DEFAULT_ACCENT;
    }

    public static function mode(): string
    {
        $mode = (string)Settings::get('ui.dark_mode', 'auto');
        return in_array($mode, self::MODES, true) ? $mode : 'auto';
    }

    /** Surface style: classic (default) or glass. */
    public static function style(): string
    {
        $style = (string)Settings::get('ui.style', 'classic');
        return in_array($style, self::STYLES, true) ? $style : 'classic';
    }

    /** Coerce form input into a known surface style. */
    public static function normalizeStyle(string $value): string
    {
        $value = strtolower(trim($value));
        return in_array($value, self::STYLES, true) ? $value : 'classic';
    }

    /** Whether the opt-in motion layer is enabled. */
    public static function motion(): bool
    {
        return Settings::getBool('ui.motion');
    }

    /** Attributes to add to the <html> tag. */
    public static function htmlAttributes(): string
    {
        $attrs = match (self::mode()) {
            'dark'  => ' class="dark"',
            'auto'  => ' data-dark-mode="auto"',
            default => '',
        };

        // Only emitted when enabled, so the default markup stays minimal.
        if (self::style() === 'glass') {
            $attrs .= ' data-style="glass"';
        }
        if (self::motion()) {
            $attrs .= ' data-motion="1"';
        }

        return $attrs;
    }

    /**
     * Optional motion layer. Nothing is emitted while the switch is off, so
     * the default pages keep their exact look and weight.
     */
    public static function assets(): string
    {
        if (!self::motion()) {
            return '';
        }

        return '<link rel="stylesheet" href="' . e(url('assets/wiki-motion.css')) . '">' . "\n"
             . '<script src="' . e(url('assets/wiki-motion.js')) . '" defer></script>' . "\n";
    }

    /**
     * Complete <style> block: palette variables plus the utility overrides.
     * Every rule is prefixed with `html` so it wins over the utility classes
     * Tailwind injects at runtime, whatever the injection order.
     */
    public static function head(): string
    {
        $accent = self::accent();

        $light = self::palette($accent, false);
        $dark  = self::palette($accent, true);

        $intro = <<<'CSS'
html body{background-color:var(--wiki-bg);color:var(--wiki-text)}
html input:not([type=checkbox]):not([type=radio]):not([type=color]),html textarea,html select{background-color:var(--wiki-surface);color:var(--wiki-text)}
html .bg-white{background-color:var(--wiki-surface)!important}
html .bg-slate-50{background-color:var(--wiki-bg)!important}
html .bg-slate-100{background-color:var(--wiki-surface-2)!important}
html .bg-slate-200{background-color:var(--wiki-surface-3)!important}
html .bg-slate-900{background-color:var(--wiki-inverse)!important}
html .text-slate-900,html .text-slate-800{color:var(--wiki-text)!important}
html .text-slate-700{color:var(--wiki-text-2)!important}
html .text-slate-600{color:var(--wiki-text-3)!important}
html .text-slate-500{color:var(--wiki-muted)!important}
html .text-slate-400{color:var(--wiki-faint)!important}
html .hover\:text-slate-900:hover,html .hover\:text-slate-800:hover{color:var(--wiki-text)!important}
html .hover\:text-slate-700:hover{color:var(--wiki-text-2)!important}
html .border-slate-200{border-color:var(--wiki-border)!important}
html .border-slate-300{border-color:var(--wiki-border-strong)!important}
html .divide-slate-100>:not([hidden])~:not([hidden]){border-color:var(--wiki-border)!important}
html .hover\:bg-slate-50:hover,html .hover\:bg-slate-100:hover{background-color:var(--wiki-surface-2)!important}
html .bg-blue-600{background-color:var(--wiki-accent)!important;color:var(--wiki-accent-fg)!important}
html .hover\:bg-blue-700:hover{background-color:var(--wiki-accent-strong)!important}
html .bg-blue-50{background-color:var(--wiki-accent-softer)!important}
html .bg-blue-100{background-color:var(--wiki-accent-soft)!important}
html .hover\:bg-blue-100:hover{background-color:var(--wiki-accent-soft)!important}
html .text-blue-600,html .text-blue-700{color:var(--wiki-accent-text)!important}
html .hover\:text-blue-600:hover,html .hover\:text-blue-700:hover{color:var(--wiki-accent-text)!important}
html .border-blue-600{border-color:var(--wiki-accent)!important}
html .bg-green-50{background-color:var(--wiki-success-soft)!important}
html .bg-green-100{background-color:var(--wiki-success-soft-2)!important}
html .text-green-600,html .text-green-700{color:var(--wiki-success)!important}
html .text-green-800{color:var(--wiki-success-strong)!important}
html .border-green-200{border-color:var(--wiki-success-border)!important}
html .bg-red-50{background-color:var(--wiki-danger-soft)!important}
html .bg-red-100{background-color:var(--wiki-danger-soft-2)!important}
html .text-red-600,html .text-red-700{color:var(--wiki-danger)!important}
html .text-red-800{color:var(--wiki-danger-strong)!important}
html .border-red-200{border-color:var(--wiki-danger-border)!important}
html .border-red-300{border-color:var(--wiki-danger-border-2)!important}
html .hover\:bg-red-50:hover{background-color:var(--wiki-danger-soft)!important}
html .bg-amber-50{background-color:var(--wiki-warn-soft)!important}
html .text-amber-600,html .text-amber-700,html .text-amber-800{color:var(--wiki-warn)!important}
html .border-amber-200{border-color:var(--wiki-warn-border)!important}
CSS;

        $darkExtra = "html.dark body{background-color:var(--wiki-bg)!important}\n"
                   . "html.dark .shadow{box-shadow:0 1px 3px rgba(0,0,0,.55)}\n";

        $autoExtra = "html[data-dark-mode=\"auto\"] body{background-color:var(--wiki-bg)!important}\n"
                   . "html[data-dark-mode=\"auto\"] .shadow{box-shadow:0 1px 3px rgba(0,0,0,.55)}\n";

        $css  = "<style id=\"wiki-theme\">\n";
        $css .= self::declare(':root', $light);
        $css .= self::declare('html.dark', $dark) . "html.dark{color-scheme:dark}\n" . $darkExtra;
        $css .= "@media (prefers-color-scheme:dark){\n"
              . self::declare('html[data-dark-mode="auto"]', $dark)
              . "html[data-dark-mode=\"auto\"]{color-scheme:dark}\n"
              . $autoExtra
              . "}\n";

        if (self::style() === 'glass') {
            $css .= self::declare('html[data-style="glass"]', self::glassPalette($accent, false));
            $css .= self::declare('html.dark[data-style="glass"]', self::glassPalette($accent, true));
            $css .= "@media (prefers-color-scheme:dark){\n"
                  . self::declare('html[data-dark-mode="auto"][data-style="glass"]', self::glassPalette($accent, true))
                  . "}\n";
        }

        $css .= $intro . "\n";

        if (self::style() === 'glass') {
            $css .= self::glassRules() . "\n";
        }

        $css .= "</style>\n";

        return $css;
    }

    /** Render one custom-property declaration block. */
    private static function declare(string $selector, array $vars): string
    {
        $out = $selector . '{';
        foreach ($vars as $name => $value) {
            $out .= '--' . $name . ':' . $value . ';';
        }
        return $out . "}\n";
    }

    /**
     * Surface overrides for the `glass` style: translucent cards over an
     * aurora backdrop. Only the values that differ from the solid palette are
     * listed, everything else cascades from :root.
     */
    private static function glassPalette(string $accent, bool $dark): array
    {
        if (!$dark) {
            return [
                'wiki-bg'            => '#d9e4fb',
                'wiki-surface'       => 'rgba(255,255,255,.48)',
                'wiki-surface-2'     => 'rgba(255,255,255,.32)',
                'wiki-surface-3'     => 'rgba(255,255,255,.24)',
                'wiki-inverse'       => 'rgba(15,23,42,.88)',
                'wiki-border'        => 'rgba(255,255,255,.66)',
                'wiki-border-strong' => 'rgba(100,116,139,.34)',
                'wiki-accent-soft'   => self::rgba($accent, 0.14),
                'wiki-accent-softer' => self::rgba($accent, 0.07),
                'wiki-glass-edge'    => 'rgba(255,255,255,.70)',
                'wiki-glass-inset'   => 'rgba(255,255,255,.80)',
                'wiki-glass-shadow'  => 'rgba(15,23,42,.24)',
                'wiki-glass-wash'    => 'rgba(255,255,255,.30)',
                'wiki-glass-a'       => self::rgba($accent, 0.55),
                'wiki-glass-b'       => 'rgba(56,189,248,.40)',
                'wiki-glass-c'       => 'rgba(168,85,247,.34)',
                'wiki-glass-base-1'  => self::mix($accent, '#ffffff', 0.70),
                'wiki-glass-base-2'  => self::mix($accent, '#ffffff', 0.90),
                'wiki-glass-base-3'  => '#f0e8ff',
            ];
        }

        return [
            'wiki-bg'            => '#070c18',
            'wiki-surface'       => 'rgba(35,49,73,.50)',
            'wiki-surface-2'     => 'rgba(48,63,90,.42)',
            'wiki-surface-3'     => 'rgba(64,80,110,.36)',
            'wiki-inverse'       => 'rgba(4,9,20,.82)',
            'wiki-border'        => 'rgba(148,163,184,.20)',
            'wiki-border-strong' => 'rgba(148,163,184,.32)',
            'wiki-code-bg'       => 'rgba(20,32,52,.55)',
            'wiki-accent-soft'   => self::rgba($accent, 0.18),
            'wiki-accent-softer' => self::rgba($accent, 0.10),
            'wiki-glass-edge'    => 'rgba(255,255,255,.12)',
            'wiki-glass-inset'   => 'rgba(255,255,255,.10)',
            'wiki-glass-shadow'  => 'rgba(0,0,0,.55)',
            'wiki-glass-wash'    => 'rgba(8,14,28,.40)',
            'wiki-glass-a'       => self::rgba($accent, 0.50),
            'wiki-glass-b'       => 'rgba(56,189,248,.30)',
            'wiki-glass-c'       => 'rgba(168,85,247,.28)',
            'wiki-glass-base-1'  => '#0b1428',
            'wiki-glass-base-2'  => '#0d1830',
            'wiki-glass-base-3'  => '#161031',
        ];
    }

    /**
     * Extra rules for the glass style. They are scheme-agnostic: every colour
     * comes from a --wiki-glass-* variable, so the light, dark and auto
     * variants only differ in the palette blocks above.
     */
    private static function glassRules(): string
    {
        return <<<'CSS'
html[data-style="glass"] body{background-color:var(--wiki-bg)!important;background-image:radial-gradient(46rem 40rem at 6% -8%,var(--wiki-glass-a),transparent 68%),radial-gradient(44rem 36rem at 100% 2%,var(--wiki-glass-b),transparent 66%),radial-gradient(40rem 32rem at 60% 112%,var(--wiki-glass-c),transparent 68%),linear-gradient(160deg,var(--wiki-glass-base-1) 0%,var(--wiki-glass-base-2) 52%,var(--wiki-glass-base-3) 100%);background-repeat:no-repeat;background-attachment:fixed}
html[data-style="glass"] .bg-slate-50{background-color:var(--wiki-glass-wash)!important}
html[data-style="glass"] .bg-white{border-color:var(--wiki-glass-edge)!important;box-shadow:0 18px 42px -26px var(--wiki-glass-shadow),inset 0 1px 0 var(--wiki-glass-inset)}
html[data-style="glass"] .bg-white,html[data-style="glass"] .bg-slate-100{-webkit-backdrop-filter:blur(18px) saturate(170%);backdrop-filter:blur(18px) saturate(170%)}
html[data-style="glass"] .bg-slate-900{-webkit-backdrop-filter:blur(20px) saturate(160%);backdrop-filter:blur(20px) saturate(160%);box-shadow:inset -1px 0 0 rgba(255,255,255,.06)}
html[data-style="glass"] input:not([type=checkbox]):not([type=radio]):not([type=color]),html[data-style="glass"] textarea,html[data-style="glass"] select{border-color:var(--wiki-glass-edge)!important;box-shadow:inset 0 1px 0 var(--wiki-glass-inset)}
html[data-style="glass"] .bg-blue-600{box-shadow:inset 0 1px 0 rgba(255,255,255,.32),0 10px 22px -12px var(--wiki-glass-shadow)}
html[data-style="glass"] .markdown-body pre{box-shadow:inset 0 1px 0 rgba(255,255,255,.12),0 18px 40px -28px var(--wiki-glass-shadow)}
@media (prefers-reduced-transparency:reduce){html[data-style="glass"] .bg-white,html[data-style="glass"] .bg-slate-100,html[data-style="glass"] .bg-slate-900{-webkit-backdrop-filter:none;backdrop-filter:none}}
CSS;
    }

    /** rgba() string for a hex colour; used by the glass layers. */
    private static function rgba(string $hex, float $alpha): string
    {
        [$r, $g, $b] = self::toRgb($hex);

        return sprintf('rgba(%d,%d,%d,%.2f)', $r, $g, $b, $alpha);
    }

    /**
     * Palette for one scheme. The light values are Tailwind's own slate/blue
     * values so the historical look is preserved exactly; the accent shades
     * are derived from the configured colour.
     */
    private static function palette(string $accent, bool $dark): array
    {
        if (!$dark) {
            return [
                'wiki-bg'          => '#f8fafc',
                'wiki-surface'     => '#ffffff',
                'wiki-surface-2'   => '#f1f5f9',
                'wiki-surface-3'   => '#e2e8f0',
                'wiki-inverse'     => '#0f172a',
                'wiki-border'      => '#e2e8f0',
                'wiki-border-strong' => '#cbd5e1',
                'wiki-text'        => '#0f172a',
                'wiki-text-2'      => '#334155',
                'wiki-text-3'      => '#475569',
                'wiki-muted'       => '#64748b',
                'wiki-faint'       => '#94a3b8',
                'wiki-accent'      => $accent,
                'wiki-accent-strong' => self::mix($accent, '#000000', 0.16),
                'wiki-accent-text' => self::ensureContrast($accent, '#ffffff', false, 3.0),
                'wiki-accent-fg'   => self::readableOn($accent),
                'wiki-accent-soft' => self::mix($accent, '#ffffff', 0.85),
                'wiki-accent-softer' => self::mix($accent, '#ffffff', 0.94),
                'wiki-accent-border' => self::mix($accent, '#ffffff', 0.55),
                'wiki-code-bg'       => '#f1f5f9',
                'wiki-code-fg'       => '#0f172a',
                'wiki-pre-bg'        => '#0f172a',
                'wiki-pre-fg'        => '#e2e8f0',
                'wiki-mark'          => '#fef08a',
                'wiki-success'       => '#15803d',
                'wiki-success-strong' => '#166534',
                'wiki-success-soft'  => '#f0fdf4',
                'wiki-success-soft-2' => '#dcfce7',
                'wiki-success-border' => '#bbf7d0',
                'wiki-danger'        => '#dc2626',
                'wiki-danger-strong' => '#991b1b',
                'wiki-danger-soft'   => '#fef2f2',
                'wiki-danger-soft-2' => '#fee2e2',
                'wiki-danger-border' => '#fecaca',
                'wiki-danger-border-2' => '#fca5a5',
                'wiki-warn'          => '#92400e',
                'wiki-warn-soft'     => '#fffbeb',
                'wiki-warn-border'   => '#fde68a',
            ];
        }

        $surface = '#16223a';

        return [
            'wiki-bg'          => '#0f172a',
            'wiki-surface'     => $surface,
            'wiki-surface-2'   => '#1d2b45',
            'wiki-surface-3'   => '#2a3b5c',
            'wiki-inverse'     => '#080e1b',
            'wiki-border'      => '#25324b',
            'wiki-border-strong' => '#33415c',
            'wiki-text'        => '#e6edf7',
            'wiki-text-2'      => '#cfdaeb',
            'wiki-text-3'      => '#b4c2d6',
            'wiki-muted'       => '#93a3b8',
            'wiki-faint'       => '#77879e',
            'wiki-accent'      => $accent,
            'wiki-accent-strong' => self::mix($accent, '#000000', 0.18),
            'wiki-accent-text' => self::ensureContrast($accent, $surface, true),
            'wiki-accent-fg'   => self::readableOn($accent),
            'wiki-accent-soft' => self::mix($accent, $surface, 0.78),
            'wiki-accent-softer' => self::mix($accent, $surface, 0.88),
            'wiki-accent-border' => self::mix($accent, $surface, 0.55),
            'wiki-code-bg'       => '#1b2740',
            'wiki-code-fg'       => '#e6edf7',
            'wiki-pre-bg'        => '#080e1b',
            'wiki-pre-fg'        => '#dbe6f5',
            'wiki-mark'          => '#7c5c00',
            'wiki-success'       => '#4ade80',
            'wiki-success-strong' => '#bbf7d0',
            'wiki-success-soft'  => '#102a1c',
            'wiki-success-soft-2' => '#163a26',
            'wiki-success-border' => '#1f4a33',
            'wiki-danger'        => '#f87171',
            'wiki-danger-strong' => '#fecaca',
            'wiki-danger-soft'   => '#2a1517',
            'wiki-danger-soft-2' => '#3a1a1e',
            'wiki-danger-border' => '#5a2528',
            'wiki-danger-border-2' => '#6b2b2f',
            'wiki-warn'          => '#fbbf24',
            'wiki-warn-soft'     => '#241b0b',
            'wiki-warn-border'   => '#4a3512',
        ];
    }

    /**
     * #ffffff or near-black, whichever reads better on $color. White wins
     * unless the accent is too light to carry white text (WCAG large-text
     * ratio), which keeps the traditional white-on-accent buttons intact.
     */
    private static function readableOn(string $color): string
    {
        return self::contrast($color, '#ffffff') >= 3.0 ? '#ffffff' : '#0f172a';
    }

    /**
     * Darken (or lighten) a colour until it reaches a readable contrast ratio
     * against the surface it sits on.
     */
    private static function ensureContrast(string $color, string $surface, bool $lighten, float $min = 4.5): string
    {
        $target = $lighten ? '#ffffff' : '#000000';

        for ($i = 0; $i < 12; $i++) {
            if (self::contrast($color, $surface) >= $min) return $color;
            $color = self::mix($color, $target, 0.12);
        }

        return $color;
    }

    /** Linear blend; $ratio is the amount of $b (0..1). */
    private static function mix(string $a, string $b, float $ratio): string
    {
        [$ar, $ag, $ab] = self::toRgb($a);
        [$br, $bg, $bb] = self::toRgb($b);

        $r = (int)round($ar + ($br - $ar) * $ratio);
        $g = (int)round($ag + ($bg - $ag) * $ratio);
        $bl = (int)round($ab + ($bb - $ab) * $ratio);

        return sprintf('#%02x%02x%02x', $r, $g, $bl);
    }

    /** WCAG relative contrast ratio between two hex colours. */
    private static function contrast(string $a, string $b): float
    {
        $la = self::luminance($a);
        $lb = self::luminance($b);

        $hi = max($la, $lb);
        $lo = min($la, $lb);

        return ($hi + 0.05) / ($lo + 0.05);
    }

    private static function luminance(string $hex): float
    {
        [$r, $g, $b] = self::toRgb($hex);

        $channel = static function (int $v): float {
            $s = $v / 255;
            return $s <= 0.03928 ? $s / 12.92 : (($s + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $channel($r) + 0.7152 * $channel($g) + 0.0722 * $channel($b);
    }

    /** @return array{0:int,1:int,2:int} */
    private static function toRgb(string $hex): array
    {
        $hex = ltrim(self::normalize($hex), '#');

        return [
            (int)hexdec(substr($hex, 0, 2)),
            (int)hexdec(substr($hex, 2, 2)),
            (int)hexdec(substr($hex, 4, 2)),
        ];
    }
}
