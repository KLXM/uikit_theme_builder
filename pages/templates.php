<?php

use UikitThemeBuilder\TemplateInstaller;

/**
 * UIkit Theme Builder - Template Management.
 */

$addon = rex_addon::get('uikit_theme_builder');

// Seiten-Stile direkt ausgeben (der Seitenkopf ist bereits ausgegeben)
$utbPageCss = $addon->getAssetsPath('css/backend-pages.css');
echo '<link rel="stylesheet" href="' . rex_escape($addon->getAssetsUrl('css/backend-pages.css') . (is_file($utbPageCss) ? '?v=' . filemtime($utbPageCss) : '')) . '">';

// Installation durchführen (Sicherheitsprüfung per CSRF-Token)
if (rex_request::post('install_template', 'string', '') && rex_csrf_token::factory('uikit-template-install')->isValid()) {
    try {
        $templateName = rex_request::post('template_name', 'string');
        $installKey = rex_request::post('install_key', 'string', $templateName);
        $installName = rex_request::post('install_name', 'string', $templateName);

        // Prüfe ob Template bereits existiert
        $existingCheck = rex_sql::factory();
        $existingCheck->setQuery('SELECT id FROM ' . rex::getTable('template') . ' WHERE `key` = ?', [$installKey]);
        $wasExisting = $existingCheck->getRows() > 0;

        $templateId = TemplateInstaller::installTemplate($templateName, $installKey, $installName);

        if (false !== $templateId) {
            echo rex_view::success($addon->i18n($wasExisting ? 'tpl_updated' : 'tpl_installed', '<b>' . $installKey . '</b>', (string) $templateId));
        } else {
            echo rex_view::error($addon->i18n('template_installation_failed'));
        }
    } catch (Exception $e) {
        echo rex_view::error($addon->i18n('tpl_install_error', $e->getMessage()));
    }
}

// Installationsformular (nach Klick auf „Installieren“)
$modal_action = rex_request::post('show_modal', 'string', '');
if ('install' === $modal_action && $template = rex_request::post('template_name', 'string', '')) {
    try {
        $metadata = TemplateInstaller::getTemplateMetadata($template);
    } catch (Exception $e) {
        echo rex_view::error($addon->i18n('tpl_metadata_error', $e->getMessage()));
        $metadata = [];
    }

    $formBody = '<fieldset>';
    $formBody .= '<div class="form-group">';
    $formBody .= '<label class="control-label" for="utb-install-key">' . $addon->i18n('template_key') . '</label>';
    $formBody .= '<input class="form-control" type="text" id="utb-install-key" name="install_key" value="' . rex_escape($template) . '" required>';
    $formBody .= '<p class="help-block">' . $addon->i18n('template_key_help') . '</p>';
    $formBody .= '</div>';
    $formBody .= '<div class="form-group">';
    $formBody .= '<label class="control-label" for="utb-install-name">' . $addon->i18n('template_display_name') . '</label>';
    $formBody .= '<input class="form-control" type="text" id="utb-install-name" name="install_name" value="' . rex_escape($metadata['name'] ?? $template) . '" required>';
    $formBody .= '<p class="help-block">' . $addon->i18n('template_display_name_help') . '</p>';
    $formBody .= '</div>';
    if (!empty($metadata['description'])) {
        $formBody .= '<div class="form-group">';
        $formBody .= '<label class="control-label">' . $addon->i18n('description') . '</label>';
        $formBody .= '<p class="form-control-static">' . rex_escape($metadata['description']) . '</p>';
        $formBody .= '</div>';
    }
    $formBody .= '</fieldset>';

    $formButtons = '<div class="btn-toolbar"><a class="btn btn-abort" href="' . rex_url::currentBackendPage() . '">' . $addon->i18n('cancel') . '</a> ';
    $formButtons .= '<button type="submit" class="btn btn-save"><i class="rex-icon fa-download" aria-hidden="true"></i> ' . $addon->i18n('install_template') . '</button></div>';

    $fragment = new rex_fragment();
    $fragment->setVar('class', 'edit', false);
    $fragment->setVar('title', $addon->i18n('install_template') . ': ' . rex_escape($template), false);
    $fragment->setVar('body', $formBody, false);
    $fragment->setVar('buttons', $formButtons, false);
    echo '<form method="post" action="' . rex_url::currentBackendPage() . '">'
        . rex_csrf_token::factory('uikit-template-install')->getHiddenField()
        . '<input type="hidden" name="template_name" value="' . rex_escape($template) . '">'
        . '<input type="hidden" name="install_template" value="1">'
        . $fragment->parse('core/page/section.php')
        . '</form>';
}

// Verfügbare Templates laden
try {
    $templates = TemplateInstaller::getAvailableTemplates();
} catch (Exception $e) {
    echo rex_view::error($addon->i18n('tpl_load_error', $e->getMessage()));
    $templates = [];
}

// Hinweis, wenn template_manager installiert und aktiv ist
$hasTemplateManager = rex_addon::get('template_manager')->isAvailable();
if ($hasTemplateManager) {
    echo rex_view::info(
        '<b>' . $addon->i18n('template_manager_integration') . '</b><br>'
        . $addon->i18n('template_manager_integration_help')
        . ' <a href="' . rex_url::backendPage('template_manager/settings') . '">' . $addon->i18n('configure_templates') . '</a>'
    );
}

if (empty($templates)) {
    echo rex_view::info($addon->i18n('no_templates_available'));
    return;
}

$intro = '<p class="help-block utb-tpl-intro">' . $addon->i18n('tpl_intro') . '</p>';
$body = '<table class="table table-hover">';
$body .= '<thead><tr>';
$body .= '<th>' . $addon->i18n('template_name') . '</th>';
$body .= '<th>' . $addon->i18n('description') . '</th>';
$body .= '<th class="rex-table-action">' . $addon->i18n('actions') . '</th>';
$body .= '</tr></thead><tbody>';

foreach ($templates as $template) {
    $metadata = TemplateInstaller::getTemplateMetadata($template);
    $name = $metadata['name'] ?? $template;
    $description = $metadata['description'] ?? $addon->i18n('no_description');

    $body .= '<tr>';
    $body .= '<td data-title="' . $addon->i18n('template_name') . '"><b>' . rex_escape($name) . '</b><br><code>' . rex_escape($template) . '</code></td>';
    $body .= '<td data-title="' . $addon->i18n('description') . '">' . rex_escape($description) . '</td>';
    $body .= '<td class="rex-table-action">';
    $body .= '<form method="post" class="utb-inline-form" action="' . rex_url::currentBackendPage() . '">';
    $body .= '<input type="hidden" name="show_modal" value="install">';
    $body .= '<input type="hidden" name="template_name" value="' . rex_escape($template) . '">';
    $body .= '<button type="submit" class="btn btn-default btn-xs" aria-label="' . rex_escape(rex_i18n::rawMsg('uikit_theme_builder_tpl_install_label', $name)) . '">';
    $body .= '<i class="rex-icon fa-download" aria-hidden="true"></i> ' . $addon->i18n('install');
    $body .= '</button>';
    $body .= '</form>';
    $body .= '</td>';
    $body .= '</tr>';
}

$body .= '</tbody></table>';

$fragment = new rex_fragment();
$fragment->setVar('title', $addon->i18n('available_templates'), false);
$fragment->setVar('body', $intro, false);
$fragment->setVar('content', $body, false);
echo $fragment->parse('core/page/section.php');
