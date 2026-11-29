<?php

namespace App\Support;

/**
 * Texto puro para meta tags: desfaz entidades HTML (até estabilizar) e
 * normaliza espaços, para que o Blade escape uma única vez.
 */
class PlainText
{
    public static function from(string $value): string
    {
        for ($i = 0; $i < 3; $i++) {
            $decoded = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if ($decoded === $value) {
                break;
            }
            $value = $decoded;
        }

        return trim(preg_replace('/\s+/u', ' ', $value));
    }
}
