<?php

namespace UikitThemeBuilder;

/**
 * Farbwerte prüfen, umrechnen und für less.php aufbereiten.
 *
 * Erlaubt sind alle Schreibweisen, die Redakteure aus CSS kennen:
 *  - Hex mit 3, 4, 6 oder 8 Stellen (#abc, #abcd, #aabbcc, #aabbccdd)
 *  - rgb()/rgba() und hsl()/hsla() mit Kommas oder in der neuen Schreibweise mit Leerzeichen und „/ Alpha“
 *  - hwb(), lab(), lch(), oklab(), oklch() und color(srgb|srgb-linear|display-p3 …)
 *  - Farbnamen (red, rebeccapurple …), transparent, currentColor, inherit
 *  - LESS: Variablen (@global-primary-background) und Farbfunktionen (darken(@x, 5%), fade(#000, 20%) …)
 *
 * less.php versteht von den neueren Schreibweisen nur einen Teil und rechnet mit ihnen nicht (darken() usw.).
 * toLess() bzw. convertInText() wandeln sie deshalb vor dem Kompilieren um: rgb/hsl mit Leerzeichen in die
 * Komma-Schreibweise, Hex mit Alpha in rgba(), Farbräume wie oklch() nach sRGB (Farben außerhalb von sRGB
 * werden dabei auf sRGB begrenzt). Gespeichert wird immer der eingegebene Wert.
 */
final class ColorValue
{
    private const KEYWORDS = ['transparent', 'currentcolor', 'inherit'];

    /** Farbnamen aus CSS Color 4, die less.php nicht kennt */
    private const EXTRA_NAMES = ['rebeccapurple' => '#663399'];

    private const LESS_FUNCTIONS = ['darken', 'lighten', 'saturate', 'desaturate', 'fadein', 'fadeout', 'fade',
        'spin', 'mix', 'tint', 'shade', 'greyscale', 'contrast', 'rgb', 'rgba', 'hsl', 'hsla', 'argb'];

    private const FUNCTION_PATTERN = '/(?<![\w-])(rgba?|hsla?|hwb|lab|lch|oklab|oklch|color)\(([^()]*)\)/i';

    private const HEX_PATTERN = '/(?<![\w#&-])#([0-9a-fA-F]{8}|[0-9a-fA-F]{4})(?![\w-])/';

    /** Gültiger Farbwert (Literal oder – wenn erlaubt – LESS-Ausdruck)? */
    public static function isValid(string $value, bool $allowLess = true): bool
    {
        $value = trim($value);
        if ('' === $value || preg_match('/[;{}\r\n"\'<>\\\\]/', $value)) {
            return false;
        }
        if (null !== self::toRgba($value) || in_array(strtolower($value), self::KEYWORDS, true)) {
            return true;
        }

        return $allowLess && self::isLessExpression($value);
    }

    /** LESS-Variable oder LESS-Farbfunktion (wird erst beim Kompilieren ausgewertet) */
    public static function isLessExpression(string $value): bool
    {
        $value = trim($value);
        if (preg_match('/^@[A-Za-z0-9_-]+$/', $value)) {
            return true;
        }
        if (!preg_match('/^([a-z]+)\((.*)\)$/i', $value, $m) || !in_array(strtolower($m[1]), self::LESS_FUNCTIONS, true)) {
            return false;
        }
        if (!preg_match('/^[\w@#%.,\s()+\-*\/]*$/', $m[2])) {
            return false;
        }
        // Klammern müssen ausgeglichen sein
        $depth = 0;
        foreach (str_split($m[2]) as $char) {
            $depth += '(' === $char ? 1 : (')' === $char ? -1 : 0);
            if ($depth < 0) {
                return false;
            }
        }

        return 0 === $depth;
    }

