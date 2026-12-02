<?php

namespace UikitThemeBuilder;

/**
 * LESS für Extra Styles (Style-Sets und Widget „Extra Styles“) – eine Quelle für alle Stellen.
 *
 * Klasse: `.uk-{type}-{slug}`, Typen background, card, section, button (wie bisher).
 * Die Stile verhalten sich wie die entsprechenden UIkit-Varianten:
 *  - card:    Hintergrund, Text, Titel in Textfarbe, `.uk-card-hover` mit leicht abgedunkeltem Hintergrund
 *  - section: Hintergrund
 *  - button:  Hintergrund, Text, `:hover` 5 % / `:active`, `.uk-active` 10 % dunkler, Rand transparent
 *  - text:    nur Textfarbe, `!important` wie UIkits `.uk-text-primary` (gilt auch für Links und Hover)
 *  - color_mode „light“/„dark“: Inhalte hell bzw. dunkel wie `uk-section-primary` – per `:extend(.uk-light all)`
 * Alle Farben sind optional; leer = keine Angabe im CSS (es gilt das Theme).
 *
 * Rückwärtskompatibel: bestehende Style-Sets ergeben dieselben Klassen und Eigenschaften. Nur noch nie gespeicherte
 * Vorgaben (#ffffff als Hintergrund aus alten Formularen) werden wie bisher ignoriert.
 */
final class StyleLess
{
    public const TYPES = ['background', 'card', 'section', 'button', 'text'];

    public const COLOR_MODES = ['' => 'wie Theme', 'light' => 'hell (für dunkle Flächen)', 'dark' => 'dunkel (für helle Flächen)'];

    /** @param array<string, mixed> $styleSet Zeile aus rex_uikit_style_sets (styles_data dekodiert) */
    public static function forSet(array $styleSet): string
    {
        $styles = $styleSet['styles_data'] ?? [];
        if (!is_array($styles) || [] === $styles) {
            return '';
        }
        $less = "\n// Style-Set: " . self::comment((string) ($styleSet['name'] ?? '')) . "\n";
        foreach ($styles as $style) {
            if (is_array($style)) {
                $less .= self::forStyle($style);
            }
        }

        return $less;
    }

