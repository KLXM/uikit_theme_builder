<?php

/**
 * Custom Icons - Verwaltung von eigenen SVG-Icons
 */

use UikitThemeBuilder\CustomIconManager;
use UikitThemeBuilder\CustomIconBuilder;
use UikitThemeBuilder\IconImporter;

$addon = rex_addon::get('uikit_theme_builder');
$iconManager = new CustomIconManager();
$iconBuilder = new CustomIconBuilder();

$content = '';
$message = '';

// Seiten-Stile (hell/dunkel, mobil) – direkt eingebunden, da der Seitenkopf bereits ausgegeben ist
$utbPageCss = rex_path::addonAssets('uikit_theme_builder', 'css/backend-pages.css');
echo '<link rel="stylesheet" href="' . rex_url::addonAssets('uikit_theme_builder', 'css/backend-pages.css') . (is_file($utbPageCss) ? '?v=' . filemtime($utbPageCss) : '') . '">';

// CSRF-Schutz für das Löschen von Icons (Link trägt den Token)
$iconActionToken = rex_csrf_token::factory('uikit-icon-actions');

// Action Handling
$action = rex_request('action', 'string');

// Import Icons
// Import, Hochladen, Neuaufbau verändern Dateien: nur mit gültigem CSRF-Token
if (in_array($action, ['import', 'upload_code', 'upload', 'rebuild', 'renormalize'], true) && !$iconActionToken->isValid()) {
    echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    $action = '';
}

if ($action === 'import' && rex_post('submit_import', 'boolean')) {
    if (isset($_FILES['icon_import_file']) && $_FILES['icon_import_file']['error'] === UPLOAD_ERR_OK) {
        $importer = new IconImporter();
        
        // Prüfen ob ZIP oder SVG
        $fileType = $_FILES['icon_import_file']['type'];
        $fileName = $_FILES['icon_import_file']['name'];
        
        if (strpos($fileType, 'zip') !== false || pathinfo($fileName, PATHINFO_EXTENSION) === 'zip') {
            // ZIP Import
            $result = $importer->importFromZip($_FILES['icon_import_file']['tmp_name']);
        } else {
            // Einzelne SVG-Datei
            $result = $importer->importMultipleFiles([$_FILES['icon_import_file']]);
        }
        
        if ($result['success']) {
            // Icons neu kompilieren nach Import
            $iconBuilder->rebuild();
            
            $msg = $addon->i18n('icons_import_success', (int) $result['imported_count']);
            if (!empty($result['warnings'])) {
                $msg .= '<br><strong>' . $addon->i18n('icons_warnings') . '</strong><ul>';
                foreach ($result['warnings'] as $warning) {
                    $msg .= '<li>' . rex_escape($warning) . '</li>';
                }
                $msg .= '</ul>';
            }
            $message = rex_view::success($msg);
        } else {
            $msg = $addon->i18n('icons_import_error');
            if (!empty($result['errors'])) {
                $msg .= '<ul>';
                foreach ($result['errors'] as $error) {
                    $msg .= '<li>' . rex_escape($error) . '</li>';
                }
                $msg .= '</ul>';
            }
            $message = rex_view::error($msg);
        }
    } else {
        $message = rex_view::error($addon->i18n('icons_import_no_file'));
    }
}

// Upload Icon via Textarea (SVG Code)
if ($action === 'upload_code' && rex_post('submit_code', 'boolean')) {
    $name = rex_post('icon_name_code', 'string');
    $category = rex_post('icon_category_code', 'string', 'custom');
    $tags = array_filter(explode(',', rex_post('icon_tags_code', 'string')));
    $svgCode = rex_post('svg_code', 'string');
    
    if (!empty($svgCode) && !empty($name)) {
        // Temporäre Datei erstellen
        $tmpFile = rex_path::addonCache('uikit_theme_builder', 'tmp_svg_' . uniqid() . '.svg');
        file_put_contents($tmpFile, $svgCode);
        
        // Als Upload-Array strukturieren
        $fileArray = [
            'name' => $name . '.svg',
            'tmp_name' => $tmpFile,
            'error' => UPLOAD_ERR_OK,
            'size' => strlen($svgCode)
        ];
        
        $result = $iconManager->uploadIcon($fileArray, $name, $category, $tags);
        
        // Temp-Datei löschen
        if (file_exists($tmpFile)) {
            unlink($tmpFile);
        }
        
        if ($result['success']) {
            $message = rex_view::success($result['message']);
        } else {
            $message = rex_view::error($result['message']);
        }
    } else {
        $message = rex_view::error($addon->i18n('icons_code_missing'));
    }
}

