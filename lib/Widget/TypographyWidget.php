<?php

namespace UikitThemeBuilder\Widget;

/**
 * Typography Widget - Schriftarten und Text-Styling
 */
class TypographyWidget extends AbstractWidget
{
    private \UikitThemeBuilder\GoogleFontsManager $fontManager;
    
    public function __construct()
    {
        $this->fontManager = new \UikitThemeBuilder\GoogleFontsManager();
    }
    
    public function getName(): string
    {
        return self::t('typography_name');
    }

    public function getKey(): string
    {
        return 'typography';
    }

    public function getDescription(): string
    {
        return self::t('typography_desc');
    }

    public function getDefaultValues(): array
    {
        return [
            'global-font-family' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
            'base-body-font-weight' => 'normal', // früher global-font-weight – diese Variable wertet UIkit nicht aus
            'global-font-size' => '16px',
            'global-line-height' => '1.5',
            'global-2xlarge-font-size' => '2.625rem',
            'global-xlarge-font-size' => '2rem',
            'global-large-font-size' => '1.5rem',
            'global-medium-font-size' => '1.25rem',
            'global-small-font-size' => '0.875rem',
            // Text Utilities
            'text-lead-font-size' => '@global-large-font-size',
            'text-lead-color' => '@global-emphasis-color',
            'text-meta-font-size' => '@global-small-font-size',
            'text-small-font-size' => '@global-small-font-size',
            'text-large-font-size' => '@global-large-font-size',
            'dropcap-font-size' => '((@global-line-height * 3) * 1em)',
            'dropcap-margin-right' => '10px',
            'dropcap-color' => 'inherit',
            // Headings
            'base-heading-font-family' => 'inherit',
            'base-heading-font-weight' => 'normal',
            'base-heading-color' => 'inherit',
            'base-h1-color' => 'inherit',
            'base-h2-color' => 'inherit',
            'base-h3-color' => 'inherit',
            'base-h4-color' => 'inherit',
            'base-h5-color' => 'inherit',
            'base-h6-color' => 'inherit',
            'base-h1-font-size-m' => '2.625rem', // @global-2xlarge-font-size
            'base-h2-font-size-m' => '2rem',     // @global-xlarge-font-size
            'base-h3-font-size' => '1.5rem',
            'base-h4-font-size' => '1.25rem',
            'base-h5-font-size' => '16px',
            'base-h6-font-size' => '0.875rem',
            // UIkit Heading Sizes (Hero)
            'heading-small-font-size-m' => '3.25rem',
            'heading-medium-font-size-l' => '4rem',
            'heading-large-font-size-l' => '6rem',
            'heading-xlarge-font-size-l' => '8rem',
            'heading-2xlarge-font-size-l' => '11rem',
            // Heading Variants
            'heading-divider-border' => '@global-border',
            'heading-divider-border-width' => '~"calc(0.2px + 0.05em)"',
            'heading-bullet-border' => '@global-border',
            'heading-bullet-border-width' => '~"calc(5px + 0.1em)"',
            'heading-line-border' => '@global-border',
            'heading-line-border-width' => '~"calc(0.2px + 0.05em)"',
            // Blockquote
            'base-blockquote-font-size' => '@global-medium-font-size',
            'base-blockquote-font-style' => 'italic',
            'base-blockquote-font-family' => 'inherit',
            'base-blockquote-color' => 'inherit',
            // Divider
            'divider-icon-color' => '@global-border',
            // Font Fallbacks (nicht als LESS-Variablen generiert, nur für interne Verwendung)
            'font-fallback-sans-serif' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
            'font-fallback-serif' => '"Times New Roman", Times, serif',
            'font-fallback-monospace' => '"SF Mono", Monaco, "Cascadia Code", "Roboto Mono", Consolas, "Courier New", monospace',
            'font-fallback-cursive' => 'cursive'
        ];
    }

