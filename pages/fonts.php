<?php

/**
 * Google Fonts Management Page
 * Eigenständige Seite zum Verwalten und Herunterladen von Google Fonts
 */

$addon = rex_addon::get('uikit_theme_builder');
$func = \rex_request('func', 'string');
$message = '';

// Font Manager für Downloads
$fontManager = new \UikitThemeBuilder\GoogleFontsManager();

// Aktionen verändern Dateien: nur mit gültigem CSRF-Token
$fontsToken = rex_csrf_token::factory('uikit-fonts');
if (in_array($func, ['download_font', 'delete_font'], true) && !$fontsToken->isValid()) {
    $message = \rex_view::error(\rex_i18n::msg('csrf_token_invalid'));
    $func = '';
}

if ($func === 'download_font') {
    $fontFamily = \rex_request('font_family', 'string');
    $variants = \rex_request('variants', 'array');
    
    try {
        $result = $fontManager->downloadFont($fontFamily, $variants);
        if ($result['success']) {
            $message = \rex_view::success($addon->i18n('fonts_download_success', $fontFamily));
        } else {
            $message = \rex_view::error($addon->i18n('fonts_download_error', (string) $result['message']));
        }
    } catch (Exception $e) {
        $message = \rex_view::error($addon->i18n('fonts_error', $e->getMessage()));
    }
}

if ($func === 'delete_font') {
    $fontFamily = \rex_request('font_family', 'string');
    
    try {
        $result = $fontManager->deleteFont($fontFamily);
        if ($result['success']) {
            $message = \rex_view::success($addon->i18n('fonts_delete_success', $fontFamily));
        } else {
            $message = \rex_view::error($addon->i18n('fonts_delete_error', (string) $result['message']));
        }
    } catch (Exception $e) {
        $message = \rex_view::error($addon->i18n('fonts_error', $e->getMessage()));
    }
}

// Daten laden
$downloadedFonts = $fontManager->getDownloadedFonts();
$systemFonts = $fontManager->getSystemFonts();

// Google Fonts API Key laden
$apiKey = $addon->getConfig('google_fonts_api_key', '');
$apiKey = trim($apiKey, '"\'');

// Google Fonts Liste laden (gecacht)
$googleFonts = [];
$cacheFile = rex_path::addonCache('uikit_theme_builder', 'google-fonts.json');
$cacheTime = 7 * 24 * 60 * 60; // 7 Tage

if (file_exists($cacheFile) && (time() - filemtime($cacheFile)) < $cacheTime) {
    // Aus Cache laden
    $cachedData = json_decode(file_get_contents($cacheFile), true);
    $googleFonts = $cachedData['items'] ?? [];
} elseif (!empty($apiKey)) {
    // Von Google API laden
    try {
        $url = 'https://www.googleapis.com/webfonts/v1/webfonts?sort=popularity&key=' . urlencode($apiKey);
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 10,
                'user_agent' => 'REDAXO UIkit Theme Builder'
            ]
        ]);
        
        $response = @file_get_contents($url, false, $context);
        
        if ($response !== false) {
            $data = json_decode($response, true);
            if (isset($data['items'])) {
                $googleFonts = array_map(function($font) {
                    return [
                        'family' => $font['family'],
                        'category' => $font['category'] ?? 'sans-serif',
                        'variants' => $font['variants'] ?? ['regular']
                    ];
                }, $data['items']);
                
                // Cache speichern
                rex_file::put($cacheFile, json_encode(['items' => $googleFonts]));
            }
        }
    } catch (Exception $e) {
        // Fehler ignorieren, Fallback wird unten geladen
    }
}

