<?php

/**
 * UIkit Theme Builder - Themes Overview
 */

// Seiten-Stile (hell/dunkel, mobil) – direkt eingebunden, da der Seitenkopf bereits ausgegeben ist
$utbPageCss = rex_path::addonAssets('uikit_theme_builder', 'css/backend-pages.css');
echo '<link rel="stylesheet" href="' . rex_url::addonAssets('uikit_theme_builder', 'css/backend-pages.css') . (is_file($utbPageCss) ? '?v=' . filemtime($utbPageCss) : '') . '">';

// CSRF-Schutz für Löschen und Kompilieren (Links tragen den Token)
$themeActionToken = rex_csrf_token::factory('uikit-theme-actions');

$func = rex_request('func', 'string');
$themeManager = new UikitThemeBuilder\UikitThemeBuilderManager();
$previewThemeFromRequest = rex_request('preview_theme', 'string', '');

$quickstartFontsManager = new \UikitThemeBuilder\GoogleFontsManager();
$quickstartAvailableFonts = $quickstartFontsManager->getAllAvailableFonts();

$quickstartFontMap = [];
$quickstartGoogleFonts = [];
$quickstartSystemFonts = [];

foreach ($quickstartAvailableFonts as $font) {
    $family = trim((string) ($font['family'] ?? ''));
    if ('' === $family) {
        continue;
    }

    $category = (string) ($font['category'] ?? 'sans-serif');
    $source = (string) ($font['source'] ?? 'system');

    $quickstartFontMap[$family] = [
        'category' => $category,
        'source' => $source,
    ];

    if ('google' === $source) {
        $quickstartGoogleFonts[$family] = [
            'family' => $family,
            'category' => $category,
            'source' => $source,
        ];
    } else {
        $quickstartSystemFonts[$family] = [
            'family' => $family,
            'category' => $category,
            'source' => $source,
        ];
    }
}

ksort($quickstartGoogleFonts);
ksort($quickstartSystemFonts);

$pickPreferredFont = static function (array $preferredFamilies, array $fontMap, string $fallback): string {
    foreach ($preferredFamilies as $family) {
        if (isset($fontMap[$family])) {
            return $family;
        }
    }

    return $fallback;
};

$firstAvailableFont = '';
if ([] !== $quickstartGoogleFonts) {
    $firstAvailableFont = (string) array_key_first($quickstartGoogleFonts);
} elseif ([] !== $quickstartSystemFonts) {
    $firstAvailableFont = (string) array_key_first($quickstartSystemFonts);
}

if ('' === $firstAvailableFont) {
    $firstAvailableFont = 'Arial';
    $quickstartFontMap[$firstAvailableFont] = [
        'category' => 'sans-serif',
        'source' => 'system',
    ];
    $quickstartSystemFonts[$firstAvailableFont] = [
        'family' => $firstAvailableFont,
        'category' => 'sans-serif',
        'source' => 'system',
    ];
}

$defaultBodyFont = $pickPreferredFont(['Roboto', 'Open Sans', 'Lato', 'Arial', 'Helvetica'], $quickstartFontMap, $firstAvailableFont);
$defaultHeadingFont = $pickPreferredFont(['Playfair Display', 'Merriweather', 'Lora', 'PT Serif', 'Georgia', 'Times New Roman'], $quickstartFontMap, $defaultBodyFont);

$fontPresetValues = [
    'modern' => [
        'body' => $defaultBodyFont,
        'heading' => $defaultHeadingFont,
    ],
    'editorial' => [
        'body' => $pickPreferredFont(['Source Sans Pro', 'Lato', 'Open Sans', 'Arial'], $quickstartFontMap, $defaultBodyFont),
        'heading' => $pickPreferredFont(['Merriweather', 'Lora', 'PT Serif', 'Georgia'], $quickstartFontMap, $defaultHeadingFont),
    ],
    'friendly' => [
        'body' => $pickPreferredFont(['Nunito', 'Poppins', 'Verdana', 'Trebuchet MS'], $quickstartFontMap, $defaultBodyFont),
        'heading' => $pickPreferredFont(['Montserrat', 'Poppins', 'Arial Black', $defaultHeadingFont], $quickstartFontMap, $defaultHeadingFont),
    ],
];

$renderFontOptions = static function (array $googleFonts, array $systemFonts, string $selected): string {
    $html = '';

    if ([] !== $googleFonts) {
        $html .= '<optgroup label="' . rex_i18n::msg('uikit_theme_builder_themes_qs_fonts_downloaded') . '">';
        foreach ($googleFonts as $font) {
            $family = (string) $font['family'];
            $label = $family . ' (Google)';
            $isSelected = $family === $selected ? ' selected' : '';
            $html .= '<option value="' . rex_escape($family) . '"' . $isSelected . '>' . rex_escape($label) . '</option>';
        }
        $html .= '</optgroup>';
    }

    if ([] !== $systemFonts) {
        $html .= '<optgroup label="' . rex_i18n::msg('uikit_theme_builder_themes_qs_fonts_system') . '">';
        foreach ($systemFonts as $font) {
            $family = (string) $font['family'];
            $label = $family . ' (System)';
            $isSelected = $family === $selected ? ' selected' : '';
            $html .= '<option value="' . rex_escape($family) . '"' . $isSelected . '>' . rex_escape($label) . '</option>';
        }
        $html .= '</optgroup>';
    }

    return $html;
};

$quickstartBodyFontOptionsHtml = $renderFontOptions($quickstartGoogleFonts, $quickstartSystemFonts, $defaultBodyFont);
$quickstartHeadingFontOptionsHtml = $renderFontOptions($quickstartGoogleFonts, $quickstartSystemFonts, $defaultHeadingFont);

