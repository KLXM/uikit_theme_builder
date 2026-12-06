/**
 * UIkit Theme Builder – Größenfelder (input[data-utb-size]): Schieberegler und Einheitenwahl neben dem Textfeld.
 *
 * Das Textfeld bleibt das eigentliche Formularfeld; Regler und Einheit schreiben nur hinein. Damit gehen weiterhin
 * freie Werte wie calc(100% - 20px), @global-gutter oder (@x * 2) – der Regler pausiert dann.
 * data-utb-size: {"px": [min, max, step], "rem": [...], "": [...] (ohne Einheit, z. B. Zeilenhöhe)}
 * Leeres Feld = Standardwert: Der Regler zeigt den Wert aus dem Platzhalter („Standard: 40px“) blass an.
 *
 * Neue Felder (per JavaScript eingefügt): window.UtbSizeField.init(container)
 */
(function () {
    'use strict';

    var SELECTOR = 'input[data-utb-size]';
    var NUMBER = /^(-?(?:\d+\.?\d*|\.\d+))\s*(px|rem|em|%|vw|vh|vmin|vmax|ch|ex)?$/i;

    function parse(value) {
        var m = NUMBER.exec((value || '').trim());
        return m ? { number: parseFloat(m[1]), unit: (m[2] || '').toLowerCase() } : null;
    }

    /** Zahl aus dem Platzhalter („Standard: 40px“, „Default: 1.5rem“) */
    function fromPlaceholder(input) {
        var m = /(-?(?:\d+\.?\d*|\.\d+))\s*(px|rem|em|%|vw|vh)?\s*$/i.exec(input.placeholder || '');
        return m ? { number: parseFloat(m[1]), unit: (m[2] || '').toLowerCase() } : null;
    }

    function format(number, step) {
        var decimals = (String(step).split('.')[1] || '').length;
        return String(parseFloat(number.toFixed(Math.min(4, decimals + 1))));
    }

    /** Umrechnen beim Einheitenwechsel (1rem = 1em = 16px); % und Viewport-Einheiten behalten die Zahl */
    function convert(number, from, to) {
        var px = { px: 1, rem: 16, em: 16 };
        if (px[from] && px[to]) {
            return number * px[from] / px[to];
        }
        return number;
    }

    function enhance(input) {
        if (input.hasAttribute('data-utb-size-ready')) {
            return;
        }
        var ranges;
        try {
            ranges = JSON.parse(input.getAttribute('data-utb-size') || '{}');
        } catch (e) {
            return;
        }
        var units = Object.keys(ranges);
        if (!units.length) {
            return;
        }
        input.setAttribute('data-utb-size-ready', '');

        var wrap = document.createElement('div');
        wrap.className = 'utb-size-field';
        input.parentNode.insertBefore(wrap, input);

        var range = document.createElement('input');
        range.type = 'range';
        range.className = 'uk-range utb-size-range';
        range.tabIndex = -1; // Tastatur: Textfeld (Pfeiltasten) und Einheitenwahl genügen
        range.setAttribute('aria-hidden', 'true');
        wrap.appendChild(range);
        wrap.appendChild(input);

        var select = null;
        if (units.length > 1) {
            select = document.createElement('select');
            select.className = 'uk-select utb-size-unit';
            select.setAttribute('aria-label', (window.rex && window.rex.utbSize && window.rex.utbSize.unit) || 'Unit');
            units.forEach(function (unit) {
                var option = document.createElement('option');
                option.value = unit;
                option.textContent = unit || '–';
                select.appendChild(option);
            });
            wrap.appendChild(select);
        } else if (units[0]) {
            var label = document.createElement('span');
            label.className = 'utb-size-unit-label';
            label.textContent = units[0];
            wrap.appendChild(label);
        }

        var current = units[0];

        function applyRange(unit, number) {
            var r = ranges[unit] || ranges[units[0]];
            range.min = String(Math.min(r[0], number));
            range.max = String(Math.max(r[1], number));
            range.step = String(r[2]);
            range.value = String(number);
        }

        function sync() {
            var parsed = parse(input.value);
            var empty = '' === input.value.trim();
            if (parsed && '' === parsed.unit && units.indexOf('') === -1) {
                parsed.unit = units[0]; // reine Zahl = erste Einheit (px)
            }
            var usable = parsed && units.indexOf(parsed.unit) !== -1;
            if (empty) {
                parsed = fromPlaceholder(input);
                usable = parsed && units.indexOf(parsed.unit || units[0]) !== -1;
                if (parsed && !parsed.unit && units.indexOf('') === -1) {
                    parsed.unit = units[0];
                }
            }
            wrap.classList.toggle('is-default', empty);
            wrap.classList.toggle('is-expression', !empty && !usable);
            range.disabled = !usable && !empty;
            if (usable && parsed) {
                current = parsed.unit;
                applyRange(current, parsed.number);
            }
            if (select) {
                select.value = current;
                select.disabled = !empty && !usable;
            }
        }

        function emit(type) {
            input.dispatchEvent(new Event(type, { bubbles: true }));
        }

        range.addEventListener('input', function () {
            var r = ranges[current] || ranges[units[0]];
            input.value = format(parseFloat(range.value), r[2]) + current;
            wrap.classList.remove('is-default');
            emit('input');
        });
        range.addEventListener('change', function () {
            emit('change');
        });

        if (select) {
            select.addEventListener('change', function () {
                var parsed = parse(input.value) || (('' === input.value.trim()) ? fromPlaceholder(input) : null);
                var next = select.value;
                if (parsed) {
                    var from = parsed.unit || (units.indexOf('') === -1 ? units[0] : '');
                    var r = ranges[next] || ranges[units[0]];
                    input.value = format(convert(parsed.number, from, next), r[2]) + next;
                    emit('input');
                    emit('change');
                }
                current = next;
                sync();
            });
        }

        // Pfeiltasten im Textfeld: Wert um einen Schritt ändern (Umschalt: zehn Schritte)
        input.addEventListener('keydown', function (event) {
            if ('ArrowUp' !== event.key && 'ArrowDown' !== event.key) {
                return;
            }
            var parsed = parse(input.value) || ('' === input.value.trim() ? fromPlaceholder(input) : null);
            if (!parsed) {
                return;
            }
            var unit = parsed.unit || (units.indexOf('') === -1 ? units[0] : '');
            var r = ranges[unit] || ranges[units[0]];
            var delta = r[2] * (event.shiftKey ? 10 : 1) * ('ArrowUp' === event.key ? 1 : -1);
            event.preventDefault();
            input.value = format(parsed.number + delta, r[2]) + unit;
            emit('input');
            emit('change');
        });

        input.addEventListener('input', sync);
        input.addEventListener('change', sync);
        sync();
    }

    function init(root) {
        Array.prototype.forEach.call((root || document).querySelectorAll(SELECTOR), enhance);
    }

    window.UtbSizeField = { init: init };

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
