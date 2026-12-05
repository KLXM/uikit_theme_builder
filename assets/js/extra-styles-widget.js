/**
 * Extra Styles Widget JavaScript
 */

let extraStyleIndex = 0;
let activeColorPicker = null;

/**
 * Übersetzungen: JSON im Attribut data-utb-xs-i18n (ausgegeben von pages/extra_styles/form.php).
 * Fehlt das Element, gelten die deutschen Standardtexte.
 */
let utbXsI18nCache = null;
function utbXsT(key, fallback) {
    if (utbXsI18nCache === null) {
        utbXsI18nCache = {};
        const holder = document.querySelector('[data-utb-xs-i18n]');
        if (holder) {
            try {
                utbXsI18nCache = JSON.parse(holder.getAttribute('data-utb-xs-i18n') || '{}') || {};
            } catch (e) {
                utbXsI18nCache = {};
            }
        }
    }
    return Object.prototype.hasOwnProperty.call(utbXsI18nCache, key) ? utbXsI18nCache[key] : fallback;
}

/** Text für die Ausgabe in HTML-Vorlagen escapen */
function utbXsE(key, fallback) {
    return String(utbXsT(key, fallback))
        .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

/**
 * Initialisiert Pickit Color (https://github.com/skerbis/pickit_color) auf einem der
 * Extra-Style-Farbfelder. Das Feld ist ein normales <input type="text"> mit dem echten
 * Formular-Namen - kein separates Hidden-Input mehr nötig, Pickit schreibt direkt in
 * input.value. onChange triggert die Live-Vorschau der Karte.
 */
function initExtraStyleColorPicker(inputId, styleIndex) {
    if (typeof window.colorpicker === 'undefined') {
        setTimeout(() => initExtraStyleColorPicker(inputId, styleIndex), 100);
        return;
    }
    const el = document.getElementById(inputId);
    if (!el) {
        setTimeout(() => initExtraStyleColorPicker(inputId, styleIndex), 100);
        return;
    }
    if (el.dataset.pickitInitialized) return;
    el.dataset.pickitInitialized = 'true';

    // Alle Farben sind optional: leer bleibt leer (Pickit zeigt sonst Schwarz), „keine“ leert das Feld
    const wasEmpty = el.value.trim() === '';
    new window.colorpicker.ColorPicker(el, {
        format: 'hex',
        showAlpha: true,
        compact: true,
        language: (document.documentElement.lang || 'de').slice(0, 2) === 'de' ? 'de' : 'en',
        onChange: () => { setColorEmptyState(el, false); updatePreview(styleIndex); }
    });
    if (wasEmpty) {
        el.value = '';
    }
    setColorEmptyState(el, wasEmpty);

    const clear = document.createElement('button');
    clear.type = 'button';
    clear.className = 'uk-button uk-button-link uk-text-small uk-margin-small-left tb-color-clear';
    clear.textContent = utbXsT('color_none', 'keine');
    clear.title = utbXsT('color_none_title', 'Farbe entfernen – es gilt das Theme');
    clear.addEventListener('click', () => {
        el.value = '';
        setColorEmptyState(el, true);
        updatePreview(styleIndex);
    });
    const anchor = el.parentElement.querySelector('.colorpicker-compact-button') || el;
    anchor.insertAdjacentElement('afterend', clear);
}

/** Leeres Farbfeld: Schachbrett statt Farbe, „keine“ ausgegraut */
function setColorEmptyState(el, empty) {
    const field = el.parentElement;
    const swatch = field.querySelector('.colorpicker-compact-preview');
    field.classList.toggle('tb-color-is-empty', empty);
    if (swatch) {
        if (empty) {
            swatch.style.backgroundColor = 'transparent';
            swatch.style.backgroundImage = 'repeating-conic-gradient(#d5d5d5 0 25%, #ffffff 0 50%)';
            swatch.style.backgroundSize = '10px 10px';
        } else {
            swatch.style.backgroundImage = '';
            swatch.style.backgroundSize = '';
        }
    }
    const clear = field.querySelector('.tb-color-clear');
    if (clear) {
        clear.disabled = empty;
    }
}

// Initialisierung
$(document).on("rex:ready", function() {
    initializeExtraStyles();
    
    // Fallback
    setTimeout(() => {
        if (document.querySelectorAll('.extra-style-item').length > 0) {
            initializeExtraStyles();
        }
    }, 500);
});

function initializeExtraStyles() {
    // Höchsten Index ermitteln
    const existingItems = document.querySelectorAll(".extra-style-item[data-index]");
    let realMaxIndex = -1;
    
    existingItems.forEach(item => {
        const index = parseInt(item.dataset.index);
        if (!isNaN(index) && index > realMaxIndex) {
            realMaxIndex = index;
        }
        
        // Colorpicker für alle Farbfelder in diesem Item initialisieren
        ['background-color', 'text-color', 'link-color', 'border-color'].forEach(fieldSlug => {
            initExtraStyleColorPicker(`extrastyle-${index}-${fieldSlug}`, index);
        });
        
        // Event-Handler für alle Input-Felder hinzufügen
        const inputs = item.querySelectorAll("input, select");
        inputs.forEach(function(input) {
            ['change'].forEach(eventType => {
                input.addEventListener(eventType, function() { 
                    updatePreview(index); 
                });
            });
        });
        
        // Preview für bestehende Items aktualisieren
        updatePreview(index);
    });
    
    if (realMaxIndex > extraStyleIndex) {
        extraStyleIndex = realMaxIndex;
    }
}

function addExtraStyle() {
    extraStyleIndex++;
    const container = document.getElementById("extra-styles-container");
    
    const newItem = document.createElement("div");
    newItem.innerHTML = generateStyleItemHTML(extraStyleIndex);
    
    const newElement = newItem.firstElementChild;
    container.appendChild(newElement);
    
    // Animation
    newElement.classList.add("new-item");
    
    // Preview, Event-Handler und Colorpicker initialisieren
    setTimeout(function() {
        console.log(`Initializing new style item ${extraStyleIndex}`);
        
        // Colorpicker für die neuen Farbfelder initialisieren
        initExtraStyleColorPicker(`extrastyle-${extraStyleIndex}-background-color`, extraStyleIndex);
        initExtraStyleColorPicker(`extrastyle-${extraStyleIndex}-text-color`, extraStyleIndex);
        initExtraStyleColorPicker(`extrastyle-${extraStyleIndex}-link-color`, extraStyleIndex);
        initExtraStyleColorPicker(`extrastyle-${extraStyleIndex}-border-color`, extraStyleIndex);
        
        // Event-Handler für alle Input-Felder hinzufügen
        const newItemElement = container.querySelector(`[data-index="${extraStyleIndex}"]`);
        if (newItemElement) {
            const inputs = newItemElement.querySelectorAll("input, select");
            inputs.forEach(function(input) {
                ['input', 'change'].forEach(eventType => {
                    input.addEventListener(eventType, function() { 
                        updatePreview(extraStyleIndex); 
                    });
                });
            });
        }
        
        // Preview sofort aktualisieren
        updatePreview(extraStyleIndex);
        console.log("Added new extra style with index:", extraStyleIndex);
    }, 100);
}

function generateStyleItemHTML(index) {
    return `
<div class="extra-style-item uk-margin" data-index="${index}">
    <div class="uk-card uk-card-default uk-margin">
        <div class="uk-card-header">
            <div class="uk-flex uk-flex-between uk-flex-middle">
                <div class="uk-flex uk-flex-middle">
                    <label class="uk-margin-small-right" title="${utbXsE('enabled', 'Aktiviert/Deaktiviert')}">
                        <input type="checkbox" name="extra_styles[styles][${index}][enabled]" value="1" checked class="uk-checkbox" onchange="toggleExtraStyle(${index})">
                    </label>
                    <div>
                        <h4 class="uk-margin-remove uk-text-bold">${utbXsE('unnamed', 'Unbenannt')}</h4>
                        <span class="uk-label uk-label-default uk-margin-small-left">${utbXsE('type_background', 'Background')}</span>
                    </div>
                </div>
                <button type="button" class="uk-button uk-button-danger uk-button-small" onclick="removeExtraStyle(${index})" title="${utbXsE('delete', 'Löschen')}" aria-label="${utbXsE('delete', 'Löschen')}">
                    <span uk-icon="trash"></span>
                </button>
            </div>
        </div>
        
        <div class="uk-card-body">
            <div class="uk-grid uk-grid-small" uk-grid>
                <div class="uk-width-2-3@m">
                    <div class="uk-grid uk-grid-small uk-child-width-1-2@s" uk-grid>
                        <div class="uk-width-1-1">
                            <label class="uk-form-label">${utbXsE('name', 'Name')}</label>
                            <input type="text" name="extra_styles[styles][${index}][name]" value="" class="uk-input uk-form-small" placeholder="${utbXsE('name_placeholder', 'z.B. Hero Section')}" oninput="updateStyleName(${index}, this.value); generateSlug(${index})">
                        </div>
                        <div>
                            <label class="uk-form-label">${utbXsE('slug', 'Slug')}</label>
                            <input type="text" name="extra_styles[styles][${index}][slug]" value="" class="uk-input uk-form-small" placeholder="hero-section" oninput="updatePreview(${index})">
                        </div>
                        <div>
                            <label class="uk-form-label">${utbXsE('type', 'Typ')}</label>
                            <select name="extra_styles[styles][${index}][type]" class="uk-select uk-form-small" onchange="updateStyleType(${index}); updatePreview(${index})">
                                <option value="background">${utbXsE('type_background', 'Background')}</option>
                                <option value="card">${utbXsE('type_card', 'Card')}</option>
                                <option value="section">${utbXsE('type_section', 'Section')}</option>
                                <option value="button">${utbXsE('type_button', 'Button')}</option>
                                <option value="text">${utbXsE('type_text_only', 'Text (nur Textfarbe)')}</option>
                            </select>
                        </div>
                        
                        <div>
                            <label class="uk-form-label">${utbXsE('color_mode', 'Schrift')}</label>
                            <select name="extra_styles[styles][${index}][color_mode]" class="uk-select uk-form-small" onchange="updatePreview(${index})">
                                <option value="">${utbXsE('color_mode_theme', 'wie Theme')}</option>
                                <option value="light">${utbXsE('color_mode_light', 'hell (für dunkle Flächen)')}</option>
                                <option value="dark">${utbXsE('color_mode_dark', 'dunkel (für helle Flächen)')}</option>
                            </select>
                            <input type="hidden" name="extra_styles[styles][${index}][v]" value="2">
                        </div>

                        <div class="tb-color-field">
                            <label class="uk-form-label" for="extrastyle-${index}-background-color">${utbXsE('background_color', 'Hintergrundfarbe')} <small class="uk-text-meta">(${utbXsE('optional', 'optional')})</small></label>
                            <input type="text" id="extrastyle-${index}-background-color" name="extra_styles[styles][${index}][background_color]" value="" class="uk-input tb-color-input" autocomplete="off">
                        </div>

                        <div class="tb-color-field">
                            <label class="uk-form-label" for="extrastyle-${index}-text-color">${utbXsE('text_color', 'Textfarbe')} <small class="uk-text-meta">(${utbXsE('optional', 'optional')})</small></label>
                            <input type="text" id="extrastyle-${index}-text-color" name="extra_styles[styles][${index}][text_color]" value="" class="uk-input tb-color-input" autocomplete="off">
                        </div>

                        <div class="tb-color-field">
                            <label class="uk-form-label" for="extrastyle-${index}-link-color">${utbXsE('link_color', 'Linkfarbe')} <small class="uk-text-meta">(${utbXsE('optional', 'optional')})</small></label>
                            <input type="text" id="extrastyle-${index}-link-color" name="extra_styles[styles][${index}][link_color]" value="" class="uk-input tb-color-input" autocomplete="off">
                        </div>

                        <div class="tb-color-field">
                            <label class="uk-form-label" for="extrastyle-${index}-border-color">${utbXsE('border_color', 'Rahmenfarbe')} <small class="uk-text-meta">(${utbXsE('optional', 'optional')})</small></label>
                            <input type="text" id="extrastyle-${index}-border-color" name="extra_styles[styles][${index}][border_color]" value="" class="uk-input tb-color-input" autocomplete="off">
                        </div>

                        <div>
                            <label class="uk-form-label">${utbXsE('border_width', 'Rahmenstärke')}</label>
                            <div class="uk-flex uk-flex-middle">
                                <input type="number" name="extra_styles[styles][${index}][border_width]" value="0" class="uk-input uk-form-small uk-width-expand" min="0" max="20" oninput="updatePreview(${index})">
                                <span class="uk-text-small uk-margin-small-left">px</span>
                            </div>
                        </div>
                        
                        <div>
                            <label class="uk-form-label">${utbXsE('border_radius', 'Eckenradius')}</label>
                            <input type="text" name="extra_styles[styles][${index}][border_radius]" value="8px" class="uk-input uk-form-small" placeholder="8px" oninput="updatePreview(${index})">
                        </div>
                        
                        <div>
                            <label class="uk-form-label">${utbXsE('backdrop_blur', 'Backdrop Blur')}</label>
                            <div class="uk-flex uk-flex-middle">
                                <input type="number" name="extra_styles[styles][${index}][backdrop_blur]" value="0" class="uk-input uk-form-small uk-width-expand" min="0" max="50" oninput="updatePreview(${index})">
                                <span class="uk-text-small uk-margin-small-left">px</span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="uk-width-1-3@m">
                    <div class="uk-margin-bottom">
                        <h5 class="uk-text-center uk-margin-remove">${utbXsE('preview', 'Live-Vorschau')}</h5>
                        <div id="preview-${index}" class="extra-style-preview uk-padding uk-margin-small-top uk-text-center" style="min-height: 150px; border: 1px solid #e5e5e5; border-radius: 5px;">
                            <h6 class="uk-h6 uk-margin-small">${utbXsE('preview_title', 'Beispiel Titel')}</h6>
                            <p class="uk-text-small uk-margin-small">${utbXsE('preview_text', 'Live-Vorschau deines Extra Styles.')}</p>
                            <a href="#" class="uk-link uk-text-small">${utbXsE('preview_link', 'Beispiel Link')}</a>
                            <div class="uk-margin-small-top">
                                <span class="uk-label uk-label-success uk-text-small">${utbXsE('preview_badge', 'Preview')}</span>
                            </div>
                        </div>
                    </div>
                    
                    <details>
                        <summary class="uk-text-small uk-text-meta">${utbXsE('css_code', 'CSS-Code')}</summary>
                        <pre id="css-${index}" class="uk-background-muted uk-padding-small uk-text-small" style="font-size: 10px; max-height: 150px; overflow: auto;"></pre>
                    </details>
                </div>
            </div>
        </div>
    </div>
</div>`;
}

function removeExtraStyle(index) {
    if (confirm(utbXsT('confirm_delete', "Extra Style wirklich löschen?"))) {
        const item = document.querySelector(`[data-index="${index}"]`);
        if (item) {
            item.remove();
        }
    }
}

function updateStyleName(index, name) {
    const item = document.querySelector(`[data-index="${index}"]`);
    const nameDisplay = item.querySelector("h4");
    if (nameDisplay) {
        nameDisplay.textContent = name || utbXsT('unnamed', "Unbenannt");
    }
    updatePreview(index);
}

function updateStyleType(index) {
    const item = document.querySelector(`[data-index="${index}"]`);
    const select = item.querySelector('select[name*="[type]"]');
    const badge = item.querySelector(".uk-label");
    
    if (select && badge) {
        const type = select.value;
        badge.className = `uk-label uk-label-${getTypeBadgeColor(type)} uk-margin-small-left`;
        badge.textContent = getTypeLabel(type);
    }
}

function generateSlug(index) {
    const item = document.querySelector(`[data-index="${index}"]`);
    const nameInput = item.querySelector('input[name*="[name]"]');
    const slugInput = item.querySelector('input[name*="[slug]"]');
    
    if (nameInput && slugInput && nameInput.value && !slugInput.dataset.manuallyEdited) {
        const slug = nameInput.value
            .toLowerCase()
            .replace(/[äöüß]/g, c => ({ä:"ae",ö:"oe",ü:"ue",ß:"ss"}[c] || c))
            .replace(/[^a-z0-9]+/g, "-")
            .replace(/^-+|-+$/g, "");
        
        slugInput.value = slug;
        updatePreview(index);
    }
}

function updatePreview(index) {
    const item = document.querySelector(`[data-index="${index}"]`);
    const preview = document.getElementById(`preview-${index}`);
    const cssCode = document.getElementById(`css-${index}`);
    
    if (!preview || !item) {
        console.log(`Preview elements not found for index ${index}`);
        return;
    }
    
    // Werte sammeln mit Debug-Output
    const getValue = (name) => {
        const input = item.querySelector(`[name*="[${name}]"]`);
        const value = input ? input.value : "";
        console.log(`getValue(${name}):`, value);
        return value;
    };
    
    const name = getValue("name");
    const slug = getValue("slug");
    const type = getValue("type");
    const backgroundColor = getValue("background_color") || "#ffffff";
    const colorMode = getValue("color_mode");
    const textColor = getValue("text_color");
    const linkColor = getValue("link_color");
    const borderColor = getValue("border_color") || "#e5e5e5";
    const borderWidth = parseInt(getValue("border_width")) || 0;
    const borderRadius = getValue("border_radius") || "0";
    const backdropBlur = parseInt(getValue("backdrop_blur")) || 0;
    
    console.log(`Updating preview ${index}:`, {
        backgroundColor, textColor, linkColor, borderColor, 
        borderWidth, borderRadius, backdropBlur
    });
    
    // Styles anwenden mit sichtbaren Änderungen
    preview.style.backgroundColor = backgroundColor;
    preview.style.border = borderWidth > 0 ? `${borderWidth}px solid ${borderColor}` : "1px solid #e5e5e5";
    preview.style.borderRadius = borderRadius;
    
    if (backdropBlur > 0) {
        preview.style.backdropFilter = `blur(${backdropBlur}px)`;
        preview.style.webkitBackdropFilter = `blur(${backdropBlur}px)`;
    } else {
        preview.style.backdropFilter = "";
        preview.style.webkitBackdropFilter = "";
    }
    
    // Textfarbe automatisch oder manuell
    const finalTextColor = textColor || (colorMode === "light" ? "#ffffff" : colorMode === "dark" ? "#333333" : (getBrightness(backgroundColor) > 128 ? "#333333" : "#ffffff"));
    preview.style.color = finalTextColor;
    
    // Linkfarbe
    const link = preview.querySelector("a");
    if (link) {
        link.style.color = linkColor || (colorMode === "light" ? "#ffffff" : "#1e87f0");
    }
    
    // CSS Code generieren
    if (cssCode && slug) {
        cssCode.textContent = generateCSSCode({
            name, slug, type, backgroundColor, textColor,
            linkColor, borderColor, borderWidth, borderRadius, backdropBlur
        });
    }
    
    console.log(`Preview ${index} updated successfully`);
}

function toggleExtraStyle(index) {
    const item = document.querySelector(`[data-index="${index}"]`);
    const checkbox = item.querySelector('input[name*="[enabled]"]');
    const card = item.querySelector(".uk-card");
    
    if (checkbox && card) {
        card.style.opacity = checkbox.checked ? "1" : "0.5";
        card.style.filter = checkbox.checked ? "none" : "grayscale(50%)";
    }
}

function getBrightness(color) {
    if (!color) return 128;
    // Handle rgba() / rgb() format
    const rgbaMatch = color.match(/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)/);
    if (rgbaMatch) {
        const r = parseInt(rgbaMatch[1]);
        const g = parseInt(rgbaMatch[2]);
        const b = parseInt(rgbaMatch[3]);
        return ((r * 299) + (g * 587) + (b * 114)) / 1000;
    }
    // Handle hex format
    const hex = color.replace("#", "");
    if (hex.length < 6) return 128;
    const r = parseInt(hex.substr(0, 2), 16);
    const g = parseInt(hex.substr(2, 2), 16);
    const b = parseInt(hex.substr(4, 2), 16);
    return ((r * 299) + (g * 587) + (b * 114)) / 1000;
}

