/**
 * UIkit Theme Builder – Schatten-Felder (ShadowWidget): Vorschaufläche je Feld und ein gemeinsamer Designer.
 *
 * Das Textfeld bleibt maßgeblich. Der Designer liest dessen Wert (box-shadow: [inset] x y blur [spread] Farbe,
 * drop-shadow(x y blur Farbe)), ändert beim Öffnen nichts und schreibt erst bei „Übernehmen“ zurück.
 * Mehrfache Schatten (durch Kommas getrennt) zeigt er an; bearbeitet wird der erste.
 */
(function () {
    'use strict';

    var LENGTH = /^-?(?:\d+\.?\d*|\.\d+)(px|rem|em)?$/i;

    /** Erster Schatten aus einer Liste (Kommas außerhalb von Klammern trennen) */
    function splitShadows(value) {
        var parts = [];
        var depth = 0;
        var current = '';
        for (var i = 0; i < value.length; i++) {
            var c = value[i];
            depth += '(' === c ? 1 : (')' === c ? -1 : 0);
            if (',' === c && 0 === depth) {
                parts.push(current.trim());
                current = '';
            } else {
                current += c;
            }
        }
        if (current.trim()) {
            parts.push(current.trim());
        }
        return parts;
    }

    /** Werte zerlegen, Farbe darf Funktionen mit Leerzeichen enthalten (rgb(0 0 0 / .2)) */
    function tokens(value) {
        var out = [];
        var depth = 0;
        var current = '';
        for (var i = 0; i < value.length; i++) {
            var c = value[i];
            depth += '(' === c ? 1 : (')' === c ? -1 : 0);
            if (/\s/.test(c) && 0 === depth) {
                if (current) {
                    out.push(current);
                }
                current = '';
            } else {
                current += c;
            }
        }
        if (current) {
            out.push(current);
        }
        return out;
    }

    function parse(value, drop) {
        var result = { x: 0, y: 2, blur: 8, spread: 0, color: 'rgba(0, 0, 0, 0.08)', inset: false, complex: false, none: false };
        value = (value || '').trim();
        if ('none' === value) {
            result.none = true;
            return result;
        }
        if (drop) {
            var m = /^drop-shadow\((.*)\)$/i.exec(value);
            if (!m) {
                return result;
            }
            value = m[1];
        }
        var list = splitShadows(value);
        if (!list.length) {
            return result;
        }
        result.complex = list.length > 1;
        var lengths = [];
        tokens(list[0]).forEach(function (token) {
            if ('inset' === token.toLowerCase()) {
                result.inset = true;
            } else if (LENGTH.test(token)) {
                lengths.push(parseFloat(token));
            } else {
                result.color = token;
            }
        });
        result.x = lengths[0] || 0;
        result.y = lengths[1] || 0;
        result.blur = lengths[2] || 0;
        result.spread = lengths[3] || 0;
        return result;
    }

    function px(n) {
        return 0 === n ? '0' : n + 'px';
    }

    function build(state, drop) {
        if (state.none) {
            return 'none';
        }
        if (drop) {
            return 'drop-shadow(' + [px(state.x), px(state.y), px(state.blur), state.color].join(' ') + ')';
        }
        var parts = [px(state.x), px(state.y), px(state.blur)];
        if (state.spread) {
            parts.push(px(state.spread));
        }
        parts.push(state.color);
        return (state.inset ? 'inset ' : '') + parts.join(' ');
    }

    /** Vorschau über DOM-Eigenschaften (keine HTML-/Style-Strings → keine Einschleusung) */
    function paint(el, value, drop) {
        el.style.boxShadow = '';
        el.style.filter = '';
        if (drop) {
            el.style.filter = value;
        } else {
            el.style.boxShadow = value;
        }
    }

    function updateSwatch(field) {
        var input = field.querySelector('.utb-shadow-input');
        var swatch = field.querySelector('.utb-shadow-swatch');
        if (input && swatch) {
            paint(swatch, input.value.trim() || input.placeholder, 'drop' === field.getAttribute('data-utb-shadow'));
        }
    }

    function init() {
        var modalEl = document.getElementById('utb-shadow-designer');
        Array.prototype.forEach.call(document.querySelectorAll('.utb-shadow-field'), updateSwatch);
        document.addEventListener('input', function (event) {
            var field = event.target.closest ? event.target.closest('.utb-shadow-field') : null;
            if (field) {
                updateSwatch(field);
            }
        });
        if (!modalEl || !window.UIkit) {
            return;
        }

        // außerhalb des Formulars: Regler und Farbfeld des Designers sind keine Theme-Einstellungen
        // (sonst meldete der Editor schon beim Öffnen „Ungespeicherte Änderungen“)
        document.body.appendChild(modalEl);
        var modal = window.UIkit.modal(modalEl);
        var target = null;
        var drop = false;
        var state = null;
        var controls = {};
        Array.prototype.forEach.call(modalEl.querySelectorAll('[data-utb-shadow-control]'), function (el) {
            controls[el.getAttribute('data-utb-shadow-control')] = el;
        });
        var colorInput = modalEl.querySelector('#utb-shadow-c-color');
        var sample = modalEl.querySelector('.utb-shadow-sample');
        var css = modalEl.querySelector('[data-utb-shadow-css]');
        var hint = modalEl.querySelector('[data-utb-shadow-hint]');
        var nameEl = modalEl.querySelector('[data-utb-shadow-name]');

        function render() {
            ['x', 'y', 'blur', 'spread'].forEach(function (key) {
                controls[key].value = String(state[key]);
                var out = modalEl.querySelector('[data-utb-shadow-out="' + key + '"]');
                if (out) {
                    out.textContent = px(state[key]);
                }
            });
            controls.inset.checked = state.inset;
            if (colorInput.value !== state.color) {
                colorInput.value = state.color;
                colorInput.dispatchEvent(new Event('input', { bubbles: true })); // Farbfläche von Coloris
            }
            var value = build(state, drop);
            paint(sample, value, drop);
            css.textContent = value;
        }

        document.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('[data-utb-shadow-open]') : null;
            if (!button) {
                return;
            }
            var field = button.closest('.utb-shadow-field');
            target = field.querySelector('.utb-shadow-input');
            drop = 'drop' === field.getAttribute('data-utb-shadow');
            state = parse(target.value.trim() || target.placeholder, drop);
            hint.hidden = !state.complex;
            nameEl.textContent = target.name;
            Array.prototype.forEach.call(modalEl.querySelectorAll('[data-utb-shadow-only]'), function (el) {
                el.hidden = drop && 'box' === el.getAttribute('data-utb-shadow-only');
            });
            render();
            modal.show();
        });

        modalEl.addEventListener('input', function (event) {
            if (!state) {
                return;
            }
            var key = event.target.getAttribute('data-utb-shadow-control');
            if (key && 'inset' !== key) {
                state[key] = parseFloat(event.target.value) || 0;
                state.none = false;
            } else if (event.target === colorInput) {
                if ('' === colorInput.value.trim()) {
                    return;
                }
                state.color = colorInput.value.trim();
                state.none = false;
            } else {
                return;
            }
            render();
        });
        modalEl.addEventListener('change', function (event) {
            if (state && 'inset' === event.target.getAttribute('data-utb-shadow-control')) {
                state.inset = event.target.checked;
                state.none = false;
                render();
            }
        });
        modalEl.addEventListener('click', function (event) {
            var preset = event.target.closest ? event.target.closest('[data-utb-shadow-preset]') : null;
            if (preset && state) {
                state = parse(preset.getAttribute('data-utb-shadow-preset'), false);
                render();
            }
            if (event.target.closest && event.target.closest('[data-utb-shadow-apply]') && target && state) {
                target.value = build(state, drop);
                target.dispatchEvent(new Event('input', { bubbles: true }));
                target.dispatchEvent(new Event('change', { bubbles: true }));
            }
        });
    }

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
