<?php

namespace UikitThemeBuilder\Widget;

/**
 * Grundelemente des Textes (UIkit base.less): Links, Hervorhebungen, Code, Markierungen, Trennlinien,
 * Textabstände, Fokus-Rahmen und Textauswahl. Leere Felder = UIkit-Standard.
 */
class BaseWidget extends VariablesWidget
{
    public function getName(): string
    {
        return self::t('base_name');
    }

    public function getKey(): string
    {
        return 'base';
    }

    public function getDescription(): string
    {
        return self::t('base_desc');
    }

    protected function groups(): array
    {
        $field = static fn (string $type, string $name, string $uikit, array $options = []): array => [
            'type' => $type,
            'label' => self::t('base_' . $name),
            'uikit' => $uikit,
            'options' => $options,
        ];
        $decoration = ['none' => self::t('base_opt_none'), 'underline' => self::t('base_opt_underline')];

        return [
            'links' => [
                'label' => self::t('base_group_links'),
                'help' => self::t('base_group_links_help'),
                'fields' => [
                    'base-link-text-decoration' => $field('select', 'link_decoration', self::t('base_opt_none'), $decoration),
                    'base-link-hover-text-decoration' => $field('select', 'link_hover_decoration', self::t('base_opt_underline'), $decoration),
                ],
            ],
            'text' => [
                'label' => self::t('base_group_text'),
                'fields' => [
                    'base-margin-vertical' => $field('size', 'margin_vertical', self::t('base_ref_margin')),
                    'base-heading-margin-top' => $field('size', 'heading_margin_top', self::t('base_ref_medium_margin')),
                    'base-list-padding-left' => $field('size', 'list_padding_left', '30px'),
                    'base-strong-font-weight' => $field('select', 'strong_font_weight', 'bolder', [
                        'bolder' => 'bolder', '500' => '500', '600' => '600', '700' => '700', '800' => '800',
                    ]),
                    'base-small-font-size' => $field('size', 'small_font_size', '80%'),
                    'base-em-color' => $field('color', 'em_color', self::t('base_ref_danger')),
                ],
            ],
            'code' => [
                'label' => self::t('base_group_code'),
                'fields' => [
                    'base-code-color' => $field('color', 'code_color', self::t('base_ref_danger')),
                    'base-code-font-family' => $field('text', 'code_font_family', 'Consolas, monaco'),
                    'base-mark-background' => $field('color', 'mark_background', '#ffd'),
                    'base-mark-color' => $field('color', 'mark_color', self::t('base_ref_text')),
                ],
            ],
            'rule' => [
                'label' => self::t('base_group_rule'),
                'fields' => [
                    'base-hr-border' => $field('color', 'hr_border', self::t('base_ref_border')),
                    'base-hr-border-width' => $field('size', 'hr_border_width', self::t('base_ref_border_width')),
                    'base-hr-margin-vertical' => $field('size', 'hr_margin_vertical', self::t('base_ref_margin')),
                ],
            ],
            'focus' => [
                'label' => self::t('base_group_focus'),
                'help' => self::t('base_group_focus_help'),
                'fields' => [
                    'base-focus-outline' => $field('color', 'focus_outline', self::t('base_ref_emphasis')),
                    'base-focus-outline-width' => $field('size', 'focus_outline_width', '2px'),
                    'base-focus-outline-style' => $field('select', 'focus_outline_style', 'dotted', [
                        'dotted' => 'dotted', 'dashed' => 'dashed', 'solid' => 'solid', 'double' => 'double',
                    ]),
                    'base-focus-outline-offset' => $field('size', 'focus_outline_offset', '1px'),
                    'base-selection-background' => $field('color', 'selection_background', '#39f'),
                    'base-selection-color' => $field('color', 'selection_color', self::t('base_ref_inverse')),
                ],
            ],
        ];
    }
}