function getTypeLabel(type) {
    const labels = {
        background: utbXsT('type_background', "Background"),
        card: utbXsT('type_card', "Card"),
        section: utbXsT('type_section', "Section"),
        button: utbXsT('type_button', "Button"),
        text: utbXsT('type_text', "Text")
    };
    return labels[type] || type;
}

function getTypeBadgeColor(type) {
    const colors = {
        background: "default",
        card: "primary",
        section: "secondary", 
        button: "success"
    };
    return colors[type] || "default";
}

function generateCSSCode(style) {
    if (!style.slug) return "/* " + utbXsT('slug_missing', "Slug fehlt") + " */";
    
    const className = `.uk-${style.type}-${style.slug}`;
    let css = `${className} {\n`;
    
    if (style.backgroundColor && style.backgroundColor !== "#ffffff") {
        css += `    background-color: ${style.backgroundColor};\n`;
    }
    
    if (style.textColor) {
        css += `    color: ${style.textColor};\n`;
    }
    
    if (style.borderWidth > 0) {
        css += `    border: ${style.borderWidth}px solid ${style.borderColor || "#e5e5e5"};\n`;
    }
    
    if (style.borderRadius && style.borderRadius !== "0") {
        css += `    border-radius: ${style.borderRadius};\n`;
    }
    
    if (style.backdropBlur > 0) {
        css += `    backdrop-filter: blur(${style.backdropBlur}px);\n`;
        css += `    -webkit-backdrop-filter: blur(${style.backdropBlur}px);\n`;
    }
    
    css += "}";
    
    if (style.linkColor) {
        css += `\n\n${className} a,\n${className} .uk-link {\n`;
        css += `    color: ${style.linkColor};\n`;
        css += "}";
    }
    
    return css;
}