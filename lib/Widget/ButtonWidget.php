<?php

namespace UikitThemeBuilder\Widget;

/**
 * Button Widget - Settings for UIkit Buttons.
 */
class ButtonWidget extends AbstractWidget
{
    public function getName(): string
    {
        return self::t('buttons_name');
    }

    public function getKey(): string
    {
        return 'buttons';
    }

    public function getDescription(): string
    {
        return self::t('buttons_desc');
    }

    public function getDefaultValues(): array
    {
        return [
            // Standard
            'button-font-size' => '@global-small-font-size',
            'button-text-transform' => 'uppercase',
            'button-border-radius' => '0',
            'button-border-width' => '@global-border-width',

            // Padding
            'button-padding-horizontal' => '@global-gutter',

            // Primary
            'button-primary-background' => '@global-primary-background',
            'button-primary-color' => '@global-inverse-color',
            'button-primary-hover-background' => 'darken(@button-primary-background, 5%)',
            'button-primary-hover-color' => '@global-inverse-color',

            // Secondary
            'button-secondary-background' => '@global-secondary-background',
            'button-secondary-color' => '@global-inverse-color',
            'button-secondary-hover-background' => 'darken(@button-secondary-background, 5%)',
            'button-secondary-hover-color' => '@global-inverse-color',

            // Default
            'button-default-background' => 'transparent',
            'button-default-color' => '@global-emphasis-color',
            'button-default-hover-background' => 'transparent',
            'button-default-hover-color' => '@global-emphasis-color',
            'button-default-border' => '@global-border',
            'button-default-hover-border' => 'darken(@global-border, 20%)',
        ];
    }

    public function getFields(): array
    {
        $colorOptions = $this->getColorOptions();

        return [
            'button-font-size' => [
                'label' => self::t('buttons_button_font_size_label'),
                'type' => 'text',
                'default' => '@global-small-font-size',
                'placeholder' => self::t('buttons_button_font_size_placeholder'),
            ],
            'button-text-transform' => [
                'label' => self::t('buttons_button_text_transform_label'),
                'type' => 'select',
                'default' => 'uppercase',
                'options' => [
                    'uppercase' => self::t('buttons_text_transform_uppercase'),
                    'none' => self::t('buttons_text_transform_none'),
                    'capitalize' => self::t('buttons_text_transform_capitalize'),
                    'lowercase' => self::t('buttons_text_transform_lowercase'),
                ],
            ],
            'button-border-radius' => [
                'label' => self::t('buttons_button_border_radius_label'),
                'type' => 'text',
                'default' => '0',
                'placeholder' => '0, 4px, 500px',
            ],
            'button-border-width' => [
                'label' => self::t('buttons_button_border_width_label'),
                'type' => 'text',
                'default' => '@global-border-width',
                'placeholder' => '1px, 2px',
            ],
            'button-padding-horizontal' => [
                'label' => self::t('buttons_button_padding_horizontal_label'),
                'type' => 'text',
                'default' => '@global-gutter',
                'placeholder' => '15px',
            ],

            // Primary
            'button-primary-background' => [
                'label' => self::t('buttons_button_primary_background_label'),
                'type' => 'select',
                'default' => '@global-primary-background',
                'options' => $colorOptions,
            ],
            'button-primary-color' => [
                'label' => self::t('buttons_button_primary_color_label'),
                'type' => 'select',
                'default' => '@global-inverse-color',
                'options' => $colorOptions,
            ],
            'button-primary-hover-background' => [
                'label' => self::t('buttons_button_primary_hover_background_label'),
                'type' => 'select',
                'default' => 'darken(@button-primary-background, 5%)',
                'options' => $colorOptions,
            ],
            'button-primary-hover-color' => [
                'label' => self::t('buttons_button_primary_hover_color_label'),
                'type' => 'select',
                'default' => '@global-inverse-color',
                'options' => $colorOptions,
            ],

            // Secondary
            'button-secondary-background' => [
                'label' => self::t('buttons_button_secondary_background_label'),
                'type' => 'select',
                'default' => '@global-secondary-background',
                'options' => $colorOptions,
            ],
            'button-secondary-color' => [
                'label' => self::t('buttons_button_secondary_color_label'),
                'type' => 'select',
                'default' => '@global-inverse-color',
                'options' => $colorOptions,
            ],
            'button-secondary-hover-background' => [
                'label' => self::t('buttons_button_secondary_hover_background_label'),
                'type' => 'select',
                'default' => 'darken(@button-secondary-background, 5%)',
                'options' => $colorOptions,
            ],
            'button-secondary-hover-color' => [
                'label' => self::t('buttons_button_secondary_hover_color_label'),
                'type' => 'select',
                'default' => '@global-inverse-color',
                'options' => $colorOptions,
            ],

            // Default
            'button-default-background' => [
                'label' => self::t('buttons_button_default_background_label'),
                'type' => 'text', // using text for transparent, default is a select with primary/secondary.
                'default' => 'transparent',
                'placeholder' => 'transparent, #fff',
            ],
            'button-default-color' => [
                'label' => self::t('buttons_button_default_color_label'),
                'type' => 'select',
                'default' => '@global-emphasis-color',
                'options' => $colorOptions,
            ],
            'button-default-hover-background' => [
                'label' => self::t('buttons_button_default_hover_background_label'),
                'type' => 'text',
                'default' => 'transparent',
                'placeholder' => 'transparent, #f8f8f8',
            ],
            'button-default-hover-color' => [
                'label' => self::t('buttons_button_default_hover_color_label'),
                'type' => 'select',
                'default' => '@global-emphasis-color',
                'options' => $colorOptions,
            ],
            'button-default-border' => [
                'label' => self::t('buttons_button_default_border_label'),
                'type' => 'text',
                'default' => '@global-border',
                'placeholder' => '@global-border, #ddd',
            ],
            'button-default-hover-border' => [
                'label' => self::t('buttons_button_default_hover_border_label'),
                'type' => 'text',
                'default' => 'darken(@global-border, 20%)',
                'placeholder' => 'darken(@global-border, 20%)',
            ],
        ];
    }

