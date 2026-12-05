/**
 * UIkit Theme Builder – Seiten „Extra Styles“ (Liste, Formular, Löschen)
 *
 * - Elemente mit data-utb-confirm="Text" fragen vor dem Klick/Absenden nach.
 * - Formulare mit data-utb-warn-unsaved warnen beim Verlassen mit ungespeicherten Änderungen.
 * Das Extra-Styles-Widget initialisiert sich selbst (extra-styles-widget.js, rex:ready).
 */
(function () {
    'use strict';

    document.addEventListener('click', function (event) {
        var trigger = event.target.closest ? event.target.closest('[data-utb-confirm]') : null;
        if (trigger && !window.confirm(trigger.getAttribute('data-utb-confirm'))) {
            event.preventDefault();
            event.stopPropagation();
        }
    }, true);

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.querySelector('form[data-utb-warn-unsaved]');
        if (!form) {
            return;
        }

        var changed = false;
        var markChanged = function () { changed = true; };
        form.addEventListener('change', markChanged);
        form.addEventListener('input', markChanged);
        form.addEventListener('submit', function () { changed = false; });

        window.addEventListener('beforeunload', function (event) {
            if (changed) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    });
})();
