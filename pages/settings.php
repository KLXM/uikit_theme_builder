<?php

/**
 * UIKit Theme Builder - Einstellungen
 *
 * Backend: welches Theme, wo es wirkt (nur Vorschauen / ganzes Backend) und welche Bereiche als Vorschau gelten.
 * Dazu Google Fonts und Protokoll.
 */

use UikitThemeBuilder\BackendIntegration;
use UikitThemeBuilder\CssScoper;

$addon = rex_addon::get('uikit_theme_builder');
$sections = [
    'backend' => ['settings_fieldset_backend', 'settings_section_backend_desc', 'desktop', 'blue'],
    'fonts' => ['settings_fieldset_fonts', 'settings_section_fonts_desc', 'italic', 'green'],
    'log' => ['settings_fieldset_log', 'settings_section_log_desc', 'file-text', 'gray'],
];
$section = rex_request('section', 'string', 'backend');
if (!isset($sections[$section])) {
    $section = 'backend';
}

// Je Bereich ein eigenes Formular: rex_config_form speichert nur die Felder, die es enthält
$form = rex_config_form::factory('uikit_theme_builder');
$form->addParam('section', $section);

if ('backend' === $section) {

    $themeSelect = $form->addSelectField('backend_theme', null, ['class' => 'form-control selectpicker']);
    $themeSelect->setLabel($addon->i18n('settings_theme'));
    $themeSelect->setNotice($addon->i18n('settings_theme_notice'));
    $select = $themeSelect->getSelect();
    $select->addOption(rex_i18n::rawMsg('uikit_theme_builder_settings_theme_none'), '');
    $select->addOption(rex_i18n::rawMsg('uikit_theme_builder_settings_theme_domain'), BackendIntegration::DOMAIN_THEME);
    $themesDir = rex_path::addonData('uikit_theme_builder', 'themes/saved/');
    foreach (is_dir($themesDir) ? (glob($themesDir . '*.json') ?: []) : [] as $themeFile) {
        $themeName = basename($themeFile, '.json');
        $themeData = json_decode((string) file_get_contents($themeFile), true);
        $select->addOption((string) ($themeData['name'] ?? $themeName), $themeName);
    }

    $mode = $form->addRadioField('backend_mode');
    $mode->setLabel($addon->i18n('settings_mode'));
    $mode->addOption(rex_i18n::rawMsg('uikit_theme_builder_settings_mode_scoped'), 'scoped');
    $mode->addOption(rex_i18n::rawMsg('uikit_theme_builder_settings_mode_full'), 'full');
    if (!in_array((string) $addon->getConfig('backend_mode', ''), BackendIntegration::MODES, true)) {
        $mode->setValue('scoped');
    }

    $scope = $form->addTextAreaField('backend_scope', null, ['class' => 'form-control', 'rows' => 4, 'placeholder' => CssScoper::DEFAULT_SCOPE, 'spellcheck' => 'false']);
    $scope->setLabel($addon->i18n('settings_scope'));
    $scope->setNotice($addon->i18n('settings_scope_notice', str_replace("\n", ', ', CssScoper::DEFAULT_SCOPE)));
} elseif ('fonts' === $section) {
    $fontSource = $form->addRadioField('font_source');
    $fontSource->setLabel($addon->i18n('settings_font_source'));
    $fontSource->addOption(rex_i18n::rawMsg('uikit_theme_builder_settings_font_source_fontsource'), 'fontsource');
    $fontSource->addOption(rex_i18n::rawMsg('uikit_theme_builder_settings_font_source_google'), 'google');
    $fontSource->setNotice($addon->i18n('settings_font_source_notice'));
    // Standard Fontsource (auch solange die Einstellung noch nie gespeichert wurde)
    if (!in_array((string) $addon->getConfig('font_source', ''), ['fontsource', 'google'], true)) {
        $fontSource->setValue('fontsource');
    }
    $field = $form->addInputField('text', 'google_fonts_api_key', null, ['class' => 'form-control', 'autocomplete' => 'off', 'spellcheck' => 'false']);
    $field->setLabel($addon->i18n('settings_api_key'));
    $field->setNotice(rex_i18n::rawMsg('uikit_theme_builder_settings_api_key_notice', '<a href="https://developers.google.com/fonts/docs/developer_api#APIKey" target="_blank" rel="noopener">' . $addon->i18n('settings_api_key_link') . '</a>'));
} else {
    $debug = $form->addCheckboxField('debug_log');
    $debug->setLabel($addon->i18n('settings_debug'));
    $debug->addOption(rex_i18n::rawMsg('uikit_theme_builder_settings_debug_option'), 1);
}

// Hinweis zum aktuellen Stand
$current = BackendIntegration::theme();
$configured = (string) $addon->getConfig('backend_theme', '');
$info = '';
if ('backend' !== $section) {
    $current = '';
    $configured = '';
}
if (BackendIntegration::DOMAIN_THEME === $configured && '' === $current) {
    $info = rex_view::warning($addon->i18n('settings_domain_theme_missing'));
} elseif ('' !== $current) {
    $info = rex_view::info($addon->i18n('full' === BackendIntegration::mode() ? 'settings_active_full' : 'settings_active_scoped', '<b>' . $current . '</b>'));
}


$addonForAssets = rex_addon::get('uikit_theme_builder');
$sidebarCss = $addonForAssets->getAssetsPath('css/backend-sidebar.css');
echo '<link rel="stylesheet" href="' . $addonForAssets->getAssetsUrl('css/backend-sidebar.css') . (is_file($sidebarCss) ? '?v=' . filemtime($sidebarCss) : '') . '">';

$sidebar = '<nav class="utb-sidebar" aria-label="' . $addon->i18n('settings_title') . '">';
foreach ($sections as $key => [$titleKey, $descKey, $icon, $color]) {
    $active = $key === $section;
    $sidebar .= '<a class="utb-sidebar-item' . ($active ? ' is-active' : '') . '" href="' . rex_url::currentBackendPage(['section' => $key]) . '"' . ($active ? ' aria-current="page"' : '') . '>'
        . '<span class="utb-side-icon utb-c-' . $color . '" aria-hidden="true"><span uk-icon="icon: ' . $icon . '; ratio: 0.8"></span></span>'
        . '<span class="utb-sidebar-label">' . $addon->i18n($titleKey) . '</span></a>';
}
$sidebar .= '</nav>';

[$titleKey, $descKey, $icon, $color] = $sections[$section];
$head = '<div class="utb-settings-head"><span class="utb-side-icon utb-side-icon--large utb-c-' . $color . '" aria-hidden="true"><span uk-icon="icon: ' . $icon . '; ratio: 1.3"></span></span>'
    . '<div><h2>' . $addon->i18n($titleKey) . '</h2><p>' . $addon->i18n($descKey) . '</p></div></div>';

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('title', $addon->i18n($titleKey), false);
$fragment->setVar('body', $info . $form->get(), false);

echo '<div class="utb-settings-page">' . $sidebar . '<div class="utb-settings-main">' . $head . $fragment->parse('core/page/section.php') . '</div></div>';