// Upload Icon via File
if ($action === 'upload' && rex_post('submit', 'boolean')) {
    $name = rex_post('icon_name', 'string');
    $category = rex_post('icon_category', 'string', 'custom');
    $tags = array_filter(explode(',', rex_post('icon_tags', 'string')));
    
    if (isset($_FILES['icon_file']) && $_FILES['icon_file']['error'] === UPLOAD_ERR_OK) {
        $result = $iconManager->uploadIcon($_FILES['icon_file'], $name, $category, $tags);
        
        if ($result['success']) {
            $message = rex_view::success($result['message']);
        } else {
            $message = rex_view::error($result['message']);
        }
    } else {
        $message = rex_view::error($addon->i18n('icons_upload_no_file'));
    }
}

// Delete Icon
if ($action === 'delete' && !$iconActionToken->isValid()) {
    $message = rex_view::error($addon->i18n('icons_delete_token_invalid'));
} elseif ($action === 'delete') {
    $name = rex_request('icon', 'string');
    if (!empty($name)) {
        $result = $iconManager->deleteIcon($name);
        if ($result['success']) {
            $message = rex_view::success($result['message']);
        } else {
            $message = rex_view::error($result['message']);
        }
    }
}

// Rebuild Icons
if ($action === 'rebuild') {
    $result = $iconBuilder->rebuild();
    if ($result['success']) {
        $message = rex_view::success(
            $addon->i18n('icons_rebuild_success') . '<br>'
            . $addon->i18n('icons_rebuild_uikit', (int) $result['uikit_count']) . '<br>'
            . $addon->i18n('icons_rebuild_custom', (int) $result['custom_count']) . '<br>'
            . $addon->i18n('icons_rebuild_total', (int) $result['total_count'])
        );
    } else {
        $message = rex_view::error($result['message']);
    }
}

// Re-Normalize Icons (alle Icons neu normalisieren)
if ($action === 'renormalize') {
    $customIcons = $iconManager->getCustomIcons();
    $count = 0;
    $errors = [];
    
    foreach ($customIcons as $icon) {
        // Icon neu normalisieren (überschreibt Datei)
        $result = $iconManager->renormalizeIcon($icon['name']);
        
        if ($result['success']) {
            $count++;
        } else {
            $errors[] = $icon['name'] . ': ' . $result['message'];
        }
    }
    
    // Nach erfolgreichem Re-Normalize auch neu kompilieren
    if ($count > 0) {
        $iconBuilder->rebuild();
    }
    
    if (empty($errors)) {
        $message = rex_view::success($addon->i18n('icons_renormalize_success', $count));
    } else {
        $message = rex_view::warning($addon->i18n('icons_renormalize_partial', $count) . '<br>' . implode('<br>', array_map('rex_escape', $errors)));
    }
}

echo $message;

// Statistiken
$stats = $iconManager->getStats();
$customIcons = $iconManager->getCustomIcons();

// Kategorien und Icon-Bibliotheken (Bibliotheksnamen und Lizenzen werden nicht übersetzt)
$iconCategories = [
    'custom' => 'Custom',
    'brands' => 'Brands',
    'interface' => 'Interface',
    'navigation' => 'Navigation',
];
$renderCategoryOptions = static function () use ($iconCategories): string {
    $html = '';
    foreach ($iconCategories as $value => $label) {
        $html .= '<option value="' . rex_escape($value) . '">' . rex_escape($label) . '</option>';
    }
    return $html;
};
$iconLibraries = [
    ['https://fontawesome.com/search?o=r&m=free', 'Font Awesome', '2.000+ Icons (Free)', 'icons_lib_fontawesome'],
    ['https://heroicons.com', 'Heroicons', '292 Icons (MIT)', 'icons_lib_heroicons'],
    ['https://feathericons.com', 'Feather Icons', '287 Icons (MIT)', 'icons_lib_feather'],
    ['https://remixicon.com', 'Remix Icon', '2.800+ Icons (Apache)', 'icons_lib_remix'],
    ['https://phosphoricons.com', 'Phosphor Icons', '1.200+ Icons (MIT)', 'icons_lib_phosphor'],
    ['https://lucide.dev', 'Lucide', '1.400+ Icons (ISC)', 'icons_lib_lucide'],
    ['https://tabler.io/icons', 'Tabler Icons', '5.200+ Icons (MIT)', 'icons_lib_tabler'],
    ['https://icons.getbootstrap.com', 'Bootstrap Icons', '2.000+ Icons (MIT)', 'icons_lib_bootstrap'],
    ['https://iconoir.com', 'Iconoir', '1.500+ Icons (MIT)', 'icons_lib_iconoir'],
];

