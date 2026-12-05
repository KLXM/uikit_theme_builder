<?php

/**
 * UIkit Theme Builder - Extra Styles Verwaltung
 *
 * Verwaltung wiederverwendbarer Style-Sets: erstellen, bearbeiten, duplizieren, exportieren und löschen.
 */

$addon = rex_addon::get('uikit_theme_builder');
$func = rex_request('func', 'string');
$styleSetId = rex_request('id', 'int');
$styleSetManager = new UikitThemeBuilder\StyleSetManager();

// CSRF-Schutz für alle ändernden Aktionen (Speichern, Status, Duplizieren, Löschen)
$styleSetToken = rex_csrf_token::factory('uikit-extra-styles');

// Duplizieren
if ($func === 'duplicate' && $styleSetId > 0) {
    if (!$styleSetToken->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } else {
        $originalStyleSet = $styleSetManager->getStyleSetById($styleSetId);
        if ($originalStyleSet) {
            $copySuffix = rex_i18n::rawMsg('uikit_theme_builder_xs_copy_suffix');
            $newName = $originalStyleSet['name'] . ' (' . $copySuffix . ')';
            $counter = 1;

            // Eindeutigen Namen finden
            while ($styleSetManager->getStyleSetByName($newName)) {
                $counter++;
                $newName = $originalStyleSet['name'] . ' (' . $copySuffix . ' ' . $counter . ')';
            }

            if ($styleSetManager->duplicateStyleSet($styleSetId, $newName)) {
                echo rex_view::success($addon->i18n('xs_duplicated', $newName));
            } else {
                echo rex_view::error($addon->i18n('xs_duplicate_error'));
            }
        }
    }

    // Zurück zur Liste
    $func = '';
}

// Export-Funktionalität
if ($func === 'export' && $styleSetId > 0) {
    $styleSet = $styleSetManager->getStyleSetById($styleSetId);
    if ($styleSet) {
        $exportData = [
            'name' => $styleSet['name'] . ' (Import)',
            'description' => $styleSet['description'],
            'styles_data' => is_string($styleSet['styles_data'])
                ? json_decode($styleSet['styles_data'], true)
                : $styleSet['styles_data'],
        ];

        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="styleset-' . ($styleSet['slug'] ?: 'styleset') . '.json"');
        echo json_encode($exportData, JSON_PRETTY_PRINT);
        exit;
    }
}

// Router für verschiedene Funktionen
switch ($func) {
    case 'add':
    case 'edit':
        include __DIR__ . '/extra_styles/form.php';
        return;

    case 'delete':
        include __DIR__ . '/extra_styles/delete.php';
        return;

    default:
        include __DIR__ . '/extra_styles/list.php';
        return;
}
