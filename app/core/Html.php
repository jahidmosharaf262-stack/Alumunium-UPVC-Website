<?php
declare(strict_types=1);

namespace App\Core;

/** Cleans the HTML from the visual editor: a short list of tags is kept, everything else is removed. */
final class Html
{
    private const KEEP = ['p', 'br', 'h2', 'h3', 'h4', 'strong', 'em', 'ul', 'ol', 'li', 'a', 'blockquote'];
    private const RENAME = ['b' => 'strong', 'i' => 'em', 'div' => 'p', 'h1' => 'h2', 'h5' => 'h4', 'h6' => 'h4'];
    private const DROP = ['script', 'style', 'iframe', 'object', 'embed', 'form', 'svg', 'math', 'template', 'noscript', 'link', 'meta', 'title', 'head', 'textarea', 'select'];

    public static function clean(string $html): string
    {
        if (trim(strip_tags($html)) === '') {
            return '';
        }
        $doc = new \DOMDocument();
        $old = libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><body><div id="root">' . $html . '</div></body>', LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($old);
        $root = $doc->getElementById('root');
        if (!$root) {
            return '<p>' . e(strip_tags($html)) . '</p>';
        }
        $out = trim(self::children($root));
        $out = (string) preg_replace('~<p>(\s|&nbsp;|\x{00A0}|<br>)*</p>~u', '', $out);
        // Loose text becomes a paragraph.
        return preg_match('~^<(p|h2|h3|h4|ul|ol|blockquote)\b~', $out) ? $out : '<p>' . $out . '</p>';
    }

    private static function children(\DOMNode $node): string
    {
        $s = '';
        foreach ($node->childNodes as $c) {
            $s .= self::node($c);
        }
        return $s;
    }

    private static function node(\DOMNode $n): string
    {
        if ($n instanceof \DOMText) {
            return htmlspecialchars($n->nodeValue ?? '', ENT_NOQUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if (!$n instanceof \DOMElement) {
            return '';
        }
        $tag = strtolower($n->tagName);
        if (in_array($tag, self::DROP, true)) {
            return '';
        }
        $tag = self::RENAME[$tag] ?? $tag;
        $inner = self::children($n);
        if (!in_array($tag, self::KEEP, true)) {
            return $inner;
        }
        if ($tag === 'br') {
            return '<br>';
        }
        if ($tag === 'p' && preg_match('~<(p|ul|ol|h[234]|blockquote)\b~', $inner)) {
            return $inner; // no block inside a paragraph
        }
        if ($tag === 'a') {
            $href = safe_url($n->getAttribute('href'));
            if ($href === '') {
                return $inner;
            }
            $ext = preg_match('~^https?://~i', $href) ? ' target="_blank" rel="noopener"' : '';
            return '<a href="' . e($href) . '"' . $ext . '>' . $inner . '</a>';
        }
        return "<$tag>$inner</$tag>";
    }
}
