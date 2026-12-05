<?php

namespace UikitThemeBuilder\Widget;

/**
 * Card Widget - Einstellungen für Card-Darstellung
 */
class CardWidget extends AbstractWidget
{
    public function getName(): string
    {
        return self::t('card_name');
    }

    public function getKey(): string
    {
        return 'card';
    }

    public function getDescription(): string
    {
        return self::t('card_desc');
    }

    public function getDefaultValues(): array
    {
        return [
            'card-default-background' => '@global-background',
            'card-default-box-shadow' => '@global-medium-box-shadow',
            'card-default-header-border' => '@global-border',
            'card-default-header-border-width' => '@global-border-width',
            'card-default-footer-border' => '@global-border',
            'card-default-footer-border-width' => '@global-border-width',
            'card-default-hover-background' => '@global-background',
            'card-default-hover-box-shadow' => '@global-large-box-shadow',
            'card-primary-hover-background' => '@global-primary-background',
            'card-secondary-hover-background' => '@global-secondary-background',
            'card-badge-border-radius' => '500px',
            'card-badge-text-transform' => 'uppercase',
        ];
    }

    public function getFields(): array
    {
        $colorOptions = $this->getColorOptions();

        return [
            'card-default-background' => [
                'label' => self::t('card_card_default_background_label'),
                'type' => 'select',
                'default' => '@global-background',
                'options' => $colorOptions,
                'help' => self::t('card_card_default_background_help')
            ],
            'card-default-box-shadow' => [
                'label' => self::t('card_card_default_box_shadow_label'),
                'type' => 'text',
                'default' => '@global-medium-box-shadow',
                'placeholder' => self::t('card_card_default_box_shadow_placeholder'),
                'help' => self::t('card_card_default_box_shadow_help')
            ],
            'card-default-header-border' => [
                'label' => self::t('card_card_default_header_border_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => $colorOptions,
                'help' => self::t('card_card_default_header_border_help')
            ],
            'card-default-header-border-width' => [
                'label' => self::t('card_card_default_header_border_width_label'),
                'type' => 'text',
                'default' => '@global-border-width',
                'placeholder' => self::t('card_card_default_header_border_width_placeholder'),
                'help' => self::t('card_card_default_header_border_width_help')
            ],
            'card-default-footer-border' => [
                'label' => self::t('card_card_default_footer_border_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => $colorOptions,
                'help' => self::t('card_card_default_footer_border_help')
            ],
            'card-default-footer-border-width' => [
                'label' => self::t('card_card_default_footer_border_width_label'),
                'type' => 'text',
                'default' => '@global-border-width',
                'placeholder' => self::t('card_card_default_header_border_width_placeholder'),
                'help' => self::t('card_card_default_footer_border_width_help')
            ],
            'card-default-hover-background' => [
                'label' => self::t('card_card_default_hover_background_label'),
                'type' => 'select',
                'default' => '@global-background',
                'options' => $colorOptions,
                'help' => self::t('card_card_default_hover_background_help')
            ],
            'card-default-hover-box-shadow' => [
                'label' => self::t('card_card_default_hover_box_shadow_label'),
                'type' => 'text',
                'default' => '@global-large-box-shadow',
                'placeholder' => self::t('card_card_default_hover_box_shadow_placeholder'),
                'help' => self::t('card_card_default_hover_box_shadow_help')
            ],
            'card-primary-hover-background' => [
                'label' => self::t('card_card_primary_hover_background_label'),
                'type' => 'select',
                'default' => '@global-primary-background',
                'options' => $colorOptions,
                'help' => self::t('card_card_primary_hover_background_help')
            ],
            'card-secondary-hover-background' => [
                'label' => self::t('card_card_secondary_hover_background_label'),
                'type' => 'select',
                'default' => '@global-secondary-background',
                'options' => $colorOptions,
                'help' => self::t('card_card_secondary_hover_background_help')
            ],
            'card-badge-border-radius' => [
                'label' => self::t('card_card_badge_border_radius_label'),
                'type' => 'text',
                'default' => '500px',
                'placeholder' => self::t('card_card_badge_border_radius_placeholder'),
                'help' => self::t('card_card_badge_border_radius_help')
            ],
            'card-badge-text-transform' => [
                'label' => self::t('card_card_badge_text_transform_label'),
                'type' => 'select',
                'default' => 'uppercase',
                'options' => [
                    'uppercase' => self::t('opt_uppercase'),
                    'none' => 'Normal',
                    'lowercase' => self::t('opt_lowercase'),
                    'capitalize' => self::t('opt_capitalise_words'),
                ],
                'help' => self::t('card_options_help')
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
