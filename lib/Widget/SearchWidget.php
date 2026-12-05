<?php

namespace UikitThemeBuilder\Widget;

/**
 * Search Widget - Einstellungen für Suchfelder
 */
class SearchWidget extends AbstractWidget
{
    public function getName(): string
    {
        return self::t('search_name');
    }

    public function getKey(): string
    {
        return 'search';
    }

    public function getDescription(): string
    {
        return self::t('search_desc');
    }

    public function getDefaultValues(): array
    {
        return [
            'search-default-background' => '@global-background',
            'search-default-border' => '@global-border',
            'search-default-border-width' => '@global-border-width',
            'search-default-focus-border' => '@global-primary-background',
            'search-medium-background' => '@global-background',
            'search-medium-border' => '@global-border',
            'search-medium-border-width' => '@global-border-width',
            'search-medium-focus-border' => '@global-primary-background',
            'search-navbar-border' => '@global-border',
            'search-navbar-border-width' => '@global-border-width',
            'search-navbar-focus-background' => '@global-background',
            'search-navbar-focus-border' => '@global-primary-background',
        ];
    }

    public function getFields(): array
    {
        $colorOptions = $this->getColorOptions();

        return [
            'search-default-background' => [
                'label' => self::t('search_search_default_background_label'),
                'type' => 'select',
                'default' => '@global-background',
                'options' => $colorOptions,
                'help' => self::t('search_search_default_background_help')
            ],
            'search-default-border' => [
                'label' => self::t('search_search_default_border_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => $colorOptions,
                'help' => self::t('search_search_default_border_help')
            ],
            'search-default-border-width' => [
                'label' => self::t('search_search_default_border_width_label'),
                'type' => 'text',
                'default' => '@global-border-width',
                'placeholder' => self::t('card_card_default_header_border_width_placeholder'),
                'help' => self::t('search_search_default_border_width_help')
            ],
            'search-default-focus-border' => [
                'label' => self::t('search_search_default_focus_border_label'),
                'type' => 'select',
                'default' => '@global-primary-background',
                'options' => $colorOptions,
                'help' => self::t('search_search_default_focus_border_help')
            ],
            'search-medium-background' => [
                'label' => self::t('search_search_medium_background_label'),
                'type' => 'select',
                'default' => '@global-background',
                'options' => $colorOptions,
                'help' => self::t('search_search_medium_background_help')
            ],
            'search-medium-border' => [
                'label' => self::t('search_search_medium_border_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => $colorOptions,
                'help' => self::t('search_search_medium_border_help')
            ],
            'search-medium-border-width' => [
                'label' => self::t('search_search_medium_border_width_label'),
                'type' => 'text',
                'default' => '@global-border-width',
                'placeholder' => self::t('card_card_default_header_border_width_placeholder'),
                'help' => self::t('search_search_medium_border_width_help')
            ],
            'search-medium-focus-border' => [
                'label' => self::t('search_search_medium_focus_border_label'),
                'type' => 'select',
                'default' => '@global-primary-background',
                'options' => $colorOptions,
                'help' => self::t('search_search_default_focus_border_help')
            ],
            'search-navbar-border' => [
                'label' => self::t('search_search_navbar_border_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => $colorOptions,
                'help' => self::t('search_search_navbar_border_help')
            ],
            'search-navbar-border-width' => [
                'label' => self::t('search_search_navbar_border_width_label'),
                'type' => 'text',
                'default' => '@global-border-width',
                'placeholder' => self::t('card_card_default_header_border_width_placeholder'),
                'help' => self::t('search_search_navbar_border_width_help')
            ],
            'search-navbar-focus-background' => [
                'label' => self::t('search_search_navbar_focus_background_label'),
                'type' => 'select',
                'default' => '@global-background',
                'options' => $colorOptions,
                'help' => self::t('search_search_navbar_focus_background_help')
            ],
            'search-navbar-focus-border' => [
                'label' => self::t('search_search_navbar_focus_border_label'),
                'type' => 'select',
                'default' => '@global-primary-background',
                'options' => $colorOptions,
                'help' => self::t('search_search_navbar_focus_border_help')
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