// Fallback auf statische Liste
if (empty($googleFonts)) {
    $googleFonts = [
        ['family' => 'Roboto', 'category' => 'sans-serif', 'variants' => ['100', '300', 'regular', '500', '700', '900']],
        ['family' => 'Open Sans', 'category' => 'sans-serif', 'variants' => ['300', 'regular', '500', '600', '700', '800']],
        ['family' => 'Lato', 'category' => 'sans-serif', 'variants' => ['100', '300', 'regular', '700', '900']],
        ['family' => 'Montserrat', 'category' => 'sans-serif', 'variants' => ['100', '200', '300', 'regular', '500', '600', '700', '800', '900']],
        ['family' => 'Source Sans Pro', 'category' => 'sans-serif', 'variants' => ['200', '300', 'regular', '600', '700', '900']],
        ['family' => 'Raleway', 'category' => 'sans-serif', 'variants' => ['100', '200', '300', 'regular', '500', '600', '700', '800', '900']],
        ['family' => 'Poppins', 'category' => 'sans-serif', 'variants' => ['100', '200', '300', 'regular', '500', '600', '700', '800', '900']],
        ['family' => 'Nunito', 'category' => 'sans-serif', 'variants' => ['200', '300', 'regular', '600', '700', '800', '900']],
        ['family' => 'Inter', 'category' => 'sans-serif', 'variants' => ['100', '200', '300', 'regular', '500', '600', '700', '800', '900']],
        ['family' => 'Playfair Display', 'category' => 'serif', 'variants' => ['regular', '500', '600', '700', '800', '900']],
        ['family' => 'Merriweather', 'category' => 'serif', 'variants' => ['300', 'regular', '700', '900']],
        ['family' => 'Lora', 'category' => 'serif', 'variants' => ['regular', '500', '600', '700']],
        ['family' => 'Caveat', 'category' => 'handwriting', 'variants' => ['regular', '500', '600', '700']],
        ['family' => 'Dancing Script', 'category' => 'handwriting', 'variants' => ['regular', '500', '600', '700']],
        ['family' => 'Fira Code', 'category' => 'monospace', 'variants' => ['300', 'regular', '500', '600', '700']],
        ['family' => 'Roboto Mono', 'category' => 'monospace', 'variants' => ['100', '200', '300', 'regular', '500', '600', '700']],
    ];
}

// Seiten-Stile (hell/dunkel) und Seiten-Skript – direkt eingebunden, da der Seitenkopf bereits ausgegeben ist
$utbAsset = static function (string $file) use ($addon): string {
    $path = $addon->getAssetsPath($file);
    return $addon->getAssetsUrl($file) . (is_file($path) ? '?v=' . filemtime($path) : '');
};
echo '<link rel="stylesheet" href="' . rex_escape($utbAsset('css/backend-pages.css')) . '">';

$fontCount = count($googleFonts);

// Kategorien (Werte = Kategorien der Google-Fonts-API)
$fontCategories = [
    'all' => $addon->i18n('fonts_category_all'),
    'sans-serif' => $addon->i18n('fonts_category_sans_serif'),
    'serif' => $addon->i18n('fonts_category_serif'),
    'display' => $addon->i18n('fonts_category_display'),
    'handwriting' => $addon->i18n('fonts_category_handwriting'),
    'monospace' => $addon->i18n('fonts_category_monospace'),
];

// Texte und Daten für assets/js/page-fonts.js
$fontsJsConfig = [
    'fonts' => $googleFonts,
    'downloaded' => array_map('strval', array_keys($downloadedFonts)),
    'actionUrl' => rex_url::currentBackendPage([], false),
    'csrf' => $fontsToken->getValue(),
    'categories' => [
        'sans-serif' => rex_i18n::rawMsg('uikit_theme_builder_fonts_category_sans_serif'),
        'serif' => rex_i18n::rawMsg('uikit_theme_builder_fonts_category_serif'),
        'display' => rex_i18n::rawMsg('uikit_theme_builder_fonts_category_display'),
        'handwriting' => rex_i18n::rawMsg('uikit_theme_builder_fonts_category_handwriting'),
        'monospace' => rex_i18n::rawMsg('uikit_theme_builder_fonts_category_monospace'),
    ],
    'i18n' => [],
];
foreach (['none_available', 'min_chars', 'found', 'found_in_category', 'no_results', 'col_font', 'col_category', 'col_action', 'already_downloaded', 'download', 'limited', 'dialog_title', 'dialog_intro', 'cancel', 'download_button', 'select_variant', 'delete_confirm'] as $jsKey) {
    $fontsJsConfig['i18n'][$jsKey] = rex_i18n::rawMsg('uikit_theme_builder_fonts_js_' . $jsKey);
}

$defaultPreviewText = 'The quick brown fox jumps over the lazy dog';

echo '<div class="utb-page utb-fonts-page uk-container uk-container-expand uk-margin-top" id="utb-fonts" data-utb-fonts="' . rex_escape(json_encode($fontsJsConfig)) . '">';

// Message
if ($message) {
    echo $message;
}

// Main Grid
echo '<div class="uk-grid-large" uk-grid>';

// Google Fonts Browser (2/3)
echo '<div class="uk-width-2-3@l">';
echo '<div class="utb-card uk-card uk-card-default">';
echo '<div class="uk-card-header">';
echo '<h2 class="uk-card-title utb-card-heading uk-margin-remove-bottom"><i class="fab fa-google" aria-hidden="true"></i> ' . $addon->i18n('fonts_browser_title') . '</h2>';
echo '<p class="uk-text-meta uk-margin-remove-top">' . $addon->i18n('fonts_browser_lead') . '</p>';
echo '</div>';

echo '<div class="uk-card-body">';