$nameHelp = $addon->i18n('icons_name_pattern');
$namePlaceholder = $addon->i18n('icons_name_placeholder');
$tagsLabel = $addon->i18n('icons_tags');

// Header
$content .= '<div class="utb-page utb-icons-page">';
$content .= '<header class="utb-icons-header uk-section uk-section-small">
    <div class="uk-container uk-container-large">
        <div class="utb-icons-header-inner">
            <div>
                <h1 class="utb-icons-title">
                    <span uk-icon="icon: star; ratio: 1.2" class="uk-margin-small-right utb-accent" aria-hidden="true"></span>
                    ' . $addon->i18n('icons_title') . '
                </h1>
                <p class="utb-icons-lead">' . $addon->i18n('icons_lead') . '</p>
            </div>
            <div class="utb-stats">
                <div>
                    <div class="utb-stat-value">' . (int) $stats['total'] . '</div>
                    <div class="utb-stat-label">' . $addon->i18n('icons_stat_count') . '</div>
                </div>
                <div>
                    <div class="utb-stat-value">' . round($stats['total_size'] / 1024, 1) . ' KB</div>
                    <div class="utb-stat-label">' . $addon->i18n('icons_stat_size') . '</div>
                </div>
            </div>
        </div>
    </div>
</header>';

// Info-Box
$content .= '<section class="uk-section uk-section-small">
    <div class="uk-container uk-container-large">
        <div class="utb-info uk-alert">
            <div class="uk-grid-small" uk-grid>
                <div class="uk-width-1-1 uk-width-expand@m">
                    <h2 class="utb-info-title uk-margin-remove"><span uk-icon="info" aria-hidden="true"></span> ' . $addon->i18n('icons_howto_title') . '</h2>
                    <ol class="uk-margin-small-top">
                        <li>' . $addon->i18n('icons_howto_step1') . '</li>
                        <li>' . $addon->i18n('icons_howto_step2') . '</li>
                        <li>' . $addon->i18n('icons_howto_step3') . '</li>
                        <li>' . $addon->i18n('icons_howto_step4') . ' <code class="utb-code">&lt;span uk-icon="custom-my-icon"&gt;&lt;/span&gt;</code></li>
                    </ol>
                </div>
                <div class="uk-width-1-1 uk-width-auto@m">
                    <div class="utb-icon-actions">
                        <div class="uk-button-group">
                            <a href="' . rex_url::currentBackendPage(['action' => 'rebuild'] + $iconActionToken->getUrlParams()) . '" class="utb-btn-primary uk-button uk-button-primary" uk-tooltip="title: ' . $addon->i18n('icons_rebuild_help') . '">
                                <span uk-icon="refresh" aria-hidden="true"></span> ' . $addon->i18n('icons_rebuild') . '
                            </a>
                            <a href="' . rex_url::currentBackendPage(['action' => 'renormalize'] + $iconActionToken->getUrlParams()) . '" class="utb-btn-primary uk-button uk-button-primary" uk-tooltip="title: ' . $addon->i18n('icons_renormalize_help') . '">
                                <span uk-icon="cog" aria-hidden="true"></span> ' . $addon->i18n('icons_renormalize') . '
                            </a>
                        </div>
                        <div class="uk-button-group">
                            <button class="utb-btn-default uk-button uk-button-default uk-button-small" type="button" uk-toggle="target: #import-modal">
                                <span uk-icon="cloud-upload" aria-hidden="true"></span> ' . $addon->i18n('icons_import') . '
                            </button>
                            <a href="' . rex_url::backendController(['rex-api-call' => 'uikit_icons_export']) . '" class="utb-btn-default uk-button uk-button-default uk-button-small">
                                <span uk-icon="cloud-download" aria-hidden="true"></span> ' . $addon->i18n('icons_export') . '
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>';

