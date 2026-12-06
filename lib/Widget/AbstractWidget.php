<?php

namespace UikitThemeBuilder\Widget;

/**
 * Abstract Widget Class
 * Basis-Klasse für alle Theme Builder Widgets
 */
abstract class AbstractWidget
{
    public function __construct()
    {
        // Widgets definieren ihre Eigenschaften über abstrakte Methoden
    }

    // Abstrakte Methoden für Widget-Eigenschaften
    abstract public function getName(): string;
    abstract public function getKey(): string;
    abstract public function getDescription(): string;
    abstract public function getDefaultValues(): array;
    abstract public function getFields(): array;

    // Interface-Methoden für Form-Handling
    abstract public function renderForm(array $values = []): string;
    abstract public function processFormData(array $formData): array;
    abstract public function validateFormData(array $data): array;
    abstract public function generateLessVariables(array $data): array;

    /**
     * Übersetzter Text für Widget-Beschriftungen (Schlüssel ohne Präfix „uikit_theme_builder_w_“).
     * Liefert Rohtext – beim Ausgeben wie bisher escapen.
     */
    protected static function t(string $key, string ...$args): string
    {
        return \rex_i18n::rawMsg('uikit_theme_builder_w_' . $key, ...$args);
    }

    /** Sprache für pickit (Fremdcode, PickitColorPickerWidget): de oder en passend zur Backend-Sprache */
    public static function pickerLanguage(): string
    {
        return str_starts_with(\rex_i18n::getLanguage(), 'de') ? 'de' : 'en';
    }

    // Helper methods
    protected function renderFormRow(string $label, string $input, string $help = '', string $for = ''): string
    {
        $html = '<div class="uk-margin">';
        $html .= '<label class="uk-form-label"' . ('' !== $for ? ' for="' . htmlspecialchars($for) . '"' : '') . '>' . htmlspecialchars($label) . '</label>';
        $html .= '<div class="uk-form-controls">';
        $html .= $input;
        if ($help) {
            $html .= '<div class="uk-text-meta uk-margin-small-top">' . htmlspecialchars($help) . '</div>';
        }
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }
    
    /**
     * Farbfeld (Optionen: alpha, placeholder, id, clear_title) – siehe colorField().
     *
     * @param array<string, mixed> $attributes
     */
    protected function renderColorPicker(string $name, string $value = '#000000', array $attributes = []): string
    {
        return self::colorField($name, $value, $attributes + ['id' => 'color-picker-' . str_replace('_', '-', $name)]);
    }

    /**
     * Farbfeld mit Farbwähler (Coloris, lokal unter assets/vendor/coloris, gestartet von assets/js/color-field.js).
     *
     * Eingeben lässt sich jede CSS-Farbe (#hex, rgb(), hsl(), hwb(), oklch() …), ein Farbname oder ein LESS-Ausdruck
     * (@global-primary-background, darken(…)) – geprüft und für less.php umgewandelt von ColorValue.
     * Der Wähler verändert den Wert beim Laden nicht. Ein leeres Feld bedeutet „Standard“ (Platzhalter), × leert es.
     *
     * @param array{id?: string, alpha?: bool, placeholder?: string, clear_title?: string, optional?: bool} $options
     */
    public static function colorField(string $name, string $value, array $options = []): string
    {
        $id = (string) ($options['id'] ?? 'utb-color-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $name));
        $clearTitle = (string) ($options['clear_title'] ?? self::t('color_clear'));
        $placeholder = (string) ($options['placeholder'] ?? '');

        return '<div class="utb-color-field">'
            . '<input type="text" id="' . rex_escape($id) . '" name="' . rex_escape($name) . '" value="' . rex_escape($value) . '"'
            . ' class="uk-input tb-color-input" autocomplete="off" spellcheck="false" data-utb-color'
            . ' data-utb-alpha="' . (!empty($options['alpha']) ? '1' : '0') . '"'
            . ('' !== $placeholder ? ' placeholder="' . rex_escape($placeholder) . '"' : '')
            . (!empty($options['optional']) ? ' data-utb-optional-color' : '')
            . '>'
            . '<button type="button" class="uk-icon-button utb-color-clear" uk-icon="icon: close; ratio: .8" data-utb-color-clear'
            . ' title="' . rex_escape($clearTitle) . '" aria-label="' . rex_escape($clearTitle) . '"></button>'
            . '</div>';
    }

    protected function renderNumberInput(string $name, int $value = 0, array $attributes = []): string
    {
        $attrs = '';
        foreach ($attributes as $key => $val) {
            $attrs .= ' ' . htmlspecialchars($key) . '="' . htmlspecialchars($val) . '"';
        }
        
        return '<input type="number" name="' . htmlspecialchars($name) . '" value="' . $value . '" class="uk-input uk-form-width-small"' . $attrs . '>';
    }
    
    protected function renderTextInput(string $name, string $value = '', array $attributes = []): string
    {
        $attrs = '';
        foreach ($attributes as $key => $val) {
            $attrs .= ' ' . htmlspecialchars($key) . '="' . htmlspecialchars($val) . '"';
        }
        
        return '<input type="text" name="' . htmlspecialchars($name) . '" value="' . htmlspecialchars($value) . '" class="uk-input"' . $attrs . '>';
    }
    
    protected function renderSelectInput(string $name, array $options, string $selected = '', array $attributes = []): string
    {
        // CSS-Klassen sammeln
        $classes = ['uk-select'];
        if (isset($attributes['class'])) {
            $classes[] = $attributes['class'];
            unset($attributes['class']);
        }
        
        // Restliche Attribute
        $attrs = ' class="' . implode(' ', $classes) . '"';
        foreach ($attributes as $key => $val) {
            $attrs .= ' ' . htmlspecialchars($key) . '="' . htmlspecialchars($val) . '"';
        }
        
        $html = '<select name="' . htmlspecialchars($name) . '"' . $attrs . '>';

        // Gespeicherter Wert, den die Liste nicht kennt (Import, eigenes LESS, ältere Version): als eigene
        // Option erhalten – sonst wählte der Browser die erste Option und Speichern änderte das Theme
        if ('' !== $selected && !in_array($selected, array_map('strval', array_keys($options)), true)) {
            $html .= '<option value="' . htmlspecialchars($selected) . '" selected>'
                . htmlspecialchars(self::t('opt_current_value', $selected)) . '</option>';
        }

        foreach ($options as $value => $label) {
            $selectedAttr = ($value == $selected) ? ' selected' : '';
            $html .= '<option value="' . htmlspecialchars($value) . '"' . $selectedAttr . '>' . htmlspecialchars($label) . '</option>';
        }
        
        $html .= '</select>';
        
        return $html;
    }
    
    protected function renderIconPicker(string $name, string $value = ''): string
    {
        // Icon Picker nutzt das JavaScript aus uikit-icon-picker.js
        // Die CSS-Klasse "uk-iconpicker" triggert die Initialisierung
        return '<input type="text" 
                       name="' . htmlspecialchars($name) . '" 
                       class="uk-input uk-iconpicker" 
                       value="' . htmlspecialchars($value) . '" 
                       placeholder="' . htmlspecialchars(self::t('icon_placeholder')) . '">';
    }
}