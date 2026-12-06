<?php

/**
 * Extra Styles - Formular für Style-Set bearbeiten/erstellen
 *
 * @var int $styleSetId aus pages/extra_styles.php
 * @var rex_csrf_token $styleSetToken aus pages/extra_styles.php
 */

$addon = rex_addon::get('uikit_theme_builder');
$styleSetManager = new UikitThemeBuilder\StyleSetManager();
$styleSet = null;
$formTitle = $addon->i18n('xs_form_title_add');

if ($styleSetId > 0) {
    $styleSet = $styleSetManager->getStyleSetById($styleSetId);
    if ($styleSet) {
        $formTitle = $addon->i18n('xs_form_title_edit', (string) $styleSet['name']);
    }
}

// Form-Handler
if (rex_post('save', 'boolean') && !$styleSetToken->isValid()) {
    echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
} elseif (rex_post('save', 'boolean')) {
    $name = rex_post('name', 'string');
    $description = rex_post('description', 'string');
    $styles = rex_post('extra_styles', 'array', []);

    // Styles-Daten verarbeiten (genau wie im Widget)
    $processedStyles = [];
    if (isset($styles['styles'])) {
        foreach ($styles['styles'] as $index => $style) {
            $enabled = isset($style['enabled']) && $style['enabled'] === '1';
            $hasSlug = !empty($style['slug']);

            if ($hasSlug && ($enabled || !empty($style['background_color']))) {
                $style['slug'] = preg_replace('/[^a-z0-9_-]/', '', strtolower($style['slug']));
                $style['enabled'] = $enabled;

                // Defaults setzen
                $style['name'] = $style['name'] ?? '';
                $style['type'] = $style['type'] ?? 'background';
                $style['background_color'] = $style['background_color'] ?? '';
                $style['text_color'] = $style['text_color'] ?? '';
                $style['link_color'] = $style['link_color'] ?? '';
                $style['border_color'] = $style['border_color'] ?? '';
                $style['color_mode'] = isset(\UikitThemeBuilder\StyleLess::COLOR_MODES[$style['color_mode'] ?? '']) ? (string) $style['color_mode'] : '';
                $style['v'] = (int) ($style['v'] ?? 0);
                $style['border_width'] = $style['border_width'] ?? '0';
                $style['border_radius'] = $style['border_radius'] ?? '0';
                $style['backdrop_blur'] = $style['backdrop_blur'] ?? '0';

                $processedStyles[] = $style;
            }
        }
    }

    if (empty($name)) {
        echo rex_view::error($addon->i18n('xs_error_name'));
    } else {
        try {
            if ($styleSetId > 0) {
                // Update
                $result = $styleSetManager->updateStyleSet($styleSetId, [
                    'name'        => $name,
                    'description' => $description,
                    'styles_data' => $processedStyles,
                ]);
                if ($result) {
                    echo rex_view::success($addon->i18n('xs_updated'));
                    // Themes mit diesem Style-Set gleich neu kompilieren, damit die Farben sofort wirken
                    $recompiled = $styleSetManager->recompileThemesUsing($styleSetId);
                    if ([] !== $recompiled['compiled']) {
                        echo rex_view::info($addon->i18n('xs_recompiled', implode(', ', $recompiled['compiled'])));
                    }
                    if ([] !== $recompiled['failed']) {
                        echo rex_view::error($addon->i18n('xs_recompile_failed', implode(', ', $recompiled['failed'])));
                    }
                    // Daten neu laden
                    $styleSet = $styleSetManager->getStyleSetById($styleSetId);
                } else {
                    echo rex_view::error($addon->i18n('xs_update_error'));
                }
            } else {
                // Create
                $slug = preg_replace('/[^a-z0-9-]/', '-', strtolower($name));
                $slug = trim(preg_replace('/-+/', '-', $slug), '-');
                $result = $styleSetManager->createStyleSet([
                    'name'        => $name,
                    'slug'        => $slug,
                    'description' => $description,
                    'styles_data' => $processedStyles,
                ]);
                if ($result) {
                    // Zurück zur Übersicht (Erfolgsmeldung zeigt die Liste)
                    rex_response::sendRedirect(rex_url::currentBackendPage(['msg' => 'created'], false));
                } else {
                    echo rex_view::error($addon->i18n('xs_create_error'));
                }
            }
        } catch (Exception $e) {
            echo rex_view::error($addon->i18n('xs_error', $e->getMessage()));
        }
    }
}

