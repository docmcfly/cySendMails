<?php

declare(strict_types=1);

namespace Cylancer\CySendMails\Html;

use TYPO3\HtmlSanitizer\Behavior;
use TYPO3\HtmlSanitizer\Behavior\Attr\UriAttrValueBuilder;
use TYPO3\HtmlSanitizer\Builder\CommonBuilder;

/**
 *
 * This file is part of the "cy_send_mails" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 * Sanitizer rules for the HTML of the messages (mails):
 * - text formatting, lists, links and tables are allowed
 * - no media (images, audio, video), no forms, no scripts
 * - only a whitelist of safe CSS properties in the style attribute (mail clients need inline styles)
 * - only absolute links with the schemes http, https, mailto and tel
 */
class MailHtmlSanitizerBuilder extends CommonBuilder
{

    /**
     * Tags of the common builder that are not needed in mails.
     */
    private const REMOVED_TAGS = [
        'button', 'datalist', 'label', 'legend', 'meter', 'output', 'progress',
        'details', 'dialog', 'menu', 'summary', 'meta',
    ];

    /**
     * Allowed CSS properties (prefix match for the margin, padding and border properties).
     */
    private const ALLOWED_CSS_PROPERTIES = [
        'color', 'background', 'background-color',
        'font', 'font-family', 'font-size', 'font-style', 'font-weight', 'font-variant',
        'text-align', 'text-decoration', 'text-indent', 'text-transform', 'line-height', 'letter-spacing',
        'vertical-align', 'white-space', 'list-style-type', 'direction',
        'width', 'height', 'min-width', 'max-width', 'min-height', 'max-height',
        'border-collapse', 'border-spacing', 'table-layout',
    ];

    private const ALLOWED_CSS_PROPERTY_PREFIXES = ['margin', 'padding', 'border'];

    /**
     * Returns true if all declarations of the style attribute are harmless.
     */
    public static function isSafeStyle(string $style): bool
    {
        foreach (explode(';', $style) as $declaration) {
            if (trim($declaration) === '') {
                continue;
            }
            $parts = explode(':', $declaration, 2);
            if (count($parts) !== 2) {
                return false;
            }
            $property = strtolower(trim($parts[0]));
            $value = trim($parts[1]);
            if (!self::isAllowedProperty($property) || !self::isSafeCssValue($value)) {
                return false;
            }
        }
        return true;
    }

    private static function isAllowedProperty(string $property): bool
    {
        if (in_array($property, self::ALLOWED_CSS_PROPERTIES, true)) {
            return true;
        }
        foreach (self::ALLOWED_CSS_PROPERTY_PREFIXES as $prefix) {
            if ($property === $prefix || str_starts_with($property, $prefix . '-')) {
                return true;
            }
        }
        return false;
    }

    private static function isSafeCssValue(string $value): bool
    {
        // only a small set of characters: no quotes with escapes, no markup, no backslashes, no comments
        if ($value === '' || !preg_match('/^[a-zA-Z0-9\s#%.,\'"()\/+!-]+$/', $value)) {
            return false;
        }
        // function calls: only colors are allowed
        $withoutColors = preg_replace('/\b(?:rgba?|hsla?)\(\s*[0-9.,%\s\/]+\)/i', '', $value);
        if (str_contains($withoutColors, '(') || str_contains($withoutColors, ')')) {
            return false;
        }
        return !preg_match('/(?:url|expression|javascript|behaviou?r|binding|import)/i', $value);
    }

    protected function createGlobalAttrs(): array
    {
        $attrs = $this->createAttrs('dir', 'lang', 'title');
        $attrs[] = (new Behavior\Attr('style'))
            ->addValues(new Behavior\ClosureAttrValue(static fn(string $value): bool => self::isSafeStyle($value)));
        return $attrs;
    }

    protected function createBasicTags(): array
    {
        $tags = parent::createBasicTags();
        foreach (self::REMOVED_TAGS as $name) {
            unset($tags[$name]);
        }
        return $tags;
    }

    protected function createMediaTags(): array
    {
        return [];
    }

    protected function createUriAttrValueBuilders(): array
    {
        $href = (new UriAttrValueBuilder())
            ->allowLocal(false)
            ->allowSchemes('http', 'https', 'mailto', 'tel');
        return [
            'href' => $href,
            'src' => $href,
        ];
    }
}
