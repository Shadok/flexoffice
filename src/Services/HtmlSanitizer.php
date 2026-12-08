<?php
// src/Services/HtmlSanitizer.php

class HtmlSanitizer
{
    private const FORBIDDEN_TAGS = ['script','iframe','object','embed','link','meta','base','form','style'];

    public static function clean(string $html): string
    {
        if (trim($html) === '') return '';
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="utf-8"?><div id="__root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();

        foreach (self::FORBIDDEN_TAGS as $tag) {
            foreach (iterator_to_array($doc->getElementsByTagName($tag)) as $n) {
                $n->parentNode?->removeChild($n);
            }
        }
        foreach ((new DOMXPath($doc))->query('//*') as $el) {
            foreach (iterator_to_array($el->attributes) as $attr) {
                $name = strtolower($attr->name);
                $val  = preg_replace('/[\s\x00-\x1F]+/', '', $attr->value);
                if (str_starts_with($name, 'on')
                    || (in_array($name, ['href','src','xlink:href','action','formaction'], true)
                        && preg_match('/^(javascript|data|vbscript):/i', $val))
                    || ($name === 'style' && preg_match('/expression|javascript:|url\s*\(/i', $attr->value))) {
                    $el->removeAttribute($attr->name);
                }
            }
        }
        $root = $doc->getElementById('__root');
        $out = '';
        foreach ($root->childNodes as $child) $out .= $doc->saveHTML($child);
        return $out;
    }
}

?>