<?php

/**
 * UIkit Theme Builder - Theme Editor
 */

$func = rex_request('func', 'string');
$themeName = rex_request('theme', 'string', 'new_theme');
if ('' === $themeName) {
    $themeName = 'new_theme';
}
$themeManager = new UikitThemeBuilder\UikitThemeBuilderManager();
$csrfToken = rex_csrf_token::factory('uikit-theme-editor');
$content = '';

# Widgets laden
$widgets = \UikitThemeBuilder\WidgetRegistry::editorWidgets();

// Bestehendes Theme? Dann ist der Theme Key fest (Umbenennen/Kopieren über die Theme-Übersicht)
$isExistingTheme = 'new_theme' !== $themeName && null !== $themeManager->loadTheme($themeName);

// Werte für ein erneutes Anzeigen nach einem Fehler (Eingaben sollen nicht verloren gehen)
$postedThemeData = null;
$postedThemeTitle = null;
$keyInputValue = 'new_theme' === $themeName ? '' : $themeName;
$savedSuccessfully = false;

# Theme speichern und kompilieren (= veröffentlichen)
if ($func === 'compile' && rex_post('compile', 'boolean')) {
    // Bei bestehenden Themes zählt der ursprüngliche Key aus der URL – ein geänderter theme_name wird ignoriert
    $newThemeKey = $isExistingTheme ? $themeName : trim(rex_post('theme_name', 'string', ''));
    $themeTitle = rex_post('theme_title', 'string', '');
    $themeData = [];

    // Widget-Daten verarbeiten – bei bestehenden Themes ohne nie gesetzte, unveränderte Standardwerte
    $storedTheme = $isExistingTheme ? $themeManager->loadTheme($themeName) : null;
    $themeData = \UikitThemeBuilder\ThemeFormData::collect(
        $widgets,
        $_POST,
        is_array($storedTheme['data'] ?? null) ? $storedTheme['data'] : null,
    );

    // Titel zu Theme-Daten hinzufügen
    // weitere Metadaten (z. B. aus einem Import) beibehalten
    $themeData['_meta'] = is_array($storedTheme['data']['_meta'] ?? null) ? $storedTheme['data']['_meta'] : [];
    // leeren Titel nur schreiben, wenn vorher einer gesetzt war (Speichern ohne Änderung bleibt verlustfrei)
    if ('' !== $themeTitle || array_key_exists('title', $themeData['_meta'])) {
        $themeData['_meta']['title'] = $themeTitle;
    }
    if (!$isExistingTheme || array_key_exists('key', $themeData['_meta'])) {
        $themeData['_meta']['key'] = $newThemeKey;
    }
    if ([] === $themeData['_meta']) {
        unset($themeData['_meta']);
    }

    if (!$csrfToken->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif (!preg_match('/^[a-z0-9_]+$/', $newThemeKey)) {
        echo rex_view::error(rex_i18n::msg('uikit_theme_builder_editor_error_key_invalid'));
    } elseif (strtolower($newThemeKey) === 'new_theme') {
        echo rex_view::error(rex_i18n::msg('uikit_theme_builder_editor_error_key_reserved'));
    } elseif (!$isExistingTheme && null !== $themeManager->loadTheme($newThemeKey)) {
        echo rex_view::error(rex_i18n::msg('uikit_theme_builder_editor_error_key_exists', $newThemeKey));
    } else {
        // Erst Theme speichern
        try {
            $themeManager->saveTheme($newThemeKey, $themeData);

            // Ab jetzt ist es ein bestehendes Theme (auch wenn das Kompilieren gleich scheitern sollte)
            $themeName = $newThemeKey;
            $keyInputValue = $newThemeKey;
            $isExistingTheme = true;

            // Dann kompilieren – das CSS ist danach sofort auf der Website aktiv
            try {
                $result = $themeManager->compileTheme($themeName, $themeData);
                if ($result['success']) {
                    $savedSuccessfully = true;
                    $cssSize = round(strlen((string) ($result['css'] ?? '')) / 1024, 1);
                    $successMessage = rex_i18n::msg('uikit_theme_builder_editor_saved', $themeName, rex_formatter::number($cssSize, [1]));
                    if (!empty($result['debug_output'])) {
                        $successMessage .= '<details class="utb-editor-debug"><summary>' . rex_i18n::msg('uikit_theme_builder_editor_debug_show') . '</summary>'
                            . '<div class="utb-editor-debug-body">' . $result['debug_output'] . '</div></details>';
                    }
                    echo rex_view::success($successMessage);
                } else {
                    echo rex_view::error(rex_i18n::msg('uikit_theme_builder_editor_compile_failed', (string) ($result['message'] ?? '')));
                }
            } catch (\Throwable $e) {
                echo rex_view::error(rex_i18n::msg('uikit_theme_builder_editor_compile_failed', $e->getMessage()));
            }
        } catch (\InvalidArgumentException $e) {
            // Validierungsfehler (z.B. reservierter Theme-Name)
            echo rex_view::error(rex_escape($e->getMessage()));
        } catch (\Throwable $e) {
            echo rex_view::error(rex_i18n::msg('uikit_theme_builder_editor_save_failed', $e->getMessage()));
        }
    }

    if (!$isExistingTheme) {
        // Neues Theme nicht gespeichert: Eingaben wieder anzeigen
        $postedThemeData = $themeData;
        $postedThemeTitle = $themeTitle;
        $keyInputValue = $newThemeKey;
    }
}

// Theme-Daten laden (nach dem Speichern: der gespeicherte Stand)
$currentThemeData = [];
$currentThemeTitle = '';
if (null !== $postedThemeData) {
    $currentThemeData = $postedThemeData;
    $currentThemeTitle = (string) $postedThemeTitle;
} elseif ($isExistingTheme) {
    $loadedTheme = $themeManager->loadTheme($themeName);
    if ($loadedTheme) {
        $currentThemeData = $loadedTheme['data'];
        $currentThemeTitle = $currentThemeData['_meta']['title'] ?? '';
    }
}


$themeListUrl = rex_url::backendPage('uikit_theme_builder/themes');
$editorUrl = $isExistingTheme
    ? rex_url::backendPage('uikit_theme_builder/editor', ['theme' => $themeName], false)
    : rex_url::backendPage('uikit_theme_builder/editor', [], false);
// Basis-URL des Frontends (auch bei Installation in einem Unterordner); Parameter previewtheme hängt das JS an
$previewBaseUrl = rex_url::frontend();

// Assets (UIkit, Icon Picker und Extended Icons lädt bereits boot.php).
// Direkt ausgeben: rex_view::addCssFile()/addJsFile() wirken auf einer Seite zu spät, der Kopf ist dann schon fertig.
$editorAddon = rex_addon::get('uikit_theme_builder');
$editorAsset = static function (string $file) use ($editorAddon): string {
    $path = $editorAddon->getAssetsPath($file);
    $version = is_file($path) ? (string) filemtime($path) : '';
    return $editorAddon->getAssetsUrl($file) . ('' !== $version ? '?v=' . $version : '');
};
echo '<link rel="stylesheet" href="' . rex_escape($editorAsset('css/backend-sidebar.css')) . '">';
echo '<link rel="stylesheet" href="' . rex_escape($editorAsset('css/theme-editor-actions.css')) . '">';

$t = static fn (string $key, string ...$args): string => rex_i18n::msg('uikit_theme_builder_editor_' . $key, ...$args);
$raw = static fn (string $key, string ...$args): string => rex_i18n::rawMsg('uikit_theme_builder_editor_' . $key, ...$args);

// Bereiche der Seitenleiste: Gruppen, getrennt durch Linien (wie Systemeinstellungen)
$sectionGroups = [
    'basics' => ['colors', 'typography', 'base'],
    'components' => ['form', 'buttons', 'card', 'search', 'navbar', 'components'],
    'layout' => ['spacing', 'breakpoints', 'container', 'borders', 'shadows'],
    'advanced' => ['component_selection', 'custom_styles', 'style_sets'],
];
$sectionIcons = [
    'general' => 'file-edit',
    'colors' => 'paint-bucket',
    'typography' => 'italic',
    'base' => 'file-text',
    'form' => 'pencil',
    'buttons' => 'play-circle',
    'spacing' => 'arrow-down-arrow-up',
    'card' => 'credit-card',
    'search' => 'search',
    'breakpoints' => 'laptop',
    'borders' => 'expand',
    'shadows' => 'copy',
    'container' => 'grid',
    'navbar' => 'menu',
    'components' => 'thumbnails',
    'component_selection' => 'list',
    'custom_styles' => 'code',
    'style_sets' => 'star',
];
$groupColors = ['general' => 'gray', 'basics' => 'blue', 'components' => 'green', 'layout' => 'orange', 'advanced' => 'purple'];
$widgetsByKey = [];
foreach ($widgets as $widget) {
    $widgetsByKey[$widget->getKey()] = $widget;
}
// Widgets, die in keiner Gruppe stehen (Erweiterungen), kommen in „Erweitert“
foreach (array_keys($widgetsByKey) as $widgetKey) {
    $inGroup = false;
    foreach ($sectionGroups as $keys) {
        $inGroup = $inGroup || in_array($widgetKey, $keys, true);
    }
    if (!$inGroup) {
        $sectionGroups['advanced'][] = $widgetKey;
    }
}

$displayName = '' !== $currentThemeTitle ? $currentThemeTitle : ($isExistingTheme ? $themeName : '');

$content = '<div class="utb-editor utb-studio-page">';

// Kopf: zurück, Titel, Schlüssel
$content .= '<div class="utb-studio-head">';
$content .= '<a class="utb-studio-back" href="' . $themeListUrl . '"><span uk-icon="icon: arrow-left" aria-hidden="true"></span> ' . $t('back') . '</a>';
$content .= '<div class="utb-studio-title">';
$content .= '<span class="utb-side-icon utb-c-blue utb-side-icon--large" aria-hidden="true"><span uk-icon="icon: paint-bucket"></span></span>';
$content .= '<div><h2>' . ($isExistingTheme ? rex_escape($displayName) : $t('new_theme')) . '</h2>';
$content .= '<p>' . ($isExistingTheme ? $t('lead_existing') . ' <code>' . rex_escape($themeName) . '</code>' : $t('lead_new')) . '</p></div>';
$content .= '</div>';
$content .= '</div>';

$content .= '<div class="utb-studio" data-utb-studio>';

// Seitenleiste
$content .= '<nav class="utb-sidebar" aria-label="' . $t('sections') . '">';
$content .= '<button type="button" class="utb-sidebar-item is-active" data-utb-nav="general" aria-current="true">'
    . '<span class="utb-side-icon utb-c-' . $groupColors['general'] . '" aria-hidden="true"><span uk-icon="icon: ' . $sectionIcons['general'] . '; ratio: 0.8"></span></span>'
    . '<span class="utb-sidebar-label">' . $t('section_general') . '</span></button>';
foreach ($sectionGroups as $groupKey => $keys) {
    $keys = array_values(array_filter($keys, static fn ($key) => isset($widgetsByKey[$key])));
    if ([] === $keys) {
        continue;
    }
    $content .= '<div class="utb-sidebar-sep" role="presentation"></div>';
    $content .= '<div class="utb-sidebar-group">' . $t('group_' . $groupKey) . '</div>';
    foreach ($keys as $key) {
        $widget = $widgetsByKey[$key];
        $content .= '<button type="button" class="utb-sidebar-item" data-utb-nav="' . rex_escape($key) . '">'
            . '<span class="utb-side-icon utb-c-' . $groupColors[$groupKey] . '" aria-hidden="true"><span uk-icon="icon: ' . rex_escape($sectionIcons[$key] ?? 'cog') . '; ratio: 0.8"></span></span>'
            . '<span class="utb-sidebar-label">' . rex_escape($widget->getName()) . '</span></button>';
    }
}
$content .= '</nav>';

// Formular mit den Bereichen
$formAction = $isExistingTheme
    ? rex_url::currentBackendPage(['theme' => $themeName])
    : rex_url::currentBackendPage();
$saveStateI18n = [
    'saving' => $raw('status_saving'),
    'dirty' => $raw('status_dirty'),
    'clean' => $raw('status_clean'),
    'icons' => [],
];
foreach (['close', 'trash', 'plus', 'minus', 'pencil', 'refresh', 'copy', 'search', 'paint-bucket', 'settings', 'cog', 'info', 'question', 'eye', 'move', 'image'] as $iconName) {
    $saveStateI18n['icons'][$iconName] = $raw('icon_' . str_replace('-', '_', $iconName));
}
$content .= '<form id="utb-theme-editor-form" action="' . $formAction . '" method="post" class="utb-studio-settings"'
    . ' data-utb-theme-key="' . rex_escape($isExistingTheme ? $themeName : 'new_theme') . '"'
    . ' data-utb-editor-url="' . rex_escape($editorUrl) . '"'
    . ' data-utb-preview-url="' . rex_escape($previewBaseUrl) . '"'
    . ' data-utb-i18n="' . rex_escape((string) json_encode($saveStateI18n)) . '"'
    . ($savedSuccessfully ? ' data-utb-saved="1"' : '')
    . '>';
$content .= '<input type="hidden" name="func" value="compile">';
$content .= $csrfToken->getHiddenField();

// Bereich „Allgemein“: Theme Key und Titel
$content .= '<section class="utb-panel is-active" data-utb-panel="general" aria-labelledby="utb-panel-title-general">';
$content .= '<header class="utb-panel-head"><h3 id="utb-panel-title-general">' . $t('section_general') . '</h3><p>' . $t('section_general_desc') . '</p></header>';
$content .= '<div class="utb-panel-body utb-editor-meta">';
$content .= '<div class="utb-editor-field uk-margin">';
$content .= '<label class="uk-form-label" for="theme-name-input">' . $t('key_label') . ($isExistingTheme ? '' : ' *') . ' <span class="uk-text-meta">' . $t('key_label_hint') . '</span></label>';
$content .= '<div class="uk-form-controls">';
if ($isExistingTheme) {
    $content .= '<input type="text" id="theme-name-input" name="theme_name" value="' . rex_escape($themeName) . '" class="uk-input" readonly aria-describedby="theme-name-help">';
    $content .= '<div id="theme-name-help" class="uk-text-meta uk-margin-small-top"><span uk-icon="icon: lock; ratio: 0.8" aria-hidden="true"></span> '
        . $raw('key_help_existing', '<a href="' . $themeListUrl . '">' . rex_escape($raw('themes_link')) . '</a>') . '</div>';
} else {
    $content .= '<input type="text" id="theme-name-input" name="theme_name" value="' . rex_escape($keyInputValue) . '" class="uk-input" required pattern="[a-z0-9_]+" title="' . $t('key_pattern') . '" placeholder="' . $t('key_placeholder') . '" aria-describedby="theme-name-help">';
    $content .= '<div id="theme-name-help" class="uk-text-meta uk-margin-small-top"><span uk-icon="icon: info; ratio: 0.8" aria-hidden="true"></span> ' . $t('key_help_new') . '</div>';
}
$content .= '</div></div>';
$content .= '<div class="utb-editor-field uk-margin">';
$content .= '<label class="uk-form-label" for="theme-title-input">' . $t('title_label') . ' <span class="uk-text-meta">' . $t('optional') . '</span></label>';
$content .= '<div class="uk-form-controls">';
$content .= '<input type="text" id="theme-title-input" name="theme_title" value="' . rex_escape($currentThemeTitle) . '" class="uk-input" placeholder="' . $t('title_placeholder') . '" aria-describedby="theme-title-help">';
$content .= '<div id="theme-title-help" class="uk-text-meta uk-margin-small-top"><span uk-icon="icon: info; ratio: 0.8" aria-hidden="true"></span> ' . $t('title_help') . '</div>';
$content .= '</div></div>';
$content .= '<div class="utb-panel-tip"><span uk-icon="icon: bolt" aria-hidden="true"></span><p>' . $t('live_tip') . '</p></div>';
$content .= '</div>';
$content .= '</section>';

// Bereiche der Widgets
foreach ($widgets as $widget) {
    $key = $widget->getKey();
    $content .= '<section class="utb-panel" data-utb-panel="' . rex_escape($key) . '" aria-labelledby="utb-panel-title-' . rex_escape($key) . '" hidden>';
    $content .= '<header class="utb-panel-head"><h3 id="utb-panel-title-' . rex_escape($key) . '">' . rex_escape($widget->getName()) . '</h3>'
        . '<p>' . rex_escape($widget->getDescription()) . '</p></header>';
    $content .= '<div class="utb-panel-body utb-section-body">';
    $content .= $widget->renderForm($currentThemeData[$key] ?? []);
    $content .= '</div>';
    $content .= '</section>';
}

// Aktionsleiste (sticky am unteren Rand)
$content .= '<div class="utb-editor-actions">';
$content .= '<div class="utb-editor-actions-inner">';
$content .= '<div class="utb-editor-actions-info">';
$content .= '<div class="utb-save-status" role="status" aria-live="polite">';
$content .= '<span class="utb-save-dot" aria-hidden="true"></span>';
$content .= '<span id="utb-save-status-text" class="uk-text-small">' . $t('status_clean') . '</span>';
$content .= '</div>';
$content .= '<div id="utb-save-hint" class="uk-text-small utb-save-hint">' . $t('save_hint') . '</div>';
$content .= '</div>';
$content .= '<div class="utb-action-group">';
$content .= '<button type="submit" name="compile" value="1" class="uk-button uk-button-primary utb-btn-save" data-utb-save-button="1" aria-describedby="utb-save-hint">';
$content .= '<span uk-icon="icon: check; ratio: 0.9" class="uk-margin-small-right" aria-hidden="true"></span>' . $t('save');
$content .= '</button>';
$content .= '<a href="' . $themeListUrl . '" class="uk-button uk-button-default utb-btn-cancel">' . $t('discard') . '</a>';
$content .= '</div>';
$content .= '</div>';
$content .= '</div>';

$content .= '</form>';

// Live-Vorschau
$hasLinkmap = rex_addon::get('structure')->isAvailable() && class_exists(rex_var_link::class)
    && rex::requireUser()->getComplexPerm('structure')->hasStructurePerm();
$liveConfig = [
    'api' => rex_url::backendController(['rex-api-call' => 'uikit_theme_preview', '_csrf_token' => rex_csrf_token::factory(rex_api_uikit_theme_preview::CSRF_KEY)->getValue()], false),
    'sample' => $previewBaseUrl,
    'theme' => $isExistingTheme ? $themeName : 'new_theme',
    'compileOnLoad' => !$isExistingTheme || null !== $postedThemeData,
    'i18n' => [
        'live' => $raw('live_status_live'),
        'published' => $raw('live_status_published'),
        'updating' => $raw('live_status_updating'),
        'error' => $raw('live_status_error'),
        'noThemeCss' => $raw('live_notice_no_theme_css'),
        'otherTheme' => $raw('live_notice_other_theme'),
        'crossOrigin' => $raw('live_notice_cross_origin'),
        'chooseArticle' => $raw('live_notice_choose_article'),
        'loadError' => $raw('live_notice_load_error'),
    ],
];
$content .= '<aside class="utb-live" id="utb-live" aria-label="' . $t('live_title') . '" data-utb-live="' . rex_escape((string) json_encode($liveConfig)) . '">';
$content .= '<div class="utb-live-toolbar">';
$content .= '<div class="utb-segmented" role="group" aria-label="' . $t('live_source') . '">';
$content .= '<button type="button" class="is-active" data-utb-live-source="sample" aria-pressed="true">' . $t('live_source_sample') . '</button>';
$content .= '<button type="button" data-utb-live-source="page" aria-pressed="false"' . ($hasLinkmap ? '' : ' disabled title="' . $t('live_source_page_unavailable') . '"') . '>' . $t('live_source_page') . '</button>';
$content .= '</div>';
$content .= '<div class="utb-segmented utb-live-sizes" role="group" aria-label="' . $t('live_sizes') . '">';
foreach (['desktop' => 'desktop', 'tablet' => 'tablet', 'mobile' => 'phone'] as $size => $icon) {
    $content .= '<button type="button" data-utb-live-size="' . $size . '"' . ('desktop' === $size ? ' class="is-active" aria-pressed="true"' : ' aria-pressed="false"')
        . ' title="' . $t('live_size_' . $size) . '" aria-label="' . $t('live_size_' . $size) . '"><span uk-icon="icon: ' . $icon . '; ratio: 0.85" aria-hidden="true"></span></button>';
}
$content .= '</div>';
$content .= '<span class="utb-live-status" data-utb-live-status role="status" aria-live="polite"><span class="utb-live-dot" aria-hidden="true"></span><span data-utb-live-status-text>' . $t('live_status_published') . '</span></span>';
$content .= '<a class="utb-live-open" href="#" data-utb-live-open target="_blank" rel="noopener" title="' . $t('live_open') . '" aria-label="' . $t('live_open') . '"><span uk-icon="icon: push; ratio: 0.85" aria-hidden="true"></span></a>';
$content .= '</div>';
if ($hasLinkmap) {
    $content .= '<div class="utb-live-article" data-utb-live-article hidden>';
    $content .= '<label class="utb-live-article-label" for="REX_LINK_utb_live_NAME">' . $t('live_article') . '</label>';
    $content .= rex_var_link::getWidget('utb_live', 'utb_live_article', '');
    $content .= '</div>';
}
$content .= '<p class="utb-live-notice" data-utb-live-notice hidden></p>';
$content .= '<div class="utb-live-stage">';
$content .= '<div class="utb-live-frame is-desktop" data-utb-live-frame>';
$content .= '<iframe title="' . $t('live_title') . '" data-utb-live-iframe></iframe>';
$content .= '</div>';
$content .= '</div>';
$content .= '<p class="utb-live-foot">' . $t('live_foot') . '</p>';
$content .= '</aside>';

$content .= '</div>'; // studio
$content .= '</div>'; // page

echo $content;
echo '<script src="' . rex_escape($editorAsset('js/theme-editor-save-state.js')) . '" nonce="' . rex_response::getNonce() . '"></script>';
echo '<script src="' . rex_escape($editorAsset('js/theme-editor-widgets.js')) . '" nonce="' . rex_response::getNonce() . '"></script>';
echo '<script src="' . rex_escape($editorAsset('js/shadow-designer.js')) . '" nonce="' . rex_response::getNonce() . '"></script>';
echo '<script src="' . rex_escape($editorAsset('js/theme-editor-studio.js')) . '" nonce="' . rex_response::getNonce() . '"></script>';
