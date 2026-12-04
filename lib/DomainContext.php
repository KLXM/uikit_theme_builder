<?php

namespace UikitThemeBuilder;

/**
 * Domain Context Helper - stellt Theme- und Style-Informationen basierend auf aktueller Domain bereit
 */
class DomainContext
{
    private static ?array $currentContext = null;
    private static ?array $themeColors = null;
    private static ?string $forcedTheme = null;
    
    /**
     * Setzt ein Theme manuell (für Backend/YForm-Kontext ohne Domain)
     * 
     * @param string|null $themeName Der Theme-Name oder null zum Zurücksetzen
     */
    public static function setTheme(?string $themeName): void
    {
        self::$forcedTheme = $themeName;
        // Cache zurücksetzen damit getContext() neu lädt
        self::$currentContext = null;
        self::$themeColors = null;
    }
    
    /**
     * Gibt den aktuell erzwungenen Theme-Namen zurück
     */
    public static function getForcedTheme(): ?string
    {
        return self::$forcedTheme;
    }
    
    /**
     * Setzt den Context zurück (Cache leeren)
     */
    public static function resetContext(): void
    {
        self::$currentContext = null;
        self::$themeColors = null;
        self::$forcedTheme = null;
    }
    
    /**
     * Gibt den Theme-Namen für die aktuelle Domain zurück
     */
    public static function getCurrentTheme(): ?string
    {
        $context = self::getContext();
        return $context['theme'] ?? null;
    }
    
    /**
     * Gibt die Domain-ID zurück
     */
    public static function getCurrentDomainId(): ?int
    {
        $context = self::getContext();
        return $context['domain_id'] ?? null;
    }
    
