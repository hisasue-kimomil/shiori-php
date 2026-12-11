<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    sendJson(400, ['error' => '読み出しはGETで受け付けます。']);
    return;
}

$month = $_GET['month'] ?? null;
if ($month !== null && (!is_string($month) || !preg_match('/\A(?!0000)[0-9]{4}-(0[1-9]|1[0-2])\z/', $month))) {
    sendJson(400, ['error' => '月はYYYY-MMで指定してください。']);
    return;
}

if (!is_file(SHIORI_FILE)) {
    sendJson(200, []);
    return;
}

$file = @fopen(SHIORI_FILE, 'rb');
if ($file === false) {
    sendJson(500, ['error' => 'しおりを読み出せませんでした。']);
    return;
}

$items = [];
try {
    if (!@flock($file, LOCK_SH)) {
        sendJson(500, ['error' => 'しおりを読み出せませんでした。']);
        return;
    }
    while (($offset = ftell($file)) !== false && ($row = fgetcsv($file, 0, ',', '"', '')) !== false) {
        if (count($row) !== 6) {
            continue;
        }
        [$at, $feeling, $colors, $hitokoto, $region, $sky] = $row;
        if ($month !== null && substr($at, 0, 7) !== $month) {
            continue;
        }
        $items[] = [
            'key' => 's' . $offset,
            'entry' => [
                'at' => $at,
                'feeling' => $feeling,
                'colors' => explode('|', $colors),
                'hitokoto' => $hitokoto,
                'region' => $region,
                'sky' => $sky === '' ? null : $sky,
            ],
        ];
    }
} finally {
    fclose($file);
}

// 同じ時刻なら、ファイルで後に書き込まれたしおりを先にする。
$items = array_reverse($items);
usort($items, static function (array $left, array $right): int {
    return strcmp($right['entry']['at'], $left['entry']['at']);
});
sendJson(200, $items);
