<?php

/**
 * Extra Styles - Übersicht aller Style-Sets
 *
 * @var rex_csrf_token $styleSetToken aus pages/extra_styles.php
 */

$addon = rex_addon::get('uikit_theme_builder');
$styleSetManager = new UikitThemeBuilder\StyleSetManager();

// Status umschalten
if (rex_get('action') === 'toggle' && rex_get('id', 'int') > 0) {
    if (!$styleSetToken->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } elseif ($styleSetManager->toggleStyleSetStatus(rex_get('id', 'int'), rex_get('active', 'boolean'))) {
        echo rex_view::success($addon->i18n('xs_status_changed'));
    } else {
        echo rex_view::error($addon->i18n('xs_status_error'));
    }
}

// Meldungen nach Weiterleitung (Erstellen, Löschen)
$redirectMessage = rex_get('msg', 'string', '');
if ('created' === $redirectMessage) {
    echo rex_view::success($addon->i18n('xs_created_success'));
} elseif ('deleted' === $redirectMessage) {
    echo rex_view::success($addon->i18n('xs_deleted_success'));
}

// Seiten-Stile und -Skript direkt ausgeben (der Seitenkopf ist bereits ausgegeben)
$utbAsset = static function (string $file) use ($addon): string {
    $path = $addon->getAssetsPath($file);
    return $addon->getAssetsUrl($file) . (is_file($path) ? '?v=' . filemtime($path) : '');
};
echo '<link rel="stylesheet" href="' . rex_escape($utbAsset('css/backend-pages.css')) . '">';

// Alle Style-Sets laden
$styleSets = $styleSetManager->getAllStyleSets();
$addUrl = rex_url::currentBackendPage(['func' => 'add']);

$content = '<div class="utb-page">';

// Kopfzeile: Einleitung und Hauptaktion
$content .= '<div class="utb-toolbar">';
$content .= '<p class="utb-muted uk-margin-remove">' . $addon->i18n('xs_intro') . '</p>';
if (!empty($styleSets)) {
    $content .= '<a href="' . $addUrl . '" class="uk-button uk-button-primary uk-button-small"><span uk-icon="icon: plus; ratio: 0.8" aria-hidden="true"></span> ' . $addon->i18n('xs_add') . '</a>';
}
$content .= '</div>';