// Upload-Formular
$content .= '<section class="uk-section uk-section-small">
    <div class="uk-container uk-container-large">

        <ul class="utb-tabs" uk-tab>
            <li><a href="#"><span uk-icon="upload" aria-hidden="true"></span> ' . $addon->i18n('icons_tab_upload') . '</a></li>
            <li><a href="#"><span uk-icon="code" aria-hidden="true"></span> ' . $addon->i18n('icons_tab_code') . '</a></li>
            <li><a href="#"><span uk-icon="world" aria-hidden="true"></span> ' . $addon->i18n('icons_tab_sources') . '</a></li>
        </ul>

        <div class="uk-switcher">
            <!-- Tab 1: Datei hochladen -->
            <div>
                <div class="utb-card uk-card uk-card-default">
                    <div class="uk-card-header">
                        <h2 class="uk-card-title utb-card-heading">
                            <span uk-icon="upload" aria-hidden="true"></span> ' . $addon->i18n('icons_upload_title') . '
                        </h2>
                    </div>
                    <div class="uk-card-body">
                        <form method="post" enctype="multipart/form-data">
                            <input type="hidden" name="action" value="upload" />
                            ' . $iconActionToken->getHiddenField() . '

                            <div class="uk-grid-small" uk-grid>
                                <div class="uk-width-1-1 uk-width-1-3@m">
                                    <label class="uk-form-label" for="utb-icon-file">' . $addon->i18n('icons_file_label') . '</label>
                                    <div uk-form-custom="target: true" class="uk-width-1-1">
                                        <input type="file" name="icon_file" id="utb-icon-file" accept=".svg" required />
                                        <button class="uk-button uk-button-default uk-width-1-1" type="button" tabindex="-1">
                                            <span uk-icon="cloud-upload" aria-hidden="true"></span> ' . $addon->i18n('icons_choose_file') . '
                                        </button>
                                    </div>
                                    <div class="uk-text-meta uk-margin-small-top">' . $addon->i18n('icons_file_help') . '</div>
                                </div>

                                <div class="uk-width-1-1 uk-width-1-3@m">
                                    <label class="uk-form-label" for="utb-icon-name">' . $addon->i18n('icons_name') . '</label>
                                    <input type="text" name="icon_name" id="utb-icon-name" class="uk-input" placeholder="' . $namePlaceholder . '" required
                                           pattern="[a-z0-9\-]+" title="' . $nameHelp . '" />
                                    <div class="uk-text-meta uk-margin-small-top">' . $nameHelp . '</div>
                                </div>

                                <div class="uk-width-1-2@s uk-width-1-6@m">
                                    <label class="uk-form-label" for="utb-icon-category">' . $addon->i18n('icons_category') . '</label>
                                    <select name="icon_category" id="utb-icon-category" class="uk-select">' . $renderCategoryOptions() . '</select>
                                </div>

                                <div class="uk-width-1-2@s uk-width-1-6@m">
                                    <label class="uk-form-label" for="utb-icon-tags">' . $tagsLabel . '</label>
                                    <input type="text" name="icon_tags" id="utb-icon-tags" class="uk-input" placeholder="logo,brand" />
                                </div>
                            </div>

                            <div class="uk-margin-top">
                                <button type="submit" name="submit" value="1" class="uk-button uk-button-primary">
                                    <span uk-icon="check" aria-hidden="true"></span> ' . $addon->i18n('icons_upload_submit') . '
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tab 2: SVG-Code -->
            <div>
                <div class="utb-card uk-card uk-card-default">
                    <div class="uk-card-header">
                        <h2 class="uk-card-title utb-card-heading">
                            <span uk-icon="code" aria-hidden="true"></span> ' . $addon->i18n('icons_tab_code') . '
                        </h2>
                    </div>
                    <div class="uk-card-body">
                        <form method="post">
                            <input type="hidden" name="action" value="upload_code" />
                            ' . $iconActionToken->getHiddenField() . '

                            <div class="uk-margin">
                                <label class="uk-form-label" for="utb-svg-code">' . $addon->i18n('icons_svg_code') . '</label>
                                <textarea name="svg_code" id="utb-svg-code" class="uk-textarea" rows="8" required aria-describedby="utb-svg-code-help"
                                          placeholder="<svg xmlns=&quot;http://www.w3.org/2000/svg&quot; viewBox=&quot;0 0 20 20&quot;>...</svg>"></textarea>
                                <div id="utb-svg-code-help" class="uk-text-meta uk-margin-small-top">
                                    <span uk-icon="icon: info; ratio: 0.7" aria-hidden="true"></span>
                                    ' . $addon->i18n('icons_svg_code_help') . '
                                </div>
                            </div>

                            <div class="uk-grid-small" uk-grid>
                                <div class="uk-width-1-1 uk-width-1-2@m">
                                    <label class="uk-form-label" for="utb-icon-name-code">' . $addon->i18n('icons_name') . '</label>
                                    <input type="text" name="icon_name_code" id="utb-icon-name-code" class="uk-input" placeholder="' . $namePlaceholder . '" required
                                           pattern="[a-z0-9\-]+" title="' . $nameHelp . '" />
                                    <div class="uk-text-meta uk-margin-small-top">' . $nameHelp . '</div>
                                </div>

                                <div class="uk-width-1-2@s uk-width-1-4@m">
                                    <label class="uk-form-label" for="utb-icon-category-code">' . $addon->i18n('icons_category') . '</label>
                                    <select name="icon_category_code" id="utb-icon-category-code" class="uk-select">' . $renderCategoryOptions() . '</select>
                                </div>

                                <div class="uk-width-1-2@s uk-width-1-4@m">
                                    <label class="uk-form-label" for="utb-icon-tags-code">' . $tagsLabel . '</label>
                                    <input type="text" name="icon_tags_code" id="utb-icon-tags-code" class="uk-input" placeholder="logo,brand" />
                                </div>
                            </div>

                            <div class="uk-margin-top">
                                <button type="submit" name="submit_code" value="1" class="uk-button uk-button-primary">
                                    <span uk-icon="check" aria-hidden="true"></span> ' . $addon->i18n('icons_code_submit') . '
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Tab 3: Icon-Quellen -->
            <div>
                <div class="utb-card uk-card uk-card-default">
                    <div class="uk-card-header">
                        <h2 class="uk-card-title utb-card-heading">
                            <span uk-icon="world" aria-hidden="true"></span> ' . $addon->i18n('icons_sources_title') . '
                        </h2>
                    </div>
                    <div class="uk-card-body">
                        <p class="utb-muted">' . $addon->i18n('icons_sources_intro') . '</p>
                        <div class="uk-grid-small uk-child-width-1-2@s uk-child-width-1-3@m" uk-grid>';