// Suche
echo '<div class="uk-margin-bottom">';
echo '<div class="uk-inline uk-width-1-1">';
echo '<label class="sr-only" for="font-search">' . $addon->i18n('fonts_search_label') . '</label>';
echo '<span class="uk-form-icon" uk-icon="icon: search" aria-hidden="true"></span>';
echo '<input class="uk-input" type="search" id="font-search" autocomplete="off" placeholder="' . $addon->i18n('fonts_search_placeholder', $fontCount) . '" data-utb-placeholder="' . $addon->i18n('fonts_search_placeholder', $fontCount) . '">';
echo '</div>';
echo '</div>';

// Kategorie-Filter
echo '<div class="uk-margin-small-bottom">';
echo '<div class="utb-filter-buttons" role="group" aria-label="' . $addon->i18n('fonts_filter_label') . '">';
foreach ($fontCategories as $categoryKey => $categoryLabel) {
    $isAll = 'all' === $categoryKey;
    echo '<button type="button" class="uk-button uk-button-default uk-button-small' . ($isAll ? ' uk-active' : '') . '" data-category="' . rex_escape($categoryKey) . '" aria-pressed="' . ($isAll ? 'true' : 'false') . '">' . $categoryLabel . '</button>';
}
echo '</div>';
echo '</div>';

// Vorschautext
echo '<div class="uk-margin-small-bottom">';
echo '<div class="uk-inline uk-width-1-1">';
echo '<label class="sr-only" for="preview-text">' . $addon->i18n('fonts_preview_text_label') . '</label>';
echo '<span class="uk-form-icon" uk-icon="icon: pencil" aria-hidden="true"></span>';
echo '<input class="uk-input uk-form-small" type="text" id="preview-text" placeholder="' . $addon->i18n('fonts_preview_text_placeholder') . '" value="' . rex_escape($defaultPreviewText) . '" aria-describedby="preview-text-help">';
echo '</div>';
echo '<div id="preview-text-help" class="uk-text-small uk-text-muted uk-margin-small-top">' . $addon->i18n('fonts_preview_text_help') . '</div>';
echo '</div>';

// Schriftgröße und -stärke
echo '<div class="uk-margin-small-bottom">';
echo '<div class="uk-grid-small" uk-grid>';
echo '<div class="uk-width-2-3@s">';
echo '<label class="uk-form-label uk-text-small" for="font-size-slider">' . $addon->i18n('fonts_size') . ': <span id="font-size-value">14</span> px</label>';
echo '<input class="uk-range" type="range" id="font-size-slider" min="10" max="32" value="14" step="1">';
echo '</div>';
echo '<div class="uk-width-1-3@s">';
echo '<label class="uk-form-label uk-text-small" for="font-weight-select">' . $addon->i18n('fonts_weight') . '</label>';
echo '<select class="uk-select uk-form-small" id="font-weight-select">';
echo '<option value="300">Light (300)</option>';
echo '<option value="400" selected>Regular (400)</option>';
echo '<option value="500">Medium (500)</option>';
echo '<option value="600">Semi Bold (600)</option>';
echo '<option value="700">Bold (700)</option>';
echo '</select>';
echo '</div>';
echo '</div>';
echo '</div>';

// Suchergebnisse
echo '<div id="google-fonts-results" class="utb-font-results uk-margin-top" aria-live="polite">';
echo '<div class="uk-alert uk-alert-primary">' . $addon->i18n('fonts_results_hint', $fontCount) . '</div>';
echo '</div>';

echo '</div>'; // uk-card-body
echo '</div>'; // uk-card
echo '</div>'; // uk-width-2-3

// Heruntergeladene Schriften und Systemschriften (1/3)
echo '<div class="uk-width-1-3@l">';

// Heruntergeladene Schriften
echo '<div class="utb-card uk-card uk-card-default uk-card-small uk-margin-bottom">';
echo '<div class="uk-card-header">';
echo '<h2 class="uk-card-title utb-card-heading uk-margin-remove-bottom"><i class="fas fa-download" aria-hidden="true"></i> ' . $addon->i18n('fonts_downloaded_title') . '</h2>';
echo '<p class="uk-text-meta uk-margin-remove-top">' . $addon->i18n('fonts_downloaded_count', count($downloadedFonts)) . '</p>';
echo '</div>';
echo '<div class="uk-card-body">';

