<?php

namespace Sunnysideup\WhatIsModified\Model;

use DOMElement;
use DOMXPath;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\View\Parsers\HTMLValue;

/**
 * Reduces content to harmless formatting, so that opening the differences
 * can never run a script that somebody put into a draft.
 */
class SafeHtml
{
    use Configurable;
    use Injectable;

    private static array $allowed_tags = [
        'a', 'abbr', 'b', 'blockquote', 'br', 'caption', 'cite', 'code', 'dd', 'del', 'div', 'dl', 'dt', 'em',
        'figcaption', 'figure', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'hr', 'i', 'img', 'ins', 'li', 'ol', 'p',
        'pre', 's', 'small', 'span', 'strong', 'sub', 'sup', 'table', 'tbody', 'td', 'tfoot', 'th', 'thead',
        'tr', 'u', 'ul',
    ];

    private static array $allowed_attributes = [
        'alt', 'colspan', 'height', 'href', 'rowspan', 'src', 'title', 'width',
    ];

    /**
     * Tags that are removed together with their content. Other unknown tags keep their content.
     */
    private static array $removed_tags = [
        'applet', 'embed', 'iframe', 'math', 'noscript', 'object', 'script', 'style', 'svg', 'template',
    ];

    public function clean(string $html): string
    {
        $value = HTMLValue::create($html);
        $body = $value->getBody();
        if (!$body) {
            return '';
        }

        // Keep elements and text only
        $xpath = new DOMXPath($body->ownerDocument);
        foreach ($xpath->query('.//node()[not(self::*) and not(self::text())]', $body) as $node) {
            $node->parentNode->removeChild($node);
        }

        // A copy, as the list changes while elements are removed
        foreach (iterator_to_array($body->getElementsByTagName('*'), false) as $element) {
            $this->cleanElement($element);
        }

        return $value->getContent();
    }

    private function cleanElement(DOMElement $element): void
    {
        $parent = $element->parentNode;
        if (!$parent) {
            return;
        }

        $tag = strtolower($element->tagName);
        if (in_array($tag, static::config()->get('removed_tags'), true)) {
            $parent->removeChild($element);
            return;
        }
        if (!in_array($tag, static::config()->get('allowed_tags'), true)) {
            while ($element->firstChild) {
                $parent->insertBefore($element->firstChild, $element);
            }
            $parent->removeChild($element);
            return;
        }

        foreach (iterator_to_array($element->attributes, false) as $attribute) {
            $name = strtolower($attribute->name);
            $isAllowed = in_array($name, static::config()->get('allowed_attributes'), true);
            if (!$isAllowed || (in_array($name, ['href', 'src'], true) && !$this->isSafeUrl($attribute->value))) {
                $element->removeAttribute($attribute->name);
            }
        }

        if ($tag === 'a') {
            $element->setAttribute('target', '_blank');
            $element->setAttribute('rel', 'noopener');
        }
    }

    private function isSafeUrl(string $url): bool
    {
        // Browsers ignore control characters and spaces in front of and inside the scheme
        $url = preg_replace('/[\x00-\x20]+/', '', $url);

        return !preg_match('/^[a-z][a-z0-9+.-]*:/i', $url) || preg_match('/^(https?|mailto|tel):/i', $url);
    }
}