    /**
     * Farbe als sRGB: [r, g, b, a] mit r/g/b 0–255 und a 0–1, oder null, wenn kein festes Farbliteral
     * (LESS-Ausdruck, Schlüsselwort, ungültig).
     *
     * @return array{0: float, 1: float, 2: float, 3: float}|null
     */
    public static function toRgba(string $value): ?array
    {
        $value = trim($value);
        if (preg_match('/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i', $value, $m)) {
            $hex = $m[1];
            if (strlen($hex) <= 4) {
                $hex = preg_replace('/(.)/', '$1$1', $hex);
            }
            $alpha = 8 === strlen($hex) ? hexdec(substr($hex, 6, 2)) / 255 : 1.0;

            return [(float) hexdec(substr($hex, 0, 2)), (float) hexdec(substr($hex, 2, 2)), (float) hexdec(substr($hex, 4, 2)), $alpha];
        }
        if (preg_match('/^[a-z]+$/i', $value)) {
            $name = strtolower($value);
            if ('transparent' === $name) {
                return [0.0, 0.0, 0.0, 0.0];
            }
            if (isset(self::EXTRA_NAMES[$name])) {
                return self::toRgba(self::EXTRA_NAMES[$name]);
            }
            if (class_exists(\Less_Colors::class) && \Less_Colors::hasOwnProperty($name)) {
                return self::toRgba(\Less_Colors::color($name));
            }

            return null;
        }
        if (!preg_match('/^([a-z]+)\(([^()]*)\)$/i', $value, $m)) {
            return null;
        }

        return self::parseFunction(strtolower($m[1]), $m[2]);
    }

    /** Wert für less.php: neuere Schreibweisen umgewandelt, alles andere unverändert */
    public static function toLess(string $value): string
    {
        $value = trim($value);
        $name = strtolower($value);
        if (isset(self::EXTRA_NAMES[$name])) {
            return self::EXTRA_NAMES[$name];
        }

        return self::convertInText($value);
    }

    /**
     * Neuere Farbschreibweisen innerhalb eines beliebigen Werts umwandeln, z. B. in einem Schatten
     * „0 5px 15px oklch(0 0 0 / .2)“. Werte in der alten Schreibweise bleiben Zeichen für Zeichen gleich.
     */
    public static function convertInText(string $text): string
    {
        if (!str_contains($text, '(') && !str_contains($text, '#')) {
            return $text;
        }
        $text = (string) preg_replace_callback(self::HEX_PATTERN, static function (array $m): string {
            $rgba = self::toRgba('#' . $m[1]);

            return null === $rgba ? $m[0] : self::format($rgba);
        }, $text);

        return (string) preg_replace_callback(self::FUNCTION_PATTERN, static function (array $m): string {
            $name = strtolower($m[1]);
            $args = trim($m[2]);
            // klassische Komma-Schreibweise von rgb/hsl versteht less.php selbst
            if (in_array($name, ['rgb', 'rgba', 'hsl', 'hsla'], true) && str_contains($args, ',') && !str_contains($args, '/')) {
                return $m[0];
            }
            // color("…") ist in LESS eine eigene Funktion – nur Farbräume umwandeln
            if ('color' === $name && !preg_match('/^(srgb|srgb-linear|display-p3)\s/i', $args)) {
                return $m[0];
            }
            if (in_array($name, ['hsl', 'hsla'], true)) {
                $hsl = self::parseHsl($args);

                return null === $hsl ? $m[0] : self::formatHsl($hsl);
            }
            $rgba = self::parseFunction($name, $args);

            return null === $rgba ? $m[0] : self::format($rgba);
        }, $text);
    }

    /** Hex (#rrggbb) für Berechnungen und Farbmuster; null bei Ausdrücken */
    public static function toHex(string $value): ?string
    {
        $rgba = self::toRgba($value);
        if (null === $rgba) {
            return null;
        }

        return sprintf('#%02x%02x%02x', (int) round($rgba[0]), (int) round($rgba[1]), (int) round($rgba[2]));
    }

