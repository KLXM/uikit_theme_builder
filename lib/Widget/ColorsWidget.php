<?php

namespace UikitThemeBuilder\Widget;

use UikitThemeBuilder\ColorValue;

/**
 * Colors Widget - UIkit Standard Farben
 */
class ColorsWidget extends AbstractWidget
{
    public function getName(): string
    {
        return self::t('colors_name');
    }

    public function getKey(): string
    {
        return 'colors';
    }

    public function getDescription(): string
    {
        return self::t('colors_desc');
    }

    public function getFields(): array
    {
        return [
            'global-primary-background' => [
                'label' => 'Primary',
                'type' => 'color',
                'default' => '#1e87f0',
                'help' => self::t('colors_global_primary_background_help')
            ],
            'global-secondary-background' => [
                'label' => 'Secondary',
                'type' => 'color',
                'default' => '#222',
                'help' => self::t('colors_global_secondary_background_help')
            ],
            'global-success-background' => [
                'label' => 'Success',
                'type' => 'color',
                'default' => '#32d296',
                'help' => self::t('colors_global_success_background_help')
            ],
            'global-warning-background' => [
                'label' => 'Warning',
                'type' => 'color',
                'default' => '#faa05a',
                'help' => self::t('colors_global_warning_background_help')
            ],
            'global-danger-background' => [
                'label' => 'Danger',
                'type' => 'color',
                'default' => '#f0506e',
                'help' => self::t('colors_global_danger_background_help')
            ],
            'global-color' => [
                'label' => 'Text',
                'type' => 'color',
                'default' => '#666',
                'help' => self::t('colors_global_color_help')
            ],
            'global-emphasis-color' => [
                'label' => 'Emphasis',
                'type' => 'color',
                'default' => '#333',
                'help' => self::t('colors_global_emphasis_color_help')
            ],
            'global-muted-color' => [
                'label' => 'Muted',
                'type' => 'color',
                'default' => '#999',
                'help' => self::t('colors_global_muted_color_help')
            ],
            'global-link-color' => [
                'label' => 'Link',
                'type' => 'color',
                'default' => '#1e87f0',
                'help' => self::t('colors_global_link_color_help')
            ],
            'global-link-hover-color' => [
                'label' => 'Link Hover',
                'type' => 'color',
                'default' => '#0f6ecd',
                'help' => self::t('colors_global_link_hover_color_help')
            ],
            'global-inverse-color' => [
                'label' => 'Inverse',
                'type' => 'color',
                'default' => '#fff',
                'help' => self::t('colors_global_inverse_color_help')
            ],
            'global-border' => [
                'label' => 'Border',
                'type' => 'color',
                'default' => '#e5e5e5',
                'help' => self::t('colors_global_border_help')
            ]
        ];
    }
    
    public function getDefaultValues(): array
    {
        // REDAXO Farbwelt aus be_style/redaxo
        return [
            'global-primary-background' => '#4b9ad9',      // $color-b (REDAXO Blue)
            'global-secondary-background' => '#324050',    // $color-a-dark (REDAXO Dark Grey)
            'global-success-background' => '#5bb585',      // $color-d (REDAXO Green)
            'global-warning-background' => '#cfb550',      // REDAXO Yellow
            'global-danger-background' => '#d9534f',       // REDAXO Red
            'global-color' => '#324050',                   // $color-a-dark (Text)
            'global-emphasis-color' => '#283542',          // $color-a-darker (Emphasis)
            'global-muted-color' => '#9ca5b2',            // $color-a (Muted Grey)
            'global-link-color' => '#4b9ad9',             // $color-b (Link Blue)
            'global-link-hover-color' => '#3a82c4',       // Dunklerer Blue
            'global-background' => '#ffffff',             // Seitenhintergrund weiß wie UIkit (vorher gleich Muted Background)
            'global-muted-background' => '#f3f6fb',       // $color-a-lighter
            'global-border' => '#dfe3e9'                  // $color-a-light (Borders)
        ];
    }
    
