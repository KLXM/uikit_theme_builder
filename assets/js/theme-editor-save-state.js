(function () {
    'use strict';

    // Texte kommen aus data-utb-i18n am Formular (lang/*.lang); deutsche Fassung nur als Rückfall
    var I18N = {
        saving: 'Wird gespeichert und veröffentlicht …',
        dirty: 'Ungespeicherte Änderungen',
        clean: 'Alle Änderungen gespeichert',
        icons: {}
    };

    function loadI18n(form) {
        try {
            var data = JSON.parse(form.getAttribute('data-utb-i18n') || '{}');
            Object.keys(data).forEach(function (key) {
                I18N[key] = data[key];
            });
        } catch (e) {
            // Rückfall auf Standardtexte
        }
    }

    /**
     * Nach dem Speichern die Adresse auf den Editor des Themes setzen,
     * damit Neuladen nicht erneut absendet und der Link stimmt.
     */
    function initSavedUrl(form) {
        if (form.getAttribute('data-utb-saved') !== '1') {
            return;
        }
        var url = form.getAttribute('data-utb-editor-url');
        if (url && window.history && typeof window.history.replaceState === 'function') {
            try {
                window.history.replaceState(null, '', url);
            } catch (e) {
                // ignorieren
            }
        }
    }

    /**
     * Barrierefreiheit: Schaltflächen nur mit Icon bekommen einen Namen (title oder data-tooltip),
     * Formularfelder ohne Label einen aria-label aus Platzhalter oder Name.
     */
    function initAccessibleNames(root) {
        var buttons = root.querySelectorAll('button, a.uk-button, a.uk-icon-button, a[uk-icon], .uk-icon-button');
        Array.prototype.forEach.call(buttons, function (el) {
            if (el.hasAttribute('aria-label') || el.hasAttribute('aria-labelledby')) {
                return;
            }
            if ((el.textContent || '').trim() !== '') {
                return;
            }
            var name = el.getAttribute('title') || el.getAttribute('data-title') || el.getAttribute('data-tooltip');
            if (!name && el.hasAttribute('uk-tooltip')) {
                var tooltip = el.getAttribute('uk-tooltip') || '';
                var match = tooltip.match(/title:\s*([^;]+)/);
                name = match ? match[1] : tooltip;
            }
            if (!name) {
                var iconHost = el.matches('[uk-icon]') ? el : el.querySelector('[uk-icon]');
                var icon = iconHost ? (iconHost.getAttribute('uk-icon') || '') : '';
                var iconMatch = icon.match(/icon:\s*([\w-]+)/) || icon.match(/^([\w-]+)$/);
                var iconNames = I18N.icons || {};
                if (iconMatch && iconNames[iconMatch[1]]) {
                    name = iconNames[iconMatch[1]];
                }
            }
            if (name) {
                el.setAttribute('aria-label', name.trim());
            }
        });

        var controls = root.querySelectorAll('input:not([type="hidden"]):not([type="submit"]):not([type="button"]), select, textarea');
        Array.prototype.forEach.call(controls, function (el) {
            if (el.hasAttribute('aria-label') || el.hasAttribute('aria-labelledby')) {
                return;
            }
            if (el.labels && el.labels.length) {
                return;
            }
            if (el.closest('label')) {
                return;
            }
            // 1. Label im selben Feldblock (z. B. uk-form-label ohne for) – nur wenn es eindeutig ist
            var name = '';
            var node = el.parentElement;
            for (var depth = 0; node && depth < 3 && node !== root; depth++, node = node.parentElement) {
                var labels = node.querySelectorAll('.uk-form-label, label');
                if (labels.length === 0) {
                    continue;
                }
                if (labels.length === 1 && (labels[0].textContent || '').trim() !== '') {
                    name = labels[0].textContent.replace(/\s+/g, ' ').trim();
                }
                break;
            }
            // 2. title, 3. Platzhalter
            if (!name) {
                name = el.getAttribute('title') || el.getAttribute('placeholder') || '';
            }
            if (!name && el.name) {
                name = el.name.replace(/[_\[\]-]+/g, ' ').trim();
            }
            if (name) {
                el.setAttribute('aria-label', name);
            }
        });
    }

    /**
     * Verlustfreier Editor:
     *  1. Farbwähler rechnen beim Start in HSL um und schreiben den Wert gerundet zurück (#424245 → #414144).
     *     Unberührte Farbfelder bekommen deshalb ihren gespeicherten Wert (value-Attribut) zurück.
     *  2. Danach wird der Ausgangszustand aller Felder festgehalten (utb_initial_state). Der Server lässt bei
     *     bestehenden Themes Felder weg, die nie gespeichert waren und seitdem unverändert sind
     *     (ThemeFormData) – sonst schriebe schon ein Speichern ohne Änderung alle Standardwerte ins Theme.
     */
    function initLosslessState(form) {
        var touched = new WeakSet();
        var field = document.createElement('input');
        field.type = 'hidden';
        field.name = 'utb_initial_state';
        field.setAttribute('data-utb-initial-state', '');

        function markTouched(event) {
            if (event.target) {
                touched.add(event.target);
            }
        }
        form.addEventListener('input', markTouched, true);
        form.addEventListener('change', markTouched, true);

        // Optionale Farbfelder (data-utb-optional-color): leer = UIkit-Standard. Der Farbwähler setzt bei
        // leerem Feld eine Farbe ein und füllt ein geleertes Feld beim Verlassen wieder – beides rückgängig machen.
        function markEmpty(input) {
            var wrap = input.closest('.utb-optional-color') || input.parentElement;
            var swatch = wrap ? wrap.querySelector('.colorpicker-input-preview, .colorpicker-compact-preview') : null;
            if (swatch) {
                swatch.classList.toggle('utb-color-empty', '' === input.value);
                if ('' === input.value) {
                    swatch.style.backgroundColor = '';
                }
            }
        }

        function restoreColors() {
            var inputs = form.querySelectorAll('input[data-colorpicker]');
            Array.prototype.forEach.call(inputs, function (input) {
                if (touched.has(input) || input.value === input.defaultValue) {
                    return;
                }
                // auch leere Felder: der Farbwähler setzt dort sonst eine eigene Farbe ein (#3c83f6)
                input.value = input.defaultValue;
                if (input.hasAttribute('data-utb-optional-color')) {
                    markEmpty(input);
                }
            });
        }

        form.addEventListener('input', function (event) {
            var input = event.target;
            if (input && input.hasAttribute && input.hasAttribute('data-utb-optional-color')) {
                input.toggleAttribute('data-utb-cleared', '' === input.value.trim());
            }
        });
        // × neben optionalen Farbfeldern: zurück auf UIkit-Standard
        form.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('[data-utb-color-clear]') : null;
            var input = button ? button.parentElement.querySelector('[data-utb-optional-color]') : null;
            if (!input) {
                return;
            }
            event.preventDefault();
            input.value = '';
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.dispatchEvent(new Event('change', { bubbles: true }));
            input.removeAttribute('data-utb-cleared');
            markEmpty(input);
        });

        form.addEventListener('focusout', function (event) {
            var input = event.target;
            if (!input || !input.hasAttribute || !input.hasAttribute('data-utb-cleared')) {
                return;
            }
            input.removeAttribute('data-utb-cleared');
            window.setTimeout(function () {
                if ('' !== input.value) {
                    input.value = '';
                    input.dispatchEvent(new Event('input', { bubbles: true }));
                    input.removeAttribute('data-utb-cleared');
                }
                markEmpty(input);
            }, 0);
        });

        // Ausgangszustand aus den Werten, die der Server ausgegeben hat (defaultValue, defaultChecked,
        // defaultSelected) – unabhängig vom Zeitpunkt und von Skripten, die Felder beim Start verändern
        function initialValue(el) {
            if ('select-one' === el.type) {
                var chosen = null;
                Array.prototype.forEach.call(el.options, function (option) {
                    if (option.defaultSelected) {
                        chosen = option.value;
                    }
                });
                return null !== chosen ? chosen : (el.options.length ? el.options[0].value : '');
            }
            return el.defaultValue;
        }

        function snapshot() {
            var state = {};
            var seen = {};
            Array.prototype.forEach.call(form.elements, function (el) {
                var name = el.name;
                if (!name || el === field || el.disabled || 'compile' === name || 'func' === name || '_csrf_token' === name) {
                    return;
                }
                if (/\[/.test(name) || 'select-multiple' === el.type || 'file' === el.type) {
                    return; // verschachtelte Namen/Mehrfachauswahl: ganze Widgets, siehe ThemeFormData
                }
                if ('checkbox' === el.type || 'radio' === el.type) {
                    if (el.defaultChecked) {
                        state[name] = el.value;
                    } else if (!Object.prototype.hasOwnProperty.call(state, name)) {
                        state[name] = null;
                    }
                    return;
                }
                if (seen[name]) {
                    delete state[name]; // mehrfach vergebener Name: kein eindeutiger Ausgangswert
                    return;
                }
                seen[name] = true;
                state[name] = initialValue(el);
            });
            field.value = JSON.stringify(state);
            form.appendChild(field);
        }

        snapshot();
        restoreColors();
        form.addEventListener('submit', restoreColors, true);
        if ('complete' === document.readyState) {
            window.setTimeout(restoreColors, 0);
        } else {
            window.addEventListener('load', function () {
                window.setTimeout(restoreColors, 0);
            });
        }
    }

    function initEditorSaveState() {
        var form = document.getElementById('utb-theme-editor-form');
        if (!form) {
            return;
        }

        loadI18n(form);
        initLosslessState(form);
        var footer = document.querySelector('.utb-editor-actions');
        var statusText = document.getElementById('utb-save-status-text');
        var saveButton = form.querySelector('[data-utb-save-button]');
        var dirty = false;
        var saving = false;

        function setState(nextDirty, nextSaving) {
            dirty = nextDirty;
            saving = nextSaving;

            if (footer) {
                footer.classList.toggle('is-dirty', dirty);
                footer.classList.toggle('is-saving', saving);
            }

            if (!statusText) {
                return;
            }

            if (saving) {
                statusText.textContent = I18N.saving;
                return;
            }

            if (dirty) {
                statusText.textContent = I18N.dirty;
                return;
            }

            statusText.textContent = I18N.clean;
        }

        function markDirty() {
            if (!dirty) {
                setState(true, false);
            }
        }

        form.addEventListener('input', function (event) {
            if (event.target && event.target.name !== 'compile') {
                markDirty();
            }
        });

        form.addEventListener('change', function (event) {
            if (event.target && event.target.name !== 'compile') {
                markDirty();
            }
        });

        form.addEventListener('submit', function () {
            setState(false, true);
            if (saveButton) {
                // Erst nach dem Absenden sperren – ein gesperrter Button würde sonst nicht mitgeschickt (compile=1)
                window.setTimeout(function () {
                    saveButton.setAttribute('disabled', 'disabled');
                }, 0);
            }
        });

        window.addEventListener('beforeunload', function (event) {
            if (!dirty || saving) {
                return;
            }

            event.preventDefault();
            event.returnValue = '';
        });

        setState(false, false);
        initSavedUrl(form);

        // Widgets rendern teils nachträglich (Icon Picker, Colorpicker) – Namen danach ergänzen
        initAccessibleNames(form);
        window.setTimeout(function () {
            initAccessibleNames(form);
        }, 1200);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initEditorSaveState);
    } else {
        initEditorSaveState();
    }
})();
