/**
 * UIkit Theme Builder – Theme-Editor: Seitenleiste und Live-Vorschau.
 *
 * Seitenleiste: zeigt jeweils einen Bereich (wie Systemeinstellungen), merkt sich den Bereich je Theme
 * und scrollt die Musterseite zum passenden Abschnitt.
 *
 * Live-Vorschau: Bei jeder Änderung (entprellt) werden die ungespeicherten Formularwerte an
 * rex-api-call=uikit_theme_preview geschickt. Die Antwort (CSS) wird nur im iframe eingesetzt –
 * gespeichert oder veröffentlicht wird dabei nichts.
 */
(function () {
    'use strict';

    var STORAGE_PREFIX = 'utb-editor-section:';
    var DEBOUNCE_MS = 700;

    function storageGet(key) {
        try {
            return window.localStorage.getItem(key);
        } catch (e) {
            return null;
        }
    }

    function storageSet(key, value) {
        try {
            window.localStorage.setItem(key, value);
        } catch (e) {
            // ohne Merken weiter
        }
    }

    function format(text, args) {
        return String(text || '').replace(/\{(\d+)\}/g, function (match, index) {
            return args[index] !== undefined ? args[index] : match;
        });
    }

    /* ------------------------------------------------------------------ Seitenleiste */

    function initSidebar(studio, form, onSelect) {
        var items = Array.prototype.slice.call(studio.querySelectorAll('[data-utb-nav]'));
        var panels = Array.prototype.slice.call(form.querySelectorAll('[data-utb-panel]'));
        var themeKey = form.getAttribute('data-utb-theme-key') || 'new_theme';

        function select(key, scrollPreview, focusPanel) {
            var found = false;
            panels.forEach(function (panel) {
                var active = panel.getAttribute('data-utb-panel') === key;
                found = found || active;
                panel.hidden = !active;
                panel.classList.toggle('is-active', active);
            });
            if (!found) {
                return;
            }
            items.forEach(function (item) {
                var active = item.getAttribute('data-utb-nav') === key;
                item.classList.toggle('is-active', active);
                if (active) {
                    item.setAttribute('aria-current', 'true');
                } else {
                    item.removeAttribute('aria-current');
                }
            });
            storageSet(STORAGE_PREFIX + themeKey, key);

            // Widgets mit UIkit-Komponenten (Switcher, Slider) brauchen nach dem Einblenden ein Update
            if (window.UIkit && typeof window.UIkit.update === 'function') {
                window.UIkit.update(form);
            }

            var formTop = form.getBoundingClientRect().top;
            if (formTop < 0) {
                window.scrollBy({ top: formTop - 80, behavior: 'smooth' });
            }
            if (focusPanel) {
                var heading = form.querySelector('[data-utb-panel="' + key + '"] .utb-panel-head h3');
                if (heading) {
                    heading.setAttribute('tabindex', '-1');
                    heading.focus({ preventScroll: true });
                }
            }
            if (scrollPreview) {
                onSelect(key);
            }
        }

        items.forEach(function (item) {
            item.addEventListener('click', function () {
                select(item.getAttribute('data-utb-nav'), true, true);
            });
        });

        // Bereich mit Fehlern (HTML-Validierung) automatisch zeigen
        form.addEventListener('invalid', function (event) {
            var panel = event.target.closest('[data-utb-panel]');
            if (panel && panel.hidden) {
                select(panel.getAttribute('data-utb-panel'), false, false);
            }
        }, true);

        var saved = storageGet(STORAGE_PREFIX + themeKey);
        if (saved) {
            select(saved, false, false);
        }

        return select;
    }

    /* ------------------------------------------------------------------ Live-Vorschau */

    function initLive(live, form) {
        var config;
        try {
            config = JSON.parse(live.getAttribute('data-utb-live') || '{}');
        } catch (e) {
            return { scrollTo: function () {} };
        }
        var i18n = config.i18n || {};

        var iframe = live.querySelector('[data-utb-live-iframe]');
        var frameBox = live.querySelector('[data-utb-live-frame]');
        var statusBox = live.querySelector('[data-utb-live-status]');
        var statusText = live.querySelector('[data-utb-live-status-text]');
        var notice = live.querySelector('[data-utb-live-notice]');
        var articleBox = live.querySelector('[data-utb-live-article]');
        var articleInput = document.getElementById('REX_LINK_utb_live');
        var openLink = live.querySelector('[data-utb-live-open]');

        var source = 'sample';
        var lastCss = null;
        var timer = null;
        var controller = null;
        var pendingSection = null;
        var articleId = '';

        function setStatus(state, text) {
            statusBox.classList.remove('is-live', 'is-updating', 'is-error');
            if (state) {
                statusBox.classList.add('is-' + state);
            }
            statusText.textContent = text;
            statusBox.title = 'error' === state ? text : '';
        }

        function showNotice(text) {
            notice.textContent = text || '';
            notice.hidden = !text;
        }

        function sampleUrl() {
            var url = new URL(config.sample || '/', window.location.href);
            url.searchParams.set('previewtheme', config.theme || 'new_theme');
            return url.toString();
        }

        function frameDocument() {
            try {
                return iframe.contentDocument;
            } catch (e) {
                return null;
            }
        }

        // Theme-CSS des Theme Builders im iframe finden: Musterseite #utb-theme-css, sonst themes/compiled/<name>(.min).css
        function findThemeLinks(doc) {
            var sample = doc.getElementById('utb-theme-css');
            if (sample) {
                return { links: [sample], theme: config.theme };
            }
            var links = Array.prototype.slice.call(doc.querySelectorAll('link[rel~="stylesheet"][href*="/themes/compiled/"]'));
            var own = links.filter(function (link) {
                return new RegExp('/themes/compiled/' + config.theme + '(\\.min)?\\.css').test(link.getAttribute('href') || '');
            });
            if (own.length) {
                return { links: own, theme: config.theme };
            }
            if (links.length) {
                var match = (links[0].getAttribute('href') || '').match(/\/themes\/compiled\/([a-z0-9_-]+?)(\.min)?\.css/i);
                return { links: links, theme: match ? match[1] : '' };
            }
            return { links: [], theme: '' };
        }

        function applyCss() {
            var doc = frameDocument();
            if (!doc || !doc.head) {
                if ('page' === source) {
                    showNotice(i18n.crossOrigin);
                }
                return;
            }
            var found = findThemeLinks(doc);
            if (!found.links.length) {
                if ('page' === source) {
                    showNotice(i18n.noThemeCss);
                }
                return;
            }
            if ('page' === source) {
                showNotice(found.theme && found.theme !== config.theme ? format(i18n.otherTheme, [found.theme, config.theme]) : '');
            }
            if (null === lastCss) {
                return;
            }
            var style = doc.getElementById('utb-theme-css-live');
            if (!style) {
                style = doc.createElement('style');
                style.id = 'utb-theme-css-live';
                found.links[found.links.length - 1].insertAdjacentElement('afterend', style);
            }
            style.textContent = lastCss;
            found.links.forEach(function (link) {
                link.disabled = true;
            });
            if (iframe.contentWindow) {
                iframe.contentWindow.postMessage({ type: 'utb-preview-refresh' }, window.location.origin);
            }
        }

        function scrollTo(section) {
            if ('sample' !== source || !iframe.contentWindow) {
                return;
            }
            if ('general' === section) {
                iframe.contentWindow.scrollTo({ top: 0, behavior: 'smooth' });
                return;
            }
            pendingSection = section;
            iframe.contentWindow.postMessage({ type: 'utb-preview-scroll', section: section }, window.location.origin);
        }

        function load(url) {
            showNotice('');
            iframe.src = url;
            openLink.href = url;
        }

        iframe.addEventListener('load', function () {
            var src = iframe.getAttribute('src') || '';
            if ('' === src || 'about:blank' === src) {
                return;
            }
            applyCss();
            if (pendingSection) {
                scrollTo(pendingSection);
            }
        });

        function compile() {
            if (controller) {
                controller.abort();
            }
            controller = typeof AbortController === 'function' ? new AbortController() : null;
            setStatus('updating', i18n.updating);

            var data = new FormData(form);
            data.delete('func');
            data.delete('compile');
            data.delete('_csrf_token'); // eigenes Token steht in der API-Adresse
            data.set('theme_key', config.theme || 'new_theme');

            fetch(config.api + '&action=css', {
                method: 'POST',
                body: data,
                credentials: 'same-origin',
                signal: controller ? controller.signal : undefined,
            })
                .then(function (response) {
                    return response.json();
                })
                .then(function (result) {
                    if (!result || !result.success) {
                        setStatus('error', (result && result.error) || i18n.error);
                        return;
                    }
                    lastCss = result.css;
                    setStatus('live', i18n.live);
                    applyCss();
                })
                .catch(function (error) {
                    if (error && 'AbortError' === error.name) {
                        return;
                    }
                    setStatus('error', i18n.error);
                });
        }

        function schedule() {
            window.clearTimeout(timer);
            setStatus('updating', i18n.updating);
            timer = window.setTimeout(compile, DEBOUNCE_MS);
        }

        form.addEventListener('input', function (event) {
            if (event.target && event.target.name && 'theme_name' !== event.target.name) {
                schedule();
            }
        });
        form.addEventListener('change', function (event) {
            if (event.target && event.target.name && 'theme_name' !== event.target.name) {
                schedule();
            }
        });
        // Farbwähler setzen Werte teils ohne Ereignis – zusätzlich beim Schließen/Übernehmen prüfen
        form.addEventListener('click', function (event) {
            if (event.target.closest('[data-control], .neumorph-preset, .shadow-designer-btn')) {
                schedule();
            }
        });

        // Quelle: Musterseite oder Seite der Website
        Array.prototype.forEach.call(live.querySelectorAll('[data-utb-live-source]'), function (button) {
            button.addEventListener('click', function () {
                if (button.disabled) {
                    return;
                }
                source = button.getAttribute('data-utb-live-source');
                Array.prototype.forEach.call(live.querySelectorAll('[data-utb-live-source]'), function (other) {
                    var active = other === button;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
                if (articleBox) {
                    articleBox.hidden = 'page' !== source;
                }
                if ('sample' === source) {
                    load(sampleUrl());
                } else if (articleId) {
                    loadArticle(articleId);
                } else {
                    iframe.removeAttribute('src');
                    iframe.src = 'about:blank';
                    showNotice(i18n.chooseArticle);
                }
            });
        });

        function loadArticle(id) {
            fetch(config.api + '&action=url&article_id=' + encodeURIComponent(id), { credentials: 'same-origin' })
                .then(function (response) {
                    return response.json();
                })
                .then(function (result) {
                    if (!result || !result.success) {
                        showNotice((result && result.error) || i18n.loadError);
                        return;
                    }
                    var url = new URL(result.url, window.location.href);
                    if (url.origin !== window.location.origin) {
                        // Andere Domain: Seite lässt sich nicht verändern (Browser-Schutz)
                        iframe.src = 'about:blank';
                        openLink.href = url.toString();
                        showNotice(i18n.crossOrigin);
                        return;
                    }
                    load(url.toString());
                })
                .catch(function () {
                    showNotice(i18n.loadError);
                });
        }

        // Artikelauswahl (REX_LINK): die Linkmap setzt den Wert ohne Ereignis – daher regelmäßig vergleichen
        if (articleInput) {
            window.setInterval(function () {
                var value = articleInput.value || '';
                if (value === articleId) {
                    return;
                }
                articleId = value;
                if ('page' !== source) {
                    return;
                }
                if (articleId) {
                    loadArticle(articleId);
                } else {
                    iframe.src = 'about:blank';
                    showNotice(i18n.chooseArticle);
                }
            }, 600);
        }

        // Bildschirmgrößen
        Array.prototype.forEach.call(live.querySelectorAll('[data-utb-live-size]'), function (button) {
            button.addEventListener('click', function () {
                var size = button.getAttribute('data-utb-live-size');
                frameBox.classList.remove('is-desktop', 'is-tablet', 'is-mobile');
                frameBox.classList.add('is-' + size);
                Array.prototype.forEach.call(live.querySelectorAll('[data-utb-live-size]'), function (other) {
                    var active = other === button;
                    other.classList.toggle('is-active', active);
                    other.setAttribute('aria-pressed', active ? 'true' : 'false');
                });
            });
        });

        setStatus('', i18n.published);
        load(sampleUrl());
        if (config.compileOnLoad) {
            compile();
        }

        return { scrollTo: scrollTo };
    }

    function init() {
        var studio = document.querySelector('[data-utb-studio]');
        var form = document.getElementById('utb-theme-editor-form');
        if (!studio || !form) {
            return;
        }
        var live = document.getElementById('utb-live');
        var preview = live ? initLive(live, form) : { scrollTo: function () {} };
        initSidebar(studio, form, function (key) {
            preview.scrollTo(key);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
