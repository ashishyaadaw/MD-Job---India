<?php

namespace App\Services;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Server-side allow-list sanitiser for composer HTML. Mirrors the tags the
 * editor can produce; every attribute is dropped. Client-side sanitising is
 * never trusted.
 */
class RichText
{
    private const TAGS = ['b', 'strong', 'i', 'em', 'u', 'p', 'br', 'ul', 'ol', 'li', 'h3', 'div', 'span'];

    private HtmlSanitizer $sanitizer;

    public function __construct()
    {
        $config = (new HtmlSanitizerConfig)->withMaxInputLength(20000);
        foreach (self::TAGS as $tag) {
            $config = $config->allowElement($tag, []);
        }
        // Drop dangerous containers together with their content.
        foreach (['script', 'style', 'iframe', 'object', 'embed', 'template', 'noscript', 'svg', 'math'] as $tag) {
            $config = $config->dropElement($tag);
        }
        $this->sanitizer = new HtmlSanitizer($config);
    }

    public function sanitize(?string $html): string
    {
        $clean = $this->sanitizer->sanitize((string) $html);
        // Collapse editor noise like empty paragraphs.
        $clean = preg_replace('#<(p|div|span)>\s*(<br\s*/?>)?\s*</\1>#i', '', $clean) ?? '';

        return trim($clean);
    }

    public static function plain(?string $html): string
    {
        $text = preg_replace('#<br\s*/?>#i', ' ', (string) $html);
        $text = preg_replace('#</(p|div|li|h3|ul|ol)>#i', ' ', (string) $text);
        $text = html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