    public function getFields(): array
    {
        // Verfügbare Fonts dynamisch abrufen
        $availableFonts = $this->fontManager->getAllAvailableFonts();
        
        // Font-Optionen dynamisch erstellen
        $fontOptions = [
            '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif' => self::t('opt_system_font_stack_recommended'),
            'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif' => 'Modern System UI'
        ];
        
        // Gruppierung nach Quelle
        $groupedFonts = [];
        foreach ($availableFonts as $font) {
            $source = $font['source'];
            if (!isset($groupedFonts[$source])) {
                $groupedFonts[$source] = [];
            }
            $groupedFonts[$source][] = $font;
        }
        
        // Google Fonts hinzufügen mit konfigurierbaren Fallbacks
        if (isset($groupedFonts['google'])) {
            foreach ($groupedFonts['google'] as $font) {
                $fontFamily = $font['family'];
                $category = $font['category'];
                
                // Fallback basierend auf Kategorie bestimmen
                $fallbackKey = match($category) {
                    'serif' => 'font-fallback-serif',
                    'sans-serif' => 'font-fallback-sans-serif', 
                    'monospace' => 'font-fallback-monospace',
                    'cursive' => 'font-fallback-cursive',
                    default => 'font-fallback-sans-serif'
                };
                
                // Standard-Fallback falls Konfiguration nicht verfügbar
                $defaultFallback = match($category) {
                    'serif' => ', "Times New Roman", Times, serif',
                    'sans-serif' => ', -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
                    'monospace' => ', "SF Mono", Monaco, Consolas, monospace', 
                    'cursive' => ', cursive',
                    default => ', sans-serif'
                };
                
                $fontValue = '"' . $fontFamily . '"' . $defaultFallback;
                $fontOptions[$fontValue] = self::t('opt_font_from_google', $fontFamily);
            }
        }
        
        // System Fonts hinzufügen
        if (isset($groupedFonts['system'])) {
            foreach ($groupedFonts['system'] as $font) {
                $fontFamily = $font['family'];
                $fallback = $font['category'] === 'serif' ? ', serif' : ', sans-serif';
                $fontValue = $fontFamily . $fallback;
                $fontOptions[$fontValue] = $fontFamily . ' (System)';
            }
        }
        
        // Zusätzliche beliebte Font-Stacks
        $fontOptions = array_merge($fontOptions, [
            // Serif Stacks  
            'Georgia, "Times New Roman", Times, serif' => 'Georgia Stack',
            '"Times New Roman", Times, serif' => 'Times Stack',
            
            // Monospace
            '"SF Mono", Monaco, "Cascadia Code", "Roboto Mono", Consolas, monospace' => 'Monospace Stack'
        ]);

        // Farboptionen für Headlines (UIkit Standardfarben + inherit)
        $colorOptions = $this->getColorOptions();

        return [
            // Global Typography
            'global-font-family' => [
                'label' => self::t('typography_global_font_family_label'),
                'type' => 'select',
                'default' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
                'options' => $fontOptions
            ],
            'base-body-font-weight' => [
                'label' => self::t('typography_global_font_weight_label'),
                'type' => 'select',
                'default' => 'normal',
                'options' => [
                    '300' => 'Light (300)',
                    'normal' => 'Normal (400)',
                    '500' => 'Medium (500)',
                    '600' => 'Semi-Bold (600)',
                    'bold' => 'Bold (700)'
                ]
            ],
            'global-font-size' => [
                'label' => self::t('typography_global_font_size_label'),
                'type' => 'text',
                'default' => '16px',
                'placeholder' => self::t('typography_global_font_size_placeholder')
            ],
            'global-line-height' => [
                'label' => self::t('typography_global_line_height_label'),
                'type' => 'text',
                'default' => '1.5',
                'placeholder' => self::t('typography_global_line_height_placeholder')
            ],
            
            // Headings
            'base-heading-font-family' => [
                'label' => self::t('typography_base_heading_font_family_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => array_merge([
                    'inherit' => self::t('opt_inherit_from_main_font')
                ], $fontOptions)
            ],
            'base-heading-font-weight' => [
                'label' => self::t('typography_base_heading_font_weight_label'),
                'type' => 'select',
                'default' => 'normal',
                'options' => [
                    '300' => 'Light (300)',
                    'normal' => 'Normal (400)',
                    '500' => 'Medium (500)',
                    '600' => 'Semi-Bold (600)',
                    'bold' => 'Bold (700)'
                ]
            ],
            'base-heading-color' => [
                'label' => self::t('typography_base_heading_color_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => $colorOptions
            ],
            'base-h1-color' => [
                'label' => self::t('typography_base_h1_color_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => $colorOptions
            ],
            'base-h2-color' => [
                'label' => self::t('typography_base_h2_color_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => $colorOptions
            ],
            'base-h3-color' => [
                'label' => self::t('typography_base_h3_color_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => $colorOptions
            ],
            'base-h4-color' => [
                'label' => self::t('typography_base_h4_color_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => $colorOptions
            ],
            'base-h5-color' => [
                'label' => self::t('typography_base_h5_color_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => $colorOptions
            ],
            'base-h6-color' => [
                'label' => self::t('typography_base_h6_color_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => $colorOptions
            ],
            'base-heading-text-transform' => [
                'label' => self::t('typography_base_heading_text_transform_label'),
                'type' => 'select',
                'default' => 'none',
                'options' => [
                    'none' => 'Normal',
                    'uppercase' => self::t('opt_uppercase_2'),
                    'lowercase' => self::t('opt_lowercase_2'),
                    'capitalize' => self::t('opt_capitalise_first_letter')
                ]
            ],
            
            // Base Heading Sizes
            'base-h1-font-size-m' => [
                'label' => self::t('typography_base_h1_font_size_m_label'),
                'help' => self::t('typography_base_h1_font_size_m_help'),
                'type' => 'text',
                'default' => '2.625rem',
                'placeholder' => self::t('typography_base_h1_font_size_m_placeholder')
            ],
            'base-h1-line-height' => [
                'label' => self::t('typography_base_h_line_height_label', 'H1'),
                'type' => 'text',
                'default' => '',
                'placeholder' => self::t('var_uikit_default', '1.2')
            ],
            'base-h2-font-size-m' => [
                'label' => self::t('typography_base_h2_font_size_m_label'),
                'help' => self::t('typography_base_h1_font_size_m_help'),
                'type' => 'text',
                'default' => '2rem',
                'placeholder' => self::t('typography_base_h2_font_size_m_placeholder')
            ],
            'base-h2-line-height' => [
                'label' => self::t('typography_base_h_line_height_label', 'H2'),
                'type' => 'text',
                'default' => '',
                'placeholder' => self::t('var_uikit_default', '1.3')
            ],
            'base-h3-font-size' => [
                'label' => self::t('typography_base_h3_font_size_label'),
                'type' => 'text',
                'default' => '1.5rem',
                'placeholder' => self::t('typography_base_h3_font_size_placeholder')
            ],
            'base-h3-line-height' => [
                'label' => self::t('typography_base_h_line_height_label', 'H3'),
                'type' => 'text',
                'default' => '',
                'placeholder' => self::t('var_uikit_default', '1.4')
            ],
            'base-h4-font-size' => [
                'label' => self::t('typography_base_h4_font_size_label'),
                'type' => 'text',
                'default' => '1.25rem',
                'placeholder' => self::t('typography_base_h4_font_size_placeholder')
            ],
            'base-h4-line-height' => [
                'label' => self::t('typography_base_h_line_height_label', 'H4'),
                'type' => 'text',
                'default' => '',
                'placeholder' => self::t('var_uikit_default', '1.4')
            ],
            'base-h5-font-size' => [
                'label' => self::t('typography_base_h5_font_size_label'),
                'type' => 'text',
                'default' => '16px',
                'placeholder' => '16px'
            ],
            'base-h5-line-height' => [
                'label' => self::t('typography_base_h_line_height_label', 'H5'),
                'type' => 'text',
                'default' => '',
                'placeholder' => self::t('var_uikit_default', '1.4')
            ],
            'base-h6-font-size' => [
                'label' => self::t('typography_base_h6_font_size_label'),
                'type' => 'text',
                'default' => '0.875rem',
                'placeholder' => '0.875rem'
            ],
            'base-h6-line-height' => [
                'label' => self::t('typography_base_h_line_height_label', 'H6'),
                'type' => 'text',
                'default' => '',
                'placeholder' => self::t('var_uikit_default', '1.4')
            ],
            
            // UIkit Heading Sizes
            'heading-small-font-size-m' => [
                'label' => 'Heading Small (.uk-heading-small)',
                'help' => self::t('typography_heading_small_font_size_m_help'),
                'type' => 'text',
                'default' => '3.25rem',
                'placeholder' => '3.25rem'
            ],
            'heading-medium-font-size-l' => [
                'label' => 'Heading Medium (.uk-heading-medium)',
                'help' => self::t('typography_heading_medium_font_size_l_help'),
                'type' => 'text',
                'default' => '4rem',
                'placeholder' => '4rem'
            ],
            'heading-large-font-size-l' => [
                'label' => 'Heading Large (.uk-heading-large)',
                'help' => self::t('typography_heading_medium_font_size_l_help'),
                'type' => 'text',
                'default' => '6rem',
                'placeholder' => '6rem'
            ],
            'heading-xlarge-font-size-l' => [
                'label' => 'Heading XLarge (.uk-heading-xlarge)',
                'help' => self::t('typography_heading_medium_font_size_l_help'),
                'type' => 'text',
                'default' => '8rem',
                'placeholder' => '8rem'
            ],
            'heading-2xlarge-font-size-l' => [
                'label' => 'Heading 2XLarge (.uk-heading-2xlarge)',
                'help' => self::t('typography_heading_medium_font_size_l_help'),
                'type' => 'text',
                'default' => '11rem',
                'placeholder' => '11rem'
            ],
            
            // Font Sizes
            'global-small-font-size' => [
                'label' => self::t('typography_global_small_font_size_label'),
                'type' => 'text',
                'default' => '0.875rem',
                'placeholder' => '0.875rem (14px)'
            ],
            'global-medium-font-size' => [
                'label' => self::t('typography_global_medium_font_size_label'),
                'type' => 'text',
                'default' => '1.25rem',
                'placeholder' => '1.25rem (20px)'
            ],
            'global-large-font-size' => [
                'label' => self::t('typography_global_large_font_size_label'),
                'type' => 'text',
                'default' => '1.5rem',
                'placeholder' => '1.5rem (24px)'
            ],
            'global-xlarge-font-size' => [
                'label' => self::t('typography_global_xlarge_font_size_label'),
                'type' => 'text',
                'default' => '2rem',
                'placeholder' => '2rem (32px)'
            ],
            'global-2xlarge-font-size' => [
                'label' => self::t('typography_global_2xlarge_font_size_label'),
                'type' => 'text',
                'default' => '2.625rem',
                'placeholder' => '2.625rem (42px)'
            ],
            
            // Text Utility Classes
            'text-lead-font-size' => [
                'label' => self::t('typography_text_lead_font_size_label'),
                'type' => 'text',
                'default' => '@global-large-font-size',
                'placeholder' => self::t('typography_text_lead_font_size_placeholder')
            ],
            'text-lead-color' => [
                'label' => self::t('typography_text_lead_color_label'),
                'type' => 'select',
                'default' => '@global-emphasis-color',
                'options' => array_merge(
                    ['@global-emphasis-color' => self::t('opt_emphasis_default'), '@global-color' => 'Text', '@global-muted-color' => 'Muted'],
                    $colorOptions
                )
            ],
            'text-meta-font-size' => [
                'label' => self::t('typography_text_meta_font_size_label'),
                'type' => 'text',
                'default' => '@global-small-font-size',
                'placeholder' => self::t('typography_text_meta_font_size_placeholder')
            ],
            'text-small-font-size' => [
                'label' => self::t('typography_text_small_font_size_label'),
                'type' => 'text',
                'default' => '@global-small-font-size',
                'placeholder' => self::t('typography_text_meta_font_size_placeholder')
            ],
            'text-large-font-size' => [
                'label' => self::t('typography_text_large_font_size_label'),
                'type' => 'text',
                'default' => '@global-large-font-size',
                'placeholder' => self::t('typography_text_lead_font_size_placeholder')
            ],
            'dropcap-font-size' => [
                'label' => self::t('typography_dropcap_font_size_label'),
                'type' => 'text',
                'default' => '((@global-line-height * 3) * 1em)',
                'placeholder' => self::t('typography_dropcap_font_size_placeholder')
            ],
            'dropcap-margin-right' => [
                'label' => self::t('typography_dropcap_margin_right_label'),
                'type' => 'text',
                'default' => '10px',
                'placeholder' => '10px'
            ],
            'dropcap-color' => [
                'label' => self::t('typography_dropcap_color_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => $colorOptions
            ],
            
            // Heading Variants
            'heading-divider-border' => [
                'label' => self::t('typography_heading_divider_border_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => array_merge(
                    ['@global-border' => self::t('opt_global_border_default')],
                    $colorOptions
                )
            ],
            'heading-divider-border-width' => [
                'label' => self::t('typography_heading_divider_border_width_label'),
                'type' => 'text',
                'default' => '~"calc(0.2px + 0.05em)"',
                'placeholder' => self::t('typography_heading_divider_border_width_placeholder')
            ],
            'heading-bullet-border' => [
                'label' => self::t('typography_heading_bullet_border_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => array_merge(
                    ['@global-border' => self::t('opt_global_border_default')],
                    $colorOptions
                )
            ],
            'heading-bullet-border-width' => [
                'label' => self::t('typography_heading_bullet_border_width_label'),
                'type' => 'text',
                'default' => '~"calc(5px + 0.1em)"',
                'placeholder' => self::t('typography_heading_bullet_border_width_placeholder')
            ],
            'heading-line-border' => [
                'label' => self::t('typography_heading_line_border_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => array_merge(
                    ['@global-border' => self::t('opt_global_border_default')],
                    $colorOptions
                )
            ],
            'heading-line-border-width' => [
                'label' => self::t('typography_heading_line_border_width_label'),
                'type' => 'text',
                'default' => '~"calc(0.2px + 0.05em)"',
                'placeholder' => self::t('typography_heading_divider_border_width_placeholder')
            ],
            
            // Blockquote
            'base-blockquote-font-size' => [
                'label' => self::t('typography_base_blockquote_font_size_label'),
                'type' => 'text',
                'default' => '@global-medium-font-size',
                'placeholder' => self::t('typography_base_blockquote_font_size_placeholder')
            ],
            'base-blockquote-font-style' => [
                'label' => self::t('typography_base_blockquote_font_style_label'),
                'type' => 'select',
                'default' => 'italic',
                'options' => [
                    'normal' => 'Normal',
                    'italic' => self::t('opt_italic')
                ]
            ],
            'base-blockquote-font-family' => [
                'label' => self::t('typography_base_blockquote_font_family_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => array_merge([
                    'inherit' => self::t('opt_inherit_from_main_font')
                ], $fontOptions)
            ],
            'base-blockquote-color' => [
                'label' => self::t('typography_base_blockquote_color_label'),
                'type' => 'select',
                'default' => 'inherit',
                'options' => array_merge([
                    'inherit' => self::t('opt_inherit_from_text_colour')
                ], $colorOptions)
            ],
            
            // Divider Icon
            'divider-icon-color' => [
                'label' => self::t('typography_divider_icon_color_label'),
                'type' => 'select',
                'default' => '@global-border',
                'options' => array_merge(
                    ['@global-border' => self::t('opt_global_border_default')],
                    $colorOptions
                )
            ],
            
            // Fallback-Konfiguration (nicht als LESS-Variablen, nur intern)
            'font-fallback-sans-serif' => [
                'label' => 'Sans-Serif Fallback',
                'type' => 'select',
                'default' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
                'options' => [
                    '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif' => 'Standard System Stack',
                    'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif' => 'Modern System UI',
                    '"Helvetica Neue", Helvetica, Arial, sans-serif' => 'Helvetica Stack',
                    '"Arial", "Helvetica Neue", Helvetica, sans-serif' => 'Arial Stack',
                    '"Segoe UI", Tahoma, Geneva, Verdana, sans-serif' => 'Windows Stack',
                    '"Ubuntu", "Liberation Sans", "DejaVu Sans", sans-serif' => 'Linux Stack',
                    'sans-serif' => self::t('opt_browser_default_only')
                ]
            ],
            'font-fallback-serif' => [
                'label' => 'Serif Fallback',
                'type' => 'select', 
                'default' => '"Times New Roman", Times, serif',
                'options' => [
                    '"Times New Roman", Times, serif' => 'Times Stack',
                    'Georgia, "Times New Roman", Times, serif' => 'Georgia Stack',
                    '"Book Antiqua", Palatino, "Palatino Linotype", serif' => 'Palatino Stack',
                    '"Baskerville", "Libre Baskerville", serif' => 'Baskerville Stack',
                    'serif' => self::t('opt_browser_default_only')
                ]
            ],
            'font-fallback-monospace' => [
                'label' => 'Monospace Fallback',
                'type' => 'select',
                'default' => '"SF Mono", Monaco, "Cascadia Code", "Roboto Mono", Consolas, "Courier New", monospace',
                'options' => [
                    '"SF Mono", Monaco, "Cascadia Code", "Roboto Mono", Consolas, "Courier New", monospace' => 'Modern Monospace Stack',
                    '"Consolas", "Monaco", "Lucida Console", monospace' => 'Classic Stack',
                    '"Courier New", Courier, monospace' => 'Courier Stack',
                    'monospace' => self::t('opt_browser_default_only')
                ]
            ],
            'font-fallback-cursive' => [
                'label' => 'Cursive Fallback',
                'type' => 'select',
                'default' => 'cursive',
                'options' => [
                    '"Apple Chancery", "Bradley Hand", "Brush Script MT", cursive' => self::t('opt_handwriting_stack'),
                    '"Brush Script MT", "Lucida Handwriting", cursive' => 'Script Stack',
                    'cursive' => self::t('opt_browser_default_only')
                ]
            ]
        ];
    }

    public function renderForm(array $values = []): string
    {
        $fields = $this->getFields();
        
        // Felder in Kategorien gruppieren
        $categories = [
            'basics' => [
                'label' => self::t('typography_basics_label'),
                'fields' => ['global-font-family', 'base-body-font-weight', 'global-font-size', 'global-line-height']
            ],
            'sizes' => [
                'label' => self::t('typography_sizes_label'),
                'fields' => [
                    'global-small-font-size', 'global-medium-font-size', 'global-large-font-size', 
                    'global-xlarge-font-size', 'global-2xlarge-font-size',
                    'heading-small-font-size-m', 'heading-medium-font-size-l', 'heading-large-font-size-l', 
                    'heading-xlarge-font-size-l', 'heading-2xlarge-font-size-l'
                ]
            ],
            'headings' => [
                'label' => self::t('typography_headings_label'),
                'fields' => [
                    'base-heading-font-family', 'base-heading-font-weight', 'base-heading-text-transform',
                    'base-heading-color', 
                    'base-h1-font-size-m', 'base-h1-color', 'base-h1-line-height', 
                    'base-h2-font-size-m', 'base-h2-color', 'base-h2-line-height', 
                    'base-h3-font-size', 'base-h3-color', 'base-h3-line-height', 
                    'base-h4-font-size', 'base-h4-color', 'base-h4-line-height', 
                    'base-h5-font-size', 'base-h5-color', 'base-h5-line-height', 
                    'base-h6-font-size', 'base-h6-color', 'base-h6-line-height'
                ]
            ],
            'heading-variants' => [
                'label' => self::t('typography_heading_variants_label'),
                'fields' => [
                    'heading-divider-border', 'heading-divider-border-width',
                    'heading-bullet-border', 'heading-bullet-border-width',
                    'heading-line-border', 'heading-line-border-width'
                ]
            ],
            'blockquote' => [
                'label' => 'Blockquote',
                'fields' => [
                    'base-blockquote-font-size', 'base-blockquote-font-style',
                    'base-blockquote-font-family', 'base-blockquote-color'
                ]
            ],
            'text-utilities' => [
                'label' => self::t('typography_text_utilities_label'),
                'fields' => [
                    'text-lead-font-size', 'text-lead-color', 'text-meta-font-size',
                    'text-small-font-size', 'text-large-font-size',
                    'dropcap-font-size', 'dropcap-margin-right', 'dropcap-color'
                ]
            ],
            'divider' => [
                'label' => 'Divider',
                'fields' => [
                    'divider-icon-color'
                ]
            ],
            'fallbacks' => [
                'label' => 'Font-Fallbacks',
                'fields' => [
                    'font-fallback-sans-serif', 'font-fallback-serif', 
                    'font-fallback-monospace', 'font-fallback-cursive'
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
                        // Font-Familie Felder bekommen eine Preview unterhalb
                        $isFontField = str_contains($fieldKey, 'font-family');
                        $input = $this->renderSelectInput($fieldKey, $field['options'], $value);
                        
                        // Preview-Element hinzufügen für Font-Felder
                        if ($isFontField) {
                            $previewId = 'font-preview-' . str_replace(['-', '_'], '', $fieldKey);
                            $input .= '<div id="' . $previewId . '" class="uk-margin-small-top uk-padding-small uk-background-muted uk-border-rounded" style="min-height: 60px; display: flex; align-items: center; justify-content: center;">';
                            $input .= '<span class="font-preview-text" style="font-size: 18px; transition: font-family 0.3s ease;">The quick brown fox jumps over the lazy dog</span>';
                            $input .= '</div>';
                            $input .= '<script>';
                            $input .= '(function() {';
                            $input .= '  const select = document.querySelector(\'select[name="' . $fieldKey . '"]\');';
                            $input .= '  const preview = document.getElementById(\'' . $previewId . '\').querySelector(\'.font-preview-text\');';
                            $input .= '  const systemFonts = [';
                            $input .= '    \'Arial\', \'Verdana\', \'Helvetica\', \'Tahoma\', \'Trebuchet MS\',';
                            $input .= '    \'Times New Roman\', \'Times\', \'Georgia\', \'Garamond\',';
                            $input .= '    \'Courier New\', \'Courier\', \'Monaco\', \'Consolas\',';
                            $input .= '    \'system-ui\', \'BlinkMacSystemFont\', \'-apple-system\', \'Segoe UI\',';
                            $input .= '    \'Roboto\', \'Ubuntu\', \'Cantarell\', \'Helvetica Neue\',';
                            $input .= '    \'Palatino\', \'Bookman\', \'Comic Sans MS\', \'Arial Black\', \'Impact\',';
                            $input .= '    \'sans-serif\', \'serif\', \'monospace\', \'cursive\', \'fantasy\'';
                            $input .= '  ];';
                            $input .= '  function extractFirstFont(fontFamily) {';
                            $input .= '    if (!fontFamily) return \'\';';
                            $input .= '    const cleaned = fontFamily.replace(/[\'\"]/g, \'\').trim();';
                            $input .= '    return cleaned.split(\',\')[0].trim();';
                            $input .= '  }';
                            $input .= '  function isSystemFont(fontName) {';
                            $input .= '    return systemFonts.some(sf => sf.toLowerCase() === fontName.toLowerCase());';
                            $input .= '  }';
                            $input .= '  function updatePreview() {';
                            $input .= '    const fullFont = select.value;';
                            $input .= '    const firstFont = extractFirstFont(fullFont);';
                            $input .= '    if (firstFont && firstFont !== \'inherit\') {';
                            $input .= '      preview.style.fontFamily = fullFont;';
                            $input .= '      if (!isSystemFont(firstFont)) {';
                            // NIE live fonts.googleapis.com kontaktieren - nur lokal bereits
                            // heruntergeladene Fonts (siehe GoogleFontsManager). Fehlt die lokale
                            // Datei, bleibt es beim Fallback-Stack.
                            $input .= '        const link = document.createElement(\'link\');';
                            $input .= '        link.rel = \'stylesheet\';';
                            $input .= '        link.href = ' . json_encode(\rex_url::addonAssets('uikit_theme_builder', 'fonts/')) . ' + firstFont.replace(/[^a-zA-Z0-9_-]/g, \'_\') + \'.css\';';
                            $input .= '        document.head.appendChild(link);';
                            $input .= '      }';
                            $input .= '    } else {';
                            $input .= '      preview.style.fontFamily = \'\';';
                            $input .= '    }';
                            $input .= '  }';
                            $input .= '  if (select) {';
                            $input .= '    select.addEventListener(\'change\', updatePreview);';
                            $input .= '    updatePreview();';
                            $input .= '  }';
                            $input .= '})();';
                            $input .= '</script>';
                        }
                        break;
                    case 'icon':
                        $input = $this->renderIconPicker($fieldKey, $value);
                        break;
                    case 'text':
                    default:
                        if (str_ends_with($fieldKey, 'font-size') || str_contains($fieldKey, 'font-size-')) {
                            // Schriftgröße: Regler, Wert, Einheit (freie Werte wie @global-large-font-size bleiben möglich)
                            $input = self::sizeField($fieldKey, (string) $value, ['min' => 8, 'max' => 96, 'units' => ['rem', 'px', 'em', '%'], 'placeholder' => (string) ($field['placeholder'] ?? '')]);
                        } elseif (str_ends_with($fieldKey, 'line-height')) {
                            // Zeilenhöhe ohne Einheit (Faktor der Schriftgröße)
                            $input = self::sizeField($fieldKey, (string) $value, ['min' => 0.8, 'max' => 3, 'step' => 0.05, 'units' => [''], 'placeholder' => (string) ($field['placeholder'] ?? '')]);
                        } else {
                            $attrs = [];
                            if (isset($field['placeholder'])) $attrs['placeholder'] = $field['placeholder'];
                            $input = $this->renderTextInput($fieldKey, $value, $attrs);
                        }
                        break;
                }
                
                $label = $field['label'];
                $help = $field['help'] ?? '';
                
                $output .= $this->renderFormRow($label, $input, $help);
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
            // Verwende den Wert aus dem Formular, oder den Default-Wert
            if (array_key_exists($key, $formData)) {
                // Wert ist im Formular vorhanden (kann auch leer sein)
                $value = $formData[$key];
                
                // Für Font-Size: px-Einheit hinzufügen wenn nur Zahl
                if ($key === 'global-font-size' && is_numeric($value)) {
                    $value = $value . 'px';
                }
                
                $processed[$key] = $value;
            } elseif (isset($defaults[$key])) {
                // Wenn nicht im Formular, nutze Default
                $processed[$key] = $defaults[$key];
            }
        }
        
        // reine Zahl = Pixel (1rem, 100% usw. bleiben unverändert)
        if (isset($processed['global-font-size']) && is_numeric($processed['global-font-size'])) {
            $processed['global-font-size'] .= 'px';
        }
        
        return $processed;
    }

    public function validateFormData(array $data): array
    {
        $errors = [];
        // Basic validation - kann erweitert werden
        return $errors;
    }

    public function generateLessVariables(array $data): array
    {
        $variables = [];
        
        // Fallback-Konfiguration extrahieren
        $fallbacks = [
            'sans-serif' => $data['font-fallback-sans-serif'] ?? '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
            'serif' => $data['font-fallback-serif'] ?? '"Times New Roman", Times, serif',
            'monospace' => $data['font-fallback-monospace'] ?? '"SF Mono", Monaco, "Cascadia Code", "Roboto Mono", Consolas, "Courier New", monospace',
            'cursive' => $data['font-fallback-cursive'] ?? 'cursive'
        ];
        
        foreach ($data as $key => $value) {
            // Font-Fallback Variablen überspringen - diese sind nur für interne Verwendung
            if (str_starts_with($key, 'font-fallback-')) {
                continue;
            }
            
            // Leere Werte überspringen, ABER 'inherit' durchlassen
            if (empty($value) && $value !== 'inherit' && $value !== '0') {
                continue;
            }
            
            // Keys bereits mit Hyphens - direkt verwenden
            $lessVar = $key;
            
            // Font-Family spezielle Behandlung
            if (str_contains($key, 'font-family')) {
                // Wenn der Wert Leerzeichen enthält aber keine Anführungszeichen, müssen wir sie hinzufügen
                // Beispiel: "Times New Roman" muss zu '"Times New Roman"' werden
                if (str_contains($value, ' ') && !str_contains($value, '"') && !str_contains($value, ',')) {
                    // Einzelner Font-Name mit Leerzeichen ohne Quotes
                    $value = '"' . $value . '"';
                }
                
                // Google Fonts mit konfigurierten Fallbacks erweitern (nur wenn keine Kommas vorhanden)
                if (str_contains($value, '"') && !str_contains($value, ',')) {
                    // Dies ist wahrscheinlich eine Google Font ohne Fallback
                    $value = $this->applyFallback($value, $fallbacks);
                }
                
                // Fallback für font-family ohne Quotes aber mit Komma (bereits vollständiger Stack)
                // z.B. "Times New Roman, serif" muss zu '"Times New Roman", serif' werden
                if (str_contains($value, ',') && !str_contains($value, '"')) {
                    $parts = array_map('trim', explode(',', $value));
                    $quotedParts = [];
                    foreach ($parts as $part) {
                        // Nur Parts mit Leerzeichen in Quotes setzen
                        if (str_contains($part, ' ')) {
                            $quotedParts[] = '"' . $part . '"';
                        } else {
                            $quotedParts[] = $part;
                        }
                    }
                    $value = implode(', ', $quotedParts);
                }
            }
            
            // WICHTIG: Werte die mit @ beginnen sind LESS-Variablen-Referenzen und müssen bleiben
            // "inherit" Werte NICHT überspringen - sie werden später via Hooks gesetzt
            
            $variables[$lessVar] = $value;
        }
        
        return $variables;
    }
    
    /**
     * Generiert Custom LESS Code für Heading-Farben und Styles
     */
    public function generateLess(array $data): string
    {
        $less = '';
        
        // Schrift, Gewicht, Großschreibung und Farbe der Überschriften setzt UIkit selbst über die Variablen
        // (@base-heading-font-family, -font-weight, -text-transform, -color in components/base.less). Früher stand hier
        // zusätzlich eine Regel mit !important für alle Überschriften – sie war doppelt und verhinderte Anpassungen über
        // Hooks (z. B. eine eigene Schrift für .uk-heading-small). Ergebnis ohne sie: gleiche Darstellung.

        // Individual Heading Colors
        $headingColors = [];
        foreach (['h1', 'h2', 'h3', 'h4', 'h5', 'h6'] as $heading) {
            $key = 'base-' . $heading . '-color';
            if (array_key_exists($key, $data) && $data[$key] !== 'inherit' && !empty($data[$key])) {
                $headingColors[$heading] = $data[$key];
            }
        }
        
        if (!empty($headingColors)) {
            // über die UIkit-Hooks (.hook-base-h1() …) statt eigener Regeln – gilt für h1 und .uk-h1 gleichermaßen
            $less .= "// Typography - Individual Heading Colors (UIkit-Hooks)\n";
            foreach ($headingColors as $heading => $color) {
                $less .= ".hook-base-{$heading}() { color: {$color}; }\n";
            }
            $less .= "\n";
        }
        
        // Dropcap Farbe via Hook - IMMER generieren wenn gesetzt
        if (array_key_exists('dropcap-color', $data) && !empty($data['dropcap-color'])) {
            $less .= "// Typography - Dropcap Color via Hook\n";
            $less .= ".hook-dropcap() { color: {$data['dropcap-color']}; }\n";
            $less .= "\n";
        }
        
        // Blockquote Styling via Hook
        $blockquoteHook = [];
        if (array_key_exists('base-blockquote-font-family', $data) && $data['base-blockquote-font-family'] !== 'inherit' && !empty($data['base-blockquote-font-family'])) {
            $blockquoteHook[] = "font-family: {$data['base-blockquote-font-family']};";
        }
        if (array_key_exists('base-blockquote-color', $data) && $data['base-blockquote-color'] !== 'inherit' && !empty($data['base-blockquote-color'])) {
            $blockquoteHook[] = "color: {$data['base-blockquote-color']};";
        }
        
        if (!empty($blockquoteHook)) {
            $less .= "// Typography - Blockquote Styling via Hook\n";
            $less .= ".hook-base-blockquote() {\n";
            $less .= "    " . implode("\n    ", $blockquoteHook) . "\n";
            $less .= "}\n\n";
        }
        
        
        return $less;
    }
    
    /**
     * Holt das SVG für ein Icon (UIkit oder Custom)
     */
    private function getIconSvgForDivider(string $iconName): ?string
    {
        // Versuche zuerst aus der Extended Icons Datei zu laden
        $extendedIconsFile = \rex_addon::get('uikit_theme_builder')->getAssetsPath('js/uikit-icons-extended.js');
        
        if (file_exists($extendedIconsFile)) {
            $content = file_get_contents($extendedIconsFile);
            
            // Icons extrahieren via Regex
            // Format: "icon-name": "<svg...>",
            // Das Pattern muss auch escaped Quotes (\") im String matchen
            // Wir matchen alles zwischen den Quotes, auch über Zeilen hinweg
            $pattern = '/"' . preg_quote($iconName, '/') . '":\s*"((?:[^"\\\\]|\\\\.)*)"/s';
            if (preg_match($pattern, $content, $match)) {
                // Decode escaped characters (wie \", \\, etc.)
                $svg = stripcslashes($match[1]);
                return $svg;
            }
        }
        
        // Fallback: Custom Icon Manager
        $customManager = new \UikitThemeBuilder\CustomIconManager();
        $customIcons = $customManager->getCustomIcons();
        
        foreach ($customIcons as $icon) {
            if ($icon['full_name'] === $iconName) {
                return $icon['svg_content'];
            }
        }
        
        return null;
    }
    
    /**
     * Gibt verfügbare Farboptionen für Headlines zurück
     */
    private function getColorOptions(): array
    {
        $colorOptions = [
            'inherit' => self::t('opt_inherit_default_color')
        ];

        // UIkit Standardfarben als LESS-Variablen-Referenzen
        $colorOptions['@global-primary-background'] = 'Primary';
        $colorOptions['@global-secondary-background'] = 'Secondary';
        $colorOptions['@global-emphasis-color'] = self::t('opt_emphasis_default');
        $colorOptions['@global-color'] = 'Text';
        $colorOptions['@global-muted-color'] = 'Muted';
        $colorOptions['@global-danger-background'] = 'Danger/Error';
        $colorOptions['@global-success-background'] = 'Success';
        $colorOptions['@global-warning-background'] = 'Warning';

        return $colorOptions;
    }

    /**
     * Fallback zu Font-Familie hinzufügen basierend auf Kategorie
     */
    private function applyFallback(string $fontFamily, array $fallbacks): string
    {
        // Bereits vollständige Font-Stack? Dann nicht ändern
        if (str_contains($fontFamily, ',')) {
            return $fontFamily;
        }
        
        // Google Font Category bestimmen
        $availableFonts = $this->fontManager->getAllAvailableFonts();
        $cleanFontName = trim($fontFamily, '"');
        
        foreach ($availableFonts as $font) {
            if ($font['family'] === $cleanFontName && $font['source'] === 'google') {
                $category = $font['category'] ?? 'sans-serif';
                $fallback = $fallbacks[$category] ?? $fallbacks['sans-serif'];
                return $fontFamily . ', ' . $fallback;
            }
        }
        
        // Fallback für unbekannte Fonts
        return $fontFamily . ', ' . $fallbacks['sans-serif'];
    }
}