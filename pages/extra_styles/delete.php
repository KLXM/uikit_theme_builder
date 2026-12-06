<?php

/**
 * Extra Styles - Style-Set löschen (Bestätigungsseite)
 *
 * @var int $styleSetId aus pages/extra_styles.php
 * @var rex_csrf_token $styleSetToken aus pages/extra_styles.php
 */

$addon = rex_addon::get('uikit_theme_builder');
$styleSetManager = new UikitThemeBuilder\StyleSetManager();

if ($styleSetId <= 0) {
    echo rex_view::error($addon->i18n('xs_invalid_id'));
    return;
}

$styleSet = $styleSetManager->getStyleSetById($styleSetId);

if (!$styleSet) {
    echo rex_view::error($addon->i18n('xs_not_found'));
    return;
}

// Löschung bestätigt
if (rex_post('delete', 'boolean') && !$styleSetToken->isValid()) {
    echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
} elseif (rex_post('delete', 'boolean')) {
    try {
        if ($styleSetManager->deleteStyleSet($styleSetId)) {
            // Zurück zur Übersicht (Erfolgsmeldung zeigt die Liste)
            rex_response::sendRedirect(rex_url::currentBackendPage(['msg' => 'deleted'], false));
        } else {
            echo rex_view::error($addon->i18n('xs_delete_error'));
        }
    } catch (Exception $e) {
        echo rex_view::error($addon->i18n('xs_error', $e->getMessage()));
    }
}

// styles_data kann bereits ein Array sein oder ein JSON-String
$stylesData = is_string($styleSet['styles_data'])
    ? json_decode($styleSet['styles_data'] ?: '[]', true)
    : ($styleSet['styles_data'] ?: []);
$stylesData = is_array($stylesData) ? $stylesData : [];
$activeStyles = array_filter($stylesData, static function ($style) {
    return !empty($style['enabled']) && !empty($style['slug']);
});
$createdTs = !empty($styleSet['created_date']) ? strtotime((string) $styleSet['created_date']) : false;

// Seiten-Stile und -Skript direkt ausgeben (der Seitenkopf ist bereits ausgegeben)
$utbAsset = static function (string $file) use ($addon): string {
    $path = $addon->getAssetsPath($file);
    return $addon->getAssetsUrl($file) . (is_file($path) ? '?v=' . filemtime($path) : '');
};
echo '<link rel="stylesheet" href="' . rex_escape($utbAsset('css/backend-pages.css')) . '">';

// Inhalt: was gelöscht wird
$body = '<p>' . $addon->i18n('xs_delete_intro', '<b>' . $styleSet['name'] . '</b>') . '</p>';
if (!empty($styleSet['description'])) {
    $body .= '<p class="text-muted">' . rex_escape($styleSet['description']) . '</p>';
}

$body .= '<dl class="dl-horizontal">';
$body .= '<dt>' . $addon->i18n('xs_created') . '</dt><dd>'
    . (false !== $createdTs ? rex_escape(rex_formatter::intlDateTime($createdTs, [IntlDateFormatter::MEDIUM, IntlDateFormatter::SHORT])) : $addon->i18n('xs_unknown'))
    . '</dd>';
if (!empty($styleSet['slug'])) {
    $body .= '<dt>' . $addon->i18n('xs_slug') . '</dt><dd><code>' . rex_escape($styleSet['slug']) . '</code></dd>';
}
$body .= '<dt>' . $addon->i18n('xs_styles') . '</dt><dd>' . $addon->i18n(1 === count($stylesData) ? 'xs_style_count_one' : 'xs_style_count', (string) count($stylesData)) . '</dd>';
$body .= '</dl>';

// Betroffene Style-Definitionen (Farben stammen aus den Daten, daher als style-Attribut)
if ([] !== $activeStyles) {
    $body .= '<h4>' . $addon->i18n('xs_delete_affected', (string) count($activeStyles)) . '</h4>';
    $body .= '<div class="utb-xs-swatches">';
    foreach ($activeStyles as $style) {
        $body .= '<span class="utb-xs-swatch utb-xs-swatch--detail" style="background-color: ' . rex_escape($style['background_color'] ?? '#f8f8f8') . '; color: ' . rex_escape($style['text_color'] ?? '#333') . ';">'
            . '<b>' . rex_escape($style['name'] ?? '') . '</b>'
            . '<small>.uk-' . rex_escape($style['type'] ?? 'card') . '-' . rex_escape($style['slug']) . '</small>'
            . '</span>';
    }
    $body .= '</div>';
}

// Warnung
$body .= rex_view::warning(
    '<b>' . $addon->i18n('xs_delete_warning_title') . '</b>'
    . '<ul class="utb-xs-delete-list">'
    . '<li>' . $addon->i18n('xs_delete_warning_db') . '</li>'
    . '<li>' . $addon->i18n('xs_delete_warning_definitions', (string) count($stylesData)) . '</li>'
    . '<li>' . $addon->i18n('xs_delete_warning_themes') . '</li>'
    . '</ul>'
);
$body .= '<p class="help-block"><i class="rex-icon fa-lightbulb-o" aria-hidden="true"></i> ' . $addon->i18n('xs_delete_tip') . '</p>';

$buttons = '<div class="btn-toolbar">';
$buttons .= '<a href="' . rex_url::currentBackendPage() . '" class="btn btn-abort">' . $addon->i18n('xs_cancel') . '</a>';
$buttons .= '<button type="submit" name="delete" value="1" class="btn btn-delete" data-utb-confirm="' . rex_escape(rex_i18n::rawMsg('uikit_theme_builder_xs_delete_confirm')) . '">'
    . '<i class="rex-icon rex-icon-delete" aria-hidden="true"></i> ' . $addon->i18n('xs_delete_final') . '</button>';
$buttons .= '</div>';

$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('title', $addon->i18n('xs_delete_title'), false);
$fragment->setVar('body', $body, false);
$fragment->setVar('buttons', $buttons, false);

echo '<form action="' . rex_url::currentBackendPage(['func' => 'delete', 'id' => $styleSetId]) . '" method="post">'
    . $styleSetToken->getHiddenField()
    . $fragment->parse('core/page/section.php')
    . '</form>';
echo '<script src="' . rex_escape($utbAsset('js/page-extra-styles.js')) . '" nonce="' . rex_response::getNonce() . '"></script>';
