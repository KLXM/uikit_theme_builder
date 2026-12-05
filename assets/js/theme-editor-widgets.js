/**
 * UIkit Theme Builder – Theme-Editor: Hilfen für einzelne Widgets (Icon Picker, Schatten-Designer).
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

// Shadow Designer Widget
document.addEventListener('DOMContentLoaded', function() {
    // Shadow Designer öffnen
    document.addEventListener('click', function(e) {
        if (e.target.closest('.shadow-designer-btn')) {
            const btn = e.target.closest('.shadow-designer-btn');
            const target = btn.getAttribute('data-target');
            const modal = document.getElementById('shadow-designer-' + target);
            
            if (modal && typeof UIkit !== 'undefined') {
                // UIKit Modal öffnen
                const modalInstance = UIkit.modal(modal);
                modalInstance.show();
                
                // Extremen z-index setzen nach dem Öffnen
                setTimeout(() => {
                    modal.style.zIndex = '999999';
                    const backdrop = modal.querySelector('.uk-modal-page') || document.querySelector('.uk-modal-page');
                    if (backdrop) {
                        backdrop.style.zIndex = '999998';
                    }
                }, 10);
                
                // Aktuellen Shadow-Wert parsen und Slider setzen
                updateDesignerFromInput(target);
            }
        }
    });
    
    // Shadow Designer Controls
    document.addEventListener('input', function(e) {
        if (e.target.hasAttribute('data-control')) {
            const control = e.target.getAttribute('data-control');
            const target = e.target.getAttribute('data-target');
            const value = e.target.value;
            
            // Wert-Anzeige aktualisieren (nur für Range-Inputs)
            if (e.target.type === 'range') {
                const valueSpan = e.target.parentElement.querySelector('.shadow-value-' + control);
                if (valueSpan) {
                    const unit = control === 'opacity' ? '' : 'px';
                    valueSpan.textContent = value + unit;
                }
            }
            
            // Shadow aktualisieren
            updateShadowFromControls(target);
        }
    });
    
    // Separate Event-Handler für Checkboxes
    document.addEventListener('change', function(e) {
        if (e.target.hasAttribute('data-control') && e.target.type === 'checkbox') {
            const target = e.target.getAttribute('data-target');
            updateShadowFromControls(target);
        }
    });
    
    // Neumorphismus Preset Handler
    document.addEventListener('click', function(e) {
        if (e.target.closest('.neumorph-preset')) {
            const btn = e.target.closest('.neumorph-preset');
            const target = btn.getAttribute('data-target');
            const preset = btn.getAttribute('data-preset');
            applyNeumorphismPreset(target, preset);
        }
    });
    
    function updateDesignerFromInput(target) {
        const input = document.querySelector('input[name="' + target + '"]');
        if (!input) return;
        
        const value = input.value;
        const modal = document.getElementById('shadow-designer-' + target);
        if (!modal) return;
        
        // Inset-Status prüfen
        const isInset = value.includes('inset');
        
        // Inset aus String entfernen für Parsing
        const cleanValue = value.replace('inset', '').trim();
        
        // Grundlegende Parsing für Shadow-Werte
        const regex = /(-?\d+)px\s+(-?\d+)px\s+(\d+)px\s+rgba?\(([^)]+)\)/;
        const matches = cleanValue.match(regex);
        
        if (matches) {
            const x = matches[1];
            const y = matches[2];
            const blur = matches[3];
            
            // Slider setzen
            const xSlider = modal.querySelector('[data-control="x"]');
            const ySlider = modal.querySelector('[data-control="y"]');
            const blurSlider = modal.querySelector('[data-control="blur"]');
            const insetCheckbox = modal.querySelector('[data-control="inset"]');
            
            if (xSlider) xSlider.value = x;
            if (ySlider) ySlider.value = y;
            if (blurSlider) blurSlider.value = blur;
            if (insetCheckbox) insetCheckbox.checked = isInset;
            
            // Wert-Anzeigen aktualisieren
            modal.querySelectorAll('[class*="shadow-value-"]').forEach(span => {
                const control = span.className.match(/shadow-value-(\w+)/)[1];
                const slider = modal.querySelector('[data-control="' + control + '"]');
                if (slider) {
                    const unit = control === 'opacity' ? '' : 'px';
                    span.textContent = slider.value + unit;
                }
            });
        }
        
        // Preview aktualisieren
        updateShadowFromControls(target);
    }
    
    function updateShadowFromControls(target) {
        const modal = document.getElementById('shadow-designer-' + target);
        if (!modal) return;
        
        const isDropShadow = target.includes('drop_shadow');
        
        // Werte aus Controls sammeln
        const x = modal.querySelector('[data-control="x"]')?.value || 0;
        const y = modal.querySelector('[data-control="y"]')?.value || 2;
        const blur = modal.querySelector('[data-control="blur"]')?.value || 8;
        const color = modal.querySelector('[data-control="color"]')?.value || '#000000';
        const opacity = modal.querySelector('[data-control="opacity"]')?.value || 0.08;
        const inset = modal.querySelector('[data-control="inset"]')?.checked || false;
        
        // HEX zu RGB konvertieren
        const rgb = hexToRgb(color);
        
        // Shadow-String erstellen
        let shadowValue;
        if (isDropShadow) {
            shadowValue = `drop-shadow(${x}px ${y}px ${blur}px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${opacity}))`;
        } else {
            const insetText = inset ? 'inset ' : '';
            shadowValue = `${insetText}${x}px ${y}px ${blur}px rgba(${rgb.r}, ${rgb.g}, ${rgb.b}, ${opacity})`;
        }
        
        // Input aktualisieren
        const input = document.querySelector('input[name="' + target + '"]');
        if (input) {
            input.value = shadowValue;
        }
        
        // CSS Output aktualisieren
        const cssOutput = modal.querySelector('.shadow-css-output');
        if (cssOutput) {
            if (isDropShadow) {
                cssOutput.textContent = `filter: ${shadowValue};`;
            } else {
                cssOutput.textContent = `box-shadow: ${shadowValue};`;
            }
        }
        
        // Preview aktualisieren
        const preview = document.querySelector('.shadow-preview[data-preview="' + target + '"]');
        const designerPreview = modal.querySelector('.shadow-designer-preview');
        
        const previewStyle = isDropShadow ? 
            'filter: ' + shadowValue + ';' : 
            'box-shadow: ' + shadowValue + ';';
            
        if (preview) {
            preview.style.cssText = 'width: 60px; height: 40px; background: white; border: 1px solid #ddd; ' + previewStyle;
        }
        if (designerPreview) {
            designerPreview.style.cssText = 'width: 80px; height: 60px; background: white; border: 1px solid #ddd; margin: 20px auto; ' + previewStyle;
        }
    }
    
    function hexToRgb(hex) {
        const result = /^#?([a-f\d]{2})([a-f\d]{2})([a-f\d]{2})$/i.exec(hex);
        return result ? {
            r: parseInt(result[1], 16),
            g: parseInt(result[2], 16),
            b: parseInt(result[3], 16)
        } : {r: 0, g: 0, b: 0};
    }
    
    function applyNeumorphismPreset(target, preset) {
        const modal = document.getElementById('shadow-designer-' + target);
        if (!modal) return;
        
        // Neumorphismus-Presets definieren
        const presets = {
            raised: {
                x: 8,
                y: 8,
                blur: 16,
                color: '#ffffff',
                opacity: 0.6,
                inset: false,
                secondary: {
                    x: -8,
                    y: -8,
                    blur: 16,
                    color: '#000000',
                    opacity: 0.1
                }
            },
            pressed: {
                x: 4,
                y: 4,
                blur: 8,
                color: '#000000',
                opacity: 0.15,
                inset: true,
                secondary: {
                    x: -4,
                    y: -4,
                    blur: 8,
                    color: '#ffffff',
                    opacity: 0.8
                }
            },
            flat: {
                x: 0,
                y: 0,
                blur: 0,
                color: '#000000',
                opacity: 0,
                inset: false
            },
            floating: {
                x: 0,
                y: 16,
                blur: 32,
                color: '#000000',
                opacity: 0.15,
                inset: false
            }
        };
        
        const config = presets[preset];
        if (!config) return;
        
        // Controls setzen
        const xSlider = modal.querySelector('[data-control="x"]');
        const ySlider = modal.querySelector('[data-control="y"]');
        const blurSlider = modal.querySelector('[data-control="blur"]');
        const colorInput = modal.querySelector('[data-control="color"]');
        const opacitySlider = modal.querySelector('[data-control="opacity"]');
        const insetCheckbox = modal.querySelector('[data-control="inset"]');
        
        if (xSlider) xSlider.value = config.x;
        if (ySlider) ySlider.value = config.y;
        if (blurSlider) blurSlider.value = config.blur;
        if (colorInput) colorInput.value = config.color;
        if (opacitySlider) opacitySlider.value = config.opacity;
        if (insetCheckbox) insetCheckbox.checked = config.inset;
        
        // Wert-Anzeigen aktualisieren
        modal.querySelectorAll('[class*="shadow-value-"]').forEach(span => {
            const control = span.className.match(/shadow-value-(\w+)/)[1];
            const slider = modal.querySelector('[data-control="' + control + '"]');
            if (slider) {
                const unit = control === 'opacity' ? '' : 'px';
                span.textContent = slider.value + unit;
            }
        });
        
        // Für erweiterte Neumorphismus-Effekte (Dual-Shadow)
        // Erstmal nur primary Shadow generieren
        updateShadowFromControls(target);
        
        // Hinweis für Benutzer bei Dual-Shadow Presets
        if (config.secondary && (preset === 'raised' || preset === 'pressed')) {
            // Optional: Benachrichtigung, dass für vollständigen Neumorphismus zwei Shadow-Felder kombiniert werden sollten
        }
    }
});
