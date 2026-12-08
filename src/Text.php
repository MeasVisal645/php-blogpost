<?php
declare(strict_types=1);

namespace App;

final class Text
{
    public static function render(string $raw): string
    {
        $safe = htmlspecialchars($raw, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safe = preg_replace('/\*\*(.+?)\*\*/s', '<strong>$1</strong>', $safe) ?? $safe;
        $safe = preg_replace('/\*(.+?)\*/s', '<em>$1</em>', $safe) ?? $safe;
        $paragraphs = preg_split('/\R{2,}/', trim($safe)) ?: [];
        return implode('', array_map(
            static fn(string $p): string => '<p>' . nl2br($p, false) . '</p>',
            $paragraphs
        ));
    }
}
