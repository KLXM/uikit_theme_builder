<?php

namespace UikitThemeBuilder\Widget;

class ShadowWidget extends AbstractWidget
{
    public function getName(): string
    {
        return self::t('shadows_name');
    }

    public function getKey(): string
    {
        return 'shadows';
    }

    public function getDescription(): string
    {
        return self::t('shadows_desc');
    }

    public function getDefaultValues(): array
    {
        return [
            'global-small-box-shadow' => '0 2px 8px rgba(0,0,0,0.08)',
            'global-medium-box-shadow' => '0 5px 15px rgba(0,0,0,0.08)',
            'global-large-box-shadow' => '0 14px 25px rgba(0,0,0,0.16)',
            'global-xlarge-box-shadow' => '0 28px 50px rgba(0,0,0,0.16)',
            'global-small-drop-shadow' => 'drop-shadow(0 2px 8px rgba(0,0,0,0.08))',
            'global-medium-drop-shadow' => 'drop-shadow(0 5px 15px rgba(0,0,0,0.08))',
            'global-large-drop-shadow' => 'drop-shadow(0 14px 25px rgba(0,0,0,0.16))',
            'global-xlarge-drop-shadow' => 'drop-shadow(0 28px 50px rgba(0,0,0,0.16))'
        ];
    }

    public function getFields(): array
    {
        return [
            'global-small-box-shadow' => [
                'label' => 'Small Box Shadow',
                'type' => 'text',
                'default' => '0 2px 8px rgba(0,0,0,0.08)',
                'placeholder' => '0 2px 8px rgba(0,0,0,0.08)',
                'help' => self::t('shadows_global_small_box_shadow_help')
            ],
            'global-medium-box-shadow' => [
                'label' => 'Medium Box Shadow',
                'type' => 'text',
                'default' => '0 5px 15px rgba(0,0,0,0.08)',
                'placeholder' => '0 5px 15px rgba(0,0,0,0.08)',
                'help' => self::t('shadows_global_medium_box_shadow_help')
            ],
            'global-large-box-shadow' => [
                'label' => 'Large Box Shadow',
                'type' => 'text',
                'default' => '0 14px 25px rgba(0,0,0,0.16)',
                'placeholder' => '0 14px 25px rgba(0,0,0,0.16)',
                'help' => self::t('shadows_global_large_box_shadow_help')
            ],
            'global-xlarge-box-shadow' => [
                'label' => 'XLarge Box Shadow',
                'type' => 'text',
                'default' => '0 28px 50px rgba(0,0,0,0.16)',
                'placeholder' => '0 28px 50px rgba(0,0,0,0.16)',
                'help' => self::t('shadows_global_xlarge_box_shadow_help')
            ],
            'global-small-drop-shadow' => [
                'label' => 'Small Drop Shadow',
                'type' => 'text',
                'default' => 'drop-shadow(0 2px 8px rgba(0,0,0,0.08))',
                'placeholder' => 'drop-shadow(0 2px 8px rgba(0,0,0,0.08))',
                'help' => self::t('shadows_global_small_drop_shadow_help')
            ],
            'global-medium-drop-shadow' => [
                'label' => 'Medium Drop Shadow',
                'type' => 'text',
                'default' => 'drop-shadow(0 5px 15px rgba(0,0,0,0.08))',
                'placeholder' => 'drop-shadow(0 5px 15px rgba(0,0,0,0.08))',
                'help' => self::t('shadows_global_medium_drop_shadow_help')
            ],
            'global-large-drop-shadow' => [
                'label' => 'Large Drop Shadow',
                'type' => 'text',
                'default' => 'drop-shadow(0 14px 25px rgba(0,0,0,0.16))',
                'placeholder' => 'drop-shadow(0 14px 25px rgba(0,0,0,0.16))',
                'help' => self::t('shadows_global_large_drop_shadow_help')
            ],
            'global-xlarge-drop-shadow' => [
                'label' => 'XLarge Drop Shadow',
                'type' => 'text',
                'default' => 'drop-shadow(0 28px 50px rgba(0,0,0,0.16))',
                'placeholder' => 'drop-shadow(0 28px 50px rgba(0,0,0,0.16))',
                'help' => self::t('shadows_global_xlarge_drop_shadow_help')
            ]
        ];
    }