$quickstartCreatedTheme = rex_request('quickstart_created', 'string', '');
if ('' !== $quickstartCreatedTheme) {
    echo rex_view::success(rex_i18n::msg('uikit_theme_builder_themes_qs_created', $quickstartCreatedTheme));
}

// Theme Quickstart (Einsteiger-Flow)
if ($func === 'quickstart' && rex_request::post('quickstart_create', 'bool') && rex_csrf_token::factory('uikit-theme-quickstart')->isValid()) {
    $themeKeyInput = rex_request::post('qs_theme_key', 'string', '');
    $themeTitle = trim(rex_request::post('qs_theme_title', 'string', ''));
    $palettePresetKey = rex_request::post('qs_palette_preset', 'string', 'ocean');
    $fontPresetKey = rex_request::post('qs_font_preset', 'string', 'modern');
    $primaryColorInput = trim(rex_request::post('qs_color_primary', 'string', '#1e87f0'));
    $secondaryColorInput = trim(rex_request::post('qs_color_secondary', 'string', '#324050'));
    $accentColorInput = trim(rex_request::post('qs_color_accent', 'string', '#1e87f0'));
    $bodyFontInput = trim(rex_request::post('qs_font_body', 'string', $defaultBodyFont));
    $headingFontInput = trim(rex_request::post('qs_font_heading', 'string', $defaultHeadingFont));
    $openMode = rex_request::post('qs_open_mode', 'string', 'details');

    $sanitizeHexColor = static function (string $color, string $fallback): string {
        $color = trim($color);
        if (1 === preg_match('/^#[0-9a-fA-F]{6}$/', $color)) {
            return strtolower($color);
        }

        return $fallback;
    };

    $sanitizeFontFamily = static function (string $font, string $fallback, array $availableFontMap): string {
        $font = trim($font);
        $font = preg_replace('/[^a-zA-Z0-9\s\-]/', '', $font);
        $font = preg_replace('/\s+/', ' ', (string) $font);
        $font = trim((string) $font);

        if ('' === $font) {
            return $fallback;
        }

        if (isset($availableFontMap[$font])) {
            return $font;
        }

        return $fallback;
    };

    $palettePresets = [
        'ocean' => [
            'primary' => '#1e87f0',
            'secondary' => '#324050',
            'accent' => '#1e87f0',
        ],
        'forest' => [
            'primary' => '#2f8f66',
            'secondary' => '#2f4a3f',
            'accent' => '#2f8f66',
        ],
        'sunset' => [
            'primary' => '#d86a36',
            'secondary' => '#4b3a34',
            'accent' => '#d86a36',
        ],
    ];

    $fontPresets = $fontPresetValues;

    $selectedPalettePreset = $palettePresets[$palettePresetKey] ?? $palettePresets['ocean'];
    $selectedFontPreset = $fontPresets[$fontPresetKey] ?? $fontPresets['modern'];

    $primaryColor = $sanitizeHexColor($primaryColorInput, $selectedPalettePreset['primary']);
    $secondaryColor = $sanitizeHexColor($secondaryColorInput, $selectedPalettePreset['secondary']);
    $accentColor = $sanitizeHexColor($accentColorInput, $selectedPalettePreset['accent']);
    $bodyFont = $sanitizeFontFamily($bodyFontInput, $selectedFontPreset['body'], $quickstartFontMap);
    $headingFont = $sanitizeFontFamily($headingFontInput, $selectedFontPreset['heading'], $quickstartFontMap);

    $themeKey = strtolower(trim($themeKeyInput));
    $themeKey = preg_replace('/[^a-z0-9_]/', '_', $themeKey);
    $themeKey = preg_replace('/_+/', '_', (string) $themeKey);
    $themeKey = trim((string) $themeKey, '_');

    if ('' === $themeKey) {
        echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_qs_key_invalid'));
    } elseif ('new_theme' === $themeKey) {
        echo rex_view::error(rex_i18n::msg('uikit_theme_builder_editor_error_key_reserved'));
    } elseif (null !== $themeManager->loadTheme($themeKey)) {
        echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_qs_key_exists', $themeKey));
    } else {
        $widgets = [
            'colors' => new \UikitThemeBuilder\Widget\ColorsWidget(),
            'typography' => new \UikitThemeBuilder\Widget\TypographyWidget(),
            'form' => new \UikitThemeBuilder\Widget\FormWidget(),
            'card' => new \UikitThemeBuilder\Widget\CardWidget(),
            'search' => new \UikitThemeBuilder\Widget\SearchWidget(),
            'breakpoints' => new \UikitThemeBuilder\Widget\BreakpointsWidget(),
            'borders' => new \UikitThemeBuilder\Widget\BorderWidget(),
            'shadows' => new \UikitThemeBuilder\Widget\ShadowWidget(),
            'container' => new \UikitThemeBuilder\Widget\ContainerWidget(),
            'navbar' => new \UikitThemeBuilder\Widget\NavbarWidget(),
            'components' => new \UikitThemeBuilder\Widget\ComponentsWidget(),
            'component_selection' => new \UikitThemeBuilder\Widget\ComponentSelectionWidget(),
            'custom_styles' => new \UikitThemeBuilder\Widget\CustomStylesWidget(),
            'style_sets' => new \UikitThemeBuilder\Widget\StyleSetSelectionWidget(),
        ];

        $themeData = [];
        foreach ($widgets as $widget) {
            $themeData[$widget->getKey()] = $widget->getDefaultValues();
        }

        $themeData['colors'] = array_merge($themeData['colors'], [
            'global-primary-background' => $primaryColor,
            'global-secondary-background' => $secondaryColor,
            'global-link-color' => $accentColor,
            'global-link-hover-color' => $accentColor,
        ]);

        $bodyCategory = (string) ($quickstartFontMap[$bodyFont]['category'] ?? 'sans-serif');
        $headingCategory = (string) ($quickstartFontMap[$headingFont]['category'] ?? 'sans-serif');

        $themeData['typography']['global-font-family'] = '"' . $bodyFont . '", ' . $bodyCategory;
        $themeData['typography']['base-heading-font-family'] = '"' . $headingFont . '", ' . $headingCategory;

        $selectedFonts = [];

        if (($quickstartFontMap[$bodyFont]['source'] ?? '') === 'google') {
            $selectedFonts[$bodyFont] = [
                'family' => $bodyFont,
                'category' => $bodyCategory,
            ];
        }

        if (($quickstartFontMap[$headingFont]['source'] ?? '') === 'google') {
            $selectedFonts[$headingFont] = [
                'family' => $headingFont,
                'category' => $headingCategory,
            ];
        }

        $themeData['google_fonts']['selected_fonts'] = array_values($selectedFonts);
        $themeData['google_fonts']['font_variables'] = [
            'global-font-family' => $bodyFont,
            'base-heading-font-family' => $headingFont,
        ];

        $themeData['_meta'] = [
            'title' => $themeTitle,
            'key' => $themeKey,
            'created_via' => 'quickstart',
            'quickstart_palette_preset' => $palettePresetKey,
            'quickstart_font_preset' => $fontPresetKey,
        ];

        try {
            $themeManager->saveTheme($themeKey, $themeData);
            $themeManager->compileTheme($themeKey, $themeData);

            if ($openMode === 'preview') {
                rex_response::sendRedirect(rex_url::currentBackendPage([
                    'page' => 'uikit_theme_builder/themes',
                    'quickstart_created' => $themeKey,
                    'preview_theme' => $themeKey,
                ]));
            }

            rex_response::sendRedirect(rex_url::currentBackendPage([
                'page' => 'uikit_theme_builder/editor',
                'theme' => $themeKey,
                'quickstart_created' => '1',
            ]));
        } catch (\Throwable $e) {
            echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_qs_failed', $e->getMessage()));
        }
    }
}