if (empty($downloadedFonts)) {
    echo '<p class="uk-text-center utb-muted uk-padding-small uk-margin-remove">' . $addon->i18n('fonts_downloaded_empty') . '</p>';
} else {
    echo '<ul class="utb-font-list uk-list uk-list-divider uk-margin-remove">';
    foreach ($downloadedFonts as $fontFamily => $fontData) {
        $fontFamily = (string) $fontFamily;
        $category = (string) ($fontData['category'] ?? '');
        echo '<li class="utb-font-item">';
        echo '<button type="button" class="utb-font-item-main" data-utb-font-search="' . rex_escape($fontFamily) . '" title="' . $addon->i18n('fonts_downloaded_search_tooltip') . '">';
        echo '<span class="utb-font-item-name" data-utb-font-family="' . rex_escape($fontFamily) . '">' . rex_escape($fontFamily) . '</span>';
        echo '<span class="utb-font-item-sample uk-text-small utb-muted" data-utb-font-family="' . rex_escape($fontFamily) . '">' . rex_escape($defaultPreviewText) . '</span>';
        echo '<span class="uk-text-small utb-muted">' . $addon->i18n('fonts_variants_count', count($fontData['variants'] ?? [])) . ' · ' . rex_escape($category) . '</span>';
        // Herkunft der Dateien (ältere Einträge ohne Angabe stammen von Google Fonts)
        $fontSourceKey = (string) ($fontData['source'] ?? 'google');
        $fontMeta = ['<span class="utb-badge utb-badge-source">' . $addon->i18n('fontsource' === $fontSourceKey ? 'fonts_source_fontsource' : 'fonts_source_google') . '</span>'];
        if ('' !== (string) ($fontData['version'] ?? '')) {
            $fontMeta[] = $addon->i18n('fonts_meta_version', (string) $fontData['version']);
        }
        if ('' !== (string) ($fontData['license'] ?? '')) {
            $fontMeta[] = $addon->i18n('fonts_meta_license', (string) $fontData['license']);
        }
        if (!empty($fontData['subsets']) && is_array($fontData['subsets'])) {
            $fontMeta[] = $addon->i18n('fonts_meta_subsets', implode(', ', array_map('strval', $fontData['subsets'])));
        }
        echo '<span class="utb-font-item-meta uk-text-small utb-muted">' . implode(' · ', $fontMeta) . '</span>';
        echo '</button>';
        echo '<button type="button" class="uk-button uk-button-danger uk-button-small" data-utb-font-delete="' . rex_escape($fontFamily) . '" uk-tooltip="' . $addon->i18n('fonts_delete') . '" aria-label="' . $addon->i18n('fonts_delete_label', $fontFamily) . '">';
        echo '<span uk-icon="icon: trash; ratio: 0.8" aria-hidden="true"></span>';
        echo '</button>';
        echo '</li>';
    }
    echo '</ul>';
}

echo '</div>';
echo '</div>';

// Systemschriften
echo '<div class="utb-card uk-card uk-card-default uk-card-small">';
echo '<div class="uk-card-header">';
echo '<h2 class="uk-card-title utb-card-heading uk-margin-remove-bottom"><i class="fas fa-laptop" aria-hidden="true"></i> ' . $addon->i18n('fonts_system_title') . '</h2>';
echo '<p class="uk-text-meta uk-margin-remove-top">' . $addon->i18n('fonts_system_count', count($systemFonts)) . '</p>';
echo '</div>';
echo '<div class="uk-card-body">';

echo '<p class="uk-text-small uk-margin-small-bottom">' . $addon->i18n('fonts_system_intro') . '</p>';

$systemCategories = [];
foreach ($systemFonts as $font) {
    $category = $font['category'] ?? 'other';
    if (!isset($systemCategories[$category])) {
        $systemCategories[$category] = 0;
    }
    $systemCategories[$category]++;
}

echo '<dl class="utb-font-stats">';
foreach ($systemCategories as $category => $count) {
    $categoryName = match ($category) {
        'serif' => $addon->i18n('fonts_category_serif'),
        'sans-serif' => $addon->i18n('fonts_category_sans_serif'),
        'monospace' => $addon->i18n('fonts_category_monospace'),
        'cursive' => $addon->i18n('fonts_category_cursive'),
        'fantasy' => $addon->i18n('fonts_category_fantasy'),
        default => $addon->i18n('fonts_category_other'),
    };

    echo '<div><dt>' . $categoryName . '</dt><dd><span class="utb-badge">' . (int) $count . '</span></dd></div>';
}
echo '</dl>';

echo '<p class="uk-text-small utb-muted uk-margin-small-top uk-margin-remove-bottom">' . $addon->i18n('fonts_system_help') . '</p>';

echo '</div>';
echo '</div>';

echo '</div>'; // uk-width-1-3
echo '</div>'; // grid

echo '</div>'; // container

echo '<script src="' . rex_escape($utbAsset('js/page-fonts.js')) . '" nonce="' . rex_response::getNonce() . '"></script>';
