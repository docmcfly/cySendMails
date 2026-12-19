<?php

declare(strict_types=1);

namespace Cylancer\CySendMails\Service;

use Cylancer\CySendMails\Html\MailHtmlSanitizerBuilder;
use TYPO3\CMS\Core\SingletonInterface;
use TYPO3\HtmlSanitizer\Sanitizer;

/**
 *
 * This file is part of the "cy_send_mails" Extension for TYPO3 CMS.
 *
 * For the full copyright and license information, please read the
 * LICENSE.txt file that was distributed with this source code.
 *
 * (c) 2025-2026 C. Gogolin <service@cylancer.net>
 *
 * Cleans the HTML of the messages (see MailHtmlSanitizerBuilder for the rules).
 */
class MessageHtmlSanitizerService implements SingletonInterface
{

    private ?Sanitizer $sanitizer = null;

    /**
     * Removes everything from the HTML that is not allowed in a message.
     *
     * @param array<string, bool> $features Editor features (strikethrough, table, blockquote). A feature that is set to
     *                                      false is removed from the HTML: the tags disappear, the text remains.
     */
    public function sanitize(?string $html, array $features = []): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }
        $html = $this->removeDisabledFeatures($html, $features);
        $this->sanitizer ??= (new MailHtmlSanitizerBuilder())->build();
        return $this->sanitizer->sanitize($html);
    }

    /**
     * Unwraps the tags of the disabled editor features (the sanitizer runs afterwards and decides about security).
     */
    private function removeDisabledFeatures(string $html, array $features): string
    {
        if (($features['strikethrough'] ?? true) === false) {
            $html = preg_replace('#</?(?:s|strike|del)(?=[\s>/])[^>]*>#i', '', $html) ?? $html;
        }
        if (($features['blockquote'] ?? true) === false) {
            $html = preg_replace('#</?blockquote(?=[\s>/])[^>]*>#i', '', $html) ?? $html;
        }
        if (($features['table'] ?? true) === false) {
            // keep the content readable: a row becomes a line, a cell is separated by a space
            $html = preg_replace('#</t[dh]\s*>#i', ' ', $html) ?? $html;
            $html = preg_replace('#</tr\s*>#i', '<br>', $html) ?? $html;
            $html = preg_replace('#</?(?:table|thead|tbody|tfoot|tr|td|th|caption|colgroup|col)(?=[\s>/])[^>]*>#i', '', $html) ?? $html;
        }
        return $html;
    }

    /**
     * Converts the HTML of a message into the text of the plain text part of the mail. Paragraphs, line breaks,
     * list items and table rows stay on their own lines, preformatted text keeps its line breaks.
     */
    public function toPlainText(?string $html): string
    {
        $blocks = 'p|div|h[1-6]|ul|ol|li|table|caption|colgroup|col|thead|tbody|tfoot|tr|td|th|blockquote|br|hr';
        $parts = preg_split('#(<pre\b[^>]*>.*?</pre>)#is', str_replace(["\r\n", "\r"], "\n", (string) $html), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        foreach ($parts as $index => $part) {
            // odd indexes are the preformatted blocks
            if ($index % 2 === 0) {
                // line breaks of the source code have no meaning in HTML
                $part = preg_replace('#[ \t]*\n\s*#', ' ', $part) ?? $part;
                $parts[$index] = preg_replace('#\s*(</?(?:' . $blocks . ')\b[^>]*>)\s*#i', '$1', $part) ?? $part;
            }
        }
        $text = implode('', $parts);
        $text = preg_replace('#<br\b[^>]*>#i', "\n", $text) ?? $text;
        $text = preg_replace('#<hr\b[^>]*>#i', "\n----------\n", $text) ?? $text;
        $text = preg_replace('#<li\b[^>]*>#i', "\n- ", $text) ?? $text;
        $text = preg_replace('#</t[dh]>(?=<t[dh]\b)#i', ' | ', $text) ?? $text;
        $text = preg_replace('#</tr>#i', "\n", $text) ?? $text;
        $text = preg_replace('#</(?:p|div|h[1-6]|pre|ul|ol|table|caption|blockquote)>#i', "\n\n", $text) ?? $text;
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xc2\xa0", ' ', $text);
        $text = preg_replace(['#[ \t]+\n#', '#\n{3,}#'], ["\n", "\n\n"], $text) ?? $text;
        return trim($text);
    }

    /**
     * Returns true if the HTML contains no visible text (e.g. only empty paragraphs or spaces).
     */
    public function isEmpty(?string $html): bool
    {
        $text = html_entity_decode(strip_tags((string) $html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = str_replace("\xc2\xa0", ' ', $text);
        return trim($text) === '';
    }
}