    public function renderForm(array $values = []): string
    {
        $output = '';

        foreach ($this->getFields() as $key => $field) {
            $value = (string) ($values[$key] ?? $field['default']);
            $isDrop = str_contains($key, 'drop-shadow');

            // Textfeld (bleibt maßgeblich), Vorschaufläche und Designer – siehe assets/js/shadow-designer.js
            $input = '<div class="utb-shadow-field" data-utb-shadow="' . ($isDrop ? 'drop' : 'box') . '">'
                . '<span class="utb-shadow-swatch" aria-hidden="true"></span>'
                . '<input type="text" id="utb-shadow-' . rex_escape($key) . '" name="' . rex_escape($key) . '" value="' . rex_escape($value) . '"'
                . ' class="uk-input utb-shadow-input" autocomplete="off" spellcheck="false" placeholder="' . rex_escape((string) $field['placeholder']) . '">'
                . '<button type="button" class="uk-button uk-button-default uk-button-small" data-utb-shadow-open>'
                . '<span uk-icon="icon: paint-bucket; ratio: 0.8" aria-hidden="true"></span> ' . rex_escape(self::t('shadows_designer_button'))
                . '</button>'
                . '</div>';

            $output .= $this->renderFormRow($field['label'], $input, (string) ($field['help'] ?? ''), 'utb-shadow-' . $key);
        }

        return $output . $this->renderDesignerModal();
    }

    /** Ein Designer für alle Schatten-Felder (früher je Feld ein Modal mit eigenem CSS) */
    private function renderDesignerModal(): string
    {
        $t = static fn (string $key): string => rex_escape(self::t($key));
        $range = static fn (string $control, string $label, int $min, int $max, string $step = '1'): string => '<div class="utb-shadow-control"' . ('spread' === $control ? ' data-utb-shadow-only="box"' : '') . '>'
            . '<label class="uk-form-label" for="utb-shadow-c-' . $control . '">' . $label . ' <output class="uk-text-meta" data-utb-shadow-out="' . $control . '"></output></label>'
            . '<input type="range" class="uk-range" id="utb-shadow-c-' . $control . '" min="' . $min . '" max="' . $max . '" step="' . $step . '" data-utb-shadow-control="' . $control . '">'
            . '</div>';

        return '<div id="utb-shadow-designer" class="utb-shadow-designer" uk-modal>'
            . '<div class="uk-modal-dialog uk-margin-auto-vertical">'
            . '<button class="uk-modal-close-default" type="button" uk-close aria-label="' . $t('shadows_done') . '"></button>'
            . '<div class="uk-modal-header"><h2 class="uk-modal-title">' . $t('shadows_designer_title') . ' <small class="uk-text-meta" data-utb-shadow-name></small></h2></div>'
            . '<div class="uk-modal-body"><div class="uk-grid-medium uk-child-width-1-2@s" uk-grid>'
            . '<div>'
            . $range('x', $t('shadows_offset_x'), -60, 60)
            . $range('y', $t('shadows_offset_y'), -60, 60)
            . $range('blur', $t('shadows_blur'), 0, 100)
            . $range('spread', $t('shadows_spread'), -40, 40)
            . '<div class="utb-shadow-control"><label class="uk-form-label" for="utb-shadow-c-color">' . $t('shadows_color') . '</label>'
            . self::colorField('', 'rgba(0, 0, 0, 0.08)', ['id' => 'utb-shadow-c-color', 'alpha' => true, 'clear_title' => self::t('shadows_color')])
            . '</div>'
            . '<div class="utb-shadow-control" data-utb-shadow-only="box"><label><input type="checkbox" class="uk-checkbox" data-utb-shadow-control="inset"> ' . $t('shadows_inset') . '</label></div>'
            . '<div class="utb-shadow-control"><span class="uk-form-label">' . $t('shadows_presets') . '</span><div class="utb-shadow-presets">'
            . '<button type="button" class="uk-button uk-button-default uk-button-small" data-utb-shadow-preset="0 2px 8px rgba(0, 0, 0, 0.08)">' . $t('shadows_preset_subtle') . '</button>'
            . '<button type="button" class="uk-button uk-button-default uk-button-small" data-utb-shadow-preset="0 14px 25px rgba(0, 0, 0, 0.16)">' . $t('shadows_preset_raised') . '</button>'
            . '<button type="button" class="uk-button uk-button-default uk-button-small" data-utb-shadow-preset="0 28px 50px -10px rgba(0, 0, 0, 0.25)">' . $t('shadows_preset_floating') . '</button>'
            . '<button type="button" class="uk-button uk-button-default uk-button-small" data-utb-shadow-only="box" data-utb-shadow-preset="inset 0 2px 6px rgba(0, 0, 0, 0.15)">' . $t('shadows_preset_pressed') . '</button>'
            . '<button type="button" class="uk-button uk-button-default uk-button-small" data-utb-shadow-preset="none">' . $t('shadows_preset_none') . '</button>'
            . '</div></div>'
            . '</div>'
            . '<div><div class="utb-shadow-stage"><div class="utb-shadow-sample"></div></div>'
            . '<p class="uk-text-meta uk-margin-small-top">' . $t('shadows_css_value') . '</p><code class="utb-shadow-css" data-utb-shadow-css></code>'
            . '<p class="uk-text-meta" data-utb-shadow-hint hidden>' . $t('shadows_complex_hint') . '</p>'
            . '</div>'
            . '</div></div>'
            . '<div class="uk-modal-footer uk-text-right">'
            . '<button class="uk-button uk-button-default uk-modal-close" type="button" data-utb-shadow-cancel>' . $t('shadows_cancel') . '</button> '
            . '<button class="uk-button uk-button-primary uk-modal-close" type="button" data-utb-shadow-apply>' . $t('shadows_apply') . '</button>'
            . '</div>'
            . '</div></div>';
    }