    public function renderForm(array $currentValues = []): string
    {
        $values = array_merge($this->getDefaultValues(), $currentValues);
        
        $html = '<div class="uk-grid-small" uk-grid>';
        
        // Theme Farben
        $html .= '<div class="uk-width-1-1">';
        $html .= '<h4>' . htmlspecialchars(self::t('colors_group_theme')) . '</h4>';
        
        $html .= $this->renderFormRow(
            'Primary',
            $this->colorPickerFor('global-primary-background', $values['global-primary-background']),
            self::t('colors_global_primary_background_help')
        );
        
        $html .= $this->renderFormRow(
            'Secondary',
            $this->colorPickerFor('global-secondary-background', $values['global-secondary-background']),
            self::t('colors_global_secondary_background_help')
        );
        
        $html .= $this->renderFormRow(
            'Success',
            $this->colorPickerFor('global-success-background', $values['global-success-background']),
            self::t('colors_global_success_background_help')
        );
        
        $html .= $this->renderFormRow(
            'Warning',
            $this->colorPickerFor('global-warning-background', $values['global-warning-background']),
            self::t('colors_global_warning_background_help')
        );
        
        $html .= $this->renderFormRow(
            'Danger',
            $this->colorPickerFor('global-danger-background', $values['global-danger-background']),
            self::t('colors_global_danger_background_help')
        );
        
        $html .= '</div>';
        
        // Text & Link Farben
        $html .= '<div class="uk-width-1-1">';
        $html .= '<h4>' . htmlspecialchars(self::t('colors_group_text')) . '</h4>';
        
        $html .= $this->renderFormRow(
            'Text Color',
            $this->colorPickerFor('global-color', $values['global-color']),
            self::t('colors_global_color_help')
        );
        
        $html .= $this->renderFormRow(
            'Emphasis Color',
            $this->colorPickerFor('global-emphasis-color', $values['global-emphasis-color']),
            self::t('colors_emphasis_help')
        );
        
        $html .= $this->renderFormRow(
            'Muted Color',
            $this->colorPickerFor('global-muted-color', $values['global-muted-color']),
            self::t('colors_muted_help')
        );
        
        $html .= $this->renderFormRow(
            'Link Color',
            $this->colorPickerFor('global-link-color', $values['global-link-color']),
            self::t('colors_link_help')
        );
        
        $html .= $this->renderFormRow(
            'Link Hover',
            $this->colorPickerFor('global-link-hover-color', $values['global-link-hover-color']),
            self::t('colors_link_hover_help')
        );
        
        // Hintergrund & Rahmen
        $html .= '<h4>' . htmlspecialchars(self::t('colors_group_background')) . '</h4>';
        
        $html .= $this->renderFormRow(
            'Background',
            $this->colorPickerFor('global-background', $values['global-background']),
            self::t('colors_background_help')
        );
        
        $mutedBgColor = $values['global-muted-background'];
        $mutedBgWarning = '';
        
        // Prüfe ob Muted Background zu gesättigt ist
        if ($this->isVibrantColor($mutedBgColor)) {
            $mutedBgWarning = '<div class="uk-alert-warning" uk-alert><p><span uk-icon="warning"></span> ' . self::t('colors_muted_background_vibrant') . '</p></div>';
        }
        
        $html .= $this->renderFormRow(
            'Muted Background',
            $this->colorPickerFor('global-muted-background', $mutedBgColor) . $mutedBgWarning,
            self::t('colors_muted_background_help')
        );
        
        $html .= $this->renderFormRow(
            'Border Color',
            $this->colorPickerFor('global-border', $values['global-border']),
            self::t('colors_border_help')
        );
        
        // Kontrast-Prüfungen
        $bgColor = $values['global-background'];
        $mutedBgColor = $values['global-muted-background'];
        $textColor = $values['global-color'];
        $emphasisColor = $values['global-emphasis-color'];
        
        $warnings = [];
        
        // 1. Emphasis Color vs Background
        $contrastEmphasisBg = $this->calculateContrast($emphasisColor, $bgColor);
        if ($contrastEmphasisBg < 4.5) {
            $level = $contrastEmphasisBg < 3.0 ? 'danger' : 'warning';
            $warnings[] = [
                'level' => $level,
                'title' => $contrastEmphasisBg < 3.0 ? self::t('colors_contrast_warning') : self::t('colors_contrast_notice'),
                'message' => self::t($contrastEmphasisBg < 3.0 ? 'colors_contrast_too_low' : 'colors_contrast_large_only', 'Emphasis Color', 'Background', number_format($contrastEmphasisBg, 2)),
                'recommendation' => $contrastEmphasisBg < 3.0 ? self::t('colors_contrast_rec_min') : self::t('colors_contrast_rec_small')
            ];
        }
        
        // 2. Text Color vs Background
        $contrastTextBg = $this->calculateContrast($textColor, $bgColor);
        if ($contrastTextBg < 4.5) {
            $level = $contrastTextBg < 3.0 ? 'danger' : 'warning';
            $warnings[] = [
                'level' => $level,
                'title' => $contrastTextBg < 3.0 ? self::t('colors_contrast_warning') : self::t('colors_contrast_notice'),
                'message' => self::t($contrastTextBg < 3.0 ? 'colors_contrast_too_low' : 'colors_contrast_large_only', 'Text Color', 'Background', number_format($contrastTextBg, 2)),
                'recommendation' => $contrastTextBg < 3.0 ? self::t('colors_contrast_rec_min') : self::t('colors_contrast_rec_small')
            ];
        }
        
        // 3. Text Color vs Muted Background
        $contrastTextMutedBg = $this->calculateContrast($textColor, $mutedBgColor);
        if ($contrastTextMutedBg < 4.5) {
            $level = $contrastTextMutedBg < 3.0 ? 'danger' : 'warning';
            $warnings[] = [
                'level' => $level,
                'title' => $contrastTextMutedBg < 3.0 ? self::t('colors_contrast_warning') : self::t('colors_contrast_notice'),
                'message' => self::t($contrastTextMutedBg < 3.0 ? 'colors_contrast_too_low' : 'colors_contrast_large_only', 'Text Color', 'Muted Background', number_format($contrastTextMutedBg, 2)),
                'recommendation' => $contrastTextMutedBg < 3.0 ? self::t('colors_contrast_rec_min') : self::t('colors_contrast_rec_small')
            ];
        }
        
        // Warnungen ausgeben
        if (!empty($warnings)) {
            foreach ($warnings as $warning) {
                $alertClass = $warning['level'] === 'danger' ? 'uk-alert-danger' : 'uk-alert-warning';
                $icon = $warning['level'] === 'danger' ? 'warning' : 'info';
                
                $html .= '<div class="' . $alertClass . ' uk-margin-top" uk-alert>';
                $html .= '<p><span uk-icon="' . $icon . '"></span> <strong>' . $warning['title'] . ':</strong> ' . $warning['message'] . '</p>';
                $html .= '<p>' . $warning['recommendation'] . '</p>';
                $html .= '<p><em>' . htmlspecialchars(self::t('colors_contrast_note')) . '</em></p>';
                $html .= '</div>';
            }
        }
        
        $html .= '</div>';
        $html .= '</div>';
        
        return $html;
    }
    