// Theme löschen
if ($func === 'delete' && !$themeActionToken->isValid()) {
    echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_token_invalid'));
} elseif ($func === 'delete') {
    $themeName = rex_request('theme', 'string');
    if ($themeName) {
        $result = $themeManager->deleteTheme($themeName);
        if ($result) {
            echo rex_view::success(rex_i18n::msg('uikit_theme_builder_themes_deleted', $themeName));
        } else {
            echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_delete_failed', $themeName));
        }
    } else {
        echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_no_name'));
    }
}

// Theme importieren
if ($func === 'import' && isset($_FILES['theme_file']) && !rex_csrf_token::factory('uikit-theme-import')->isValid()) {
    echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
} elseif ($func === 'import' && isset($_FILES['theme_file'])) {
    try {
        $importer = new UikitThemeBuilder\ThemeImporter();
        $result = $importer->importThemeFromUpload($_FILES['theme_file'], [
            'download_fonts' => rex_request('download_fonts', 'bool', true),
            'import_style_sets' => rex_request('import_style_sets', 'bool', true),
            'overwrite_style_sets' => rex_request('overwrite_style_sets', 'bool', false),
            'auto_rename' => true,
            'theme_name' => rex_request('theme_name', 'string', ''),
        ]);
        
        if ($result['success']) {
            $message = rex_i18n::msg('uikit_theme_builder_themes_imported', (string) $result['theme_name']);
            if (!empty($result['warnings'])) {
                $message .= '<br><strong>' . rex_i18n::msg('uikit_theme_builder_themes_import_warnings') . '</strong><ul>';
                foreach ($result['warnings'] as $warning) {
                    $message .= '<li>' . rex_escape($warning) . '</li>';
                }
                $message .= '</ul>';
            }
            echo rex_view::success($message);
        } else {
            $message = rex_i18n::msg('uikit_theme_builder_themes_import_failed');
            if (!empty($result['errors'])) {
                $message .= '<ul>';
                foreach ($result['errors'] as $error) {
                    $message .= '<li>' . rex_escape($error) . '</li>';
                }
                $message .= '</ul>';
            }
            echo rex_view::error($message);
        }
    } catch (\Throwable $e) {
        echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_import_error', $e->getMessage()));
    }
}

// Theme kompilieren
if ($func === 'compile' && !$themeActionToken->isValid()) {
    echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_token_invalid'));
} elseif ($func === 'compile') {
    $themeName = rex_request('theme', 'string');
    if ($themeName) {
        $themeData = $themeManager->loadTheme($themeName);
        if ($themeData) {
            try {
                $result = $themeManager->compileTheme($themeName, $themeData['data']);
                if ($result['success']) {
                    echo rex_view::success(rex_i18n::msg('uikit_theme_builder_themes_compiled', $themeName, rex_formatter::number((float) $result['compilation_info']['compilation_time'], [2])));
                    
                    // Debug-Ausgabe anzeigen wenn verfügbar
                    if (!empty($result['debug_output'])) {
                        echo $result['debug_output'];
                    }
                } else {
                    echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_compile_failed', (string) $result['message']));
                }
            } catch (\Throwable $e) {
                echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_compile_failed', $e->getMessage()));
            }
        } else {
            echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_not_found', $themeName));
        }
    }
}

// Früheren Stand wiederherstellen (der aktuelle Stand wird dabei selbst zur Version)
if ($func === 'restore' && !$themeActionToken->isValid()) {
    echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_token_invalid'));
} elseif ($func === 'restore') {
    $themeName = rex_request('theme', 'string');
    try {
        $result = $themeManager->restoreThemeVersion($themeName, rex_request('version', 'string'));
        if ($result['success'] ?? false) {
            // redirect, so reloading the page does not restore again
            rex_response::sendRedirect(rex_url::currentBackendPage(['func' => 'versions', 'theme' => $themeName, 'restored' => 1], false) . '#utb-versions');
        } else {
            echo rex_view::warning(rex_i18n::msg('uikit_theme_builder_themes_restored_compile_failed', $themeName, (string) ($result['message'] ?? '')));
        }
    } catch (\Throwable $e) {
        echo rex_view::error(rex_i18n::msg('uikit_theme_builder_themes_restore_failed', $e->getMessage()));
    }
    $func = 'versions';
}