    public function renderForm(array $values = []): string
    {
        $fields = $this->getFields();

        $categories = [
            'general' => [
                'label' => self::t('buttons_general_label'),
                'fields' => [
                    'button-font-size', 'button-text-transform',
                    'button-border-radius', 'button-border-width',
                    'button-padding-horizontal',
                ],
            ],
            'primary' => [
                'label' => 'Primary (uk-button-primary)',
                'fields' => [
                    'button-primary-background', 'button-primary-color',
                    'button-primary-hover-background', 'button-primary-hover-color',
                ],
            ],
            'secondary' => [
                'label' => 'Secondary (uk-button-secondary)',
                'fields' => [
                    'button-secondary-background', 'button-secondary-color',
                    'button-secondary-hover-background', 'button-secondary-hover-color',
                ],
            ],
            'default' => [
                'label' => 'Default (uk-button-default)',
                'fields' => [
                    'button-default-background', 'button-default-color',
                    'button-default-hover-background', 'button-default-hover-color',
                    'button-default-border', 'button-default-hover-border',
                ],
            ],
        ];

        $output = '<ul class="uk-tab" uk-tab>';
        $isFirst = true;
        foreach ($categories as $catKey => $category) {
            $activeClass = $isFirst ? ' class="uk-active"' : '';
            $output .= '<li' . $activeClass . '><a href="#">' . $category['label'] . '</a></li>';
            $isFirst = false;
        }
        $output .= '</ul>';

        $output .= '<ul class="uk-switcher uk-margin">';

        foreach ($categories as $catKey => $category) {
            $output .= '<li>';

            foreach ($category['fields'] as $fieldKey) {
                if (!isset($fields[$fieldKey])) {
                    continue;
                }

                $field = $fields[$fieldKey];
                $value = trim((string) ($values[$fieldKey] ?? $field['default']));

                switch ($field['type']) {
                    case 'select':
                        $options = $field['options'];
                        // UIkit-Standard, der keine feste Farbe ist (z. B. darken(…)), als „Automatisch“ anbieten
                        if (!array_key_exists($field['default'], $options)) {
                            $options = [$field['default'] => self::t('opt_auto_uikit', $field['default'])] + $options;
                        }
                        $input = $this->renderSelectInput($fieldKey, $options, $value);
                        break;
                    case 'text':
                    default:
                        $attrs = [];
                        if (isset($field['placeholder'])) {
                            $attrs['placeholder'] = $field['placeholder'];
                        }
                        $input = $this->renderTextInput($fieldKey, $value, $attrs);
                        break;
                }

                $output .= $this->renderFormRow($field['label'], $input);
            }

            $output .= '</li>';
        }

        $output .= '</ul>';



        return $output;
    }

    public function processFormData(array $formData): array
    {
        $processed = [];
        $defaults = $this->getDefaultValues();

        foreach ($this->getFields() as $key => $field) {
            $value = is_scalar($formData[$key] ?? null) ? trim((string) $formData[$key]) : '';
            // keine Zeichen, mit denen ein Wert aus der LESS-Variable ausbrechen könnte
            if ('' !== $value && !preg_match('/[;{}<>]/', $value)) {
                $processed[$key] = $value;
            } else {
                $processed[$key] = $defaults[$key] ?? '';
            }
        }

        return $processed;
    }

    public function validateFormData(array $data): array
    {
        $errors = [];
        return $errors;
    }

    public function generateLessVariables(array $data): array
    {
        $variables = [];

        foreach ($data as $key => $value) {
            if ('' !== $value && null !== $value) {
                $variables[$key] = $value;
            }
        }

        return $variables;
    }

    /**
     * Gibt verfügbare Farboptionen zurück
     */
    private function getColorOptions(): array
    {
        $colorOptions = [
            '@global-background' => self::t('opt_background_default'),
            '@global-muted-background' => 'Muted Background',
            '@global-primary-background' => 'Primary',
            '@global-secondary-background' => 'Secondary',
            '@global-success-background' => 'Success',
            '@global-warning-background' => 'Warning',
            '@global-danger-background' => 'Danger',
            '@global-color' => 'Text',
            '@global-emphasis-color' => 'Emphasis',
            '@global-muted-color' => 'Muted',
            '@global-inverse-color' => self::t('opt_inverse_light_on_dark'),
            '#ffffff' => self::t('opt_white'),
            '#000000' => self::t('opt_black')
        ];

        return $colorOptions;
    }

    /**
     * Rundung der Buttons: UIkit hat dafür keine Variable (@button-border-radius wirkte früher nicht).
     * Ausgabe als Hook, nur wenn eine Rundung gesetzt ist – 0 entspricht UIkit, dann bleibt das CSS unverändert.
     */
    public function generateLess(array $data): string
    {
        $radius = trim((string) ($data['button-border-radius'] ?? ''));
        if ('' === $radius || in_array($radius, ['0', '0px', '@global-border-radius'], true) || preg_match('/[;{}]/', $radius)) {
            return '';
        }

        return '.hook-button() { border-radius: ' . $radius . '; }';
    }
}
