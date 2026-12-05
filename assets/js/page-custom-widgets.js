/**
 * UIkit Theme Builder – Seite „Custom Widgets“: Icon-Liste bereitstellen und Icon-Picker initialisieren.
 * Die Liste kommt als JSON im Attribut data-utb-available-icons (vor diesem Skript ausgegeben).
 */
(function () {
    'use strict';

    var holder = document.querySelector('[data-utb-available-icons]');
    if (holder && (!Array.isArray(window.uikitAvailableIcons) || window.uikitAvailableIcons.length === 0)) {
        try {
            window.uikitAvailableIcons = JSON.parse(holder.getAttribute('data-utb-available-icons') || '[]');
        } catch (e) {
            window.uikitAvailableIcons = [];
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        if (window.UikitIconPicker) {
            window.UikitIconPicker.init();
        }
    });
})();
