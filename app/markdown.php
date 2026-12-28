<?php
/** Markdown → sanitised HTML using bundled Parsedown (no Composer). */

require_once dirname(__DIR__) . '/lib/Parsedown/Parsedown.php';

function render_markdown(string $markdown): string {
    $parser = new Parsedown();
    $parser->setSafeMode(true);
    $parser->setMarkupEscaped(true);
    $parser->setBreaksEnabled(false);
    $parser->setUrlsLinked(true);
    $html = $parser->text($markdown);

    // Open external links safely in a new tab.
    $html = preg_replace_callback(
        '/<a href="(https?:\/\/[^"]+)"/i',
        static function (array $m): string {
            return '<a href="' . $m[1] . '" target="_blank" rel="noopener noreferrer"';
        },
        $html
    );
    return (string)$html;
}

function markdown_to_text(string $markdown): string {
    $text = preg_replace('/```[\s\S]*?```/', ' ', $markdown);
    $text = preg_replace('/`([^`]+)`/', '$1', (string)$text);
    $text = preg_replace('/!\[[^\]]*\]\([^)]*\)/', ' ', (string)$text);
    $text = preg_replace('/\[([^\]]+)\]\([^)]*\)/', '$1', (string)$text);
    $text = preg_replace('/[#>*_\-`~|]/', ' ', (string)$text);
    $text = preg_replace('/\s+/', ' ', (string)$text);
    return trim((string)$text);
}

function reading_time(string $markdown): int {
    $words = preg_split('/\s+/', markdown_to_text($markdown)) ?: [];
    $count = count(array_filter($words, static fn($w) => $w !== ''));
    return max(1, (int)round($count / 200));
}
