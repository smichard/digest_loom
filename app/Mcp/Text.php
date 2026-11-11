<?php

namespace App\Mcp;

/**
 * Feed text for a model: plain, on one line and cut to a length.
 */
class Text
{
    public static function plain(string $html, int $max): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)) . '…' : $text;
    }
}
