<?php
// =============================================================================
// SSeMU Launcher - news shown on the launcher (the first 5, newest first)
// -----------------------------------------------------------------------------
// Each news: [date (year-month-day), title, web address when clicked (optional)]
// =============================================================================

$news = [
    ['2026-11-18', 'Welcome to our server', ''],
];

// -----------------------------------------------------------------------------

header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('X-Content-Type-Options: nosniff');

function ssemu_clean($text)
{
    return trim(str_replace(["\t", "\r", "\n"], ' ', (string)$text));
}

echo "SSEMU-NEWS 1\n";

foreach (array_slice($news, 0, 5) as $item) {
    $date = ssemu_clean($item[0] ?? '');
    $title = ssemu_clean($item[1] ?? '');
    $url = ssemu_clean($item[2] ?? '');

    if ($title === '') {
        continue;
    }

    if ($url !== '' && !preg_match('#^https?://#i', $url)) {
        $url = '';
    }

    echo "N\t$date\t$title\t$url\n";
}
