<?php

namespace UikitThemeBuilder;

use UikitThemeBuilder\Widget\AbstractWidget;

/**
 * Die eine Liste der Theme-Widgets – für Editor, Live-Vorschau und LESS-Erzeugung.
 *
 * Vorher pflegten pages/editor.php, rex_api_uikit_theme_preview und UikitThemeBuilderManager je eine
 * eigene Liste; ein neues Widget musste an drei Stellen eingetragen werden.
 */
final class WidgetRegistry
{
    /**
     * Widgets des Editors in Anzeigereihenfolge (Schlüssel = Widget-Key).
     *
     * @return array<string, AbstractWidget>
     */
    public static function editorWidgets(): array
    {
        return self::keyed([
            new Widget\ColorsWidget(),
            new Widget\TypographyWidget(),
            new Widget\BaseWidget(),
            new Widget\FormWidget(),
            new Widget\ButtonWidget(),
            new Widget\CardWidget(),
            new Widget\SearchWidget(),
            new Widget\BreakpointsWidget(),
            new Widget\SpacingWidget(),
            new Widget\BorderWidget(),
            new Widget\ShadowWidget(),
            new Widget\ContainerWidget(),
            new Widget\NavbarWidget(),
            new Widget\ComponentsWidget(),
            new Widget\ComponentSelectionWidget(),
            new Widget\CustomStylesWidget(),
            new Widget\StyleSetSelectionWidget(),
        ]);
    }

    /**
     * Widgets, die LESS-Variablen erzeugen, in Ausgabereihenfolge (bei gleichen Variablen gilt die spätere).
     *
     * @return array<string, AbstractWidget>
     */
    public static function variableWidgets(): array
    {
        return self::keyed([
            new Widget\ColorsWidget(),
            new Widget\TypographyWidget(),
            new Widget\BaseWidget(),
            new Widget\FormWidget(),
            new Widget\ButtonWidget(),
            new Widget\CardWidget(),
            new Widget\SearchWidget(),
            new Widget\BreakpointsWidget(),
            new Widget\SpacingWidget(),
            new Widget\BorderWidget(),
            new Widget\ShadowWidget(),
            new Widget\ContainerWidget(),
            new Widget\NavbarWidget(),
            new Widget\ComponentsWidget(),
            new Widget\ExtraStylesWidget(),
        ]);
    }

    /**
     * @param list<AbstractWidget> $widgets
     * @return array<string, AbstractWidget>
     */
    private static function keyed(array $widgets): array
    {
        $keyed = [];
        foreach ($widgets as $widget) {
            $keyed[$widget->getKey()] = $widget;
        }

        return $keyed;
    }
}