if ('versions' === $func && rex_request('restored', 'bool')) {
    echo rex_view::success(rex_i18n::msg('uikit_theme_builder_themes_restored', rex_request('theme', 'string')));
}

// Themes laden
$themes = $themeManager->listThemes();

// Verwendung der Themes: Backend (Einstellungen) und YRewrite-Domains
$backendThemeSetting = (string) rex_config::get('uikit_theme_builder', 'backend_theme', '');
$themeDomains = [];
try {
    if (rex_sql_table::get(rex::getTable('uikit_theme_domains'))->exists()) {
        $hasYrewrite = rex_addon::get('yrewrite')->isAvailable()
            && rex_sql_table::get(rex::getTable('yrewrite_domain'))->exists();
        $domainSql = rex_sql::factory();
        if ($hasYrewrite) {
            $domainRows = $domainSql->getArray('SELECT t.domain_id, t.theme_name, d.domain FROM ' . rex::getTable('uikit_theme_domains') . ' t LEFT JOIN ' . rex::getTable('yrewrite_domain') . ' d ON d.id = t.domain_id ORDER BY d.domain');
        } else {
            $domainRows = $domainSql->getArray('SELECT domain_id, theme_name FROM ' . rex::getTable('uikit_theme_domains') . ' ORDER BY domain_id');
        }
        foreach ($domainRows as $domainRow) {
            $domainThemeName = (string) ($domainRow['theme_name'] ?? '');
            if ('' === $domainThemeName) {
                continue;
            }
            $domainLabel = trim((string) ($domainRow['domain'] ?? ''));
            $themeDomains[$domainThemeName][] = '' !== $domainLabel ? $domainLabel : '#' . (int) $domainRow['domain_id'];
        }
    }
} catch (rex_sql_exception $e) {
    $themeDomains = [];
}

// Datum im Format der Backend-Sprache
$formatThemeDate = static function ($value): string {
    if (is_int($value) || (is_string($value) && ctype_digit($value))) {
        $timestamp = (int) $value;
    } else {
        $timestamp = is_string($value) ? strtotime($value) : false;
    }
    if (false === $timestamp || $timestamp <= 0) {
        return is_scalar($value) ? (string) $value : '';
    }

    return rex_formatter::intlDateTime($timestamp, [IntlDateFormatter::MEDIUM, IntlDateFormatter::SHORT]);
};

$t = static fn (string $key, string ...$args): string => rex_i18n::msg('uikit_theme_builder_themes_' . $key, ...$args);
$raw = static fn (string $key, string ...$args): string => rex_i18n::rawMsg('uikit_theme_builder_themes_' . $key, ...$args);

$pageConfig = [
    'backendUrl' => rex_url::backendController(),
    // Duplizieren: API mit CSRF-Token
    'copyUrl' => rex_url::backendController(rex_api_uikit_theme_copy::getUrlParams(), false),
    'frontendUrl' => rex_url::frontend(),
    'previewTheme' => $previewThemeFromRequest,
    'fontPresets' => $fontPresetValues,
    'i18n' => [
        'copyConfirm' => $raw('copy_confirm'),
        'copying' => $raw('copying'),
        'copied' => $raw('copied'),
        'copyError' => $raw('copy_error'),
        'error' => $raw('error_prefix'),
    ],
];

$content = '';
$content .= '<div class="utb-page utb-themes-page" id="utb-themes" data-utb-themes="' . rex_escape((string) json_encode($pageConfig)) . '">';

// Kopf
$content .= '<div class="utb-hero uk-card uk-card-body uk-margin-bottom">';
$content .= '<div class="utb-hero-inner">';
$content .= '<span class="utb-hero-icon" uk-icon="icon: paint-bucket; ratio: 2.5" aria-hidden="true"></span>';
$content .= '<div class="utb-hero-text">';
$content .= '<h1 class="utb-hero-title">' . $t('hero_title') . '</h1>';
$content .= '<p class="utb-hero-lead">' . $t('hero_lead') . '</p>';
$content .= '</div>';
$content .= '<div class="utb-hero-actions">';
$content .= '<button type="button" class="utb-hero-button" uk-toggle="target: #quickstart-modal">';
$content .= '<span uk-icon="icon: plus; ratio: 0.9" aria-hidden="true"></span>' . $t('create');
$content .= '</button>';
$content .= '<button type="button" class="utb-hero-button" uk-toggle="target: #import-modal">';
$content .= '<span uk-icon="icon: cloud-upload; ratio: 0.9" aria-hidden="true"></span>' . $t('import');
$content .= '</button>';
$content .= '</div>';
$content .= '</div>';
$content .= '</div>';