// Bestehende Styles für Bearbeitung vorbereiten
$existingStyles = [];
if ($styleSet && !empty($styleSet['styles_data'])) {
    $existingStyles = $styleSet['styles_data'];
}
$stylesCount = count($existingStyles);

// Seiten-Stile direkt ausgeben (der Seitenkopf ist bereits ausgegeben)
$utbAsset = static function (string $file) use ($addon): string {
    $path = $addon->getAssetsPath($file);
    return $addon->getAssetsUrl($file) . (is_file($path) ? '?v=' . filemtime($path) : '');
};
echo '<link rel="stylesheet" href="' . rex_escape($utbAsset('css/backend-pages.css')) . '">';

// Texte für extra-styles-widget.js und page-extra-styles.js (JSON im Attribut data-utb-xs-i18n)
$jsTexts = [];
foreach ([
    'color_none', 'color_none_title', 'enabled', 'unnamed', 'delete', 'name', 'name_placeholder', 'slug', 'type',
    'type_background', 'type_card', 'type_section', 'type_button', 'type_text', 'type_text_only',
    'color_mode', 'color_mode_theme', 'color_mode_light', 'color_mode_dark',
    'background_color', 'text_color', 'link_color', 'border_color', 'optional',
    'border_width', 'border_radius', 'backdrop_blur',
    'preview', 'preview_title', 'preview_text', 'preview_link', 'preview_badge', 'css_code',
    'confirm_delete', 'slug_missing',
] as $jsKey) {
    $jsTexts[$jsKey] = rex_i18n::rawMsg('uikit_theme_builder_xs_js_' . $jsKey);
}

$formAction = $styleSetId > 0
    ? rex_url::currentBackendPage(['func' => 'edit', 'id' => $styleSetId])
    : rex_url::currentBackendPage(['func' => 'add']);

$content = '';
$content .= '<div class="utb-page utb-xs-form" data-utb-xs-i18n="' . rex_escape(json_encode($jsTexts)) . '">';

$content .= '<form action="' . $formAction . '" method="post" id="style-set-form" data-utb-warn-unsaved="1">';
$content .= $styleSetToken->getHiddenField();

$content .= '<h2 class="utb-xs-form-title">' . $formTitle . '</h2>';

// Basis-Informationen Karte
$content .= '<div class="utb-card uk-card uk-card-default uk-margin">';
$content .= '<div class="uk-card-header">';
$content .= '<h3 class="uk-card-title"><span uk-icon="icon: info" aria-hidden="true"></span> ' . $addon->i18n('xs_general') . '</h3>';
$content .= '<p class="uk-text-meta uk-margin-remove">' . $addon->i18n('xs_general_help') . '</p>';
$content .= '</div>';
$content .= '<div class="uk-card-body">';

// Name
$content .= '<div class="uk-margin">';
$content .= '<label class="uk-form-label" for="name">' . $addon->i18n('xs_name') . ' *</label>';
$content .= '<input type="text" id="name" name="name" value="' . rex_escape($styleSet['name'] ?? '') . '" class="uk-input" required placeholder="' . rex_escape(rex_i18n::rawMsg('uikit_theme_builder_xs_name_placeholder')) . '" aria-describedby="utb-xs-name-help">';
$content .= '<div id="utb-xs-name-help" class="uk-text-meta uk-margin-small-top">' . $addon->i18n('xs_name_help') . '</div>';
$content .= '</div>';

// Beschreibung
$content .= '<div class="uk-margin">';
$content .= '<label class="uk-form-label" for="description">' . $addon->i18n('xs_description') . '</label>';
$content .= '<textarea id="description" name="description" class="uk-textarea" rows="3" placeholder="' . rex_escape(rex_i18n::rawMsg('uikit_theme_builder_xs_description_placeholder')) . '">' . rex_escape($styleSet['description'] ?? '') . '</textarea>';
$content .= '</div>';

