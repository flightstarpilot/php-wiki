<?php
declare(strict_types=1);

namespace Wiki\Services;

/**
 * Builds an in-page table of contents from rendered Markdown HTML.
 *
 * Headings that already carry an id keep it; the remaining h2/h3 headings
 * get a stable per-render id so the table of contents can link to them.
 */
class TocService
{
    /**
     * @return array{html: string, items: array<int, array{level: int, id: string, text: string}>}
     */
    public static function scan(string $html): array
    {
        $items = [];
        $seq   = 0;

        $out = preg_replace_callback(
            '/<h([23])([^>]*)>(.*?)<\/h\1>/isu',
            function (array $m) use (&$items, &$seq): string {
                $level = (int)$m[1];
                $attrs = $m[2];
                $inner = $m[3];

                if (preg_match('/\sid\s*=\s*"([^"]*)"/i', $attrs, $idMatch)) {
                    $id = $idMatch[1];
                } else {
                    $id    = 'sec-' . (++$seq);
                    $attrs .= ' id="' . $id . '"';
                }

                $text = trim((string)preg_replace('/\s+/u', ' ', strip_tags($inner)));
                $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

                if ($text !== '') {
                    $items[] = ['level' => $level, 'id' => $id, 'text' => $text];
                }

                return '<h' . $level . $attrs . '>' . $inner . '</h' . $level . '>';
            },
            $html
        );

        return ['html' => $out ?? $html, 'items' => $items];
    }
}