    /** Farbfeld mit dem Standardwert als Platzhalter (leer = Standard) */
    private function colorPickerFor(string $key, string $value): string
    {
        $default = $this->getDefaultValues()[$key] ?? '';

        return $this->renderColorPicker($key, $value, [
            'placeholder' => '' !== $default ? self::t('var_uikit_default', $default) : '',
            'clear_title' => self::t('color_clear_default'),
        ]);
    }

    public function processFormData(array $formData): array
    {
        $processed = [];
        $defaults = $this->getDefaultValues();
        
        foreach ($defaults as $key => $defaultValue) {
            if (isset($formData[$key])) {
                $color = trim($formData[$key]);
                if ($this->isValidColor($color)) {
                    $processed[$key] = $color;
                } else {
                    $processed[$key] = $defaultValue;
                }
            } else {
                $processed[$key] = $defaultValue;
            }
        }
        
        return $processed;
    }
    
    public function validateFormData(array $formData): array
    {
        $errors = [];
        $defaults = $this->getDefaultValues();
        
        foreach ($defaults as $key => $defaultValue) {
            if (isset($formData[$key])) {
                $color = trim($formData[$key]);
                if (!$this->isValidColor($color)) {
                    $errors[$key] = self::t('color_invalid');
                }
            }
        }
        
        return $errors;
    }