    /** @return array{0: float, 1: float, 2: float, 3: float}|null */
    private static function parseFunction(string $name, string $args): ?array
    {
        switch ($name) {
            case 'rgb':
            case 'rgba':
                $parts = self::split($args);
                if (null === $parts || count($parts[0]) !== 3) {
                    return null;
                }
                $rgb = [];
                foreach ($parts[0] as $part) {
                    $n = self::number($part, 255 / 100);
                    if (null === $n) {
                        return null;
                    }
                    $rgb[] = max(0.0, min(255.0, $n));
                }

                return [...$rgb, $parts[1]];

            case 'hsl':
            case 'hsla':
                $hsl = self::parseHsl($args);
                if (null === $hsl) {
                    return null;
                }

                return [...self::hslToRgb($hsl[0], $hsl[1] / 100, $hsl[2] / 100), $hsl[3]];

            case 'hwb':
                $parts = self::split($args);
                if (null === $parts || count($parts[0]) !== 3) {
                    return null;
                }
                $h = self::angle($parts[0][0]);
                $w = self::number($parts[0][1], 1.0);
                $b = self::number($parts[0][2], 1.0);
                if (null === $h || null === $w || null === $b) {
                    return null;
                }
                $w /= 100;
                $b /= 100;
                if ($w + $b >= 1) {
                    $gray = $w / ($w + $b) * 255;

                    return [$gray, $gray, $gray, $parts[1]];
                }
                $rgb = self::hslToRgb($h, 1.0, 0.5);

                return [...array_map(static fn (float $c): float => $c * (1 - $w - $b) + $w * 255, $rgb), $parts[1]];

            case 'lab':
            case 'lch':
            case 'oklab':
            case 'oklch':
                return self::parseLabLike($name, $args);

            case 'color':
                if (!preg_match('/^(srgb|srgb-linear|display-p3)\s+(.*)$/is', trim($args), $m)) {
                    return null;
                }
                $parts = self::split($m[2]);
                if (null === $parts || count($parts[0]) !== 3) {
                    return null;
                }
                $c = [];
                foreach ($parts[0] as $part) {
                    $n = self::number($part, 0.01);
                    if (null === $n) {
                        return null;
                    }
                    $c[] = $n;
                }
                $space = strtolower($m[1]);
                if ('srgb' === $space) {
                    return [...array_map(static fn (float $v): float => self::clamp255($v * 255), $c), $parts[1]];
                }
                $linear = 'srgb-linear' === $space ? $c : self::p3ToLinearSrgb(array_map([self::class, 'decodeGamma'], $c));

                return [...self::linearToSrgb($linear), $parts[1]];
        }

        return null;
    }

    /** @return array{0: float, 1: float, 2: float, 3: float}|null h (Grad), s/l (Prozent), a */
    private static function parseHsl(string $args): ?array
    {
        $parts = self::split($args);
        if (null === $parts || count($parts[0]) !== 3) {
            return null;
        }
        $h = self::angle($parts[0][0]);
        $s = self::number($parts[0][1], 1.0);
        $l = self::number($parts[0][2], 1.0);
        if (null === $h || null === $s || null === $l) {
            return null;
        }

        return [$h, max(0.0, min(100.0, $s)), max(0.0, min(100.0, $l)), $parts[1]];
    }

    /** @return array{0: float, 1: float, 2: float, 3: float}|null */
    private static function parseLabLike(string $name, string $args): ?array
    {
        $parts = self::split($args);
        if (null === $parts || count($parts[0]) !== 3) {
            return null;
        }
        $ok = str_starts_with($name, 'ok');
        // Prozentbezug laut CSS Color 4: L 100 % = 100 (lab/lch) bzw. 1 (ok*), a/b 100 % = 125 bzw. 0.4, C 100 % = 150 bzw. 0.4
        $l = self::number($parts[0][0], $ok ? 0.01 : 1.0);
        $second = self::number($parts[0][1], $ok ? 0.004 : ('lab' === $name ? 1.25 : 1.5));
        $third = str_ends_with($name, 'ch') ? self::angle($parts[0][2]) : self::number($parts[0][2], $ok ? 0.004 : 1.25);
        if (null === $l || null === $second || null === $third) {
            return null;
        }
        if (str_ends_with($name, 'ch')) {
            $hue = deg2rad($third);
            [$a, $b] = [$second * cos($hue), $second * sin($hue)];
        } else {
            [$a, $b] = [$second, $third];
        }

        $linear = $ok ? self::oklabToLinearSrgb($l, $a, $b) : self::labToLinearSrgb($l, $a, $b);

        return [...self::linearToSrgb($linear), $parts[1]];
    }

