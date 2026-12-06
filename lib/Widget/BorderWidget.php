<?php

namespace UikitThemeBuilder\Widget;

class BorderWidget extends AbstractWidget
{
    public function getName(): string
    {
        return self::t('borders_name');
    }

    public function getKey(): string
    {
        return 'borders';
    }

    public function getDescription(): string
    {
        return self::t('borders_desc');
    }

    public function getDefaultValues(): array
    {
        return [
            'global-border-width' => '1px',
            'border-rounded-border-radius' => '5px'
        ];
    }

    public function getFields(): array
    {
        return [
            'global-border-width' => [
                'label' => self::t('borders_global_border_width_label'),
                'type' => 'number',
                'default' => '1',
                'unit' => 'px',
                'min' => 0,
                'max' => 10,
                'step' => 1,
                'help' => self::t('borders_global_border_width_help')
            ],
            // früher „border-rounded“ – diese Variable wertet UIkit nicht aus; gespeicherte Altwerte bleiben ohne Wirkung
            'border-rounded-border-radius' => [
                'label' => self::t('borders_border_rounded_label'),
                'type' => 'number',
                'default' => '5',
                'unit' => 'px',
                'min' => 0,
                'max' => 50,
                'step' => 1,
                'help' => self::t('borders_border_rounded_help')
            ]
        ];
    }

    public function renderForm(array $values = []): string
    {
        $fields = $this->getFields();
        $output = '';

        foreach ($fields as $key => $field) {
            $value = $values[$key] ?? $field['default'];
            
            // gespeicherter Wert unverändert (auch rem, @variable …); Zahl ohne Einheit = px
            $value = (string) $value;
            if (is_numeric($value)) {
                $value .= 'px';
            }
            $input = self::sizeField($key, $value, ['min' => $field['min'], 'max' => $field['max'], 'step' => $field['step'], 'units' => ['px', 'rem', 'em']]);
            
            if (!empty($field['help'])) {
                $input .= '<div class="uk-text-meta uk-text-small uk-margin-small-top">' . htmlspecialchars($field['help']) . '</div>';
            }
            
            $output .= $this->renderFormRow($field['label'], $input);
        }

        return $output;
    }

    public function processFormData(array $formData): array
    {
        $processed = [];
        $defaults = $this->getDefaultValues();
        
        foreach ($this->getFields() as $key => $field) {
            if (isset($formData[$key]) && $formData[$key] !== '') {
                $value = self::normalizeSize($formData[$key], (float) $field['min'], (float) $field['max']);
                $processed[$key] = $value ?? (is_numeric($field['default']) ? $field['default'] . 'px' : $field['default']);
            } else {
                // Fallback auf Standardwert
                $defaultValue = $defaults[$key] ?? $field['default'];
                // Sicherstellen, dass Standardwert 'px' hat
                if (is_numeric($defaultValue)) {
                    $processed[$key] = $defaultValue . 'px';
                } else {
                    $processed[$key] = $defaultValue;
                }
            }
        }
        
        // Backward compatibility: Alte Felder ignorieren
        $oldFields = ['border_width', 'border_rounded_small', 'border_rounded_medium', 'border_rounded_large', 'border_rounded_pill'];
        foreach ($oldFields as $oldField) {
            unset($processed[$oldField]);
        }
        
        return $processed;
    }

    public function validateFormData(array $data): array
    {
        $errors = [];
        $fields = $this->getFields();
        
        foreach ($data as $key => $value) {
            $numValue = (int) str_replace('px', '', $value);
            
            if (isset($fields[$key])) {
                $field = $fields[$key];
                
                if ($numValue < $field['min']) {
                    $errors[] = $field['label'] . ' muss mindestens ' . $field['min'] . 'px sein';
                }
                
                if ($numValue > $field['max']) {
                    $errors[] = $field['label'] . ' darf maximal ' . $field['max'] . 'px sein';
                }
            }
        }
        
        return $errors;
    }

    public function generateLessVariables(array $data): array
    {
        $variables = [];
        
        foreach ($data as $key => $value) {
            if (!empty($value)) {
                // Keys haben bereits Hyphens - direkt verwenden
                $variables[$key] = $value;
            }
        }
        
        return $variables;
    }
}