    /**
     * Gibt vollständige Kontext-Informationen zurück
     */
    public static function getContext(): array
    {
        if (self::$currentContext !== null) {
            return self::$currentContext;
        }
        
        $context = [
            'domain_id' => null,
            'domain_name' => null,
            'theme' => null,
            'theme_css_url' => null,
            'is_backend' => \rex::isBackend(),
            'enable_transparent' => 1,
            'enable_light_dark' => 1,
            'enable_bg_utilities' => 1,
        ];
        
        // Wenn Theme manuell gesetzt wurde (z.B. im YForm-Backend)
        if (self::$forcedTheme !== null) {
            $context['theme'] = self::$forcedTheme;
            $context['theme_css_url'] = \rex_url::assets(
                'addons/uikit_theme_builder/themes/compiled/' . self::$forcedTheme . '.css'
            );
            
            // Utility-Einstellungen aus Theme-JSON laden (falls vorhanden)
            $utilitySettings = self::loadUtilitySettingsFromTheme(self::$forcedTheme);
            $context['enable_transparent'] = $utilitySettings['enable_transparent'];
            $context['enable_light_dark'] = $utilitySettings['enable_light_dark'];
            $context['enable_bg_utilities'] = $utilitySettings['enable_bg_utilities'];
            
            self::$currentContext = $context;
            return $context;
        }
        
        // Domain ermitteln (funktioniert auch im Backend!)
        if (class_exists('rex_yrewrite') && \rex_addon::get('yrewrite')->isAvailable()) {
            $domain = \rex_yrewrite::getCurrentDomain();
            
            if ($domain) {
                $context['domain_id'] = $domain->getId();
                $context['domain_name'] = $domain->getName();
                
                // Theme und Utility-Einstellungen aus Datenbank holen
                $sql = \rex_sql::factory();
                $sql->setQuery('
                    SELECT theme_name, enable_transparent, enable_light_dark, enable_bg_utilities
                    FROM ' . \rex::getTable('uikit_theme_domains') . ' 
                    WHERE domain_id = ?
                    LIMIT 1
                ', [$domain->getId()]);
                
                if ($sql->getRows() > 0) {
                    $themeName = $sql->getValue('theme_name');
                    $context['theme'] = $themeName;
                    $context['theme_css_url'] = \rex_url::assets(
                        'addons/uikit_theme_builder/themes/compiled/' . $themeName . '.css'
                    );
                    $context['enable_transparent'] = (int)$sql->getValue('enable_transparent');
                    $context['enable_light_dark'] = (int)$sql->getValue('enable_light_dark');
                    $context['enable_bg_utilities'] = (int)$sql->getValue('enable_bg_utilities');
                }
            }
        }
        
        self::$currentContext = $context;
        return $context;
    }
    
    /**
     * Gibt Card-Style-Optionen für MForm RadioColorField zurück
     */
    public static function getCardStyleOptions(): array
    {
        $colors = self::getThemeColors();
        $context = self::getContext();
        
        if (empty($colors)) {
            // Fallback wenn kein Theme zugeordnet
            return [
                'uk-card-default' => ['color' => '#ffffff', 'label' => self::msg('default')],
                'uk-card-primary' => ['color' => '#1e87f0', 'label' => self::msg('primary')],
                'uk-card-secondary' => ['color' => '#222222', 'label' => self::msg('secondary')]
            ];
        }
        
        $options = [];
        
        // Standard-Karten aus Theme-Farben
        foreach ($colors as $color) {
            if ($color['ui_class']) {
                $options[$color['ui_class']] = [
                    'color' => $color['color_value'],
                    'label' => $color['color_label'] ?? ucfirst($color['color_type'])
                ];
            }
        }
        
        // Extra Styles aus Style-Sets hinzufügen (nur card-type)
        $extraStyles = self::getExtraStyles();
        foreach ($extraStyles as $styleSet) {
            if (!empty($styleSet['styles_data'])) {
                foreach ($styleSet['styles_data'] as $style) {
                    if (!empty($style['enabled']) && !empty($style['slug']) && $style['type'] === 'card') {
                        $className = 'uk-card-' . $style['slug'];
                        $options[$className] = [
                            'color' => $style['background_color'] ?? '#ffffff',
                            'label' => $style['name'] ?: ucfirst($style['slug'])
                        ];
                    }
                }
            }
        }
        
        // Utility-Optionen nur wenn aktiviert
        if ($context['enable_transparent']) {
            $options['uk-card-transparent'] = [
                'color' => 'rgba(255,255,255,0.1)', 
                'label' => self::msg('transparent')
            ];
        }
        
        return $options;
    }
    
    /**
     * Wert einer UIkit-Variable im aktuellen Theme: Farben-Widget, sonst eigene Variablen (Custom Styles), sonst Vorgabe.
     */
    public static function themeVariable(string $name, string $default): string
    {
        $theme = self::getCurrentTheme();
        if (!$theme) {
            return $default;
        }
        static $cache = [];
        if (!isset($cache[$theme])) {
            $data = (new \UikitThemeBuilder\UikitThemeBuilderManager())->loadTheme($theme)['data'] ?? [];
            $vars = [];
            if (preg_match_all('/@([\w-]+)\s*:\s*([^;\n]+);/', (string) ($data['custom_styles']['custom_variables'] ?? ''), $m, PREG_SET_ORDER)) {
                foreach ($m as $hit) {
                    $vars[$hit[1]] = trim($hit[2]);
                }
            }
            foreach ((array) ($data['colors'] ?? []) as $key => $value) {
                if (is_string($value) && '' !== trim($value)) {
                    $vars[$key] = trim($value);
                }
            }
            $cache[$theme] = $vars;
        }
        $value = $cache[$theme][$name] ?? '';

        // nur echte Farbwerte (keine LESS-Ausdrücke wie darken(@…))
        return preg_match('/^(#[0-9a-f]{3,8}|(rgb|rgba|hsl|hsla)\([0-9.,%\s\/]+\))$/i', $value) ? $value : $default;
    }

    /**
     * Gibt Background-Style-Optionen zurück
     */
    public static function getBackgroundOptions(): array
    {
        $context = self::getContext();

        // UIkit-Hintergründe immer anbieten (bestehende Inhalte nutzen sie), Farben aus dem Theme
        $options = [
            'uk-background-default' => ['color' => self::themeVariable('global-background', '#ffffff'), 'label' => self::themeLabel('default')],
            'uk-background-muted' => ['color' => self::themeVariable('global-muted-background', '#f8f8f8'), 'label' => self::themeLabel('muted')],
            'uk-background-primary' => ['color' => self::themeVariable('global-primary-background', '#1e87f0'), 'label' => self::themeLabel('primary')],
            'uk-background-secondary' => ['color' => self::themeVariable('global-secondary-background', '#222222'), 'label' => self::themeLabel('secondary')],
        ];

        // weitere Theme-Farben, nur echte Hintergrund-/Card-Klassen
        foreach (self::getThemeColors() as $color) {
            $uiClass = (string) ($color['ui_class'] ?? '');
            if (!str_starts_with($uiClass, 'uk-card-') && !str_starts_with($uiClass, 'uk-background-')) {
                continue;
            }
            $bgClass = str_replace('uk-card-', 'uk-background-', $uiClass);
            if (!isset($options[$bgClass])) {
                $options[$bgClass] = [
                    'color' => $color['color_value'],
                    'label' => $color['color_label'] ?? ucfirst($color['color_type'])
                ];
            }
        }
        
        // Extra Styles aus Style-Sets hinzufügen (background, section, button types)
        $extraStyles = self::getExtraStyles();
        foreach ($extraStyles as $styleSet) {
            if (!empty($styleSet['styles_data'])) {
                foreach ($styleSet['styles_data'] as $style) {
                    if (!empty($style['enabled']) && !empty($style['slug']) && in_array($style['type'], ['background', 'section'])) {
                        $className = 'uk-background-' . $style['slug'];
                        $options[$className] = [
                            'color' => $style['background_color'] ?? '#ffffff',
                            'label' => $style['name'] ?: ucfirst($style['slug'])
                        ];
                    }
                }
            }
        }
        
        // Utility-Optionen nur wenn aktiviert
        if ($context['enable_bg_utilities']) {
            $options['uk-background-transparent'] = [
                'color' => 'rgba(255,255,255,0.1)', 
                'label' => self::msg('transparent')
            ];
            $options['uk-background-white'] = [
                'color' => '#ffffff', 
                'label' => self::msg('white')
            ];
        }
        
        return $options;
    }
    
    /**
     * Gibt Text-Color-Klassen zurück (für uk-text-* Utilities)
     */
    public static function getTextColorOptions(): array
    {
        $colors = self::getThemeColors();
        $context = self::getContext();
        
        $options = [
            '' => ['color' => 'inherit', 'label' => self::msg('inherit')],
            'uk-text-muted' => ['color' => '#999999', 'label' => self::themeLabel('muted')]
        ];
        
        foreach ($colors as $color) {
            if (in_array($color['color_type'], ['primary', 'secondary', 'danger', 'warning', 'success'])) {
                $textClass = 'uk-text-' . $color['color_type'];
                $options[$textClass] = [
                    'color' => $color['color_value'],
                    'label' => $color['color_label'] ?? ucfirst($color['color_type'])
                ];
            }
        }
        
        // Textfarben aus Style-Sets (Typ text → uk-text-{slug})
        foreach (self::getExtraStyles() as $styleSet) {
            foreach (\UikitThemeBuilder\StyleLess::swatches($styleSet, ['text']) as $class => $style) {
                $options[$class] ??= ['color' => $style['color'], 'label' => $style['label']];
            }
        }

        // Utility-Optionen nur wenn aktiviert
        if ($context['enable_light_dark']) {
            $options['uk-light'] = [
                'color' => '#ffffff', 
                'label' => self::msg('light')
            ];
            $options['uk-dark'] = [
                'color' => '#333333', 
                'label' => self::msg('dark')
            ];
        }
        
        return $options;
    }
    
    /**
     * Gespeicherten Farbwert eines Moduls in eine Klasse der aktuellen Auswahl übersetzen.
     *
     * Für Module, deren Inhalte noch alte Werte enthalten (eigene Klassen früherer Projekte, Hex-Farben):
     *  - Werte, die in der Auswahl vorkommen, bleiben unverändert;
     *  - $legacy bildet alte Werte auf neue Klassen ab (z. B. 'uk-card-ocean' => 'uk-background-ocean');
     *  - Hex-Farben (#rgb, #rrggbb) werden zur nächstliegenden Farbe der Auswahl;
     *  - andere Klassennamen bleiben stehen (die Ausgabe funktioniert weiter wie bisher), unsichere Werte werden verworfen.
     *
     * @param string $kind card | background | text – welche Auswahl gilt (getCardStyleOptions(), getBackgroundOptions(), getTextColorOptions())
     * @param array<string, string> $legacy alter Wert => Klasse
     */
    public static function resolveColorClass(string $value, string $kind = 'background', array $legacy = []): string
    {
        $value = trim($value);
        if ('' === $value) {
            return '';
        }
        $options = match ($kind) {
            'card' => self::getCardStyleOptions(),
            'text' => self::getTextColorOptions(),
            default => self::getBackgroundOptions(),
        };
        if (isset($options[$value])) {
            return $value;
        }
        if (isset($legacy[$value])) {
            return $legacy[$value];
        }
        if (preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', $value)) {
            return self::nearestColorClass($value, $options);
        }

        return preg_match('/^[\w -]+$/', $value) ? $value : '';
    }

    /**
     * Klasse der Auswahl, deren Farbe einer Hex-Farbe am nächsten liegt (RGB-Abstand); '' wenn keine vergleichbare Farbe.
     *
     * @param array<string, array{color?: string}> $options Klasse => ['color' => '#…', 'label' => …]
     */
    public static function nearestColorClass(string $hex, array $options): string
    {
        $rgb = self::hexToRgb($hex);
        $best = '';
        $bestDistance = PHP_INT_MAX;
        foreach ($options as $class => $option) {
            $candidate = self::hexToRgb((string) ($option['color'] ?? ''));
            if (null === $rgb || null === $candidate || '' === (string) $class) {
                continue;
            }
            $distance = ($rgb[0] - $candidate[0]) ** 2 + ($rgb[1] - $candidate[1]) ** 2 + ($rgb[2] - $candidate[2]) ** 2;
            if ($distance < $bestDistance) {
                $bestDistance = $distance;
                $best = (string) $class;
            }
        }

        return $best;
    }

    /** @return array{0: int, 1: int, 2: int}|null */
    private static function hexToRgb(string $hex): ?array
    {
        if (!preg_match('/^#([0-9a-f]{3}|[0-9a-f]{6})$/i', trim($hex), $m)) {
            return null;
        }
        $h = 3 === strlen($m[1]) ? (string) preg_replace('/(.)/', '$1$1', $m[1]) : $m[1];

        return [(int) hexdec(substr($h, 0, 2)), (int) hexdec(substr($h, 2, 2)), (int) hexdec(substr($h, 4, 2))];
    }

    /**
     * Bezeichnung einer Standardfarbe in der Backend-Sprache (lang: uikit_theme_builder_color_*).
     */
    private static function msg(string $key): string
    {
        return \rex_i18n::msg('uikit_theme_builder_color_' . $key);
    }

    /**
     * Bezeichnung für Default/Muted/Primary/Secondary: der im Theme gepflegte Name der Farbe (z. B. „Brand Green“),
     * sonst die übersetzte Standardbezeichnung.
     */
    private static function themeLabel(string $type): string
    {
        // color_type: kurz (primary …) oder als Variable (global-primary-background, card-default-background)
        $types = [$type, 'global-' . $type . '-background', 'card-' . $type . '-background'];
        foreach (self::getThemeColors() as $color) {
            $label = trim((string) ($color['color_label'] ?? ''));
            if (in_array($color['color_type'] ?? '', $types, true) && !self::isGenericLabel($label)) {
                return $label;
            }
        }

        return self::msg($type);
    }

    /**
     * Vom AddOn selbst vergebene Standardbezeichnungen (alte Versionen, beide Sprachen) – kein eigener Name.
     */
    public static function isGenericLabel(string $label): bool
    {
        return '' === trim($label) || in_array(trim($label), [
            'Default', 'Default (Weiß)', 'Muted', 'Muted (Grau)', 'Primary', 'Secondary', 'Standard Hintergrund',
            'Hell (auf dunklem Hintergrund)', 'Dunkel (auf hellem Hintergrund)', 'Weiß', 'Transparent', 'Standard (Inherit)',
        ], true);
    }

    /**
     * Lädt alle Farben für das aktuelle Theme
     * Versucht zuerst aus der Datenbank, dann aus der Theme-JSON
     */
    private static function getThemeColors(): array
    {
        if (self::$themeColors !== null) {
            return self::$themeColors;
        }
        
        $themeName = self::getCurrentTheme();
        
        if (!$themeName) {
            self::$themeColors = [];
            return self::$themeColors;
        }
        
        // Zuerst aus Datenbank versuchen
        $sql = \rex_sql::factory();
        $sql->setQuery('
            SELECT * 
            FROM ' . \rex::getTable('uikit_theme_colors') . ' 
            WHERE theme_name = ?
            ORDER BY 
                FIELD(color_type, "primary", "secondary", "default", "muted", "success", "warning", "danger")
        ', [$themeName]);
        
        self::$themeColors = $sql->getArray();
        
        // Falls keine DB-Einträge, direkt aus Theme-JSON laden
        if (empty(self::$themeColors)) {
            self::$themeColors = self::loadColorsFromThemeJson($themeName);
        }
        
        return self::$themeColors;
    }
    
    /**
     * Lädt Farben direkt aus der Theme-JSON-Datei
     * Nur die relevanten Card/Section-Farben: primary, secondary, default
     */
    private static function loadColorsFromThemeJson(string $themeName): array
    {
        $themeManager = new \UikitThemeBuilder\UikitThemeBuilderManager();
        $themeData = $themeManager->loadTheme($themeName);
        
        if (!$themeData || empty($themeData['data']['colors'])) {
            return [];
        }
        
        $colors = $themeData['data']['colors'];
        $result = [];
        
        // Nur die relevanten Card/Section-Farben (primary, secondary, default)
        // Keine success, warning, danger, muted - diese sind für Cards nicht vorgesehen
        $colorMapping = [
            'global-background' => ['type' => 'default', 'class' => 'uk-card-default', 'label' => self::msg('default')],
            'global-primary-background' => ['type' => 'primary', 'class' => 'uk-card-primary', 'label' => self::msg('primary')],
            'global-secondary-background' => ['type' => 'secondary', 'class' => 'uk-card-secondary', 'label' => self::msg('secondary')],
        ];
        
        foreach ($colorMapping as $jsonKey => $mapping) {
            if (isset($colors[$jsonKey])) {
                $result[] = [
                    'theme_name' => $themeName,
                    'color_type' => $mapping['type'],
                    'color_value' => $colors[$jsonKey],
                    'color_label' => $mapping['label'],
                    'ui_class' => $mapping['class']
                ];
            }
        }
        
        return $result;
    }
    
    /**
     * Lädt Utility-Einstellungen aus Theme-JSON oder gibt Standardwerte zurück
     * 
     * @param string $themeName Name des Themes
     * @return array Utility-Einstellungen
     */
    private static function loadUtilitySettingsFromTheme(string $themeName): array
    {
        // Standard-Einstellungen (alle aktiviert)
        $defaults = [
            'enable_transparent' => 1,
            'enable_light_dark' => 1,
            'enable_bg_utilities' => 1,
        ];
        
        $themeManager = new \UikitThemeBuilder\UikitThemeBuilderManager();
        $themeData = $themeManager->loadTheme($themeName);
        
        if (!$themeData || empty($themeData['data'])) {
            return $defaults;
        }
        
        $data = $themeData['data'];
        
        // Utility-Einstellungen aus Theme laden (falls vorhanden)
        // Diese können im Theme als 'utilities' oder 'settings' Sektion gespeichert sein
        if (isset($data['utilities'])) {
            return [
                'enable_transparent' => $data['utilities']['enable_transparent'] ?? 1,
                'enable_light_dark' => $data['utilities']['enable_light_dark'] ?? 1,
                'enable_bg_utilities' => $data['utilities']['enable_bg_utilities'] ?? 1,
            ];
        }
        
        if (isset($data['settings'])) {
            return [
                'enable_transparent' => $data['settings']['enable_transparent'] ?? 1,
                'enable_light_dark' => $data['settings']['enable_light_dark'] ?? 1,
                'enable_bg_utilities' => $data['settings']['enable_bg_utilities'] ?? 1,
            ];
        }
        
        // Prüfen ob Card-Transparent in den Extra-Styles definiert ist
        // Wenn "style_sets" ausgewählt sind, könnten dort Transparenz-Styles enthalten sein
        if (isset($data['style_sets']['selected_style_sets']) && !empty($data['style_sets']['selected_style_sets'])) {
            // Bei vorhandenen Style-Sets: Utilities aktivieren
            return $defaults;
        }
        
        return $defaults;
    }
    
    /**
     * Gibt alle verfügbaren Extra Styles für das aktuelle Theme zurück
     * Lädt nur die Style-Sets die für dieses Theme ausgewählt wurden
     */
    public static function getExtraStyles(): array
    {
        $themeName = self::getCurrentTheme();
        
        if (!$themeName) {
            return [];
        }
        
        // Theme-Daten laden um ausgewählte Style-Sets zu ermitteln
        $themeManager = new \UikitThemeBuilder\UikitThemeBuilderManager();
        $themeData = $themeManager->loadTheme($themeName);
        
        if (!$themeData || empty($themeData['data']['style_sets']['selected_style_sets'])) {
            return [];
        }
        
        $selectedStyleSetIds = $themeData['data']['style_sets']['selected_style_sets'];
        
        if (empty($selectedStyleSetIds)) {
            return [];
        }
        
        // Nur die ausgewählten Style-Sets laden
        $sql = \rex_sql::factory();
        $placeholders = implode(',', array_fill(0, count($selectedStyleSetIds), '?'));
        $sql->setQuery('
            SELECT * 
            FROM ' . \rex::getTable('uikit_style_sets') . ' 
            WHERE id IN (' . $placeholders . ') 
            AND is_active = 1
            ORDER BY name ASC
        ', $selectedStyleSetIds);
        
        $results = $sql->getArray();
        
        // JSON-Daten dekodieren
        foreach ($results as &$result) {
            $result['styles_data'] = json_decode($result['styles_data'], true) ?: [];
        }
        
        return $results;
    }
    
    /**
     * Gibt Extra Style-Optionen für Select-Felder zurück
     */
    public static function getExtraStyleOptions(): array
    {
        $styles = self::getExtraStyles();
        
        $options = ['' => '-- Standard --'];
        
        foreach ($styles as $style) {
            // Style-Sets haben keinen slug, verwenden wir die ID
            $options[$style['id']] = $style['name'];
        }
        
        return $options;
    }
    
    /**
     * Gibt alle verfügbaren Themes zurück (für Einstellungen)
     * 
     * @return array Key-Value Array mit theme_name => label
     */
    public static function getAvailableThemes(): array
    {
        $themes = [];
        
        // Theme Manager verwenden um alle gespeicherten Themes zu finden
        if (class_exists('UikitThemeBuilder\UikitThemeBuilderManager')) {
            $themeManager = new \UikitThemeBuilder\UikitThemeBuilderManager();
            $allThemes = $themeManager->listThemes();
            
            foreach ($allThemes as $themeName => $themeData) {
                $themes[$themeName] = ucfirst(str_replace(['_', '-'], ' ', $themeName));
            }
        }
        
        // Fallback: Aus der Farben-Tabelle lesen falls Manager nicht verfügbar
        if (empty($themes)) {
            $sql = \rex_sql::factory();
            $sql->setQuery('
                SELECT DISTINCT theme_name 
                FROM ' . \rex::getTable('uikit_theme_colors') . '
                ORDER BY theme_name
            ');
            
            foreach ($sql as $row) {
                $themeName = $row->getValue('theme_name');
                $themes[$themeName] = ucfirst(str_replace(['_', '-'], ' ', $themeName));
            }
        }
        
        return $themes;
    }

    /**
     * Cache zurücksetzen (z.B. nach Theme-Wechsel)
     */
    public static function clearCache(): void
    {
        self::$currentContext = null;
        self::$themeColors = null;
    }
}
