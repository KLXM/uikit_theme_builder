/**
 * UIkit Theme Builder – Seite „Google Fonts“
 * Suche/Filter in der Google-Fonts-Liste, Vorschau, Herunterladen und Löschen.
 * Daten und Texte kommen aus dem Attribut data-utb-fonts (#utb-fonts), siehe pages/fonts.php.
 */
(function () {
    'use strict';

    var root = document.getElementById('utb-fonts');
    if (!root) {
        return;
    }

    var config = {};
    try {
        config = JSON.parse(root.getAttribute('data-utb-fonts') || '{}');
    } catch (e) {
        config = {};
    }

    var allFonts = Array.isArray(config.fonts) ? config.fonts : [];
    var downloaded = Array.isArray(config.downloaded) ? config.downloaded : [];
    var categoryLabels = config.categories || {};
    var i18n = config.i18n || {};
    var actionUrl = config.actionUrl || window.location.href;

    var defaultPreviewText = 'The quick brown fox jumps over the lazy dog';
    var previewText = defaultPreviewText;
    var currentCategory = 'all';
    var currentFontSize = 14;
    var currentFontWeight = 400;
    var loadedFontCss = {};

    var MAX_RESULTS = 1000;
    var MAX_LOADED_PREVIEWS = 100;

    var variantNames = {
        '100': 'Thin (100)',
        '200': 'Extra Light (200)',
        '300': 'Light (300)',
        'regular': 'Regular (400)',
        '400': 'Regular (400)',
        '500': 'Medium (500)',
        '600': 'Semi Bold (600)',
        '700': 'Bold (700)',
        '800': 'Extra Bold (800)',
        '900': 'Black (900)'
    };

    function t(key) {
        var text = i18n[key] || key;
        for (var i = 1; i < arguments.length; i++) {
            text = text.split('{' + (i - 1) + '}').join(String(arguments[i]));
        }
        return text;
    }

    function esc(value) {
        return String(value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function fontStack(family, category) {
        // Familienname in Anführungszeichen, Kategorie nur aus bekannter Liste als Fallback
        var fallback = /^(serif|sans-serif|monospace|cursive|fantasy)$/.test(category) ? category : 'sans-serif';
        if (category === 'handwriting') {
            fallback = 'cursive';
        } else if (category === 'display') {
            fallback = 'sans-serif';
        }
        return '"' + String(family).replace(/["\\]/g, '') + '", ' + fallback;
    }

    function applyPreviewStyles(scope) {
        (scope || document).querySelectorAll('.font-preview-text').forEach(function (el) {
            el.style.fontSize = currentFontSize + 'px';
            el.style.fontWeight = currentFontWeight;
        });
    }

    function applyFontFamilies(scope) {
        (scope || root).querySelectorAll('[data-utb-font-family]').forEach(function (el) {
            el.style.fontFamily = fontStack(el.getAttribute('data-utb-font-family'), el.getAttribute('data-utb-font-category') || 'sans-serif');
        });
    }

    function categoryLabel(category) {
        return categoryLabels[category] || category;
    }

    function categoryIcon(category) {
        switch (category) {
            case 'serif': return 'file-text';
            case 'sans-serif': return 'minus';
            case 'monospace': return 'code';
            case 'handwriting': return 'pencil';
            default: return 'font';
        }
    }

    function searchGoogleFonts(query) {
        var resultsDiv = document.getElementById('google-fonts-results');
        var fontSearch = document.getElementById('font-search');
        query = query || '';

        if (!allFonts.length) {
            UIkit.notification(t('none_available'), {status: 'warning'});
            return;
        }

        var filtered = allFonts;
        if (currentCategory !== 'all') {
            filtered = filtered.filter(function (font) { return font.category === currentCategory; });
        }
        if (query.length >= 2) {
            var q = query.toLowerCase();
            filtered = filtered.filter(function (font) { return String(font.family).toLowerCase().indexOf(q) !== -1; });
        }
        filtered = filtered.slice().sort(function (a, b) { return String(a.family).localeCompare(String(b.family)); });

        if (query.length < 2 && currentCategory === 'all') {
            resultsDiv.innerHTML = '<div class="uk-alert uk-alert-primary">' + esc(t('min_chars')) + '</div>';
            fontSearch.placeholder = fontSearch.getAttribute('data-utb-placeholder') || '';
            return;
        }

        fontSearch.placeholder = currentCategory !== 'all'
            ? t('found_in_category', filtered.length, allFonts.length, categoryLabel(currentCategory))
            : t('found', filtered.length, allFonts.length);

        displaySearchResults(filtered);
    }

    function displaySearchResults(fonts) {
        var resultsDiv = document.getElementById('google-fonts-results');

        if (!fonts.length) {
            resultsDiv.innerHTML = '<div class="uk-alert uk-alert-warning">' + esc(t('no_results')) + '</div>';
            return;
        }

        var html = '<table class="uk-table uk-table-striped uk-table-hover uk-table-middle uk-table-small">';
        html += '<thead><tr>';
        html += '<th class="uk-width-expand">' + esc(t('col_font')) + '</th>';
        html += '<th class="uk-text-center">' + esc(t('col_category')) + '</th>';
        html += '<th class="uk-table-shrink uk-text-center">' + esc(t('col_action')) + '</th>';
        html += '</tr></thead><tbody>';

        fonts.slice(0, MAX_RESULTS).forEach(function (font) {
            var family = esc(font.family);
            var category = esc(font.category);
            var isDownloaded = downloaded.indexOf(font.family) !== -1;

            html += '<tr>';
            html += '<td>';
            html += '<div class="uk-text-large utb-font-result-name" data-utb-font-family="' + family + '" data-utb-font-category="' + category + '">' + family + '</div>';
            html += '<div class="uk-text-small uk-text-muted font-preview-text" data-utb-font-family="' + family + '" data-utb-font-category="' + category + '">' + esc(previewText) + '</div>';
            html += '</td>';

            html += '<td class="uk-text-center uk-text-nowrap">';
            html += '<span uk-icon="icon: ' + categoryIcon(font.category) + '; ratio: 0.8" class="uk-margin-small-right uk-text-muted" aria-hidden="true"></span>';
            html += esc(categoryLabel(font.category));
            html += '</td>';

            html += '<td class="uk-text-center">';
            if (isDownloaded) {
                html += '<button type="button" class="uk-button uk-button-default uk-button-small" disabled uk-tooltip="' + esc(t('already_downloaded')) + '" aria-label="' + esc(t('already_downloaded')) + '">';
                html += '<span uk-icon="check" aria-hidden="true"></span>';
                html += '</button>';
            } else {
                html += '<button type="button" class="uk-button uk-button-primary uk-button-small" data-utb-font-download="' + family + '" uk-tooltip="' + esc(t('download')) + '" aria-label="' + esc(t('download') + ': ' + font.family) + '">';
                html += '<span uk-icon="download" aria-hidden="true"></span>';
                html += '</button>';
            }
            html += '</td>';
            html += '</tr>';
        });

        html += '</tbody></table>';

        if (fonts.length > MAX_RESULTS) {
            html += '<div class="uk-alert uk-alert-primary uk-margin-top">' + esc(t('limited', MAX_RESULTS, fonts.length)) + '</div>';
        }

        resultsDiv.innerHTML = html;
        applyFontFamilies(resultsDiv);
        applyPreviewStyles(resultsDiv);

        // Schriften für die Vorschau nachladen (nur die ersten für die Performance)
        fonts.slice(0, MAX_LOADED_PREVIEWS).forEach(function (font) {
            var href = 'https://fonts.googleapis.com/css2?family=' + encodeURIComponent(font.family).replace(/%20/g, '+') + ':wght@400&display=swap';
            if (loadedFontCss[href]) {
                return;
            }
            loadedFontCss[href] = true;
            var link = document.createElement('link');
            link.rel = 'stylesheet';
            link.href = href;
            document.head.appendChild(link);
        });
    }

    function postAction(func, fontFamily, variants) {
        var form = document.createElement('form');
        form.method = 'POST';
        form.action = actionUrl;

        var fields = [['func', func], ['font_family', fontFamily], ['_csrf_token', config.csrf || '']];
        (variants || []).forEach(function (variant) {
            fields.push(['variants[]', variant]);
        });
        fields.forEach(function (field) {
            var input = document.createElement('input');
            input.type = 'hidden';
            input.name = field[0];
            input.value = field[1];
            form.appendChild(input);
        });

        document.body.appendChild(form);
        form.submit();
    }

    function openDownloadDialog(fontFamily) {
        var fontData = allFonts.find(function (f) { return f.family === fontFamily; });
        var variants = fontData && Array.isArray(fontData.variants) ? fontData.variants : ['regular'];

        // Nur normale (nicht kursive) Schnitte, "regular" als "400"
        var normalWeights = variants
            .filter(function (v) { return String(v).indexOf('italic') === -1; })
            .map(function (v) { return v === 'regular' ? '400' : String(v); });

        var defaultChecked = ['300', '400', '700'];
        var checkboxesHtml = '';
        normalWeights.forEach(function (variant) {
            checkboxesHtml += '<div><label><input class="uk-checkbox" type="checkbox" value="' + esc(variant) + '"'
                + (defaultChecked.indexOf(variant) !== -1 ? ' checked' : '') + '> '
                + esc(variantNames[variant] || variant) + '</label></div>';
        });

        UIkit.modal.dialog(
            '<div class="uk-modal-header">'
                + '<h2 class="uk-modal-title">' + esc(t('dialog_title', fontFamily)) + '</h2>'
            + '</div>'
            + '<div class="uk-modal-body">'
                + '<p>' + esc(t('dialog_intro', normalWeights.length)) + '</p>'
                + '<div class="uk-margin utb-font-variants">' + checkboxesHtml + '</div>'
            + '</div>'
            + '<div class="uk-modal-footer uk-text-right">'
                + '<button class="uk-button uk-button-default uk-modal-close" type="button">' + esc(t('cancel')) + '</button> '
                + '<button class="uk-button uk-button-primary" type="button" data-utb-font-confirm="' + esc(fontFamily) + '">' + esc(t('download_button')) + '</button>'
            + '</div>'
        );
    }

    function confirmDownload(button) {
        var dialog = button.closest('.uk-modal');
        var checked = dialog ? dialog.querySelectorAll('input[type=checkbox]:checked') : [];
        var variants = Array.prototype.map.call(checked, function (cb) { return cb.value; });

        if (!variants.length) {
            UIkit.notification({message: t('select_variant'), status: 'warning', pos: 'top-right'});
            return;
        }

        button.disabled = true;
        postAction('download_font', button.getAttribute('data-utb-font-confirm'), variants);
    }

    function deleteFont(fontFamily) {
        UIkit.modal.confirm(esc(t('delete_confirm', fontFamily))).then(function () {
            postAction('delete_font', fontFamily);
        }, function () {});
    }

    function searchForFont(fontName) {
        var searchInput = document.getElementById('font-search');
        searchInput.value = fontName;
        searchInput.focus();
        searchGoogleFonts(fontName);
        document.getElementById('google-fonts-results').scrollIntoView({behavior: 'smooth', block: 'start'});
    }

    // ---------- Ereignisse ----------

    var searchInput = document.getElementById('font-search');
    if (searchInput) {
        searchInput.addEventListener('input', function () { searchGoogleFonts(this.value); });
    }

    var previewInput = document.getElementById('preview-text');
    if (previewInput) {
        previewInput.addEventListener('input', function () {
            previewText = this.value || defaultPreviewText;
            document.querySelectorAll('.font-preview-text').forEach(function (el) {
                el.textContent = previewText;
            });
        });
    }

    var sizeSlider = document.getElementById('font-size-slider');
    if (sizeSlider) {
        sizeSlider.addEventListener('input', function () {
            currentFontSize = this.value;
            document.getElementById('font-size-value').textContent = this.value;
            applyPreviewStyles(root);
        });
    }

    var weightSelect = document.getElementById('font-weight-select');
    if (weightSelect) {
        weightSelect.addEventListener('change', function () {
            currentFontWeight = this.value;
            applyPreviewStyles(root);
        });
    }

    root.addEventListener('click', function (event) {
        var categoryButton = event.target.closest('[data-category]');
        if (categoryButton && root.contains(categoryButton)) {
            currentCategory = categoryButton.getAttribute('data-category');
            root.querySelectorAll('[data-category]').forEach(function (btn) {
                var active = btn === categoryButton;
                btn.classList.toggle('uk-active', active);
                btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            });
            searchGoogleFonts(searchInput ? searchInput.value : '');
            return;
        }

        var deleteButton = event.target.closest('[data-utb-font-delete]');
        if (deleteButton) {
            deleteFont(deleteButton.getAttribute('data-utb-font-delete'));
            return;
        }

        var searchButton = event.target.closest('[data-utb-font-search]');
        if (searchButton) {
            searchForFont(searchButton.getAttribute('data-utb-font-search'));
            return;
        }

        var downloadButton = event.target.closest('[data-utb-font-download]');
        if (downloadButton) {
            openDownloadDialog(downloadButton.getAttribute('data-utb-font-download'));
        }
    });

    // Bestätigen im Download-Dialog (Dialog liegt außerhalb von #utb-fonts)
    document.addEventListener('click', function (event) {
        var confirmButton = event.target.closest('[data-utb-font-confirm]');
        if (confirmButton) {
            confirmDownload(confirmButton);
        }
    });

    // Schriften der heruntergeladenen Liste anwenden
    applyFontFamilies(root);
})();