// Versionen eines Themes
$versionsTheme = 'versions' === $func ? rex_request('theme', 'string') : '';
if ('' !== $versionsTheme && isset($themes[$versionsTheme])) {
    $versionsTitle = (string) ($themes[$versionsTheme]['data']['_meta']['title'] ?? '');
    $versionsName = '' !== $versionsTitle ? $versionsTitle : $versionsTheme;
    $versions = $themeManager->listThemeVersions($versionsTheme);

    $content .= '<section class="utb-card uk-card uk-card-default uk-margin-bottom utb-versions" id="utb-versions" aria-labelledby="utb-versions-title">';
    $content .= '<div class="uk-card-body">';
    $content .= '<h2 class="uk-h3 uk-margin-small-bottom" id="utb-versions-title"><span uk-icon="icon: history" class="uk-margin-small-right" aria-hidden="true"></span>' . $t('versions_title', $versionsName) . '</h2>';
    $content .= '<p class="uk-text-meta uk-margin-remove-top">' . $t('versions_lead', (string) UikitThemeBuilder\UikitThemeBuilderManager::HISTORY_LIMIT) . '</p>';
    if ([] === $versions) {
        $content .= '<p>' . $t('versions_empty') . '</p>';
    } else {
        $content .= '<div class="uk-overflow-auto"><table class="uk-table uk-table-divider uk-table-small uk-table-middle">';
        $content .= '<thead><tr><th>' . $t('versions_saved') . '</th><th>' . $t('versions_by') . '</th><th>' . $t('versions_name') . '</th><th class="uk-text-right"><span class="uk-hidden">' . $t('versions_action') . '</span></th></tr></thead><tbody>';
        foreach ($versions as $version) {
            $restoreUrl = rex_url::currentBackendPage(['func' => 'restore', 'theme' => $versionsTheme, 'version' => $version['id']] + $themeActionToken->getUrlParams());
            $savedAt = $formatThemeDate($version['modified']);
            $content .= '<tr>';
            $content .= '<td>' . rex_escape($savedAt) . '</td>';
            $content .= '<td>' . ('' !== $version['modified_by'] ? rex_escape($version['modified_by']) : '–') . '</td>';
            $content .= '<td>' . ('' !== $version['title'] ? rex_escape($version['title']) : '<code class="utb-code">' . rex_escape($versionsTheme) . '</code>') . '</td>';
            $content .= '<td class="uk-text-right"><a class="uk-button uk-button-default uk-button-small" href="' . $restoreUrl . '" data-utb-confirm="' . rex_escape($raw('versions_restore_confirm', $versionsName, $savedAt)) . '"><span uk-icon="icon: reply; ratio: 0.8" aria-hidden="true"></span> ' . $t('versions_restore') . '</a></td>';
            $content .= '</tr>';
        }
        $content .= '</tbody></table></div>';
    }
    $content .= '<a class="uk-button uk-button-text" href="' . rex_url::currentBackendPage() . '">' . $t('versions_close') . '</a>';
    $content .= '</div>';
    $content .= '</section>';
}

