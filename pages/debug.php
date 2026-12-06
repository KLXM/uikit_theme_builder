<?php
/**
 * Debug-Seite für UIkit Theme Builder
 * Zeigt Theme-Daten, flattened Data und generierte LESS-Variablen
 */

$manager = new \UikitThemeBuilder\UikitThemeBuilderManager();

// Aktuelles Theme laden
$activeTheme = \UikitThemeBuilder\UikitThemeBuilderManager::getActiveTheme();
$themeData = null;
$themeName = rex_request('theme', 'string', $activeTheme);

if ($themeName) {
    $loadedTheme = $manager->loadTheme($themeName);
    if ($loadedTheme && isset($loadedTheme['data'])) {
        $themeData = $loadedTheme['data'];
    }
}

// Alle verfügbaren Themes für Dropdown
$allThemes = $manager->listThemes();

$addon = rex_addon::get('uikit_theme_builder');

// Seiten-Stile und -Skript direkt ausgeben (der Seitenkopf ist bereits ausgegeben); das Skript schickt die Theme-Auswahl ab
$utbAsset = static function (string $file) use ($addon): string {
    $path = $addon->getAssetsPath($file);
    return $addon->getAssetsUrl($file) . (is_file($path) ? '?v=' . filemtime($path) : '');
};
echo '<link rel="stylesheet" href="' . rex_escape($utbAsset('css/backend-pages.css')) . '">';
echo '<script src="' . rex_escape($utbAsset('js/page-debug.js')) . '" nonce="' . rex_response::getNonce() . '"></script>';

// Theme-Auswahl
$content = '<div class="rex-form">';
$content .= '<form method="get" class="utb-debug-select">';
$content .= '<input type="hidden" name="page" value="uikit_theme_builder/debug" />';
$content .= '<div class="form-group">';
$content .= '<label class="control-label" for="utb-debug-theme">' . $addon->i18n('debug_select_theme') . '</label>';
$content .= '<select name="theme" id="utb-debug-theme" class="form-control" data-utb-autosubmit="1">';
$content .= '<option value="">-- ' . $addon->i18n('debug_choose_theme') . ' --</option>';
foreach ($allThemes as $name => $info) {
    $selected = ($name === $themeName) ? ' selected' : '';
    $content .= '<option value="' . htmlspecialchars($name) . '"' . $selected . '>' . htmlspecialchars($name) . '</option>';
}
$content .= '</select>';
$content .= '</div>';
$content .= '<noscript><button type="submit" class="btn btn-default">' . $addon->i18n('debug_show') . '</button></noscript>';
$content .= '</form>';
$content .= '</div>';