    /**
     * Argumente zerlegen: drei Werte (Kommas oder Leerzeichen) und optional Alpha (vierter Wert oder „/ a“).
     *
     * @return array{0: list<string>, 1: float}|null
     */
    private static function split(string $args): ?array
    {
        $args = trim($args);
        $alpha = 1.0;
        $alphaRaw = null;
        if (str_contains($args, '/')) {
            [$args, $alphaRaw] = array_map('trim', explode('/', $args, 2));
        }
        $parts = preg_split(str_contains($args, ',') ? '/\s*,\s*/' : '/\s+/', $args) ?: [];
        if (4 === count($parts) && null === $alphaRaw) {
            $alphaRaw = array_pop($parts);
        }
        if (null !== $alphaRaw) {
            $a = self::number($alphaRaw, 0.01);
            if (null === $a) {
                return null;
            }
            $alpha = max(0.0, min(1.0, $a));
        }

        return [$parts, $alpha];
    }

    /** Zahl, Prozentwert (× $percent) oder „none“ (= 0); sonst null */
    private static function number(string $raw, float $percent): ?float
    {
        $raw = strtolower(trim($raw));
        if ('none' === $raw) {
            return 0.0;
        }
        if (!preg_match('/^([+-]?(?:\d+\.?\d*|\.\d+)(?:e[+-]?\d+)?)(%?)$/', $raw, $m)) {
            return null;
        }

        return '%' === $m[2] ? (float) $m[1] * $percent : (float) $m[1];
    }

    /** Winkel in Grad (Zahl, deg, rad, grad, turn) */
    private static function angle(string $raw): ?float
    {
        $raw = strtolower(trim($raw));
        if ('none' === $raw) {
            return 0.0;
        }
        if (!preg_match('/^([+-]?(?:\d+\.?\d*|\.\d+))(deg|rad|grad|turn)?$/', $raw, $m)) {
            return null;
        }
        $value = (float) $m[1];
        $value = match ($m[2] ?? '') {
            'rad' => rad2deg($value),
            'grad' => $value * 0.9,
            'turn' => $value * 360,
            default => $value,
        };

        return fmod(fmod($value, 360) + 360, 360);
    }

    /** @return array{0: float, 1: float, 2: float} */
    private static function hslToRgb(float $h, float $s, float $l): array
    {
        $f = static function (int $n) use ($h, $s, $l): float {
            $k = fmod($n + $h / 30, 12);
            $a = $s * min($l, 1 - $l);

            return ($l - $a * max(-1, min($k - 3, 9 - $k, 1))) * 255;
        };

        return [$f(0), $f(8), $f(4)];
    }

    /** @return array{0: float, 1: float, 2: float} */
    private static function labToLinearSrgb(float $l, float $a, float $b): array
    {
        $kappa = 24389 / 27;
        $epsilon = 216 / 24389;
        $fy = ($l + 16) / 116;
        $fx = $a / 500 + $fy;
        $fz = $fy - $b / 200;
        $xyz = [
            (($fx ** 3) > $epsilon ? $fx ** 3 : (116 * $fx - 16) / $kappa) * 0.3457 / 0.3585,
            $l > $kappa * $epsilon ? (($l + 16) / 116) ** 3 : $l / $kappa,
            (($fz ** 3) > $epsilon ? $fz ** 3 : (116 * $fz - 16) / $kappa) * (1 - 0.3457 - 0.3585) / 0.3585,
        ];
        // D50 → D65 (Bradford), dann XYZ → lineares sRGB
        $d65 = self::multiply([
            [0.955473421488075, -0.02309845494876471, 0.06325924320057072],
            [-0.0283697093338637, 1.0099953980813041, 0.021041441191917323],
            [0.012314014864481998, -0.020507649298898964, 1.330365926242124],
        ], $xyz);

        return self::xyzToLinearSrgb($d65);
    }