if (empty($themes)) {
    $content .= '<div class="utb-card uk-card uk-card-default uk-card-large uk-text-center">';
    $content .= '<div class="uk-card-body">';
    $content .= '<span uk-icon="icon: image; ratio: 4" class="utb-muted uk-margin-bottom" aria-hidden="true"></span>';
    $content .= '<h3 class="utb-muted">' . $t('empty_title') . '</h3>';
    $content .= '<p class="uk-text-large utb-muted">' . $t('empty_text') . '</p>';
    $content .= '<button type="button" class="utb-btn-primary uk-button uk-button-primary uk-button-large uk-margin-top" uk-toggle="target: #quickstart-modal">';
    $content .= '<span uk-icon="icon: plus; ratio: 0.9" class="uk-margin-small-right" aria-hidden="true"></span>' . $t('empty_create');
    $content .= '</button>';
    $content .= '</div>';
    $content .= '</div>';
} else {
    $content .= '<div class="uk-grid-match uk-child-width-1-1 uk-child-width-1-2@m uk-child-width-1-3@l" uk-grid>';

    foreach ($themes as $themeName => $themeInfo) {
        $themeName = (string) $themeName;
        $themeColors = UikitThemeBuilder\ThemeHelper::getThemeColors($themeManager, $themeName);
        $themeTitle = (string) ($themeInfo['data']['_meta']['title'] ?? '');
        $displayName = '' !== $themeTitle ? $themeTitle : $themeName;
        $primaryColor = (string) ($themeColors['primary'] ?? '#1e87f0');
        if (!preg_match('/^(#[0-9a-f]{3,8}|rgba?\([0-9.,\s%]+\))$/i', $primaryColor)) {
            $primaryColor = '#1e87f0';
        }

        // Verwendung: Backend (Einstellungen) und YRewrite-Domains
        $usageBadges = '';
        $isDomainTheme = isset($themeDomains[$themeName]);
        foreach ($themeDomains[$themeName] ?? [] as $domainLabel) {
            $usageBadges .= '<span class="utb-badge utb-badge-domain" title="' . $t('usage_domain_title') . '"><span uk-icon="icon: world; ratio: 0.7" aria-hidden="true"></span> ' . rex_escape((string) preg_replace('#^https?://#', '', rtrim((string) $domainLabel, '/'))) . '</span>';
        }
        if ($backendThemeSetting === $themeName) {
            $usageBadges .= '<span class="utb-badge utb-badge-backend" title="' . $t('usage_backend_title') . '"><span uk-icon="icon: cog; ratio: 0.7" aria-hidden="true"></span> ' . $t('usage_backend') . '</span>';
        } elseif ('__domain__' === $backendThemeSetting && $isDomainTheme) {
            $usageBadges .= '<span class="utb-badge utb-badge-backend" title="' . $t('usage_backend_domain_title') . '"><span uk-icon="icon: cog; ratio: 0.7" aria-hidden="true"></span> ' . $t('usage_backend') . '</span>';
        }
        if ('' === $usageBadges) {
            $usageBadges = '<span class="utb-badge utb-badge-unused">' . $t('usage_none') . '</span>';
        }

        $editUrl = rex_url::currentBackendPage(['page' => 'uikit_theme_builder/editor', 'theme' => $themeName]);
        $compileUrl = rex_url::currentBackendPage(['func' => 'compile', 'theme' => $themeName] + $themeActionToken->getUrlParams());
        $deleteUrl = rex_url::currentBackendPage(['func' => 'delete', 'theme' => $themeName] + $themeActionToken->getUrlParams());
        $exportUrl = rex_url::backendController(['rex-api-call' => 'uikit_theme_export', 'theme' => $themeName]);

        $content .= '<div>';
        $content .= '<article class="utb-card utb-theme-card uk-card uk-card-default">';

        // Farbband mit der Hauptfarbe des Themes (Wert aus den Theme-Daten)
        $content .= '<div class="utb-theme-band" style="background: ' . rex_escape($primaryColor) . ';" aria-hidden="true"></div>';

        $content .= '<div class="utb-card-title uk-card-body uk-padding-small">';
        $content .= '<h2 class="utb-theme-name uk-margin-remove uk-text-truncate" title="' . rex_escape($displayName) . '"><a href="' . $editUrl . '">' . rex_escape($displayName) . '</a></h2>';
        if ('' !== $themeTitle) {
            $content .= '<p class="uk-margin-remove-bottom uk-margin-small-top"><code class="utb-code">' . rex_escape($themeName) . '</code></p>';
        }
        $content .= '<div class="utb-badges" aria-label="' . $t('usage') . '">' . $usageBadges . '</div>';
        $content .= '</div>';

        $content .= '<div class="uk-card-body uk-padding-small utb-theme-body">';
        $content .= '<p class="utb-label uk-margin-small-bottom">' . $t('palette') . '</p>';
        $content .= '<div class="utb-swatches">';
        foreach ($themeColors as $colorName => $colorValue) {
            $swatchLabel = rex_i18n::msg('uikit_theme_builder_color_' . $colorName) . ': ' . $colorValue;
            $content .= '<span class="utb-swatch" style="background-color: ' . rex_escape((string) $colorValue) . ';" title="' . rex_escape($swatchLabel) . '" role="img" aria-label="' . rex_escape($swatchLabel) . '"></span>';
        }
        $content .= '</div>';
        $content .= '<dl class="utb-meta">';
        $content .= '<div><dt>' . $t('created') . '</dt><dd>' . rex_escape($formatThemeDate($themeInfo['created'] ?? '')) . '</dd></div>';
        $content .= '<div><dt>' . $t('modified') . '</dt><dd>' . rex_escape($formatThemeDate($themeInfo['modified'] ?? '')) . '</dd></div>';
        $content .= '</dl>';
        $content .= '</div>';

        // Aktionen mit Beschriftung
        $content .= '<div class="uk-card-footer utb-theme-actions">';
        $content .= '<a href="' . $editUrl . '" class="uk-button uk-button-primary uk-button-small"><span uk-icon="icon: pencil; ratio: 0.8" aria-hidden="true"></span> ' . $t('edit') . '</a>';
        $content .= '<button type="button" class="uk-button uk-button-default uk-button-small" data-utb-preview-theme="' . rex_escape($themeName) . '"><span uk-icon="icon: desktop; ratio: 0.8" aria-hidden="true"></span> ' . $t('preview') . '</button>';
        $content .= '<div class="utb-tool-menu">';
        $content .= '<button class="uk-button uk-button-default uk-button-small utb-more" type="button" title="' . $t('more') . '" aria-label="' . $t('more_for', $displayName) . '" aria-haspopup="true"><span uk-icon="icon: more; ratio: 0.8" aria-hidden="true"></span></button>';
        $content .= '<div class="utb-dropdown" uk-dropdown="mode: click; pos: bottom-right">';
        $content .= '<ul class="uk-nav uk-dropdown-nav">';
        $content .= '<li><a href="' . $compileUrl . '" data-utb-confirm="' . rex_escape($raw('compile_confirm', $displayName)) . '"><span uk-icon="icon: refresh" class="uk-margin-small-right" aria-hidden="true"></span>' . $t('compile') . '</a></li>';
        $content .= '<li><a href="#" data-utb-copy-theme="' . rex_escape($themeName) . '"><span uk-icon="icon: copy" class="uk-margin-small-right" aria-hidden="true"></span>' . $t('duplicate') . '</a></li>';
        $content .= '<li><a href="' . $exportUrl . '"><span uk-icon="icon: cloud-download" class="uk-margin-small-right" aria-hidden="true"></span>' . $t('export') . '</a></li>';
        $versionCount = count($themeManager->listThemeVersions($themeName));
        $content .= '<li><a href="' . rex_url::currentBackendPage(['func' => 'versions', 'theme' => $themeName]) . '#utb-versions"><span uk-icon="icon: history" class="uk-margin-small-right" aria-hidden="true"></span>' . $t('versions', (string) $versionCount) . '</a></li>';
        $content .= '<li class="uk-nav-divider"></li>';
        $content .= '<li><a href="' . $deleteUrl . '" class="utb-danger" data-utb-confirm="' . rex_escape($raw('delete_confirm', $displayName)) . '"><span uk-icon="icon: trash" class="uk-margin-small-right" aria-hidden="true"></span>' . $t('delete') . '</a></li>';
        $content .= '</ul>';
        $content .= '</div>';
        $content .= '</div>';
        $content .= '</div>';

        $content .= '</article>';
        $content .= '</div>';
    }

    $content .= '</div>';
}

$content .= '</div>'; // utb-page

// Schnellstart
$palettePresetsView = [
    'ocean' => ['Ocean Blue', 'qs_palette_ocean', ['#1e87f0', '#324050', '#1e87f0']],
    'forest' => ['Forest Green', 'qs_palette_forest', ['#2f8f66', '#2f4a3f', '#2f8f66']],
    'sunset' => ['Sunset Orange', 'qs_palette_sunset', ['#d86a36', '#4b3a34', '#d86a36']],
];
$fontPresetsView = ['modern' => 'Modern Pair', 'editorial' => 'Editorial Pair', 'friendly' => 'Friendly Pair'];

