<?php

namespace UikitThemeBuilder;

/**
 * Theme Helper Utilities
 * Gemeinsame Funktionen für Theme-Verwaltung und UIKit-Integration
 */
class ThemeHelper
{
    /**
     * Automatische Textfarben-Bestimmung basierend auf Hintergrundfarbe
     * 
     * Berechnet die Helligkeit einer Farbe und gibt die passende Textfarbe zurück
     * 
     * @param string $bgColor Hintergrundfarbe (#RRGGBB oder #RGB oder Farb-Klasse)
     * @return string 'uk-light' für dunkle Hintergründe, '' für helle
     */
    public static function getTextColorForBackground($bgColor)
    {
        // Bekannte dunkle UIKit-Klassen
        $darkClasses = [
            'uk-card-primary',
            'uk-background-primary',
            'uk-background-secondary',
        ];
        
        // Wenn es eine Klasse ist, prüfen ob dunkel
        if (strpos($bgColor, 'uk-') === 0) {
            return in_array($bgColor, $darkClasses) ? 'uk-light' : '';
        }
        
        // Hex-Farbe normalisieren
        $bgColor = trim($bgColor);
        if (strpos($bgColor, '#') !== 0) {
            return ''; // Fallback zu dunkel (Standard)
        }
        
        $hex = str_replace('#', '', $bgColor);
        
        // Shorthand (#RGB) zu Longhand (#RRGGBB) konvertieren
        if (strlen($hex) === 3) {
            $hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
        }
        
        if (strlen($hex) !== 6) {
            return ''; // Fallback
        }
        
        // RGB-Werte extrahieren
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        
        // Relative Luminanz berechnen (WCAG 2.0 Formel)
        // https://www.w3.org/TR/WCAG20-TECHS/G17.html
        $luminance = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
        
        // Bei dunklem Hintergrund (< 0.5) hellen Text verwenden
        return $luminance < 0.5 ? 'uk-light' : '';
    }
    
    /**
     * Debug-Ausgabe für Backend
     * 
     * @param mixed $data Daten zum Ausgeben
     * @param string $label Optional: Label für die Ausgabe
     * @return string HTML für Backend-Debug-Ausgabe
     */
    public static function debugOutput($data, string $label = 'Debug'): string
    {
        if (!\rex::isBackend() || !\rex::isDebugMode()) {
            return '';
        }
        
        return '<div class="uk-alert uk-alert-primary" style="margin: 1rem 0;">
            <h5>' . htmlspecialchars($label) . '</h5>
            <pre style="background: white; padding: 1rem; overflow: auto;">' 
            . htmlspecialchars(print_r($data, true)) . 
            '</pre>
        </div>';
    }
    
    /**
     * Extrahiert die Hauptfarben aus Theme-Daten
     * 
     * @param UikitThemeBuilderManager $themeManager Theme-Manager Instanz
     * @param string $themeName Theme-Name
     * @return array Assoziatives Array mit Haupt-Farben
     */
    public static function getThemeColors(UikitThemeBuilderManager $themeManager, string $themeName): array
    {
        $theme = $themeManager->loadTheme($themeName);
        if (!$theme || !isset($theme['data']['colors'])) {
            return [
                'primary' => '#1e87f0',
                'secondary' => '#222',
                'success' => '#32d296',
                'warning' => '#faa05a',
                'danger' => '#f0506e'
            ];
        }
        
        $colors = $theme['data']['colors'];
        return [
            'primary' => $colors['global-primary-background'] ?? '#1e87f0',
            'secondary' => $colors['global-secondary-background'] ?? '#222',
            'success' => $colors['global-success-background'] ?? '#32d296',
            'warning' => $colors['global-warning-background'] ?? '#faa05a',
            'danger' => $colors['global-danger-background'] ?? '#f0506e'
        ];
    }
    
    /**
     * Custom Divider rendern
     * 
     * @param string $style Divider-Style (dots, wave, diamond)
     * @param string $colorClass Optional: Farb-Klasse (default: uk-text-primary)
     * @return string HTML für Divider
     */
    public static function renderCustomDivider(string $style = 'dots', string $colorClass = 'uk-text-primary'): string
    {
        $dividerClass = "uk-divider-{$style}";
        return "<hr class=\"{$dividerClass} {$colorClass}\" />";
    }
    
    /**
     * Backend UIKit Scope Wrapper
     * Gibt uk-scope Wrapper für Backend zurück, leer für Frontend
     * 
     * @param bool $opening true für öffnenden Tag, false für schließenden
     * @return string HTML-Wrapper oder leer
     */
    public static function backendWrapper(bool $opening = true): string
    {
        if (\rex::isBackend()) {
            return $opening ? '<div class="uk-scope">' : '</div>';
        }
        return '';
    }
}
