<?php

namespace App\Support;

use DOMComment;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMXPath;

/**
 * Sanitizes rich-text product descriptions coming from the external system
 * before they are rendered with {!! !!}. Stored descriptions stay untouched.
 */
class HtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'del', 'ins', 'mark', 'small',
        'sub', 'sup', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'blockquote',
        'pre', 'code', 'span', 'div', 'a', 'img', 'figure', 'figcaption', 'table', 'thead',
        'tbody', 'tfoot', 'tr', 'th', 'td', 'caption', 'dl', 'dt', 'dd',
    ];

    private const DROP_WITH_CONTENT = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input', 'button', 'textarea',
        'select', 'option', 'meta', 'link', 'base', 'svg', 'math', 'video', 'audio', 'source',
        'track', 'canvas', 'noscript', 'template',
    ];

    private const ALLOWED_ATTRIBUTES = [
        '*'   => ['class', 'dir', 'title'],
        'a'   => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height'],
        'td'  => ['colspan', 'rowspan'],
        'th'  => ['colspan', 'rowspan', 'scope'],
    ];

    private const ALLOWED_URL_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /**
     * Return safe HTML ready to be rendered in a Blade view.
     */
    public static function sanitize($html)
    {
        $html = (string) $html;

        if (trim($html) === '') {
            return '';
        }

        // Plain text: escape it and keep line breaks.
        if (!preg_match('/<[a-z!\/][^>]*>/i', $html)) {
            return nl2br(self::escape($html));
        }

        $previous = libxml_use_internal_errors(true);
        $document = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><head><meta http-equiv="Content-Type" content="text/html; charset=utf-8"></head>'
            . '<body><div id="__lyvo_sanitizer_root">' . $html . '</div></body></html>';

        $loaded = $document->loadHTML($wrapped, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $nodes = $xpath->query('//*[@id="__lyvo_sanitizer_root"]');
        $root = $nodes ? $nodes->item(0) : null;

        if (!$loaded || !$root) {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);

            return nl2br(self::escape($html));
        }

        self::sanitizeChildren($root);

        $output = '';

        foreach ($root->childNodes as $child) {
            $output .= $document->saveHTML($child);
        }

        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        return trim($output);
    }

    /**
     * Convert an HTML description to a single-line plain text (for listings).
     */
    public static function plainText($html)
    {
        $html = (string) $html;
        $text = preg_replace('/<(?:br\s*\/?|\/(?:p|div|li|h[1-6]|tr|td|th|blockquote|pre))[^>]*>/i', ' ', $html);
        $text = strip_tags((string) $text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text));
    }

    private static function sanitizeChildren(DOMNode $node)
    {
        foreach (iterator_to_array($node->childNodes) as $child) {
            if ($child instanceof DOMComment) {
                $node->removeChild($child);
                continue;
            }

            if (!$child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::DROP_WITH_CONTENT, true)) {
                $node->removeChild($child);
                continue;
            }

            if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unwrap unknown tags but keep their text content.
                self::sanitizeChildren($child);

                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }

                $node->removeChild($child);
                continue;
            }

            self::sanitizeAttributes($child, $tag);
            self::sanitizeChildren($child);

            if ($tag === 'img' && !$child->hasAttribute('src')) {
                $node->removeChild($child);
                continue;
            }

            if ($tag === 'a' && !$child->hasAttribute('href')) {
                while ($child->firstChild) {
                    $node->insertBefore($child->firstChild, $child);
                }

                $node->removeChild($child);
            }
        }
    }

    private static function sanitizeAttributes(DOMElement $element, $tag)
    {
        $allowed = array_merge(
            self::ALLOWED_ATTRIBUTES['*'],
            self::ALLOWED_ATTRIBUTES[$tag] ?? []
        );

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);
            $value = $attribute->value;

            if (!in_array($name, $allowed, true) || strpos($name, 'on') === 0) {
                $element->removeAttribute($attribute->name);
                continue;
            }

            if (in_array($name, ['href', 'src'], true)) {
                if (!self::isSafeUrl($value, $name === 'src' && $tag === 'img')) {
                    $element->removeAttribute($attribute->name);
                    continue;
                }
            }

            if ($name === 'target') {
                if ($value !== '_blank') {
                    $element->removeAttribute($attribute->name);
                }
                continue;
            }

            if ($name === 'class' || $name === 'dir') {
                if (preg_match('/[<>"\'`]/', $value)) {
                    $element->removeAttribute($attribute->name);
                }
            }
        }

        if ($tag === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer nofollow');
        }
    }

    private static function isSafeUrl($url, $allowDataImage = false)
    {
        $url = html_entity_decode((string) $url, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Browsers ignore control characters and whitespace inside the scheme.
        $url = preg_replace('/[\x00-\x20\x7F]+/', '', $url);

        if ($url === '') {
            return false;
        }

        if ($allowDataImage && preg_match('#^data:image\/(?:png|jpe?g|gif|webp);base64,#i', $url)) {
            return true;
        }

        if (preg_match('/^([a-z][a-z0-9+.-]*):/i', $url, $matches)) {
            return in_array(strtolower($matches[1]), self::ALLOWED_URL_SCHEMES, true);
        }

        // Relative URLs and fragment links are safe.
        return true;
    }

    private static function escape($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