$content .= '<div id="quickstart-modal" class="utb-modal" uk-modal>';
$content .= '<div class="uk-modal-dialog uk-modal-body">';
$content .= '<button class="uk-modal-close-default" type="button" uk-close aria-label="' . $t('close') . '"></button>';
$content .= '<h2 class="uk-modal-title">' . $t('qs_title') . '</h2>';
$content .= '<p class="uk-text-meta">' . $t('qs_lead') . '</p>';
$content .= '<form method="post" action="' . rex_url::currentBackendPage(['func' => 'quickstart']) . '">';
$content .= rex_csrf_token::factory('uikit-theme-quickstart')->getHiddenField();
$content .= '<input type="hidden" name="quickstart_create" value="1">';

$content .= '<div class="uk-margin">';
$content .= '<label class="uk-form-label" for="qs_theme_key">' . $t('qs_key') . ' *</label>';
$content .= '<input class="uk-input" id="qs_theme_key" name="qs_theme_key" type="text" required pattern="[a-z0-9_]+" placeholder="' . $t('qs_key_placeholder') . '" aria-describedby="qs_theme_key_help">';
$content .= '<div class="uk-text-meta" id="qs_theme_key_help">' . $t('qs_key_help') . '</div>';
$content .= '</div>';

$content .= '<div class="uk-margin">';
$content .= '<label class="uk-form-label" for="qs_theme_title">' . $t('qs_title_label') . '</label>';
$content .= '<input class="uk-input" id="qs_theme_title" name="qs_theme_title" type="text" placeholder="' . $t('qs_title_placeholder') . '">';
$content .= '</div>';

$content .= '<fieldset class="uk-margin uk-fieldset"><legend class="uk-form-label">' . $t('qs_presets') . '</legend>';
$content .= '<div class="uk-grid-small uk-child-width-1-1 uk-child-width-1-3@s" uk-grid>';
$first = true;
foreach ($palettePresetsView as $presetKey => [$presetName, $presetMetaKey, $presetColors]) {
    $content .= '<div><label class="qs-preset-card" data-qs-group="palette-preset">';
    $content .= '<input class="uk-hidden" type="radio" name="qs_palette_preset" value="' . $presetKey . '"' . ($first ? ' checked' : '') . '>';
    $content .= '<div class="qs-preset-title">' . $presetName . '</div>';
    $content .= '<div class="qs-preset-meta">' . $t($presetMetaKey) . '</div>';
    $content .= '<div class="qs-preset-swatches">';
    foreach ($presetColors as $presetColor) {
        $content .= '<span class="qs-swatch qs-swatch-' . substr($presetColor, 1) . '"></span>';
    }
    $content .= '</div></label></div>';
    $first = false;
}
$content .= '</div>';
$content .= '<div class="uk-grid-small uk-child-width-1-1 uk-child-width-1-3@s uk-margin-small-top" uk-grid>';
$first = true;
foreach ($fontPresetsView as $presetKey => $presetName) {
    $content .= '<div><label class="qs-preset-card" data-qs-group="font-preset">';
    $content .= '<input class="uk-hidden" type="radio" name="qs_font_preset" value="' . $presetKey . '"' . ($first ? ' checked' : '') . '>';
    $content .= '<div class="qs-preset-title">' . $presetName . '</div>';
    $content .= '<div class="qs-preset-meta">' . rex_escape($fontPresetValues[$presetKey]['body']) . ' + ' . rex_escape($fontPresetValues[$presetKey]['heading']) . '</div>';
    $content .= '</label></div>';
    $first = false;
}
$content .= '</div>';
$content .= '<div class="uk-text-meta">' . $t('qs_presets_tip') . '</div>';
$content .= '</fieldset>';

$content .= '<fieldset class="uk-margin uk-fieldset"><legend class="uk-form-label">' . $t('qs_colors') . '</legend>';
$content .= '<div class="uk-grid-small uk-child-width-1-1 uk-child-width-1-3@s" uk-grid>';
foreach (['primary' => '#1e87f0', 'secondary' => '#324050', 'accent' => '#1e87f0'] as $colorKey => $colorDefault) {
    $content .= '<div>';
    $content .= '<label class="uk-form-label" for="qs_color_' . $colorKey . '">' . $t('qs_color_' . $colorKey) . '</label>';
    $content .= '<input class="uk-input tb-color-input" id="qs_color_' . $colorKey . '" name="qs_color_' . $colorKey . '" type="text" value="' . $colorDefault . '" autocomplete="off" spellcheck="false" data-utb-color data-utb-alpha="0" data-utb-format="hex">';
    $content .= '<div class="uk-text-meta">' . $t('qs_color_' . $colorKey . '_help') . '</div>';
    $content .= '</div>';
}
$content .= '</div>';
$content .= '</fieldset>';

$content .= '<fieldset class="uk-margin uk-fieldset"><legend class="uk-form-label">' . $t('qs_fonts') . '</legend>';
$content .= '<div class="uk-grid-small uk-child-width-1-1 uk-child-width-1-2@s" uk-grid>';
$content .= '<div><label class="uk-form-label" for="qs_font_body">' . $t('qs_font_body') . '</label>';
$content .= '<select class="uk-select" id="qs_font_body" name="qs_font_body">' . $quickstartBodyFontOptionsHtml . '</select></div>';
$content .= '<div><label class="uk-form-label" for="qs_font_heading">' . $t('qs_font_heading') . '</label>';
$content .= '<select class="uk-select" id="qs_font_heading" name="qs_font_heading">' . $quickstartHeadingFontOptionsHtml . '</select></div>';
$content .= '</div>';
$content .= '<div class="uk-text-meta">' . $t('qs_fonts_help') . '</div>';
$content .= '</fieldset>';

