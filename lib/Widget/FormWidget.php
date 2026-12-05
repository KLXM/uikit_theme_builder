<?php

namespace UikitThemeBuilder\Widget;

/**
 * Form Widget - Einstellungen für Formulareingaben
 */
class FormWidget extends AbstractWidget
{
    public function getName(): string
    {
        return self::t('form_name');
    }

    public function getKey(): string
    {
        return 'form';
    }

    public function getDescription(): string
    {
        return self::t('form_desc');
    }

    public function getDefaultValues(): array
    {
        return [
            'form-background' => '@global-background',
            'form-focus-background' => '@global-background',
            'form-border-width' => '@global-border-width',
            'form-border' => '@global-border',
            'form-focus-border' => '@global-primary-background',
            'form-disabled-border' => '@global-border',
            'form-danger-border' => '@global-danger-background',
            'form-success-border' => '@global-success-background',
            'form-label-color' => '@global-emphasis-color',
            'form-label-font-size' => '@global-small-font-size',
            'form-radio-border' => 'darken(@global-border, 10%)',
            'form-radio-focus-border' => '@global-primary-background',
            'form-stacked-margin-bottom' => '5px',
        ];
    }

    public function getFields(): array
    {
        $colorOptions = $this->getColorOptions();

        return [
            'form-background' => [
                'label' => self::t('form_form_background_label'),
                'type' => 'select',
                'default' => '@global-background',
                'options' => $colorOptions,
                'help' => self::t('form_form_background_help')
            ],
            'form-focus-background' => [
                'label' => self::t('form_form_focus_background_label'),
                'type' => 'select',
                'default' => '@global-background',
                'options' => $colorOptions,
                'help' => self::t('form_form_focus_background_help')
            ],
            'form-border-width' => [
                'label' => self::t('form_form_border_width_label'),
                'type' => 'text',
                'default' => '@global-border-width',
                'placeholder' => self::t('form_form_border_width_placeholder'),
                'help' => self::t('form_form_border_width_help')
            ],
            'form-border' => [
                'label' => self::t('form_form_border_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => $colorOptions,
                'help' => self::t('form_form_border_help')
            ],
            'form-focus-border' => [
                'label' => self::t('form_form_focus_border_label'),
                'type' => 'select',
                'default' => '@global-primary-background',
                'options' => $colorOptions,
                'help' => self::t('form_form_focus_border_help')
            ],
            'form-disabled-border' => [
                'label' => self::t('form_form_disabled_border_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => $colorOptions,
                'help' => self::t('form_form_disabled_border_help')
            ],
            'form-danger-border' => [
                'label' => self::t('form_form_danger_border_label'),
                'type' => 'select',
                'default' => '@global-danger-background',
                'options' => $colorOptions,
                'help' => self::t('form_form_danger_border_help')
            ],
            'form-success-border' => [
                'label' => self::t('form_form_success_border_label'),
                'type' => 'select',
                'default' => '@global-success-background',
                'options' => $colorOptions,
                'help' => self::t('form_form_success_border_help')
            ],
            'form-label-color' => [
                'label' => self::t('form_form_label_color_label'),
                'type' => 'select',
                'default' => '@global-emphasis-color',
                'options' => $colorOptions,
                'help' => self::t('form_form_label_color_help')
            ],
            'form-label-font-size' => [
                'label' => self::t('form_form_label_font_size_label'),
                'type' => 'text',
                'default' => '@global-small-font-size',
                'placeholder' => self::t('form_form_label_font_size_placeholder'),
                'help' => self::t('form_form_label_font_size_help')
            ],
            'form-radio-border' => [
                'label' => self::t('form_form_radio_border_label'),
                'type' => 'text',
                'default' => 'darken(@global-border, 10%)',
                'placeholder' => self::t('form_form_radio_border_placeholder'),
                'help' => self::t('form_form_radio_border_help')
            ],
            'form-radio-focus-border' => [
                'label' => self::t('form_form_radio_focus_border_label'),
                'type' => 'select',
                'default' => '@global-primary-background',
                'options' => $colorOptions,
                'help' => self::t('form_form_radio_focus_border_help')
            ],
            'form-stacked-margin-bottom' => [
                'label' => self::t('form_form_stacked_margin_bottom_label'),
                'type' => 'text',
                'default' => '5px',
                'placeholder' => self::t('form_form_stacked_margin_bottom_placeholder'),
                'help' => self::t('form_form_stacked_margin_bottom_help')
            ],
        ];
    }

    public function renderForm(array $values = []): string
    {
        $output = '';

        foreach ($this->getFields() as $key => $field) {
            $value = $values[$key] ?? $field['default'];

            if ($field['type'] === 'select') {
                $input = $this->renderSelectInput($key, $field['options'], (string) $value);
            } else {
                $attrs = [];
                if (isset($field['placeholder'])) {
                    $attrs['placeholder'] = $field['placeholder'];
                }
                $input = $this->renderTextInput($key, (string) $value, $attrs);
            }

            $output .= $this->renderFormRow($field['label'], $input, $field['help'] ?? '');
        }

        return $output;
    }

    public function processFormData(array $formData): array
    {
        $processed = [];
        $defaults = $this->getDefaultValues();

        foreach ($this->getFields() as $key => $field) {
            if (array_key_exists($key, $formData) && '' !== (string) $formData[$key]) {
                $processed[$key] = trim((string) $formData[$key]);
            } else {
                $processed[$key] = $defaults[$key] ?? $field['default'];
            }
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

        foreach ($data as $key => $value) {
            if ($value !== '' && $value !== null) {
                $variables[$key] = $value;
            }
        }

        return $variables;
    }

    private function getColorOptions(): array
    {
        return [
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
            '@global-inverse-color' => 'Inverse',
            '@global-border' => 'Border',
            '#ffffff' => self::t('opt_white'),
            '#000000' => self::t('opt_black'),
        ];
    }
}
