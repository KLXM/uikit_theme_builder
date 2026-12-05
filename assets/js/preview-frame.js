/**
 * UIkit Theme Builder – script of the preview page (sources/preview-template.html).
 *
 * - smooth scrolling for in-page links
 * - shows the viewport width and the measured container widths
 * - builds samples for the style sets / extra styles of the theme (classes .uk-{type}-{slug} that plain UIkit does not have)
 * - message API for the theme editor (same origin only):
 *     {type: 'utb-preview-scroll', section: 'colors'}   scroll to <section data-utb-preview-section="colors">
 *     {type: 'utb-preview-css', css: '…'}                 replace the theme CSS with unsaved CSS (live preview)
 *     {type: 'utb-preview-css-reset'}                     back to the published theme CSS
 *     {type: 'utb-preview-refresh'}                       rebuild style set samples and measurements
 *   On load the page posts {type: 'utb-preview-ready', sections: [...]} to its parent.
 */
(function () {
    'use strict';

    var STYLE_TYPES = ['card', 'section', 'background', 'tile', 'button', 'text'];
    var coreClasses = null;
    var coreClassesPromise = null;

    function ready(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    }

    function scrollToSection(key) {
        if (!key) {
            return;
        }
        var target = document.querySelector('[data-utb-preview-section="' + String(key).replace(/[^a-z0-9_-]/gi, '') + '"]');
        if (target) {
            target.scrollIntoView({behavior: 'smooth', block: 'start'});
        }
    }

    function updateMeasurements() {
        var width = window.innerWidth + ' px';
        document.querySelectorAll('[data-utb-viewport-width]').forEach(function (el) {
            el.textContent = width;
        });
        document.querySelectorAll('[data-utb-measure]').forEach(function (el) {
            var container = el.closest('.uk-container');
            if (!container) {
                return;
            }
            var max = window.getComputedStyle(container).maxWidth;
            el.textContent = 'max-width ' + max + ' · ' + Math.round(container.getBoundingClientRect().width) + ' px';
        });
    }

    /** Class names of plain UIkit (compiled_uikit/css/uikit.min.css next to uikit.min.js) */
    function loadCoreClasses() {
        if (coreClassesPromise) {
            return coreClassesPromise;
        }
        var script = document.querySelector('script[src*="/js/uikit.min.js"], script[src*="/js/uikit.js"]');
        var url = script ? script.src.replace(/\/js\/uikit(\.min)?\.js.*$/, '/css/uikit.min.css') : '';
        coreClassesPromise = (url ? fetch(url, {credentials: 'same-origin'}).then(function (r) {
            return r.ok ? r.text() : '';
        }) : Promise.resolve('')).then(function (css) {
            coreClasses = new Set();
            var re = /\.(uk-[a-z0-9_-]+)/gi;
            var m;
            while ((m = re.exec(css)) !== null) {
                coreClasses.add(m[1]);
            }
            return coreClasses;
        }).catch(function () {
            coreClasses = new Set();
            return coreClasses;
        });
        return coreClassesPromise;
    }

    /** Classes .uk-{type}-{slug} defined by the stylesheets of this page */
    function collectThemeClasses() {
        var found = new Set();
        var re = new RegExp('\\.(uk-(' + STYLE_TYPES.join('|') + ')-[a-z0-9_-]+)', 'gi');
        Array.prototype.forEach.call(document.styleSheets, function (sheet) {
            var rules;
            try {
                rules = sheet.cssRules;
            } catch (e) {
                return; // other origin
            }
            if (!rules) {
                return;
            }
            var walk = function (list) {
                Array.prototype.forEach.call(list, function (rule) {
                    if (rule.cssRules && !rule.selectorText) {
                        walk(rule.cssRules);
                        return;
                    }
                    if (!rule.selectorText) {
                        return;
                    }
                    var m;
                    re.lastIndex = 0;
                    while ((m = re.exec(rule.selectorText)) !== null) {
                        found.add(m[1].toLowerCase());
                    }
                });
            };
            walk(rules);
        });
        return found;
    }

    function el(tag, className, text) {
        var node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text) {
            node.textContent = text;
        }
        return node;
    }

    function sampleFor(type, cls, slug) {
        var wrap = el('div');
        var box;
        switch (type) {
            case 'card':
                box = el('div', 'uk-card uk-card-body ' + cls);
                box.appendChild(el('h3', 'uk-card-title', slug));
                var p = el('p', '', 'Card text with a ');
                var a = el('a', '', 'link');
                a.href = '#utb-pv-style_sets';
                p.appendChild(a);
                box.appendChild(p);
                break;
            case 'section':
                box = el('div', 'uk-section uk-section-xsmall ' + cls);
                var c = el('div', 'uk-container');
                c.appendChild(el('h3', '', slug));
                c.appendChild(el('p', '', 'Section text.'));
                box.appendChild(c);
                break;
            case 'background':
                box = el('div', 'uk-padding ' + cls);
                box.appendChild(el('p', 'uk-margin-remove', slug));
                break;
            case 'tile':
                box = el('div', 'uk-tile uk-padding ' + cls);
                box.appendChild(el('p', 'uk-margin-remove', slug));
                break;
            case 'button':
                box = el('button', 'uk-button ' + cls, slug);
                box.type = 'button';
                break;
            default:
                box = el('p', cls, slug);
        }
        wrap.appendChild(box);
        wrap.appendChild(el('p', 'uk-text-meta uk-margin-small-top', cls));
        return wrap;
    }

    function buildStyleSets() {
        var target = document.querySelector('[data-utb-stylesets]');
        var status = document.querySelector('[data-utb-stylesets-status]');
        if (!target) {
            return;
        }
        loadCoreClasses().then(function (core) {
            var classes = Array.from(collectThemeClasses()).filter(function (cls) {
                return !core.has(cls);
            }).sort();
            target.textContent = '';
            if (!classes.length) {
                if (status) {
                    status.textContent = 'No style sets or extra styles are active in this theme.';
                }
                return;
            }
            if (status) {
                status.textContent = classes.length + ' classes from style sets and extra styles:';
            }
            var grid = el('div', 'uk-grid-medium uk-child-width-1-1 uk-child-width-1-2@s uk-child-width-1-3@m');
            grid.setAttribute('uk-grid', '');
            classes.forEach(function (cls) {
                var m = cls.match(/^uk-([a-z]+)-(.+)$/);
                if (!m) {
                    return;
                }
                grid.appendChild(sampleFor(m[1], cls, m[2]));
            });
            target.appendChild(grid);
        });
    }

    function setLiveCss(css) {
        var link = document.getElementById('utb-theme-css');
        var style = document.getElementById('utb-theme-css-live');
        if (!style) {
            style = document.createElement('style');
            style.id = 'utb-theme-css-live';
            (link && link.parentNode ? link.parentNode : document.head).insertBefore(style, link ? link.nextSibling : null);
        }
        style.textContent = String(css);
        if (link) {
            link.disabled = true;
        }
        refresh();
    }

    function resetLiveCss() {
        var link = document.getElementById('utb-theme-css');
        var style = document.getElementById('utb-theme-css-live');
        if (style) {
            style.parentNode.removeChild(style);
        }
        if (link) {
            link.disabled = false;
        }
        refresh();
    }

    function refresh() {
        window.requestAnimationFrame(function () {
            updateMeasurements();
            buildStyleSets();
        });
    }

    ready(function () {
        // In-page links: smooth scrolling, no change of the URL in the frame
        document.addEventListener('click', function (event) {
            var link = event.target.closest('a[href^="#"]');
            if (!link) {
                return;
            }
            var hash = link.getAttribute('href');
            event.preventDefault();
            if (hash.length > 1) {
                var target = document.getElementById(hash.slice(1));
                if (target) {
                    target.scrollIntoView({behavior: 'smooth', block: 'start'});
                }
            }
        });

        window.addEventListener('resize', updateMeasurements);

        var link = document.getElementById('utb-theme-css');
        if (link) {
            link.addEventListener('load', refresh);
        }

        window.addEventListener('message', function (event) {
            if (event.origin !== window.location.origin || !event.data || typeof event.data !== 'object') {
                return;
            }
            switch (event.data.type) {
                case 'utb-preview-scroll':
                    scrollToSection(event.data.section);
                    break;
                case 'utb-preview-css':
                    setLiveCss(event.data.css || '');
                    break;
                case 'utb-preview-css-reset':
                    resetLiveCss();
                    break;
                case 'utb-preview-refresh':
                    refresh();
                    break;
            }
        });

        refresh();

        if (window.parent && window.parent !== window) {
            var sections = Array.prototype.map.call(document.querySelectorAll('[data-utb-preview-section]'), function (s) {
                return s.getAttribute('data-utb-preview-section');
            });
            window.parent.postMessage({type: 'utb-preview-ready', sections: sections}, window.location.origin);
        }
    });
})();