$content .= '<div class="uk-margin">';
$content .= '<label class="uk-form-label" for="qs_open_mode">' . $t('qs_after') . '</label>';
$content .= '<select class="uk-select" id="qs_open_mode" name="qs_open_mode">';
$content .= '<option value="details" selected>' . $t('qs_after_details') . '</option>';
$content .= '<option value="preview">' . $t('qs_after_preview') . '</option>';
$content .= '</select>';
$content .= '</div>';

$content .= '<div class="uk-grid-small uk-child-width-1-2" uk-grid>';
$content .= '<div><button class="uk-button uk-button-primary uk-width-1-1" type="submit"><span uk-icon="icon: bolt" aria-hidden="true"></span> ' . $t('qs_submit') . '</button></div>';
$content .= '<div><a href="' . rex_url::currentBackendPage(['page' => 'uikit_theme_builder/editor']) . '" class="uk-button uk-button-default uk-width-1-1">' . $t('qs_details') . '</a></div>';
$content .= '</div>';
$content .= '</form>';
$content .= '</div>';
$content .= '</div>';

// Import
$content .= '<div id="import-modal" class="utb-modal" uk-modal>';
$content .= '<div class="uk-modal-dialog">';
$content .= '<button class="uk-modal-close-default" type="button" uk-close aria-label="' . $t('close') . '"></button>';
$content .= '<div class="uk-modal-header"><h2 class="uk-modal-title">' . $t('import_title') . '</h2></div>';
$content .= '<div class="uk-modal-body">';
$content .= '<form method="post" enctype="multipart/form-data" action="' . rex_url::currentBackendPage(['func' => 'import']) . '">';
$content .= rex_csrf_token::factory('uikit-theme-import')->getHiddenField();
$content .= '<div class="uk-margin">';
$content .= '<label class="uk-form-label" for="theme_file">' . $t('import_file') . '</label>';
$content .= '<div uk-form-custom="target: true" class="uk-width-1-1">';
$content .= '<input type="file" name="theme_file" id="theme_file" accept=".json,.less" required>';
$content .= '<input class="uk-input uk-width-1-1" type="text" placeholder="' . $t('import_choose') . '" aria-hidden="true" tabindex="-1" disabled>';
$content .= '</div>';
$content .= '</div>';
$content .= '<div class="uk-margin">';
$content .= '<label class="uk-form-label" for="theme_name">' . $t('import_name') . '</label>';
$content .= '<input class="uk-input" type="text" name="theme_name" id="theme_name" placeholder="' . $t('import_name_placeholder') . '" pattern="[A-Za-z0-9_-]*">';
$content .= '<div class="uk-text-meta uk-margin-small-top">' . $t('import_name_help') . '</div>';
$content .= '</div>';
$content .= '<div class="uk-margin"><label><input class="uk-checkbox" type="checkbox" name="download_fonts" value="1" checked> ' . $t('import_fonts') . '</label></div>';
$content .= '<div class="uk-margin"><label><input class="uk-checkbox" type="checkbox" name="import_style_sets" value="1" checked> ' . $t('import_style_sets') . '</label></div>';
$content .= '<div class="uk-margin"><label><input class="uk-checkbox" type="checkbox" name="overwrite_style_sets" value="1"> ' . $t('import_overwrite') . '</label></div>';
$content .= '<div class="uk-margin"><button class="uk-button uk-button-primary uk-width-1-1" type="submit"><span uk-icon="icon: upload" aria-hidden="true"></span> ' . $t('import_submit') . '</button></div>';
$content .= '</form>';
$content .= '</div>';
$content .= '</div>';
$content .= '</div>';

// Vorschau (veröffentlichter Stand)
$content .= '<div id="preview-modal" class="utb-modal utb-themes-preview" uk-modal="bg-close: true; esc-close: true">';
$content .= '<div class="uk-modal-dialog uk-padding-remove utb-themes-preview-dialog">';
$content .= '<div class="uk-modal-header utb-preview-header">';
$content .= '<div class="utb-themes-preview-bar">';
$content .= '<h2 class="uk-modal-title uk-margin-remove"><span uk-icon="icon: tv; ratio: 1.2" class="uk-margin-small-right" aria-hidden="true"></span>' . $t('preview_title') . ' <span id="preview-theme-name" class="utb-preview-name"></span></h2>';
$content .= '<div class="uk-button-group" role="group" aria-label="' . $t('preview_sizes') . '">';
foreach (['desktop' => 'desktop', 'tablet' => 'tablet', 'mobile' => 'phone'] as $size => $icon) {
    $content .= '<button type="button" class="uk-button uk-button-small utb-preview-size" data-utb-preview-size="' . $size . '" id="btn-' . $size . '" aria-pressed="false"><span uk-icon="icon: ' . $icon . '" aria-hidden="true"></span> ' . rex_i18n::msg('uikit_theme_builder_editor_live_size_' . $size) . '</button>';
}
$content .= '</div>';
$content .= '<button class="uk-modal-close uk-button uk-button-small utb-preview-close" type="button"><span uk-icon="icon: close" aria-hidden="true"></span> ' . $t('close') . '</button>';
$content .= '</div>';
$content .= '<p class="uk-text-meta uk-margin-small-top uk-margin-remove-bottom">' . $t('preview_note') . '</p>';
$content .= '</div>';
$content .= '<div class="utb-themes-preview-body">';
$content .= '<div id="preview-frame-container" class="utb-preview-frame is-desktop">';
$content .= '<iframe id="preview-iframe" src="" title="' . $t('preview_title') . '"></iframe>';
$content .= '</div>';
$content .= '</div>';
$content .= '</div>';
$content .= '</div>';

echo $content;

$utbThemesJs = rex_path::addonAssets('uikit_theme_builder', 'js/page-themes.js');
echo '<script src="' . rex_url::addonAssets('uikit_theme_builder', 'js/page-themes.js') . (is_file($utbThemesJs) ? '?v=' . filemtime($utbThemesJs) : '') . '" nonce="' . rex_response::getNonce() . '"></script>';
