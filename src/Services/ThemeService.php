<?php
declare(strict_types=1);

namespace Wiki\Services;

use Wiki\Models\Settings;

/**
 * Appearance: accent colour and light/dark mode.
 *
 * Driven by two settings:
 *   ui.theme_color  accent colour, hex (#rgb or #rrggbb)
 *   ui.dark_mode    auto | light | dark
 *
 * Instead of rewriting every template the service emits a single <style>
 * block that re-points the colour utilities the templates already use at CSS
 * custom properties. The light palette mirrors Tailwind's own values, so the
 * default look is unchanged; the dark palette is applied either by a `dark`
 * class on <html> (explicit mode) or by a prefers-color-scheme media query
 * (auto), which keeps working without JavaScript.
 */
class ThemeService
{
    public const DEFAULT_ACCENT = '#3b82f6';

    /** @var array<int,string> */
    private const MODES = ['auto', 'light', 'dark'];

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

    /** Attributes to add to the <html> tag. */
    public static function htmlAttributes(): string
    {
        return match (self::mode()) {
            'dark'  => ' class="dark"',
            'auto'  => ' data-dark-mode="auto"',
            default => '',
        };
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
        $css .= $intro . "\n";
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
