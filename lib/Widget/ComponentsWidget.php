<?php

namespace UikitThemeBuilder\Widget;

/**
 * Components Widget - Modal, Offcanvas, etc.
 */
class ComponentsWidget extends AbstractWidget
{
    public function getName(): string
    {
        return self::t('components_name');
    }

    public function getKey(): string
    {
        return 'components';
    }

    public function getDescription(): string
    {
        return self::t('components_desc');
    }

    public function getDefaultValues(): array
    {
        return [
            // Modal
            'modal-dialog-background' => '@global-background',
            'modal-dialog-border-radius' => '0',
            'modal-header-background' => '@global-muted-background',
            'modal-footer-background' => '@global-muted-background',
            'modal-title-font-size' => '@global-xlarge-font-size',
            
            // Offcanvas
            'offcanvas-bar-width' => '270px',
            'offcanvas-bar-width-s' => '350px',
            'offcanvas-bar-background' => '@global-secondary-background',
            'offcanvas-bar-color-mode' => 'light'
        ];
    }

    public function getFields(): array
    {
        // Farben von ColorsWidget holen
        $colorOptions = $this->getColorOptions();
        
        return [
            // Modal
            'modal-dialog-background' => [
                'label' => self::t('components_modal_dialog_background_label'),
                'type' => 'select',
                'default' => '@global-background',
                'options' => $colorOptions
            ],
            'modal-dialog-border-radius' => [
                'label' => self::t('components_modal_dialog_border_radius_label'),
                'type' => 'text',
                'default' => '0',
                'placeholder' => '0, 8px, @border-rounded'
            ],
            'modal-header-background' => [
                'label' => self::t('components_modal_header_background_label'),
                'type' => 'select',
                'default' => '@global-muted-background',
                'options' => $colorOptions
            ],
            'modal-footer-background' => [
                'label' => self::t('components_modal_footer_background_label'),
                'type' => 'select',
                'default' => '@global-muted-background',
                'options' => $colorOptions
            ],
            'modal-title-font-size' => [
                'label' => self::t('components_modal_title_font_size_label'),
                'type' => 'text',
                'default' => '@global-xlarge-font-size',
                'placeholder' => self::t('components_modal_title_font_size_placeholder')
            ],
            
            // Offcanvas
            'offcanvas-bar-width' => [
                'label' => self::t('components_offcanvas_bar_width_label'),
                'type' => 'text',
                'default' => '270px',
                'placeholder' => '270px'
            ],
            'offcanvas-bar-width-s' => [
                'label' => self::t('components_offcanvas_bar_width_s_label'),
                'type' => 'text',
                'default' => '350px',
                'placeholder' => self::t('components_offcanvas_bar_width_s_placeholder')
            ],
            'offcanvas-bar-background' => [
                'label' => self::t('components_offcanvas_bar_background_label'),
                'type' => 'select',
                'default' => '@global-secondary-background',
                'options' => $colorOptions
            ],
            // früher „offcanvas-bar-color“ – UIkit steuert die Textfarbe über den Farbmodus
            'offcanvas-bar-color-mode' => [
                'label' => self::t('components_offcanvas_bar_color_mode_label'),
                'type' => 'select',
                'default' => 'light',
                'options' => [
                    'light' => self::t('components_offcanvas_mode_light'),
                    'dark' => self::t('components_offcanvas_mode_dark'),
                ]
            ]
        ];
    }

    public function renderForm(array $values = []): string
    {
        $fields = $this->getFields();
        
        // Felder in Kategorien gruppieren
        $categories = [
            'modal' => [
                'label' => 'Modal',
                'fields' => [
                    'modal-dialog-background', 'modal-dialog-border-radius',
                    'modal-header-background', 'modal-footer-background',
                    'modal-title-font-size'
                ]
            ],
            'offcanvas' => [
                'label' => 'Offcanvas',
                'fields' => [
                    'offcanvas-bar-width', 'offcanvas-bar-width-s',
                    'offcanvas-bar-background', 'offcanvas-bar-color-mode'
                ]
            ]
        ];
        
        // Tab Navigation
        $output = '<ul class="uk-tab" uk-tab>';
        $isFirst = true;
        foreach ($categories as $catKey => $category) {
            $activeClass = $isFirst ? ' class="uk-active"' : '';
            $output .= '<li' . $activeClass . '><a href="#">' . $category['label'] . '</a></li>';
            $isFirst = false;
        }
        $output .= '</ul>';
        
        // Tab Content
        $output .= '<ul class="uk-switcher uk-margin">';
        
        foreach ($categories as $catKey => $category) {
            $output .= '<li>';
            
            foreach ($category['fields'] as $fieldKey) {
                if (!isset($fields[$fieldKey])) continue;
                
                $field = $fields[$fieldKey];
                $value = $values[$fieldKey] ?? $field['default'];
                
                // Field rendern basierend auf Typ
                switch ($field['type']) {
                    case 'select':
                        $input = $this->renderSelectInput($fieldKey, $field['options'], $value);
                        break;
                    case 'text':
                    default:
                        $attrs = [];
                        if (isset($field['placeholder'])) $attrs['placeholder'] = $field['placeholder'];
                        $input = $this->renderTextInput($fieldKey, $value, $attrs);
                        break;
                }
                
                $output .= $this->renderFormRow($field['label'], $input);
            }
            
            $output .= '</li>';
        }
        
        $output .= '</ul>';
        
        // JavaScript für rex:ready Event bei Tab-Wechsel
        $output .= '<script>
        (function() {
            if (typeof UIkit !== "undefined") {
                document.addEventListener("DOMContentLoaded", function() {
                    const tabs = document.querySelectorAll("[uk-tab]");
                    tabs.forEach(function(tabElement) {
                        UIkit.util.on(tabElement, "shown", function() {
                            if (typeof jQuery !== "undefined") {
                                jQuery(document).trigger("rex:ready");
                            }
                        });
                    });
                });
            }
        })();
        </script>';

        return $output;
    }

    public function processFormData(array $formData): array
    {
        $processed = [];
        $defaults = $this->getDefaultValues();
        
        foreach ($this->getFields() as $key => $field) {
            if (array_key_exists($key, $formData)) {
                $processed[$key] = $formData[$key];
            } elseif (isset($defaults[$key])) {
                $processed[$key] = $defaults[$key];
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
            // Auch '0' als gültigen Wert akzeptieren (z.B. für border-radius: 0)
            if ($value !== '' && $value !== null) {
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
}
