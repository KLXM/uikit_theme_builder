/**
 * UIkit Theme Builder – Debug-Seite: Theme-Auswahl schickt das Formular direkt ab.
 */
(function () {
    'use strict';
    document.addEventListener('change', function (event) {
        var select = event.target;
        if (select && select.matches && select.matches('select[data-utb-autosubmit]') && select.form) {
            select.form.submit();
        }
    });
})();