    /** @param array<string, mixed> $style */
    public static function forStyle(array $style): string
    {
        $slug = (string) ($style['slug'] ?? '');
        if ('' === $slug || !preg_match('/^[a-z0-9_-]+$/', $slug) || (isset($style['enabled']) && false === $style['enabled'])) {
            return '';
        }
        $type = in_array($style['type'] ?? '', self::TYPES, true) ? $style['type'] : 'background';
        $class = '.uk-' . $type . '-' . $slug;

        if ('text' === $type) {
            $text = self::color($style['text_color'] ?? '');

            return '' === $text ? '' : "\n// " . self::comment((string) ($style['name'] ?? $slug)) . "\n" . $class . ', ' . $class . ':hover { color: ' . $text . " !important; }\n";
        }

        $bg = self::color($style['background_color'] ?? '');
        // alte Formulare speicherten #ffffff als Vorgabe, auch wenn nichts gewählt war
        if ('#ffffff' === strtolower($bg) && empty($style['v'])) {
            $bg = '';
        }
        $text = self::color($style['text_color'] ?? '');
        $link = self::color($style['link_color'] ?? '');
        $borderColor = self::color($style['border_color'] ?? '') ?: '#e5e5e5';
        $borderWidth = (int) ($style['border_width'] ?? 0);
        $radius = trim((string) ($style['border_radius'] ?? ''));
        $blur = (int) ($style['backdrop_blur'] ?? 0);
        $mode = (string) ($style['color_mode'] ?? '');

        $props = [];
        if ('' !== $bg) {
            $props[] = 'background-color: ' . $bg;
        }
        if ('' !== $text) {
            $props[] = 'color: ' . $text;
        }
        if ('button' === $type && '' !== $bg && $borderWidth <= 0) {
            $props[] = 'border-color: transparent';
        }
        if ($borderWidth > 0) {
            $props[] = 'border: ' . $borderWidth . 'px solid ' . $borderColor;
        }
        if ('' !== $radius && '0' !== $radius && '0px' !== $radius && preg_match('/^[0-9.]+(px|rem|em|%)?$/', $radius)) {
            $props[] = 'border-radius: ' . (is_numeric($radius) ? $radius . 'px' : $radius);
        }
        if ($blur > 0) {
            $props[] = 'backdrop-filter: blur(' . $blur . 'px)';
            $props[] = '-webkit-backdrop-filter: blur(' . $blur . 'px)';
        }

        $less = "\n// " . self::comment((string) ($style['name'] ?? $slug)) . "\n";
        $extend = isset(self::COLOR_MODES[$mode]) && '' !== $mode && 'button' !== $type ? ':extend(.uk-' . $mode . ' all)' : '';
        $less .= $class . ':not(.uk-preserve-color)' . $extend . " {}\n";
        $less .= $class . ' {' . ([] === $props ? '' : "\n    " . implode(";\n    ", $props) . ";\n") . "}\n";

        if ('card' === $type) {
            if ('' !== $text) {
                $less .= $class . ' .uk-card-title { color: ' . $text . "; }\n";
            }
            if ('' !== $bg) {
                $less .= $class . '.uk-card-hover:hover { background-color: darken(' . $bg . ", 4%); }\n";
            }
        }
        if ('button' === $type && '' !== $bg) {
            $less .= $class . ':hover { background-color: darken(' . $bg . ', 5%);' . ('' !== $text ? ' color: ' . $text . ';' : '') . " }\n";
            $less .= $class . ':active, ' . $class . '.uk-active { background-color: darken(' . $bg . ', 10%);' . ('' !== $text ? ' color: ' . $text . ';' : '') . " }\n";
        }
        if ('' !== $link && 'button' !== $type) {
            $less .= $class . ' a:not(.uk-button), ' . $class . ' .uk-link { color: ' . $link . "; }\n";
            $less .= $class . ' a:not(.uk-button):hover, ' . $class . ' .uk-link:hover { color: darken(' . $link . ", 10%); }\n";
        }

        return $less;
    }

    /**
     * Farben eines Style-Sets für Auswahlfelder (MForm addRadioColorField, Builder color_swatches).
     *
     * @param array<string, mixed> $styleSet
     * @param list<string> $types
     * @return array<string, array{label: string, color: string, slug: string, type: string, class: string}> Schlüssel = Klasse
     */
    public static function swatches(array $styleSet, array $types = []): array
    {
        $out = [];
        foreach ((array) ($styleSet['styles_data'] ?? []) as $style) {
            if (!is_array($style) || '' === (string) ($style['slug'] ?? '') || (isset($style['enabled']) && false === $style['enabled'])) {
                continue;
            }
            $type = in_array($style['type'] ?? '', self::TYPES, true) ? $style['type'] : 'background';
            if ([] !== $types && !in_array($type, $types, true)) {
                continue;
            }
            $class = 'uk-' . $type . '-' . $style['slug'];
            $out[$class] = [
                'label' => (string) (($style['name'] ?? '') ?: $style['slug']),
                'color' => self::color('text' === $type ? ($style['text_color'] ?? '') : ($style['background_color'] ?? '')) ?: 'transparent',
                'slug' => (string) $style['slug'],
                'type' => $type,
                'class' => $class,
            ];
        }

        return $out;
    }

    /** Nur gültige Farbangaben durchlassen (#rgb, #rrggbb, #rrggbbaa, transparent, rgb()/rgba()/hsl()) */
    private static function color(mixed $value): string
    {
        $value = trim((string) $value);
        if ('' === $value) {
            return '';
        }

        return preg_match('/^(#[0-9a-f]{3}|#[0-9a-f]{6}|#[0-9a-f]{8}|transparent|(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]+\))$/i', $value) ? $value : '';
    }

    private static function comment(string $text): string
    {
        return str_replace(["\n", "\r", '*/'], ' ', $text);
    }
}
