<?php

namespace UikitThemeBuilder;

/**
 * Formulardaten des Theme-Editors in Theme-Daten umwandeln (Speichern und Live-Vorschau).
 *
 * Bei einem bestehenden Theme bleiben Felder, die nie gespeichert wurden und seit dem Laden des Editors
 * unverändert sind, weiterhin ungespeichert. Sonst würde schon ein Speichern ohne Änderung alle
 * Standardwerte der Widgets ins Theme schreiben – und das CSS der Website ändern (z. B. bei Themes,
 * die per Import oder mit eigenem LESS entstanden sind und nur einen Teil der Felder setzen).
 *
 * Gespeicherte Werte, für die das Formular kein Eingabefeld hat, bleiben erhalten.
 *
 * Den Ausgangszustand schickt der Editor im Feld utb_initial_state mit (JSON: Feldname → Wert beim Laden).
 * Fehlt er (alte Seite, JavaScript aus), gilt das bisherige Verhalten: alle Felder werden gespeichert.
 */
final class ThemeFormData
{
    public const INITIAL_STATE_FIELD = 'utb_initial_state';

    /**
     * @param list<object> $widgets Widgets mit getKey() und processFormData()
     * @param array<string, mixed> $post Formulardaten ($_POST)
     * @param array<string, mixed>|null $stored gespeicherte Theme-Daten (data) oder null bei einem neuen Theme
     * @return array<string, mixed>
     */
    public static function collect(array $widgets, array $post, ?array $stored): array
    {
        $initial = null === $stored ? null : self::initialState($post);
        $data = [];

        foreach ($widgets as $widget) {
            $key = $widget->getKey();
            $processed = $widget->processFormData($post);

            // Widgets mit verschachtelten Feldnamen (name="key[...]": eigene Styles, Komponentenauswahl,
            // Style-Sets) senden ihre Daten vollständig – unverändert übernehmen
            if (is_array($post[$key] ?? null)) {
                $data[$key] = $processed;
                continue;
            }

            if (null !== $initial && is_array($processed)) {
                $storedWidget = is_array($stored[$key] ?? null) ? $stored[$key] : [];
                $emptyForm = null;
                foreach ($processed as $field => $value) {
                    $field = (string) $field;
                    if (self::untouchedDefault($field, $value, $storedWidget, $post, $initial)) {
                        unset($processed[$field]);
                        continue;
                    }
                    // gespeicherter Wert ohne Eingabe im Formular: behalten statt durch den Standardwert ersetzen
                    if (array_key_exists($field, $storedWidget) && !array_key_exists($field, $post) && !array_key_exists($field, $initial)) {
                        $processed[$field] = $storedWidget[$field];
                        continue;
                    }
                    // Feld ohne Eingabe im Formular (nicht beim Laden, nicht beim Absenden), nie gespeichert und
                    // genau der Wert, den das Widget ohne Eingaben liefert: reiner Standardwert, weglassen
                    if (!array_key_exists($field, $storedWidget) && !array_key_exists($field, $post) && !array_key_exists($field, $initial)) {
                        $emptyForm ??= self::emptyFormValues($widget);
                        if (array_key_exists($field, $emptyForm) && $emptyForm[$field] === $value) {
                            unset($processed[$field]);
                        }
                    }
                }
                // gespeicherte Werte, die das Widget nicht (mehr) kennt, z. B. aus einem Import: erhalten
                foreach ($storedWidget as $field => $value) {
                    $field = (string) $field;
                    if (!array_key_exists($field, $processed) && !array_key_exists($field, $post) && !array_key_exists($field, $initial)) {
                        $processed[$field] = $value;
                    }
                }
                // Widget nie gespeichert und nichts geändert: weiterhin weglassen
                if ([] === $processed && !array_key_exists($key, $stored)) {
                    continue;
                }
            }

            $data[$key] = $processed;
        }

        return $data;
    }

    /** @return array<string, mixed> Ergebnis des Widgets ohne Formulareingaben (seine Standardwerte) */
    private static function emptyFormValues(object $widget): array
    {
        try {
            $values = $widget->processFormData([]);
        } catch (\Throwable) {
            return [];
        }

        return is_array($values) ? $values : [];
    }

    /** @return array<string, string>|null */
    private static function initialState(array $post): ?array
    {
        $raw = $post[self::INITIAL_STATE_FIELD] ?? null;
        if (!is_string($raw) || '' === $raw) {
            return null;
        }
        $state = json_decode($raw, true);

        return is_array($state) ? $state : null;
    }

    /**
     * Feld nie gespeichert, im Formular unverändert seit dem Laden?
     *
     * @param array<string, mixed> $storedWidget
     * @param array<string, mixed> $post
     * @param array<string, mixed> $initial
     */
    private static function untouchedDefault(string $field, mixed $value, array $storedWidget, array $post, array $initial): bool
    {
        if (array_key_exists($field, $storedWidget)) {
            return false;
        }
        if (null !== $value && !is_scalar($value)) {
            return false;
        }
        $inPost = array_key_exists($field, $post);
        $inInitial = array_key_exists($field, $initial);
        // nicht angehakte Checkbox: beim Laden als null verzeichnet, fehlt auch beim Absenden
        if (!$inPost && $inInitial && null === $initial[$field]) {
            return true;
        }
        if (!$inPost || !$inInitial || !is_scalar($post[$field]) || !is_scalar($initial[$field])) {
            return false;
        }

        return (string) $post[$field] === (string) $initial[$field];
    }
}
