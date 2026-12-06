/**
 * UIkit Theme Builder – Theme-Editor: Hilfen für einzelne Widgets (Icon Picker; Schatten: shadow-designer.js).
 * Früher als Inline-Skript in pages/editor.php.
 */

// Icon-Picker initial und nach Tab-Wechsel (re)initialisieren
document.addEventListener('DOMContentLoaded', function () {
    window.setTimeout(function () {
        if (window.UikitIconPicker) {
            window.UikitIconPicker.init();
        }
    }, 500);
});

if (window.UIkit && window.UIkit.util) {
    window.UIkit.util.on(document, 'shown', '.uk-switcher', function () {
        if (window.UikitIconPicker) {
            window.setTimeout(function () {
                window.UikitIconPicker.init();
            }, 200);
        }
    });
}