foreach ($iconLibraries as [$libUrl, $libName, $libCount, $libNoteKey]) {
    $content .= '
                            <div>
                                <a href="' . rex_escape($libUrl) . '" target="_blank" rel="noopener" class="uk-link-reset">
                                    <div class="utb-card uk-card uk-card-small uk-card-default uk-card-hover uk-card-body">
                                        <h3 class="utb-lib-title uk-margin-small-bottom">' . rex_escape($libName) . '</h3>
                                        <p class="utb-muted uk-text-small uk-margin-remove">' . rex_escape($libCount) . '</p>
                                        <p class="uk-text-small uk-margin-small-top">' . $addon->i18n($libNoteKey) . '</p>
                                    </div>
                                </a>
                            </div>';
}
$content .= '
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>';

// Icon-Grid
$content .= '<section class="uk-section">
    <div class="uk-container uk-container-large">
        <div class="utb-card uk-card uk-card-default">
            <div class="uk-card-header">
                <h2 class="uk-card-title utb-card-heading">
                    <span uk-icon="grid" aria-hidden="true"></span> ' . $addon->i18n('icons_grid_title', count($customIcons)) . '
                </h2>
            </div>
            <div class="uk-card-body">';

if (empty($customIcons)) {
    $content .= '<div class="uk-alert uk-alert-warning">
                    <span uk-icon="warning" aria-hidden="true"></span> ' . $addon->i18n('icons_empty') . '
                 </div>';
} else {
    $content .= '<div class="uk-grid-small uk-child-width-1-2 uk-child-width-1-3@s uk-child-width-1-4@m uk-child-width-1-5@l uk-child-width-1-6@xl" uk-grid>';

    foreach ($customIcons as $icon) {
        $deleteUrl = rex_url::currentBackendPage(['action' => 'delete', 'icon' => $icon['name']] + $iconActionToken->getUrlParams());

        $content .= '<div>
            <div class="utb-card uk-card uk-card-default uk-card-small uk-card-hover">
                <div class="uk-card-body uk-text-center">
                    <div class="uk-inline uk-width-1-1">
                        <span uk-icon="icon: ' . rex_escape($icon['full_name']) . '; ratio: 2.5" aria-hidden="true"></span>
                        <div class="uk-position-top-right uk-padding-small">
                            <a href="' . $deleteUrl . '" class="uk-icon-button utb-icon-delete"
                               uk-icon="trash" uk-tooltip="title: ' . $addon->i18n('icons_delete') . '" aria-label="' . $addon->i18n('icons_delete_label', $icon['name']) . '"
                               data-confirm="' . $addon->i18n('icons_delete_confirm', $icon['name']) . '"></a>
                        </div>
                    </div>
                    <div class="uk-margin-small-top uk-text-small uk-text-bold">' . rex_escape($icon['name']) . '</div>
                    <div class="utb-muted uk-text-small">' . rex_escape($icon['category']) . '</div>
                    <div class="utb-muted uk-text-small">' . round($icon['size'] / 1024, 1) . ' KB</div>
                </div>
                <div class="uk-card-footer uk-padding-small">
                    <code class="utb-code utb-code-small">custom-' . rex_escape($icon['name']) . '</code>
                </div>
            </div>
        </div>';
    }

    $content .= '</div>';
}

