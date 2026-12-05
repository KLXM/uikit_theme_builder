<?php

namespace UikitThemeBuilder\Widget;

/**
 * Widget für einzelne UIkit-Variablen, beschrieben als Gruppen von Feldern.
 *
 * Ein leeres Feld bedeutet „UIkit-Standard“: Die Variable wird dann nicht ausgegeben, der Platzhalter
 * zeigt den Standardwert. Bestehende Themes ändern sich durch ein solches Widget also nicht.
 *
 * Unterklassen liefern groups():
 *   ['gruppe' => ['label' => '…', 'help' => '…', 'fields' => ['less-variable' => [
 *       'type' => 'size' | 'color' | 'select' | 'text',
 *       'label' => '…', 'help' => '…' (optional), 'uikit' => 'Standardwert für den Platzhalter',
 *       'options' => ['wert' => 'Bezeichnung'] (nur select)
 *   ]]]]
 */
abstract class VariablesWidget extends AbstractWidget
{
    /** @return array<string, array{label: string, help?: string, fields: array<string, array<string, mixed>>}> */
    abstract protected function groups(): array;

    public function getDefaultValues(): array
    {
        return array_fill_keys(array_keys($this->getFields()), '');
    }

    public function getFields(): array
    {
        $fields = [];
        foreach ($this->groups() as $group) {
            foreach ($group['fields'] as $key => $field) {
                $fields[$key] = $field + ['default' => ''];
            }
        }

        return $fields;
    }

    public function renderForm(array $values = []): string
    {
        $html = '';
        foreach ($this->groups() as $groupKey => $group) {
            $html .= '<section class="utb-var-group" data-utb-var-group="' . rex_escape($groupKey) . '">';
            $html .= '<h4 class="utb-var-group-title">' . rex_escape($group['label']) . '</h4>';
            if (!empty($group['help'])) {
                $html .= '<p class="uk-text-meta utb-var-group-help">' . rex_escape($group['help']) . '</p>';
            }
            $html .= '<div class="utb-var-fields">';
            foreach ($group['fields'] as $key => $field) {
                $value = (string) ($values[$key] ?? '');
                $html .= '<div>' . $this->renderFormRow($field['label'], $this->renderVariableInput($key, $field, $value), (string) ($field['help'] ?? ''), 'utb-var-' . $key) . '</div>';
            }
            $html .= '</div></section>';
        }

        return $html;
    }

    public function processFormData(array $formData): array
    {
        $processed = [];
        foreach ($this->getFields() as $key => $field) {
            $value = self::clean($formData[$key] ?? '');
            if ('' === $value) {
                continue;
            }
            if ('select' === $field['type'] && !array_key_exists($value, $field['options'] ?? [])) {
                continue;
            }
            if ('size' === $field['type'] && preg_match('/^-?\d+(\.\d+)?$/', $value) && '0' !== $value) {
                $value .= 'px'; // reine Zahl = Pixel
            }
            $processed[$key] = $value;
        }

        return $processed;
    }

    public function validateFormData(array $data): array
    {
        return [];
    }

    public function generateLessVariables(array $data): array
    {
        $variables = [];
        $fields = $this->getFields();
        foreach ($data as $key => $value) {
            $value = self::clean($value);
            if (isset($fields[$key]) && '' !== $value) {
                $variables[$key] = $value;
            }
        }

        return $variables;
    }

    /** Wert ohne Zeichen, die LESS-Anweisungen beenden oder öffnen könnten */
    protected static function clean(mixed $value): string
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = trim((string) $value);

        return preg_match('/[;{}\r\n]/', $value) ? '' : $value;
    }

    /** @param array<string, mixed> $field */
    protected function renderVariableInput(string $key, array $field, string $value): string
    {
        $placeholder = isset($field['uikit']) ? self::t('var_uikit_default', (string) $field['uikit']) : '';
        $id = 'utb-var-' . $key;

        switch ($field['type']) {
            case 'select':
                $options = ['' => $placeholder ?: self::t('var_uikit_default', '–')] + $field['options'];
                return $this->renderSelectInput($key, $options, $value, ['id' => $id]);

            case 'color':
                // leer = UIkit-Standard; Farbe wählen über die Farbfläche im Feld, zurücksetzen über ×
                return '<div class="utb-optional-color">'
                    . '<input type="text" id="' . rex_escape($id) . '" name="' . rex_escape($key) . '" value="' . rex_escape($value) . '"'
                    . ' class="uk-input tb-color-input" autocomplete="off" placeholder="' . rex_escape($placeholder) . '"'
                    . ' data-colorpicker="format:hex,inputPreview:true,language:' . self::pickerLanguage() . '" data-utb-optional-color>'
                    . '<button type="button" class="uk-icon-button utb-color-clear" uk-icon="icon: close; ratio: .8" data-utb-color-clear'
                    . ' title="' . rex_escape(self::t('var_reset')) . '" aria-label="' . rex_escape(self::t('var_reset')) . '"></button>'
                    . '</div>';

            default:
                return '<input type="text" id="' . rex_escape($id) . '" name="' . rex_escape($key) . '" value="' . rex_escape($value) . '"'
                    . ' class="uk-input" autocomplete="off" placeholder="' . rex_escape($placeholder) . '"'
                    . ('size' === $field['type'] ? ' inputmode="decimal"' : '') . '>';
        }
    }
}
