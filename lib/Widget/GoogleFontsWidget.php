<?php

namespace UikitThemeBuilder\Widget;

/**
 * Google Fonts Widget
 * Ermöglicht das Hinzufügen und Verwalten von Google Fonts
 */
class GoogleFontsWidget extends AbstractWidget
{
    public function getName(): string
    {
        return 'Google Fonts';
    }

    public function getKey(): string
    {
        return 'google_fonts';
    }

    public function getDescription(): string
    {
        return self::t('google_fonts_desc');
    }

    public function getFields(): array
    {
        return [
            'selected_fonts' => 'Ausgewählte Google Fonts',
            'font_variables' => 'Font-Variable Zuordnungen'
        ];
    }

    public function getTitle(): string
    {
        return '<i class="fas fa-font"></i> Google Fonts';
    }

    /**
     * Schriften werden auf der Seite „Schriften“ verwaltet (lokal, Fontsource oder Google Fonts).
     * Das frühere Formular mit eingebettetem Skript ist entfallen; die gespeicherte Auswahl wird als versteckte
     * Felder weitergereicht, damit ein Theme beim Speichern nichts verliert, falls Fremdcode dieses Formular ausgibt.
     */
    public function renderForm(array $data = []): string
    {
        $selectedFonts = is_array($data['selected_fonts'] ?? null) ? $data['selected_fonts'] : [];
        $fontVariables = is_array($data['font_variables'] ?? null) ? $data['font_variables'] : [];

        $html = '<div class="uk-alert uk-alert-primary"><p>' . \rex_escape(self::t('google_fonts_form_moved')) . ' '
            . '<a href="' . \rex_url::backendPage('uikit_theme_builder/fonts') . '">' . \rex_escape(self::t('google_fonts_form_link')) . '</a></p></div>';
        $html .= '<input type="hidden" name="google_fonts[selected_fonts]" value="' . \rex_escape((string) json_encode(array_values($selectedFonts))) . '">';
        foreach ($fontVariables as $varKey => $fontFamily) {
            if (is_string($fontFamily)) {
                $html .= '<input type="hidden" name="google_fonts[font_variables][' . \rex_escape((string) $varKey) . ']" value="' . \rex_escape($fontFamily) . '">';
            }
        }

        return $html;
    }

    public function processFormData(array $formData): array
    {
        $data = [];
        
        if (isset($formData['google_fonts'])) {
            $googleFontsData = $formData['google_fonts'];
            
            $selected = json_decode((string) ($googleFontsData['selected_fonts'] ?? '[]'), true);
            $data['selected_fonts'] = is_array($selected) ? $selected : [];
            // Schriftnamen landen in LESS ('Name', sans-serif): nur Namen ohne Zeichen, die den Wert verlassen könnten
            $data['font_variables'] = [];
            foreach ((array) ($googleFontsData['font_variables'] ?? []) as $varKey => $fontFamily) {
                if (is_string($varKey) && preg_match('/^[a-z0-9-]+$/i', $varKey)
                    && is_string($fontFamily) && !preg_match('/[;{}<>"\'\\\\]/', $fontFamily)) {
                    $data['font_variables'][$varKey] = trim($fontFamily);
                }
            }
        }
        
        return $data;
    }

    public function getDefaultValues(): array
    {
        return [
            'selected_fonts' => [],
            'font_variables' => []
        ];
    }

    public function validateFormData(array $data): array
    {
        $errors = [];
        
        // Validierung für Selected Fonts
        if (isset($data['selected_fonts']) && !is_array($data['selected_fonts'])) {
            $errors[] = 'Selected fonts must be an array';
        }
        
        // Validierung für Font Variables
        if (isset($data['font_variables']) && !is_array($data['font_variables'])) {
            $errors[] = 'Font variables must be an array';
        }
        
        return $errors;
    }

    public function generateLessVariables(array $data): array
    {
        $variables = [];
        
        if (!empty($data['font_variables'])) {
            foreach ($data['font_variables'] as $varKey => $fontFamily) {
                if (!empty($fontFamily)) {
                    // Font family mit Fallbacks
                    $fontValue = "'{$fontFamily}', sans-serif";
                    
                    // Bestimme Fallback basierend auf ausgewählten Fonts
                    if (!empty($data['selected_fonts'])) {
                        $selectedFont = array_filter($data['selected_fonts'], function($font) use ($fontFamily) {
                            return $font['family'] === $fontFamily;
                        });
                        
                        if (!empty($selectedFont)) {
                            $font = array_values($selectedFont)[0];
                            $fallback = $font['category'] === 'serif' ? 'serif' : 'sans-serif';
                            $fontValue = "'{$fontFamily}', {$fallback}";
                        }
                    }
                    
                    $variables[$varKey] = $fontValue;
                }
            }
        }
        
        return $variables;
    }

    public function generateLess(array $data): string
    {
        $less = '';

        // Google Fonts Import hinzufügen - NUR lokal gehostete Dateien (siehe GoogleFontsManager/
        // TemplateHelper::includeGoogleFonts()). Früher stand hier ein direkter @import auf
        // fonts.googleapis.com - das hätte bei jedem Seitenaufruf für JEDEN Besucher eine externe
        // Verbindung ausgelöst, sobald diese Auswahl mal befüllt wird. Fonts, die (noch) nicht
        // über die Fontverwaltung heruntergeladen wurden, werden hier bewusst übersprungen statt
        // extern nachgeladen - dann greift nur der Fallback-Stack.
        if (!empty($data['selected_fonts'])) {
            $imports = [];
            foreach ($data['selected_fonts'] as $font) {
                if (empty($font['family'])) {
                    continue;
                }
                $sanitized = preg_replace('/[^a-zA-Z0-9_-]/', '_', $font['family']);
                $localPath = \rex_path::addonAssets('uikit_theme_builder', 'fonts/' . $sanitized . '.css');
                if (!file_exists($localPath)) {
                    continue;
                }
                // relativ zur kompilierten Theme-Datei (assets/addons/uikit_theme_builder/themes/compiled/) –
                // rex_url::addonAssets() liefert im Backend/CLI „../assets/…“, das im Frontend ins Leere zeigt
                $localUrl = '../../fonts/' . $sanitized . '.css';
                $imports[] = "@import url('{$localUrl}');";
            }

            if (!empty($imports)) {
                $less .= "// Google Fonts Import (lokal gehostet)\n";
                $less .= implode("\n", $imports) . "\n\n";
            }
        }

        return $less;
    }
}