    public function processFormData(array $formData): array
    {
        $processed = [];
        $defaults = $this->getDefaultValues();
        
        foreach ($this->getFields() as $key => $field) {
            if (isset($formData[$key])) {
                $value = trim((string) $formData[$key]);
                // leer = Standard; Zeichen, die LESS-Anweisungen beenden könnten, ebenfalls
                $processed[$key] = '' !== $value && !preg_match('/[;{}<>]/', $value) ? $value : ($defaults[$key] ?? '');
            } else {
                // Fallback auf Standardwert
                $processed[$key] = $defaults[$key] ?? '';
            }
        }
        return $processed;
    }

    public function validateFormData(array $data): array
    {
        $errors = [];
        
        foreach ($data as $key => $value) {
            // Basic CSS Syntax Check für Shadows
            if (strpos($key, 'box-shadow') !== false) {
                // Box-Shadow Format validieren
                if (!preg_match('/^[\d\s\-px(),rgba\.]+$/', $value)) {
                    $errors[] = 'Ungültiges Box-Shadow Format für ' . $key;
                }
            } elseif (strpos($key, 'drop-shadow') !== false) {
                // Drop-Shadow Format validieren
                if (!preg_match('/^drop-shadow\([\d\s\-px(),rgba\.]+\)$/', $value)) {
                    $errors[] = 'Ungültiges Drop-Shadow Format für ' . $key . ' (muss mit drop-shadow() beginnen)';
                }
            }
        }
        
        return $errors;
    }

    public function generateLessVariables(array $data): array
    {
        $variables = [];
        
        // Keys sind bereits in korrektem UIkit Format (z.B. global-small-box-shadow)
        foreach ($data as $key => $value) {
            if (!empty($value)) {
                $variables[$key] = $value;
            }
        }
        
        return $variables;
    }
}
