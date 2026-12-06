/**
 * UIkit Theme Builder – Theme-Editor: Hilfen für einzelne Widgets (Icon Picker; Schatten: shadow-designer.js).
 * Früher als Inline-Skript in pages/editor.php.
 */

// Icon-Picker initial und nach Tab-Wechsel (re)initialisieren
document.addEventListener('DOMContentLoaded', function () {
    window.setTimeout(function () {
        if (window.UikitIconPicker) {
            window.UikitIconPicker.init();
        }
    }, 500);
});

if (window.UIkit && window.UIkit.util) {
    window.UIkit.util.on(document, 'shown', '.uk-switcher', function () {
        if (window.UikitIconPicker) {
            window.setTimeout(function () {
                window.UikitIconPicker.init();
            }, 200);
        }
    });
}

/**
 * Schriftvorschau unter Schrift-Auswahllisten (Typografie, Navbar): [data-utb-font-preview="feldname"].
 * Lädt nur lokal vorhandene Schriften (fonts/<Name>.css), jede höchstens einmal – nie Google direkt.
 */
(function () {
    'use strict';

    var SYSTEM = ['arial', 'verdana', 'helvetica', 'tahoma', 'trebuchet ms', 'times new roman', 'times', 'georgia', 'garamond',
        'courier new', 'courier', 'monaco', 'consolas', 'system-ui', 'blinkmacsystemfont', '-apple-system', 'segoe ui',
        'roboto', 'ubuntu', 'cantarell', 'helvetica neue', 'palatino', 'bookman', 'comic sans ms', 'arial black', 'impact',
        'sans-serif', 'serif', 'monospace', 'cursive', 'fantasy', 'inherit'];
    var loaded = {};

    function firstFont(stack) {
        return (stack || '').replace(/["']/g, '').split(',')[0].trim();
    }

    function update(preview) {
        var select = document.querySelector('select[name="' + preview.getAttribute('data-utb-font-preview') + '"]');
        var text = preview.querySelector('.font-preview-text');
        if (!select || !text) {
            return;
        }
        var stack = select.value;
        var name = firstFont(stack);
        text.style.fontFamily = name && 'inherit' !== name ? stack : '';
        if (name && SYSTEM.indexOf(name.toLowerCase()) === -1) {
            var file = name.replace(/[^a-zA-Z0-9_-]/g, '_');
            if (!loaded[file]) {
                loaded[file] = true;
                var link = document.createElement('link');
                link.rel = 'stylesheet';
                link.href = preview.getAttribute('data-utb-font-css') + file + '.css';
                document.head.appendChild(link);
            }
        }
    }

    function init() {
        var previews = document.querySelectorAll('[data-utb-font-preview]');
        Array.prototype.forEach.call(previews, update);
        document.addEventListener('change', function (event) {
            if (!event.target.matches || !event.target.matches('select')) {
                return;
            }
            Array.prototype.forEach.call(document.querySelectorAll('[data-utb-font-preview="' + event.target.name + '"]'), update);
        });
    }

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

/** Komponentenauswahl: Zähler „x von y“ und „alle/keine“ (ComponentSelectionWidget) */
(function () {
    'use strict';

    function boxes() {
        return document.querySelectorAll('input[name="component_selection[enabled][]"]');
    }

    function count() {
        var all = boxes();
        var on = Array.prototype.filter.call(all, function (box) { return box.checked; }).length;
        var counter = document.querySelector('[data-component-count]');
        if (counter) {
            counter.textContent = (counter.getAttribute('data-component-count-text') || '{0}/{1}').replace('{0}', on).replace('{1}', all.length);
        }
    }

    function init() {
        if (!boxes().length) {
            return;
        }
        document.addEventListener('click', function (event) {
            var link = event.target.closest ? event.target.closest('[data-component-select]') : null;
            if (!link) {
                return;
            }
            event.preventDefault();
            var on = 'all' === link.getAttribute('data-component-select');
            Array.prototype.forEach.call(boxes(), function (box) {
                if (box.checked !== on) {
                    box.checked = on;
                    box.dispatchEvent(new Event('change', { bubbles: true }));
                }
            });
            count();
        });
        document.addEventListener('change', function (event) {
            if ('component_selection[enabled][]' === event.target.name) {
                count();
            }
        });
        count();
    }

    if ('loading' === document.readyState) {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

/** Style-Sets: gewählte Karte hervorheben (StyleSetSelectionWidget) */
document.addEventListener('change', function (event) {
    if (!event.target.name || event.target.name.indexOf('selected_style_sets') === -1) {
        return;
    }
    var card = event.target.closest('.utb-styleset-card');
    if (card) {
        card.classList.toggle('uk-card-primary', event.target.checked);
        card.classList.toggle('uk-card-default', !event.target.checked);
    }
});
