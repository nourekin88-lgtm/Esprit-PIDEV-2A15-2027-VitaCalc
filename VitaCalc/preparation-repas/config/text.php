<?php

/** Minuscules sans accents (pour comparer des mots). */
function normalizeText(string $text): string
{
    return strtr(mb_strtolower($text), [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'œ' => 'oe', '’' => "'",
    ]);
}

/** Première valeur de $map dont le mot-clé apparaît dans $text. $whole = mot entier (pluriel accepté). */
function matchKeyword(string $text, array $map, ?string $default = null, bool $whole = false): ?string
{
    $n = normalizeText($text);
    foreach ($map as $word => $value) {
        $re = '/\b' . preg_quote((string) $word, '/') . ($whole ? '(?:s|x)?\b' : '') . '/u';
        if (preg_match($re, $n)) {
            return $value;
        }
    }
    return $default;
}