if (empty($styleSets)) {
    $content .= '<div class="utb-card uk-card uk-card-default uk-card-body uk-text-center">';
    $content .= '<span uk-icon="icon: paint-bucket; ratio: 3" class="utb-muted uk-margin" aria-hidden="true"></span>';
    $content .= '<h3>' . $addon->i18n('xs_empty_title') . '</h3>';
    $content .= '<p class="utb-muted">' . $addon->i18n('xs_empty_text') . '</p>';
    $content .= '<a href="' . $addUrl . '" class="uk-button uk-button-primary"><span uk-icon="icon: plus" aria-hidden="true"></span> ' . $addon->i18n('xs_empty_button') . '</a>';
    $content .= '</div>';
} else {
    $content .= '<div class="uk-grid-match uk-child-width-1-3@l uk-child-width-1-2@m" uk-grid>';

    foreach ($styleSets as $styleSet) {
        // styles_data kann bereits ein Array sein oder ein JSON-String
        $stylesData = is_string($styleSet['styles_data'])
            ? json_decode($styleSet['styles_data'] ?: '[]', true)
            : ($styleSet['styles_data'] ?: []);
        $stylesData = is_array($stylesData) ? $stylesData : [];
        $stylesCount = count($stylesData);
        $isActive = !empty($styleSet['is_active']);
        $createdTs = !empty($styleSet['created_date']) ? strtotime((string) $styleSet['created_date']) : false;
        $setName = (string) $styleSet['name'];
        $editUrl = rex_url::currentBackendPage(['func' => 'edit', 'id' => $styleSet['id']]);

        $content .= '<div>';
        $content .= '<div class="utb-card uk-card uk-card-default' . (!$isActive ? ' utb-card-inactive' : '') . '">';

        // Kopf: Name, Beschreibung, Anzahl und Status
        $content .= '<div class="uk-card-header">';
        $content .= '<div class="uk-grid-small uk-flex-top" uk-grid>';
        $content .= '<div class="uk-width-expand">';
        $content .= '<h3 class="uk-card-title uk-margin-remove"><a href="' . $editUrl . '" class="utb-card-title-link">' . rex_escape($setName) . '</a></h3>';
        if (!empty($styleSet['description'])) {
            $content .= '<p class="uk-text-meta uk-margin-small-top uk-margin-remove-bottom">' . rex_escape($styleSet['description']) . '</p>';
        }
        $content .= '</div>';
        $content .= '<div class="uk-width-auto utb-badges utb-badges-stacked">';
        $content .= '<span class="utb-badge">' . $addon->i18n(1 === $stylesCount ? 'xs_style_count_one' : 'xs_style_count', (string) $stylesCount) . '</span>';
        if (!$isActive) {
            $content .= '<span class="utb-badge utb-badge-inactive">' . $addon->i18n('extra_styles_inactive') . '</span>';
        }
        $content .= '</div>';
        $content .= '</div>';
        $content .= '</div>';

        // Vorschau der aktiven Styles (Farben stammen aus den Daten, daher als style-Attribut)
        $activeStyles = array_filter($stylesData, static function ($style) {
            return !empty($style['enabled']) && !empty($style['slug']);
        });
        if ([] !== $activeStyles) {
            $content .= '<div class="uk-card-body uk-padding-small">';
            $content .= '<p class="utb-label uk-margin-small-bottom">' . $addon->i18n('xs_preview') . '</p>';
            $content .= '<div class="utb-xs-swatches">';
            foreach (array_slice($activeStyles, 0, 6) as $style) {
                $content .= '<span class="utb-xs-swatch" style="background-color: ' . rex_escape($style['background_color'] ?? '#f8f8f8') . '; color: ' . rex_escape($style['text_color'] ?? '#333') . ';">'
                    . rex_escape($style['name'] ?? 'Style') . '</span>';
            }
            if (count($activeStyles) > 6) {
                $content .= '<span class="utb-muted uk-text-small">' . $addon->i18n('xs_more', (string) (count($activeStyles) - 6)) . '</span>';
            }
            $content .= '</div>';
            $content .= '</div>';
        }

        // Fuß: Datum und Aktionen
        $content .= '<div class="uk-card-footer uk-padding-small">';
        $content .= '<div class="uk-flex uk-flex-between uk-flex-middle">';
        $content .= '<span class="uk-text-meta">' . $addon->i18n('xs_created_on', false !== $createdTs ? rex_formatter::intlDateTime($createdTs, [IntlDateFormatter::MEDIUM, IntlDateFormatter::SHORT]) : '–') . '</span>';
        $content .= '<div class="utb-card-actions">';
        $content .= '<a href="' . $editUrl . '" class="uk-button uk-button-default uk-button-small"><span uk-icon="icon: pencil; ratio: 0.8" aria-hidden="true"></span> ' . $addon->i18n('extra_styles_edit') . '</a>';
        $moreLabel = rex_escape(rex_i18n::rawMsg('uikit_theme_builder_xs_more_actions', $setName));
        $content .= '<button class="uk-button uk-button-default uk-button-small" type="button" aria-label="' . $moreLabel . '" title="' . $moreLabel . '" aria-haspopup="true"><span uk-icon="icon: more; ratio: 0.8" aria-hidden="true"></span></button>';
        $content .= '<div class="utb-dropdown" uk-dropdown="mode: click; pos: bottom-right">';
        $content .= '<ul class="uk-nav uk-dropdown-nav">';
        $content .= '<li><a href="' . rex_url::currentBackendPage(['action' => 'toggle', 'id' => $styleSet['id'], 'active' => $isActive ? 0 : 1] + $styleSetToken->getUrlParams()) . '">'
            . '<span uk-icon="icon: ' . ($isActive ? 'ban' : 'check') . '" class="uk-margin-small-right" aria-hidden="true"></span>' . $addon->i18n($isActive ? 'xs_deactivate' : 'xs_activate') . '</a></li>';
        $content .= '<li><a href="' . rex_url::currentBackendPage(['func' => 'duplicate', 'id' => $styleSet['id']] + $styleSetToken->getUrlParams()) . '">'
            . '<span uk-icon="icon: copy" class="uk-margin-small-right" aria-hidden="true"></span>' . $addon->i18n('xs_duplicate') . '</a></li>';
        $content .= '<li><a href="' . rex_url::currentBackendPage(['func' => 'export', 'id' => $styleSet['id']]) . '">'
            . '<span uk-icon="icon: download" class="uk-margin-small-right" aria-hidden="true"></span>' . $addon->i18n('xs_export') . '</a></li>';
        $content .= '<li class="uk-nav-divider"></li>';
        $content .= '<li><a href="' . rex_url::currentBackendPage(['func' => 'delete', 'id' => $styleSet['id']]) . '" class="utb-danger">'
            . '<span uk-icon="icon: trash" class="uk-margin-small-right" aria-hidden="true"></span>' . $addon->i18n('extra_styles_delete') . '</a></li>';
        $content .= '</ul>';
        $content .= '</div>';
        $content .= '</div>';
        $content .= '</div>';
        $content .= '</div>';

        $content .= '</div>';
        $content .= '</div>';
    }

    $content .= '</div>';
}

$content .= '</div>';

echo $content;
