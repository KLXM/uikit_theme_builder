<?php

namespace UikitThemeBuilder\TemplateManager;

use FriendsOfRedaxo\TemplateManager\Widget\RepeaterWidget;

/**
 * UIKit Icon + Link Repeater Widget
 * Für Icon-Listen mit UIKit Icon Picker
 */
class UikitIconLinkWidget extends RepeaterWidget
{
    public function getKey(): string
    {
        return 'tm_icon_links';
    }

    public function getName(): string
    {
        return 'Icon Links';
    }

    public function getDescription(): string
    {
        return self::utbT('tm_links_desc');
    }

    /** Übersetzter Text (Schlüssel ohne Präfix „uikit_theme_builder_w_“), Rohtext */
    private static function utbT(string $key, string ...$args): string
    {
        return \rex_i18n::rawMsg('uikit_theme_builder_w_' . $key, ...$args);
    }

    public function getCategory(): string
    {
        return 'navigation';
    }

    public function getDefaultValues(): array
    {
        return [
            'icon' => '',
            'label' => '',
            'url' => '',
            'target' => '_self',
            'description' => ''
        ];
    }

    protected function getRepeaterFields(): array
    {
        return [
            'icon' => [
                'label' => 'Icon',
                'type' => 'iconpicker'
            ],
            'label' => [
                'label' => self::utbT('tm_links_label'),
                'type' => 'text'
            ],
            'url' => [
                'label' => 'URL',
                'type' => 'text'
            ],
            'target' => [
                'label' => self::utbT('tm_links_target'),
                'type' => 'select',
                'options' => [
                    '_self' => self::utbT('tm_links_target_self'),
                    '_blank' => self::utbT('tm_links_target_blank')
                ]
            ],
            'description' => [
                'label' => self::utbT('tm_links_description'),
                'type' => 'textarea'
            ]
        ];
    }

    protected function renderRepeaterRow(array $values, int|string $index): string
    {
        $key = $this->getKey();
        
        $content = '<div class="row">';
        
        // Icon Picker (col-2)
        $content .= '<div class="col-sm-2">';
        $content .= '<label>Icon</label>';
        $content .= $this->renderUikitIconPicker(
            $this->getRepeaterFieldName('icon', $index),
            $values['icon'] ?? ''
        );
        $content .= '</div>';
        
        // Label (col-3)
        $content .= '<div class="col-sm-3">';
        $content .= '<label>' . \rex_escape(self::utbT('tm_links_label')) . '</label>';
        $content .= $this->renderTextInput(
            $this->getRepeaterFieldName('label', $index),
            $values['label'] ?? ''
        );
        $content .= '</div>';
        
        // URL (col-4)
        $content .= '<div class="col-sm-4">';
        $content .= '<label>URL</label>';
        $content .= $this->renderTextInput(
            $this->getRepeaterFieldName('url', $index),
            $values['url'] ?? '',
            ['placeholder' => self::utbT('tm_links_url_placeholder')]
        );
        $content .= '</div>';
        
        // Target (col-3)
        $content .= '<div class="col-sm-3">';
        $content .= '<label>' . \rex_escape(self::utbT('tm_links_target')) . '</label>';
        $content .= $this->renderSelect(
            $this->getRepeaterFieldName('target', $index),
            ['_self' => self::utbT('tm_links_target_self'), '_blank' => self::utbT('tm_links_target_blank')],
            $values['target'] ?? '_self'
        );
        $content .= '</div>';
        
        $content .= '</div>'; // .row
        
        // Beschreibung (volle Breite)
        if (!empty($values['description']) || $index === '{{INDEX}}') {
            $content .= '<div class="row" style="margin-top: 10px;">';
            $content .= '<div class="col-sm-12">';
            $content .= '<label>' . \rex_escape(self::utbT('tm_links_description_optional')) . '</label>';
            $content .= $this->renderTextarea(
                $this->getRepeaterFieldName('description', $index),
                $values['description'] ?? '',
                2
            );
            $content .= '</div>';
            $content .= '</div>';
        }
        
        return $this->renderRepeaterItemWrapper($content, $index, $key);
    }

    /**
     * UIKit Icon Picker rendern
     * Nutzt das JavaScript aus dem uikit_theme_builder
     */
    protected function renderUikitIconPicker(string $name, string $value = ''): string
    {
        // Input ID generieren
        $inputId = 'uikit-icon-' . md5($name . microtime());
        
        $html = '<input type="text" 
                        class="uk-iconpicker" 
                        id="' . $inputId . '" 
                        name="' . htmlspecialchars($name) . '" 
                        value="' . htmlspecialchars($value) . '" 
                        placeholder="' . htmlspecialchars(self::utbT('tm_links_icon_placeholder')) . '">';
        
        // JavaScript für Icon Picker (einmalig laden)
        static $scriptLoaded = false;
        if (!$scriptLoaded) {
            $html .= $this->renderIconPickerScript();
            $scriptLoaded = true;
        }
        
        return $html;
    }

    /**
     * Icon Picker JavaScript laden und initialisieren
     */
    protected function renderIconPickerScript(): string
    {
        // UIKit Icon Picker JS
        $iconsJsUrl = \rex_url::addonAssets('uikit_theme_builder', 'js/uikit-icon-picker.js');
        $nonce = \rex_response::getNonce();

        return <<<HTML
<script nonce="{$nonce}">
// UIKit Icon Picker laden und initialisieren
(function() {
    if (typeof window.uikitIconPickerLoaded === 'undefined') {
        window.uikitIconPickerLoaded = true;
        
        // Script laden
        var script = document.createElement('script');
        script.src = '$iconsJsUrl';
        script.onload = function() {
            // Icon Pickers initialisieren nach dem Laden
            if (typeof window.UikitIconPicker !== 'undefined') {
                window.UikitIconPicker.init();
            }
            
            // Bei dynamisch hinzugefügten Elementen (Repeater)
            if (typeof MutationObserver !== 'undefined') {
                var observer = new MutationObserver(function(mutations) {
                    mutations.forEach(function(mutation) {
                        if (mutation.addedNodes.length) {
                            setTimeout(function() {
                                if (typeof window.UikitIconPicker !== 'undefined') {
                                    window.UikitIconPicker.init();
                                }
                            }, 100);
                        }
                    });
                });
                
                observer.observe(document.body, {
                    childList: true,
                    subtree: true
                });
            }
        };
        document.head.appendChild(script);
    } else {
        // Script bereits geladen - nur initialisieren
        setTimeout(function() {
            if (typeof window.UikitIconPicker !== 'undefined') {
                window.UikitIconPicker.init();
            }
        }, 100);
    }
})();
</script>
HTML;
    }

    public function validate(array $data): array
    {
        $errors = [];
        
        if (!empty($data)) {
            foreach ($data as $index => $item) {
                // URL validieren wenn vorhanden
                if (!empty($item['url'])) {
                    // Interne URLs (beginnen mit /) sind OK
                    if (strpos($item['url'], '/') !== 0 && !filter_var($item['url'], FILTER_VALIDATE_URL)) {
                        $errors[$index]['url'] = self::utbT('tm_links_url_invalid');
                    }
                }
                
                // Label ist Pflicht
                if (empty($item['label'])) {
                    $errors[$index]['label'] = self::utbT('tm_links_label_required');
                }
            }
        }
        
        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'data' => $data
        ];
    }
}
