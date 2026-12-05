<?php

namespace UikitThemeBuilder\Widget;

/**
 * Abstände (global-margin, global-gutter) und Höhe der Bedienelemente (global-control-height).
 * Sie bestimmen uk-margin-*, uk-grid-*, uk-section-Abstände, Absatzabstände sowie die Höhe von
 * Eingabefeldern, Auswahllisten und Buttons.
 */
class SpacingWidget extends VariablesWidget
{
    public function getName(): string
    {
        return self::t('spacing_name');
    }

    public function getKey(): string
    {
        return 'spacing';
    }

    public function getDescription(): string
    {
        return self::t('spacing_desc');
    }

    protected function groups(): array
    {
        $size = static fn (string $name, string $uikit, string $help = ''): array => [
            'type' => 'size',
            'label' => self::t('spacing_' . $name),
            'help' => '' !== $help ? self::t($help) : '',
            'uikit' => $uikit,
        ];

        return [
            'margin' => [
                'label' => self::t('spacing_group_margin'),
                'help' => self::t('spacing_group_margin_help'),
                'fields' => [
                    'global-small-margin' => $size('small_margin', '10px'),
                    'global-margin' => $size('margin', '20px', 'spacing_margin_help'),
                    'global-medium-margin' => $size('medium_margin', '40px'),
                    'global-large-margin' => $size('large_margin', '70px'),
                    'global-xlarge-margin' => $size('xlarge_margin', '140px'),
                ],
            ],
            'gutter' => [
                'label' => self::t('spacing_group_gutter'),
                'help' => self::t('spacing_group_gutter_help'),
                'fields' => [
                    'global-small-gutter' => $size('small_gutter', '15px'),
                    'global-gutter' => $size('gutter', '30px'),
                    'global-medium-gutter' => $size('medium_gutter', '40px'),
                    'global-large-gutter' => $size('large_gutter', '70px'),
                ],
            ],
            'control' => [
                'label' => self::t('spacing_group_control'),
                'help' => self::t('spacing_group_control_help'),
                'fields' => [
                    'global-control-small-height' => $size('control_small_height', '30px'),
                    'global-control-height' => $size('control_height', '40px'),
                    'global-control-large-height' => $size('control_large_height', '55px'),
                ],
            ],
        ];
    }
}