    /**
     * Berechnet das Kontrastverhältnis zwischen zwei Farben nach WCAG 2.1
     * @param string $color1 Erste Farbe (HEX, RGB, etc.)
     * @param string $color2 Zweite Farbe (HEX, RGB, etc.)
     * @return float Kontrastverhältnis (1-21)
     */
    private function calculateContrast(string $color1, string $color2): float
    {
        $rgb1 = $this->toRgb($color1);
        $rgb2 = $this->toRgb($color2);
        
        if (!$rgb1 || !$rgb2) {
            return 21.0; // Bei Fehler maximalen Kontrast annehmen
        }
        
        $l1 = $this->getRelativeLuminance($rgb1);
        $l2 = $this->getRelativeLuminance($rgb2);
        
        $lighter = max($l1, $l2);
        $darker = min($l1, $l2);
        
        return ($lighter + 0.05) / ($darker + 0.05);
    }
    
    /**
     * Farbe als [r, g, b] (0–255) für Kontrast und Sättigung; null bei LESS-Ausdrücken
     * (deren Wert steht erst beim Kompilieren fest)
     */
    private function toRgb(string $color): ?array
    {
        $rgba = ColorValue::toRgba($color);

        return null === $rgba ? null : array_slice($rgba, 0, 3);
    }

    /**
     * Berechnet relative Luminanz nach WCAG 2.1
     * @param array $rgb [r, g, b] Werte 0-255
     * @return float Luminanz 0-1
     */
    private function getRelativeLuminance(array $rgb): float
    {
        $rgb = array_map(function($val) {
            $val = $val / 255;
            return $val <= 0.03928 ? $val / 12.92 : pow(($val + 0.055) / 1.055, 2.4);
        }, $rgb);
        
        return 0.2126 * $rgb[0] + 0.7152 * $rgb[1] + 0.0722 * $rgb[2];
    }
    
    /**
     * Prüft ob eine Farbe kräftig/gesättigt ist (für Warnung bei Muted Background)
     * @param string $color HEX-Farbe
     * @return bool True wenn Farbe zu kräftig ist
     */
    private function isVibrantColor(string $color): bool
    {
        $rgb = $this->toRgb($color);
        if (!$rgb) {
            return false;
        }
        
        // Konvertiere RGB zu HSL
        $r = $rgb[0] / 255;
        $g = $rgb[1] / 255;
        $b = $rgb[2] / 255;
        
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $l = ($max + $min) / 2;
        
        // Berechne Sättigung
        if ($max === $min) {
            $s = 0; // Graustufe
        } else {
            $s = $l > 0.5 ? ($max - $min) / (2 - $max - $min) : ($max - $min) / ($max + $min);
        }
        
        // Warnung wenn:
        // - Sättigung > 40% UND Helligkeit < 90% (zu kräftig)
        // - ODER Helligkeit < 60% (zu dunkel für Muted Background)
        return ($s > 0.4 && $l < 0.9) || $l < 0.6;
    }
    
    /** Jede CSS-Farbe, Farbname oder LESS-Ausdruck (siehe ColorValue) */
    private function isValidColor(string $color): bool
    {
        return ColorValue::isValid($color);
    }

    public function generateLessVariables(array $data): array
    {
        // Farben bereinigen: Alpha-Kanal entfernen wenn vorhanden
        $cleanedData = [];
        foreach ($data as $key => $value) {
            // Prüfe ob Wert ein Hex-Color mit Alpha-Kanal ist (#RRGGBBaa)
            if (preg_match('/^#[0-9a-fA-F]{8}$/', $value)) {
                // Entferne Alpha-Kanal (letzten 2 Zeichen)
                $cleanedData[$key] = substr($value, 0, 7);
            } else {
                $cleanedData[$key] = $value;
            }
        }
        
        return $cleanedData;
    }

}