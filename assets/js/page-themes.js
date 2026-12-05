/**
 * UIkit Theme Builder – Seite „Themes“: Duplizieren, Vorschau (veröffentlichter Stand), Schnellstart.
 * Einstellungen und Texte kommen aus data-utb-themes (pages/themes.php).
 */
(function () {
    'use strict';

    var root = document.getElementById('utb-themes');
    if (!root) {
        return;
    }

    var config = {};
    try {
        config = JSON.parse(root.getAttribute('data-utb-themes') || '{}');
    } catch (e) {
        config = {};
    }
    var i18n = config.i18n || {};
    var pickers = {};

    var PALETTES = {
        ocean: { primary: '#1e87f0', secondary: '#324050', accent: '#1e87f0' },
        forest: { primary: '#2f8f66', secondary: '#2f4a3f', accent: '#2f8f66' },
        sunset: { primary: '#d86a36', secondary: '#4b3a34', accent: '#d86a36' }
    };

    function format(text, args) {
        return String(text || '').replace(/\{(\d+)\}/g, function (match, index) {
            return args[index] !== undefined ? args[index] : match;
        });
    }

    function notify(message, status) {
        if (window.UIkit && window.UIkit.notification) {
            window.UIkit.notification(message, { status: status });
        }
    }

    /* Duplizieren */
    function copyTheme(themeName) {
        if (!window.confirm(format(i18n.copyConfirm, [themeName]))) {
            return;
        }
        notify(i18n.copying, 'primary');
        fetch(config.backendUrl + '?rex-api-call=uikit_theme_copy&theme=' + encodeURIComponent(themeName), { credentials: 'same-origin' })
            .then(function (response) {
                return response.json();
            })
            .then(function (data) {
                if (data.success) {
                    notify(format(i18n.copied, [data.theme_name]), 'success');
                    window.setTimeout(function () {
                        window.location.reload();
                    }, 1000);
                } else {
                    notify((i18n.error || '') + ' ' + data.error, 'danger');
                }
            })
            .catch(function () {
                notify(i18n.copyError, 'danger');
            });
    }

    /* Vorschau */
    function setPreviewSize(size) {
        var container = document.getElementById('preview-frame-container');
        Array.prototype.forEach.call(document.querySelectorAll('[data-utb-preview-size]'), function (button) {
            var active = button.getAttribute('data-utb-preview-size') === size;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        if (container) {
            container.classList.remove('is-desktop', 'is-tablet', 'is-mobile');
            container.classList.add('is-' + size);
        }
    }

    function openPreview(themeName) {
        document.getElementById('preview-theme-name').textContent = themeName;
        var url = new URL(config.frontendUrl || './', window.location.href);
        url.searchParams.set('previewtheme', themeName);
        document.getElementById('preview-iframe').src = url.toString();
        setPreviewSize('desktop');
        window.UIkit.modal('#preview-modal').show();
    }

    document.addEventListener('click', function (event) {
        var copy = event.target.closest('[data-utb-copy-theme]');
        if (copy) {
            event.preventDefault();
            copyTheme(copy.getAttribute('data-utb-copy-theme'));
            return;
        }
        var preview = event.target.closest('[data-utb-preview-theme]');
        if (preview) {
            event.preventDefault();
            openPreview(preview.getAttribute('data-utb-preview-theme'));
            return;
        }
        var size = event.target.closest('[data-utb-preview-size]');
        if (size) {
            setPreviewSize(size.getAttribute('data-utb-preview-size'));
            return;
        }
        var confirmLink = event.target.closest('[data-utb-confirm]');
        if (confirmLink && !window.confirm(confirmLink.getAttribute('data-utb-confirm'))) {
            event.preventDefault();
        }
    });

    if (window.UIkit && window.UIkit.util) {
        window.UIkit.util.on('#preview-modal', 'hidden', function () {
            document.getElementById('preview-iframe').src = '';
        });
    }

    /* Schnellstart */
    function normalizeHex(value, fallback) {
        var trimmed = (value || '').trim();
        return /^#[0-9a-fA-F]{6}$/.test(trimmed) ? trimmed.toLowerCase() : fallback;
    }

    function setColor(fieldId, value) {
        var input = document.getElementById(fieldId);
        if (!input) {
            return;
        }
        var normalized = normalizeHex(value, input.value || '#1e87f0');
        input.value = normalized;
        var picker = pickers[fieldId];
        if (picker && typeof picker.setColor === 'function') {
            try {
                picker.setColor(normalized);
            } catch (e) {
                // Farbwähler nicht synchronisierbar – Feldwert reicht
            }
        }
    }

    function applyPalette(key) {
        var preset = PALETTES[key];
        if (!preset) {
            return;
        }
        setColor('qs_color_primary', preset.primary);
        setColor('qs_color_secondary', preset.secondary);
        setColor('qs_color_accent', preset.accent);
    }

    function applyFonts(key) {
        var preset = (config.fontPresets || {})[key];
        if (!preset) {
            return;
        }
        var body = document.getElementById('qs_font_body');
        var heading = document.getElementById('qs_font_heading');
        if (body) {
            body.value = preset.body;
        }
        if (heading) {
            heading.value = preset.heading;
        }
    }

    function refreshCards(group) {
        Array.prototype.forEach.call(document.querySelectorAll('.qs-preset-card[data-qs-group="' + group + '"]'), function (card) {
            var input = card.querySelector('input[type="radio"]');
            card.classList.toggle('is-selected', !!(input && input.checked));
        });
    }

    function initPicker(fieldId, fallback) {
        var input = document.getElementById(fieldId);
        if (!input || typeof window.colorpicker === 'undefined') {
            return;
        }
        input.value = normalizeHex(input.value, fallback);
        pickers[fieldId] = new window.colorpicker.ColorPicker(input, {
            format: 'hex',
            compact: true,
            language: config.pickerLanguage || 'en',
            presetColors: ['#1e87f0', '#324050', '#d86a36', '#2f8f66', '#f0506e', '#222222', '#666666', '#999999', '#cccccc', '#ffffff'],
            onChange: function (value) {
                input.value = normalizeHex(value, fallback);
            }
        });
    }

    function initQuickstart() {
        Array.prototype.forEach.call(document.querySelectorAll('.qs-preset-card'), function (card) {
            var input = card.querySelector('input[type="radio"]');
            if (!input) {
                return;
            }
            card.addEventListener('click', function () {
                input.checked = true;
                refreshCards(card.getAttribute('data-qs-group'));
                input.dispatchEvent(new Event('change'));
            });
        });
        refreshCards('palette-preset');
        refreshCards('font-preset');

        initPicker('qs_color_primary', '#1e87f0');
        initPicker('qs_color_secondary', '#324050');
        initPicker('qs_color_accent', '#1e87f0');

        Array.prototype.forEach.call(document.querySelectorAll('input[name="qs_palette_preset"]'), function (input) {
            input.addEventListener('change', function () {
                if (input.checked) {
                    applyPalette(input.value);
                }
            });
        });
        Array.prototype.forEach.call(document.querySelectorAll('input[name="qs_font_preset"]'), function (input) {
            input.addEventListener('change', function () {
                if (input.checked) {
                    applyFonts(input.value);
                }
            });
        });

        var palette = document.querySelector('input[name="qs_palette_preset"]:checked');
        if (palette) {
            applyPalette(palette.value);
        }
        var fonts = document.querySelector('input[name="qs_font_preset"]:checked');
        if (fonts) {
            applyFonts(fonts.value);
        }

        if (config.previewTheme) {
            openPreview(config.previewTheme);
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initQuickstart);
    } else {
        initQuickstart();
    }
})();
