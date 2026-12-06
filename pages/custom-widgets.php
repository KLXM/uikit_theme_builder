<?php

/**
 * Custom Widgets – Demo-Seite
 * Zeigt Live-Demos der verfügbaren Backend-Widgets (Farbwähler, Icon-Picker) mit Code-Beispielen.
 */

// Widget-Klassen laden
require_once rex_addon::get('uikit_theme_builder')->getPath('lib/CustomWidgets/PickitColorPickerWidget.php');

$addon = rex_addon::get('uikit_theme_builder');

// Seiten-Stile und -Skript direkt ausgeben (der Seitenkopf ist bereits ausgegeben)
$utbAsset = static function (string $file) use ($addon): string {
    $path = $addon->getAssetsPath($file);
    return $addon->getAssetsUrl($file) . (is_file($path) ? '?v=' . filemtime($path) : '');
};
echo '<link rel="stylesheet" href="' . rex_escape($utbAsset('css/backend-pages.css')) . '">';

// Icon-Liste für den Icon-Picker (die Extended-Icons-Datei lädt boot.php bereits global)
$iconBuilder = new UikitThemeBuilder\CustomIconBuilder();
echo '<div hidden data-utb-available-icons="' . rex_escape(json_encode($iconBuilder->getAllAvailableIcons())) . '"></div>';
echo '<script src="' . rex_escape($utbAsset('js/page-custom-widgets.js')) . '" nonce="' . rex_response::getNonce() . '"></script>';

$codeSnippet = static function (string $code) use ($addon): string {
    return '<details class="utb-cw-code">'
        . '<summary><i class="rex-icon fa-code" aria-hidden="true"></i> ' . $addon->i18n('cw_show_code') . '</summary>'
        . '<pre><code>' . rex_escape($code) . '</code></pre>'
        . '</details>';
};

// Einleitung
$intro = '<p>' . $addon->i18n('cw_intro') . '</p>';
$intro .= '<p class="utb-cw-docs"><i class="rex-icon fa-book" aria-hidden="true"></i> '
    . '<a href="' . rex_url::backendPage('uikit_theme_builder/help') . '">' . $addon->i18n('cw_docs') . '</a>'
    . '</p>';

$fragment = new rex_fragment();
$fragment->setVar('title', $addon->i18n('cw_title'), false);
$fragment->setVar('body', $intro, false);
echo $fragment->parse('core/page/section.php');

// --- Farbwähler ------------------------------------------------------------------------------------------------------
$body = '<div class="row">';
$body .= '<div class="col-md-6"><h4 class="utb-cw-demo-title">' . $addon->i18n('cw_color_basic') . '</h4>'
    . PickitColorPickerWidget::render('demo_color1', '#1e87f0') . '</div>';
$body .= '<div class="col-md-6"><h4 class="utb-cw-demo-title">' . $addon->i18n('cw_color_alpha') . '</h4>'
    . PickitColorPickerWidget::render('demo_color2', '#f0506e', ['alpha' => true]) . '</div>';
$body .= '</div>';
$body .= $codeSnippet(<<<'CODE'
// Basic usage
echo PickitColorPickerWidget::render('field_name', '#1e87f0');

// With options
echo PickitColorPickerWidget::render('field_name', '#f0506e', [
    'alpha' => true,
    'format' => 'rgb'
]);
CODE);

$fragment = new rex_fragment();
$fragment->setVar('title', '<i class="rex-icon fa-tint" aria-hidden="true"></i> ' . $addon->i18n('cw_color_title') . ' <span class="label label-info">v3.0</span>', false);
$fragment->setVar('body', $body, false);
echo $fragment->parse('core/page/section.php');

// --- Icon-Picker -----------------------------------------------------------------------------------------------------
// name => [Beschriftung, Vorwert, Platzhalter]
$iconDemos = [
    'nav_icon' => ['cw_icon_nav', 'menu', ''],
    'social_icon' => ['cw_icon_social', 'github', ''],
    'custom_icon' => ['cw_icon_custom', 'custom-person', ''],
    'empty_icon' => ['cw_icon_empty', '', 'cw_icon_placeholder_select'],
    'placeholder_icon' => ['cw_icon_with_placeholder', '', 'cw_icon_placeholder_choose'],
    'prefilled_icon' => ['cw_icon_prefilled', 'heart', ''],
];

$body = '<p class="help-block">' . $addon->i18n('cw_icon_help') . '</p>';
$body .= '<div class="row">';
foreach ($iconDemos as $name => [$labelKey, $value, $placeholderKey]) {
    $id = 'utb-demo-' . $name;
    $body .= '<div class="col-sm-6 col-md-4"><div class="form-group">';
    $body .= '<label class="control-label" for="' . $id . '">' . $addon->i18n($labelKey) . '</label>';
    $body .= '<input type="text" class="uk-iconpicker uk-input" id="' . $id . '" name="' . $name . '" value="' . rex_escape($value) . '"'
        . ('' !== $placeholderKey ? ' placeholder="' . rex_escape(rex_i18n::rawMsg('uikit_theme_builder_' . $placeholderKey)) . '"' : '') . '>';
    $body .= '</div></div>';
}
$body .= '</div>';
$body .= $codeSnippet(<<<'CODE'
// Just use the CSS class
<input type="text" class="uk-iconpicker uk-input" name="my_icon" value="heart" />

// With placeholder
<input type="text" class="uk-iconpicker uk-input" name="my_icon" placeholder="Choose an icon…" />

// Custom icons work automatically
<input type="text" class="uk-iconpicker uk-input" name="my_icon" value="custom-person" />

// Initialised automatically via JavaScript – no extra code needed
CODE);

$fragment = new rex_fragment();
$fragment->setVar('title', '<i class="rex-icon fa-star" aria-hidden="true"></i> ' . $addon->i18n('cw_icon_title') . ' <span class="label label-info">' . $addon->i18n('cw_css_class') . '</span>', false);
$fragment->setVar('body', $body, false);
echo $fragment->parse('core/page/section.php');

// --- Einbindung ------------------------------------------------------------------------------------------------------
$examples = [
    'MForm' => <<<'CODE'
$mform->addText('color')
      ->setNote(PickitColorPickerWidget::render(
          'color', '#1e87f0'
      ));
CODE,
    rex_i18n::rawMsg('uikit_theme_builder_cw_integration_modules') => <<<'CODE'
echo PickitColorPickerWidget::render(
    'brand_color',
    $this->getValue('color')
);
CODE,
    rex_i18n::rawMsg('uikit_theme_builder_cw_integration_icons') => <<<'CODE'
// CSS class (recommended)
<input type="text"
       class="uk-iconpicker uk-input"
       name="icon"
       value="heart" />

// In MForm/MBlock
$mform->addTextField('icon')
      ->setAttributes([
          'class' => 'uk-iconpicker'
      ]);
CODE,
];

$body = '<div class="row">';
foreach ($examples as $title => $code) {
    $body .= '<div class="col-md-4"><h4 class="utb-cw-demo-title">' . rex_escape($title) . '</h4><pre><code>' . rex_escape($code) . '</code></pre></div>';
}
$body .= '</div>';
$body .= '<p class="help-block"><i class="rex-icon fa-check" aria-hidden="true"></i> ' . $addon->i18n('cw_assets_note') . '</p>';

$fragment = new rex_fragment();
$fragment->setVar('title', '<i class="rex-icon fa-bolt" aria-hidden="true"></i> ' . $addon->i18n('cw_integration_title'), false);
$fragment->setVar('body', $body, false);
echo $fragment->parse('core/page/section.php');