// Style-Set Information (bei Bearbeitung)
if ($styleSet) {
    $createdTs = !empty($styleSet['created_date']) ? strtotime((string) $styleSet['created_date']) : false;
    $content .= '<dl class="utb-meta">';
    $content .= '<div><dt>' . $addon->i18n('xs_created') . '</dt><dd>'
        . (false !== $createdTs ? rex_escape(rex_formatter::intlDateTime($createdTs, [IntlDateFormatter::MEDIUM, IntlDateFormatter::SHORT])) : $addon->i18n('xs_unknown'))
        . '</dd></div>';
    if (!empty($styleSet['slug'])) {
        $content .= '<div><dt>' . $addon->i18n('xs_slug') . '</dt><dd><code>' . rex_escape($styleSet['slug']) . '</code></dd></div>';
    }
    $content .= '<div><dt>' . $addon->i18n('xs_styles') . '</dt><dd>' . $addon->i18n(1 === $stylesCount ? 'xs_style_count_one' : 'xs_style_count', (string) $stylesCount) . '</dd></div>';
    $content .= '</dl>';
}

$content .= '</div>';
$content .= '</div>';

// Extra Styles Widget Karte
$content .= '<div class="utb-card uk-card uk-card-default uk-margin">';
$content .= '<div class="uk-card-header">';
$content .= '<div class="uk-flex uk-flex-between uk-flex-middle">';
$content .= '<div>';
$content .= '<h3 class="uk-card-title uk-margin-remove"><span uk-icon="icon: paint-bucket" aria-hidden="true"></span> ' . $addon->i18n('xs_definitions') . '</h3>';
$content .= '<p class="uk-text-meta uk-margin-remove">' . $addon->i18n('xs_definitions_help') . '</p>';
$content .= '</div>';
$content .= '<div>';
$content .= '<span class="utb-badge">' . $addon->i18n(1 === $stylesCount ? 'xs_style_count_one' : 'xs_style_count', (string) $stylesCount) . '</span>';
$content .= '</div>';
$content .= '</div>';
$content .= '</div>';
$content .= '<div class="uk-card-body">';

// Hilfetext (aufklappbar)
$content .= '<details class="utb-xs-help uk-margin">';
$content .= '<summary><span uk-icon="icon: info; ratio: 0.9" aria-hidden="true"></span> ' . $addon->i18n('xs_help_title') . '</summary>';
$content .= '<ul class="uk-list uk-list-bullet">';
$content .= '<li>' . $addon->i18n('xs_help_add') . '</li>';
$content .= '<li>' . $addon->i18n('xs_help_enabled') . '</li>';
$content .= '<li>' . $addon->i18n('xs_help_slug') . '</li>';
$content .= '<li>' . $addon->i18n('xs_help_preview') . '</li>';
$content .= '</ul>';
$content .= '</details>';

// Extra Styles Widget einbinden
$extraStylesWidget = new UikitThemeBuilder\Widget\ExtraStylesWidget();
$widgetValues = ['styles' => $existingStyles];
$content .= $extraStylesWidget->renderForm($widgetValues);

$content .= '</div>';
$content .= '</div>';

// Aktionsleiste (bleibt beim Scrollen am unteren Rand sichtbar)
$content .= '<div class="utb-xs-actions">';
$content .= '<button type="submit" name="save" value="1" class="uk-button uk-button-primary">';
$content .= '<span uk-icon="icon: check" aria-hidden="true"></span> ' . $addon->i18n($styleSetId > 0 ? 'xs_save' : 'xs_create');
$content .= '</button>';
$content .= '<a href="' . rex_url::currentBackendPage() . '" class="uk-button uk-button-default">' . $addon->i18n('xs_cancel') . '</a>';
if ($styleSetId > 0) {
    $content .= '<a href="' . rex_url::currentBackendPage(['func' => 'duplicate', 'id' => $styleSetId] + $styleSetToken->getUrlParams()) . '" class="uk-button uk-button-default">';
    $content .= '<span uk-icon="icon: copy" aria-hidden="true"></span> ' . $addon->i18n('xs_duplicate');
    $content .= '</a>';
}
$content .= '</div>';

$content .= '</form>';
$content .= '</div>';

echo $content;
echo '<script src="' . rex_escape($utbAsset('js/page-extra-styles.js')) . '" nonce="' . rex_response::getNonce() . '"></script>';