    /** @return array{0: float, 1: float, 2: float} */
    private static function oklabToLinearSrgb(float $l, float $a, float $b): array
    {
        $lms = [
            ($l + 0.3963377774 * $a + 0.2158037573 * $b) ** 3,
            ($l - 0.1055613458 * $a - 0.0638541728 * $b) ** 3,
            ($l - 0.0894841775 * $a - 1.2914855480 * $b) ** 3,
        ];

        return self::multiply([
            [4.0767416621, -3.3077115913, 0.2309699292],
            [-1.2684380046, 2.6097574011, -0.3413193965],
            [-0.0041960863, -0.7034186147, 1.7076147010],
        ], $lms);
    }

    /**
     * @param array{0: float, 1: float, 2: float} $rgb lineares Display-P3
     * @return array{0: float, 1: float, 2: float}
     */
    private static function p3ToLinearSrgb(array $rgb): array
    {
        return self::xyzToLinearSrgb(self::multiply([
            [0.4865709486482162, 0.26566769316909306, 0.1982172852343625],
            [0.2289745640697488, 0.6917385218365064, 0.079286914093745],
            [0.0, 0.04511338185890264, 1.043944368900976],
        ], $rgb));
    }

    /**
     * @param array{0: float, 1: float, 2: float} $xyz
     * @return array{0: float, 1: float, 2: float}
     */
    private static function xyzToLinearSrgb(array $xyz): array
    {
        return self::multiply([
            [3.2409699419045226, -1.537383177570094, -0.4986107602930034],
            [-0.9692436362808796, 1.8759675015077202, 0.04155505740717559],
            [0.05563007969699366, -0.20397695888897652, 1.0569715142428786],
        ], $xyz);
    }

    /**
     * @param array{0: float, 1: float, 2: float} $linear
     * @return array{0: float, 1: float, 2: float} sRGB 0–255, auf den Farbraum begrenzt
     */
    private static function linearToSrgb(array $linear): array
    {
        return array_map(static function (float $c): float {
            $sign = $c < 0 ? -1 : 1;
            $abs = abs($c);
            $c = $abs <= 0.0031308 ? 12.92 * $c : $sign * (1.055 * $abs ** (1 / 2.4) - 0.055);

            return self::clamp255($c * 255);
        }, $linear);
    }

    private static function decodeGamma(float $c): float
    {
        $sign = $c < 0 ? -1 : 1;
        $abs = abs($c);

        return $abs <= 0.04045 ? $c / 12.92 : $sign * (($abs + 0.055) / 1.055) ** 2.4;
    }

    /**
     * @param list<list<float>> $matrix
     * @param array<int, float> $vector
     * @return array{0: float, 1: float, 2: float}
     */
    private static function multiply(array $matrix, array $vector): array
    {
        $result = [];
        foreach ($matrix as $row) {
            $result[] = $row[0] * $vector[0] + $row[1] * $vector[1] + $row[2] * $vector[2];
        }

        return [$result[0], $result[1], $result[2]];
    }

    private static function clamp255(float $value): float
    {
        return max(0.0, min(255.0, $value));
    }

    /** @param array{0: float, 1: float, 2: float, 3: float} $rgba */
    private static function format(array $rgba): string
    {
        [$r, $g, $b, $a] = array_map(static fn (float $v): int => (int) round($v), array_slice($rgba, 0, 3)) + [3 => $rgba[3]];
        if ($a >= 1) {
            return sprintf('#%02x%02x%02x', $r, $g, $b);
        }

        return sprintf('rgba(%d, %d, %d, %s)', $r, $g, $b, self::trimNumber($a));
    }

    /** @param array{0: float, 1: float, 2: float, 3: float} $hsl */
    private static function formatHsl(array $hsl): string
    {
        [$h, $s, $l, $a] = $hsl;
        $body = self::trimNumber($h) . ', ' . self::trimNumber($s) . '%, ' . self::trimNumber($l) . '%';

        return $a >= 1 ? 'hsl(' . $body . ')' : 'hsla(' . $body . ', ' . self::trimNumber($a) . ')';
    }

    private static function trimNumber(float $value): string
    {
        $text = rtrim(rtrim(number_format($value, 3, '.', ''), '0'), '.');

        return '-0' === $text ? '0' : $text;
    }
}
