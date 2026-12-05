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

    /** Sprache des Farbwählers passend zur Backend-Sprache (pickit kennt de, en) */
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
    
    protected function renderColorPicker(string $name, string $value = '#000000', array $attributes = []): string
    {
        $id = 'color-picker-' . str_replace('_', '-', $name);

        // Alpha nur wenn der Aufrufer es explizit erlaubt (['alpha' => true]) - z.B.
        // ColorsWidget::generateLessVariables() entfernt den Alpha-Kanal beim Speichern
        // wieder, dort würde ein Alpha-Regler nur eine Auswahl vortäuschen, die nicht
        // ankommt. NavbarWidget behält Alpha dagegen unverändert bei.
        //
        // Format bewusst NICHT einheitlich "hex": Pickit kodiert Transparenz bei format:hex
        // als 8-stelliges Hex (#rrggbbaa). Das alte Pickr-Setup hat nie 8-stelliges Hex
        // erzeugt (Grund: wikimedia/less.php hatte damit Probleme, siehe ColorsWidget::
        // generateLessVariables(), das Alpha-Hex bis heute vorsichtshalber wieder entfernt),
        // sondern bei Transparenz stattdessen rgba() - genau das liefert format:rgb hier
        // (rgb() wenn deckend, rgba() bei Transparenz), NavbarWidget::validateFormData()
        // akzeptiert beides über "rgba?\(...\)". Bei alpha:false bleibt es bei Hex wie zuvor.
        $dataOptions = !empty($attributes['alpha'])
            ? 'format:rgb,alpha:true,compact:true,language:' . self::pickerLanguage()
            : 'format:hex,compact:true,language:' . self::pickerLanguage();

        // Kein eigenes Asset-Include hier - Pickit Color wird global für jede eingeloggte
        // Backend-Session über boot.php geladen. Ein zweites <script>-Tag würde das UMD-Bundle
        // erneut ausführen und dessen Auto-Init (initColorPickers() bei DOMContentLoaded) ein
        // zweites Mal über die Seite laufen lassen - das würde bereits initialisierte Felder
        // doppelt instanziieren. Felder initialisieren sich selbst über das data-colorpicker-
        // Attribut, siehe https://github.com/skerbis/pickit_color.
        return '<input type="text" id="' . $id . '" name="' . rex_escape($name) . '" value="' . rex_escape($value) . '" class="uk-input tb-color-input" autocomplete="off" data-colorpicker="' . $dataOptions . '">';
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