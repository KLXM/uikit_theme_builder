<?php

namespace UikitThemeBuilder;

/**
 * SVG-Icons bereinigen (Positivliste): nur Zeichen-Elemente und -Attribute bleiben erhalten.
 *
 * Entfernt werden u. a. <script>, <foreignObject>, <style>, <image>, Event-Attribute (onload, onclick …),
 * Verweise nach außen (href/xlink:href, die nicht mit # beginnen) und url()/expression()/javascript: in style.
 * Icons werden per UIkit im Backend und auf der Website eingefügt – ein Skript im SVG liefe dort mit.
 */
final class SvgSanitizer
{
    private const ELEMENTS = [
        'svg', 'g', 'path', 'circle', 'ellipse', 'line', 'polyline', 'polygon', 'rect', 'defs', 'title', 'desc',
        'lineargradient', 'radialgradient', 'stop', 'clippath', 'mask', 'symbol', 'use', 'pattern', 'text', 'tspan',
    ];

    private const ATTRIBUTES = [
        'xmlns', 'viewbox', 'width', 'height', 'x', 'y', 'x1', 'x2', 'y1', 'y2', 'cx', 'cy', 'r', 'rx', 'ry', 'd',
        'points', 'fill', 'fill-rule', 'fill-opacity', 'clip-rule', 'clip-path', 'mask', 'stroke', 'stroke-width',
        'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray', 'stroke-dashoffset',
        'stroke-opacity', 'opacity', 'transform', 'id', 'class', 'style', 'offset', 'stop-color', 'stop-opacity',
        'gradientunits', 'gradienttransform', 'patternunits', 'patterntransform', 'maskunits', 'clippathunits',
        'preserveaspectratio', 'href', 'xlink:href', 'font-size', 'font-family', 'font-weight', 'text-anchor',
        'dominant-baseline', 'vector-effect', 'shape-rendering', 'version', 'fx', 'fy', 'spreadmethod',
        'aria-hidden', 'role', 'focusable',
    ];

    /** Bereinigtes SVG oder null, wenn der Inhalt kein SVG ist */
    public static function sanitize(string $svg): ?string
    {
        if ('' === trim($svg) || preg_match('/<!DOCTYPE|<!ENTITY/i', $svg)) {
            return null; // keine Entitäten (Billion Laughs, externe Entitäten)
        }
        $previous = libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        $loaded = $doc->loadXML($svg, LIBXML_NONET | LIBXML_NOBLANKS);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (!$loaded || null === $doc->documentElement || 'svg' !== strtolower($doc->documentElement->localName)) {
            return null;
        }

        self::clean($doc->documentElement);

        $result = $doc->saveXML($doc->documentElement);

        return false === $result ? null : $result;
    }

    private static function clean(\DOMElement $element): void
    {
        // Attribute
        foreach (iterator_to_array($element->attributes) as $attribute) {
            /** @var \DOMAttr $attribute */
            $name = strtolower($attribute->nodeName);
            $value = trim($attribute->value);
            $allowed = in_array($name, self::ATTRIBUTES, true) || str_starts_with($name, 'data-') || str_starts_with($name, 'xmlns:');
            if (in_array($name, ['href', 'xlink:href'], true) && !str_starts_with($value, '#')) {
                $allowed = false; // nur Verweise innerhalb des SVG
            }
            if ($allowed && preg_match('/javascript:|expression\s*\(|url\s*\(\s*["\']?(?!#)|@import/i', $value)) {
                $allowed = false;
            }
            if (!$allowed) {
                $element->removeAttributeNode($attribute);
            }
        }

        // Kinder: unerlaubte Elemente samt Inhalt entfernen, Kommentare und Verarbeitungsanweisungen ebenfalls
        foreach (iterator_to_array($element->childNodes) as $child) {
            if ($child instanceof \DOMElement) {
                if (!in_array(strtolower($child->localName), self::ELEMENTS, true)) {
                    $element->removeChild($child);
                    continue;
                }
                self::clean($child);
            } elseif ($child instanceof \DOMComment || $child instanceof \DOMProcessingInstruction || $child instanceof \DOMCdataSection) {
                $element->removeChild($child);
            }
        }
    }
}
