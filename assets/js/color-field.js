/**
 * UIkit Theme Builder – Farbfelder (input[data-utb-color]) mit Coloris (assets/vendor/coloris, MIT).
 *
 * - Eingabe frei: #hex (3/4/6/8 Stellen), rgb(), hsl(), hwb(), lab(), lch(), oklab(), oklch(), color(), Farbnamen,
 *   transparent/currentColor/inherit und LESS (@variable, darken(…), fade(…) …). Der Server prüft dasselbe (ColorValue).
 * - Der Wähler ändert beim Laden nichts: leere Felder bleiben leer (= Standardwert, siehe Platzhalter).
 * - × neben dem Feld ([data-utb-color-clear]) und „Leeren“ im Wähler leeren das Feld.
 * - Formate: Der Wähler behält das Format des Werts (mixed) und lässt zwischen Hex, RGB und HSL umschalten.
 * - data-utb-alpha="0": ohne Deckkraft-Regler; data-utb-format="hex": nur Hex (z. B. Schnellstart).
 * - Ungültige Werte werden markiert (setCustomValidity); das Formular lässt sich dann nicht absenden.
 *
 * Neue Felder (per JavaScript eingefügt): window.UtbColorField.init(container)
 */
(function () {
    'use strict';

    var SELECTOR = 'input[data-utb-color]';
    var LESS_FUNCTIONS = /^(darken|lighten|saturate|desaturate|fadein|fadeout|fade|spin|mix|tint|shade|greyscale|contrast|rgba?|hsla?|argb)\(/i;
    var configured = false;

    function text(key, fallback) {
        var t = (window.rex && window.rex.utbColor) || {};
        return t[key] || fallback;
    }

    /** 'empty' | 'color' | 'less' | 'invalid' */
    function classify(value) {
        value = (value || '').trim();
        if ('' === value) {
            return 'empty';
        }
        if (/[;{}"'<>\\]/.test(value)) {
            return 'invalid';
        }
        if (/^#([0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/i.test(value)) {
            return 'color';
        }
        if (/^#/.test(value)) {
            return 'invalid';
        }
        if (/^(inherit)$/i.test(value)) {
            return 'less';
        }
        if (window.CSS && CSS.supports && CSS.supports('color', value)) {
            return 'color';
        }
        if (/^@[A-Za-z0-9_-]+$/.test(value) || (LESS_FUNCTIONS.test(value) && balanced(value))) {
            return 'less';
        }

        return 'invalid';
    }

    function balanced(value) {
        var depth = 0;
        for (var i = 0; i < value.length; i++) {
            if ('(' === value[i]) {
                depth++;
            } else if (')' === value[i] && --depth < 0) {
                return false;
            }
        }
        return 0 === depth;
    }

    function markState(input) {
        var state = classify(input.value);
        var wrap = input.closest('.clr-field') || input.parentElement;
        var field = input.closest('.utb-color-field');
        if (wrap) {
            wrap.classList.toggle('utb-color-empty', 'empty' === state);
            wrap.classList.toggle('utb-color-less', 'less' === state);
            // Coloris übernimmt nur gültige Farben in die Vorschau – bei leeren Feldern sonst die letzte Farbe
            if ('empty' === state || 'less' === state) {
                wrap.style.color = '';
            }
        }
        if (field) {
            field.classList.toggle('is-empty', 'empty' === state);
        }
        // Browser-Validierung: blockiert das Absenden, zeigt die Meldung am Feld (und der Editor den Bereich)
        if (input.setCustomValidity) {
            input.setCustomValidity('invalid' === state ? text('invalid', 'Invalid color') : '');
        }
        input.classList.toggle('uk-form-danger', 'invalid' === state);
        input.setAttribute('aria-invalid', 'invalid' === state ? 'true' : 'false');
        if ('invalid' === state) {
            input.title = text('invalid', 'Invalid color');
        } else if (input.title === text('invalid', 'Invalid color')) {
            input.removeAttribute('title');
        }
        return state;
    }

    function themeMode() {
        var body = document.body;
        if (body.classList.contains('rex-theme-dark')) {
            return 'dark';
        }
        if (body.classList.contains('rex-theme-light')) {
            return 'light';
        }
        return 'auto';
    }

    /** Farbmuster: Theme-Farben aus dem Formular (Primär, Sekundär …), sonst UIkit-Grundfarben */
    function swatches() {
        var list = [];
        Array.prototype.forEach.call(document.querySelectorAll(SELECTOR + '[name^="global-"]'), function (input) {
            var value = (input.value || input.placeholder.replace(/^[^:]*:\s*/, '')).trim();
            if ('color' === classify(value) && list.indexOf(value) === -1) {
                list.push(value);
            }
        });
        if (!list.length) {
            list = ['#1e87f0', '#222222', '#32d296', '#faa05a', '#f0506e', '#666666', '#999999', '#e5e5e5', '#f8f8f8', '#ffffff'];
        }
        return list.slice(0, 14);
    }

    function configure() {
        if (configured || typeof window.Coloris === 'undefined') {
            return configured;
        }
        configured = true;

        window.Coloris({
            el: SELECTOR,
            wrap: true,
            theme: 'large',
            themeMode: themeMode(),
            format: 'mixed',
            formatToggle: true,
            alpha: true,
            clearButton: true,
            clearLabel: text('clear', 'Clear'),
            closeButton: true,
            closeLabel: text('close', 'Close'),
            swatches: swatches(),
            margin: 4,
            a11y: {
                open: text('open', 'Open color picker'),
                close: text('close', 'Close'),
                clear: text('clearA11y', 'Remove color'),
                marker: text('marker', 'Saturation: {s}. Brightness: {v}.'),
                hueSlider: text('hue', 'Hue'),
                alphaSlider: text('alpha', 'Opacity'),
                input: text('input', 'Color value'),
                format: text('format', 'Color format'),
                swatch: text('swatch', 'Color swatch'),
                instruction: text('instruction', '')
            }
        });
        window.Coloris.setInstance(SELECTOR + '[data-utb-alpha="0"]', { alpha: false });
        window.Coloris.setInstance(SELECTOR + '[data-utb-format="hex"]', { alpha: false, format: 'hex', formatToggle: false, clearButton: false });

        // Farbmuster beim Öffnen aktualisieren (Theme-Farben können sich geändert haben)
        document.addEventListener('click', function (event) {
            if (event.target.matches && event.target.matches(SELECTOR)) {
                window.Coloris({ swatches: swatches() });
            }
        }, true);

        document.addEventListener('input', function (event) {
            if (event.target.matches && event.target.matches(SELECTOR)) {
                markState(event.target);
            }
        });
        document.addEventListener('change', function (event) {
            if (event.target.matches && event.target.matches(SELECTOR)) {
                markState(event.target);
            }
        });

        // × neben dem Feld: leeren = Standardwert
        document.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('[data-utb-color-clear]') : null;
            var field = button ? button.closest('.utb-color-field') : null;
            var input = field ? field.querySelector(SELECTOR) : null;
            if (!input) {
                return;
            }
            event.preventDefault();
            if ('' === input.value) {
                return;
            }
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });

        // ungültige Farben nicht absenden
        document.addEventListener('submit', function (event) {
            var invalid = Array.prototype.filter.call(event.target.querySelectorAll(SELECTOR), function (input) {
                return 'invalid' === markState(input);
            });
            if (!invalid.length) {
                return;
            }
            event.preventDefault();
            event.stopImmediatePropagation();
            revealAndFocus(invalid[0]);
            if (window.UIkit && UIkit.notification) {
                UIkit.notification({ message: text('invalid', 'Invalid color'), status: 'danger', pos: 'top-center' });
            }
        }, true);

        return true;
    }

    /** Feld sichtbar machen (der Editor öffnet bei „invalid“ den Bereich) und fokussieren */
    function revealAndFocus(input) {
        input.dispatchEvent(new Event('invalid'));
        var details = input.closest('details');
        if (details) {
            details.open = true;
        }
        input.scrollIntoView({ block: 'center' });
        input.focus({ preventScroll: true });
    }

    function init(root) {
        if (!configure()) {
            return;
        }
        var fields = (root || document).querySelectorAll(SELECTOR);
        Array.prototype.forEach.call(fields, function (input) {
            if (!input.parentNode.classList.contains('clr-field')) {
                window.Coloris.wrap(input);
            }
            markState(input);
        });
    }

    window.UtbColorField = { init: init, classify: classify };

    if (window.jQuery) {
        window.jQuery(document).on('rex:ready', function (event, container) {
            init(container && container[0] ? container[0] : document);
        });
    }
    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', function () {
            init(document);
        });
    } else {
        init(document);
    }
})();