if ($themeData) {
    // Theme Data Structure
    $content .= '<h3>' . $addon->i18n('debug_data_structure') . '</h3>';
    $content .= '<pre class="utb-debug-pre">';
    $content .= htmlspecialchars(print_r($themeData, true));
    $content .= '</pre>';
    
    // Flattened Data (simulieren was der Manager tun würde)
    $content .= '<h3>' . $addon->i18n('debug_flattened') . '</h3>';
    $content .= '<p class="text-muted">' . $addon->i18n('debug_flattened_help') . '</p>';
    
    // Widgets laden und deren generateLessVariables verwenden
    $widgets = [
        'colors' => new \UikitThemeBuilder\Widget\ColorsWidget(),
        'typography' => new \UikitThemeBuilder\Widget\TypographyWidget(),
        'breakpoints' => new \UikitThemeBuilder\Widget\BreakpointsWidget(),
        'borders' => new \UikitThemeBuilder\Widget\BorderWidget(),
        'shadows' => new \UikitThemeBuilder\Widget\ShadowWidget(),
        'container' => new \UikitThemeBuilder\Widget\ContainerWidget(),
        'navbar' => new \UikitThemeBuilder\Widget\NavbarWidget(),
        'components' => new \UikitThemeBuilder\Widget\ComponentsWidget(),
        'component_selection' => new \UikitThemeBuilder\Widget\ComponentSelectionWidget(),
        'style_sets' => new \UikitThemeBuilder\Widget\StyleSetSelectionWidget(),
    ];
    
    $allVariables = [];
    foreach ($widgets as $widgetKey => $widget) {
        if (isset($themeData[$widgetKey])) {
            $widgetVars = $widget->generateLessVariables($themeData[$widgetKey]);
            $allVariables[$widgetKey] = $widgetVars;
        }
    }
    
    $content .= '<pre class="utb-debug-pre">';
    $content .= htmlspecialchars(print_r($allVariables, true));
    $content .= '</pre>';
    
    // Generierte LESS-Variablen
    $content .= '<h3>' . $addon->i18n('debug_less_vars') . '</h3>';
    $content .= '<p class="text-muted">' . $addon->i18n('debug_less_vars_help') . '</p>';
    
    $lessOutput = "// UIkit Theme Builder - Generated Variables\n";
    $lessOutput .= "// Theme: {$themeName}\n";
    $lessOutput .= "// Generated at: " . date('Y-m-d H:i:s') . "\n\n";
    
    // Variablen nach Kategorien gruppiert ausgeben
    foreach ($allVariables as $widgetKey => $variables) {
        if (!empty($variables)) {
            $lessOutput .= "// " . ucfirst($widgetKey) . " Widget\n";
            foreach ($variables as $varName => $value) {
                $lessOutput .= "@{$varName}: {$value};\n";
            }
            $lessOutput .= "\n";
        }
    }
    
    $content .= '<pre class="utb-debug-pre utb-debug-pre--code">';
    $content .= htmlspecialchars($lessOutput);
    $content .= '</pre>';
    
    // Typography Widget Debug - speziell für Überschriften
    $content .= '<h3>' . $addon->i18n('debug_typo_title') . '</h3>';
    $content .= '<p class="text-muted">' . $addon->i18n('debug_typo_help') . '</p>';
    
    if (isset($themeData['typography'])) {
        $typoData = $themeData['typography'];
        
        // Wichtige Überschriften-Felder hervorheben
        $headingFields = [
            'base-heading-font-family',
            'base-heading-font-weight',
            'base-heading-text-transform',
            'base-heading-color',
        ];
        
        $content .= '<div class="table-responsive"><table class="table table-striped table-hover">';
        $content .= '<thead><tr><th>' . $addon->i18n('debug_field') . '</th><th>' . $addon->i18n('debug_value') . '</th><th>' . $addon->i18n('debug_status') . '</th></tr></thead><tbody>';
        
        foreach ($headingFields as $field) {
            $value = $typoData[$field] ?? null;
            $status = '';
            
            if ($value === null) {
                $status = '<span class="label label-danger">' . $addon->i18n('debug_not_set') . '</span>';
            } elseif ($value === 'inherit' || empty($value)) {
                $status = '<span class="label label-warning">' . $addon->i18n('debug_inherit_empty') . '</span>';
            } else {
                $status = '<span class="label label-success">' . $addon->i18n('debug_set') . '</span>';
            }
            
            $content .= '<tr>';
            $content .= '<td><code>' . htmlspecialchars($field) . '</code></td>';
            $content .= '<td><code>' . htmlspecialchars(var_export($value, true)) . '</code></td>';
            $content .= '<td>' . $status . '</td>';
            $content .= '</tr>';
        }
        
        $content .= '</tbody></table></div>';
        
        // Test: generateLess() direkt aufrufen
        $typoWidget = new \UikitThemeBuilder\Widget\TypographyWidget();
        $generatedLess = $typoWidget->generateLess($typoData);
        
        $content .= '<h4>' . $addon->i18n('debug_typo_less') . '</h4>';
        if (!empty($generatedLess)) {
            $content .= '<pre class="utb-debug-pre utb-debug-pre--code">';
            $content .= htmlspecialchars($generatedLess);
            $content .= '</pre>';
        } else {
            $content .= '<div class="alert alert-danger">' . $addon->i18n('debug_typo_no_output') . '</div>';
        }
    } else {
        $content .= '<div class="alert alert-danger">' . $addon->i18n('debug_typo_no_data') . '</div>';
    }
    
    // Custom LESS (Hooks) anzeigen
    $content .= '<h3>' . $addon->i18n('debug_custom_less') . '</h3>';
    $content .= '<p class="text-muted">' . $addon->i18n('debug_custom_less_help') . '</p>';
    
    $customLess = $manager->generateCustomLess($themeData);
    
    if (!empty($customLess)) {
        $content .= '<pre class="utb-debug-pre utb-debug-pre--code">';
        $content .= htmlspecialchars($customLess);
        $content .= '</pre>';
    } else {
        $content .= '<div class="alert alert-warning">' . $addon->i18n('debug_custom_less_empty') . '</div>';
    }
    
    // Temp LESS-Datei Vorschau (wie sie kompiliert wird)
    $content .= '<h3>' . $addon->i18n('debug_full_less') . '</h3>';
    $content .= '<p class="text-muted">' . $addon->i18n('debug_full_less_help') . '</p>';
    
    // Simuliere createTempLessFile
    $uikitLessPath = rex_path::addon('uikit_theme_builder', 'sources/uikit/less');
    $tempLessPreview = "// UIkit Theme Builder - Generated Theme\n";
    $tempLessPreview .= "// Theme: {$themeName}\n";
    $tempLessPreview .= "// Generated at: " . date('Y-m-d H:i:s') . "\n\n";
    $tempLessPreview .= "// Step 1: Import UIkit Core + Theme\n";
    $tempLessPreview .= '@import "' . $uikitLessPath . '/components/_import.less";' . "\n";
    $tempLessPreview .= '@import "' . $uikitLessPath . '/theme/_import.less";' . "\n\n";
    $tempLessPreview .= "// Step 2: Override Variables with Theme Settings\n";
    $tempLessPreview .= "// In Less, variables defined later take precedence\n";
    $tempLessPreview .= $lessOutput . "\n\n";
    $tempLessPreview .= "// Step 3: Import Extra Styles\n";
    $tempLessPreview .= '@import "' . rex_path::addon('uikit_theme_builder', 'sources/extra.less') . '";' . "\n\n";
    $tempLessPreview .= "// Step 4: Custom CSS Rules (Override UIkit)\n";
    $tempLessPreview .= "// These CSS rules override UIkit's default styles\n";
    if (!empty($customLess)) {
        $tempLessPreview .= $customLess . "\n";
    }
    
    $content .= '<pre class="utb-debug-pre utb-debug-pre--code utb-debug-pre--scroll">';
    $content .= htmlspecialchars($tempLessPreview);
    $content .= '</pre>';
    
    // Potenzielle Probleme erkennen
    $content .= '<h3>' . $addon->i18n('debug_analysis') . '</h3>';
    
    $issues = [];
    
    // Prüfe auf Variablen mit Unterstrichen (sollten nicht mehr vorkommen)
    foreach ($allVariables as $widgetKey => $variables) {
        foreach ($variables as $varName => $value) {
            if (strpos($varName, '_') !== false) {
                $issues[] = $addon->i18n('debug_issue_underscore', '<code>@' . $varName . '</code>', $widgetKey);
            }
        }
    }
    
    // Prüfe auf font-fallback Variablen (sollten nicht als LESS-Variablen auftauchen)
    foreach ($allVariables as $widgetKey => $variables) {
        foreach ($variables as $varName => $value) {
            if (strpos($varName, 'font-fallback') !== false) {
                $issues[] = $addon->i18n('debug_issue_fallback', '<code>@' . $varName . '</code>');
            }
        }
    }
    
    // Prüfe Typography Widget spezifisch
    if (isset($themeData['typography'])) {
        $typographyData = $themeData['typography'];
        if (isset($typographyData['font_fallback_sans_serif'])) {
            $issues[] = $addon->i18n('debug_issue_old_fallback');
        }
        if (isset($typographyData['font-fallback-sans-serif'])) {
            // Prüfe ob diese in den generierten Variablen ist
            if (isset($allVariables['typography']['font-fallback-sans-serif'])) {
                $issues[] = $addon->i18n('debug_issue_fallback_generated');
            } else {
                $issues[] = $addon->i18n('debug_ok_fallback_internal');
            }
        }
    }
    
    // Prüfe Shadow Widget
    if (isset($themeData['shadows'])) {
        $shadowData = $themeData['shadows'];
        if (isset($shadowData['box_shadow_small'])) {
            $issues[] = $addon->i18n('debug_issue_old_shadow');
        }
        if (isset($shadowData['global-small-box-shadow'])) {
            if (isset($allVariables['shadows']['global-small-box-shadow'])) {
                $issues[] = $addon->i18n('debug_ok_shadow');
            }
        }
    }
    
    if (empty($issues)) {
        $content .= '<div class="alert alert-success">';
        $content .= $addon->i18n('debug_no_issues');
        $content .= '</div>';
    } else {
        $content .= '<div class="alert alert-info">';
        $content .= '<strong>' . $addon->i18n('debug_results') . '</strong>';
        $content .= '<ul>';
        foreach ($issues as $issue) {
            $content .= '<li>' . $issue . '</li>';
        }
        $content .= '</ul>';
        $content .= '</div>';
    }
    
    // Vergleich mit UIkit Variablen
    $content .= '<h3>' . $addon->i18n('debug_reference') . '</h3>';
    $content .= '<p class="text-muted">' . $addon->i18n('debug_reference_help') . '</p>';
    
    $uikitVars = [
        $addon->i18n('debug_ref_colors') => [
            '@global-color', '@global-emphasis-color', '@global-muted-color',
            '@global-link-color', '@global-link-hover-color',
            '@global-primary-background', '@global-secondary-background',
            '@global-success-background', '@global-warning-background', '@global-danger-background'
        ],
        $addon->i18n('debug_ref_typography') => [
            '@global-font-family', '@global-font-size', '@global-line-height',
            '@global-small-font-size', '@global-medium-font-size', '@global-large-font-size',
            '@global-xlarge-font-size', '@global-2xlarge-font-size',
            '@base-heading-font-family', '@base-heading-font-weight', '@base-heading-color',
            '@text-lead-font-size', '@text-lead-color', '@text-meta-font-size'
        ],
        $addon->i18n('debug_ref_shadows') => [
            '@global-small-box-shadow', '@global-medium-box-shadow',
            '@global-large-box-shadow', '@global-xlarge-box-shadow'
        ],
        $addon->i18n('debug_ref_breakpoints') => [
            '@breakpoint-small', '@breakpoint-medium', '@breakpoint-large', '@breakpoint-xlarge'
        ]
    ];
    
    $content .= '<div class="row">';
    foreach ($uikitVars as $category => $vars) {
        $content .= '<div class="col-md-6">';
        $content .= '<h4>' . rex_escape($category) . '</h4>';
        $content .= '<ul class="utb-debug-varlist">';
        foreach ($vars as $var) {
            // Prüfe ob diese Variable in unseren generierten Variablen ist
            $varName = substr($var, 1); // @ entfernen
            $found = false;
            foreach ($allVariables as $widgetVars) {
                if (isset($widgetVars[$varName])) {
                    $found = true;
                    break;
                }
            }
            $badge = $found ? '<span class="label label-success">' . $addon->i18n('debug_set') . '</span>' : '<span class="label label-default">' . $addon->i18n('debug_default') . '</span>';
            $content .= '<li><code>' . $var . '</code> ' . $badge . '</li>';
        }
        $content .= '</ul>';
        $content .= '</div>';
    }
    $content .= '</div>';
    
} else {
    $content .= '<div class="alert alert-warning">';
    $content .= $addon->i18n('debug_no_theme');
    $content .= '</div>';
}

// Fragment ausgeben
$fragment = new rex_fragment();
$fragment->setVar('class', 'info', false);
$fragment->setVar('title', $addon->i18n('debug_title'), false);
$fragment->setVar('body', $content, false);
echo $fragment->parse('core/page/section.php');