$content .= '    </div>
        </div>
    </div>
</section>';
$content .= '</div>'; // utb-page

// Import-Dialog
$content .= '
<div id="import-modal" class="utb-modal" uk-modal>
    <div class="uk-modal-dialog">
        <button class="uk-modal-close-default" type="button" uk-close aria-label="' . $addon->i18n('icons_close') . '"></button>
        <div class="uk-modal-header">
            <h2 class="uk-modal-title">' . $addon->i18n('icons_import_title') . '</h2>
        </div>
        <div class="uk-modal-body">
            <form method="post" enctype="multipart/form-data" action="' . rex_url::currentBackendPage(['action' => 'import']) . '">
                ' . $iconActionToken->getHiddenField() . '
                <div class="uk-margin">
                    <label class="uk-form-label" for="icon_import_file">' . $addon->i18n('icons_import_file') . '</label>
                    <div uk-form-custom="target: true" class="uk-width-1-1">
                        <input type="file" name="icon_import_file" id="icon_import_file" accept=".zip,.svg" required>
                        <button class="uk-button uk-button-default uk-width-1-1" type="button" tabindex="-1">
                            <span uk-icon="icon: cloud-upload" aria-hidden="true"></span> ' . $addon->i18n('icons_choose_file') . '
                        </button>
                    </div>
                    <div class="uk-text-meta uk-margin-small-top">
                        ' . $addon->i18n('icons_import_zip_help') . '<br>
                        ' . $addon->i18n('icons_import_svg_help') . '
                    </div>
                </div>

                <div class="uk-alert uk-alert-primary">
                    <span uk-icon="info" aria-hidden="true"></span>
                    ' . $addon->i18n('icons_import_rename_note') . '
                </div>

                <div class="uk-margin">
                    <button class="uk-button uk-button-primary uk-width-1-1" type="submit" name="submit_import" value="1">
                        <span uk-icon="icon: upload" aria-hidden="true"></span> ' . $addon->i18n('icons_import') . '
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
';

// Fragment ausgeben
$fragment = new rex_fragment();
$fragment->setVar('title', $addon->i18n('icons_title'), false);
$fragment->setVar('body', $content, false);
echo $fragment->parse('core/page/section.php');

// Extended Icons laden (enthält ALLE Icons: UIkit Standard + Custom)
if ($iconBuilder->hasExtendedIcons()) {
    echo '<script src="' . rex_escape($iconBuilder->getExtendedIconsUrl()) . '" nonce="' . rex_response::getNonce() . '"></script>';
}
