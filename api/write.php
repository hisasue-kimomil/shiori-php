<?php
declare(strict_types=1);

require __DIR__ . '/config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendJson(400, ['error' => '登録はPOSTで受け付けます。']);
    return;
}

$feeling = $_POST['feeling'] ?? null;
$colors = $_POST['colors'] ?? null;
$hitokoto = $_POST['hitokoto'] ?? '';
$region = $_POST['region'] ?? null;
$sky = $_POST['sky'] ?? null;

if (!in_array($feeling, FEELING_KEYS, true)) {
    sendJson(400, ['error' => 'きもちをえらんでください。']);
    return;
}
if (!is_array($colors) || count($colors) < 1 || count($colors) > 3 || array_values($colors) !== $colors) {
    sendJson(400, ['error' => '色は1〜3色です。']);
    return;
}
foreach ($colors as $color) {
    if (!in_array($color, COLOR_KEYS, true)) {
        sendJson(400, ['error' => '色は一覧からえらんでください。']);
        return;
    }
}
if (count(array_unique($colors)) !== count($colors)) {
    sendJson(400, ['error' => '同じ色は1回だけえらべます。']);
    return;
}
if (!in_array($region, REGION_IDS, true)) {
    sendJson(400, ['error' => '都道府県をえらんでください。']);
    return;
}
if ($sky !== null && !in_array($sky, SKY_KEYS, true)) {
    sendJson(400, ['error' => '空の値が正しくありません。']);
    return;
}
if (!is_string($hitokoto) || !mb_check_encoding($hitokoto, 'UTF-8')
    || mb_strlen(str_replace(["\r", "\n"], '', $hitokoto), 'UTF-8') > 40) {
    sendJson(400, ['error' => 'ひとことは40字までです。']);
    return;
}

$file = @fopen(SHIORI_FILE, 'c+b');
if ($file === false) {
    sendJson(500, ['error' => '保存できませんでした。']);
    return;
}

try {
    if (!@flock($file, LOCK_EX) || @fseek($file, 0, SEEK_END) !== 0) {
        sendJson(500, ['error' => '保存できませんでした。']);
        return;
    }
    $offset = ftell($file);
    if ($offset === false) {
        sendJson(500, ['error' => '保存できませんでした。']);
        return;
    }

    $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Tokyo'));
    $row = [$now->format('Y-m-d\TH:i:s.vP'), $feeling, implode('|', $colors), $hitokoto, $region, $sky ?? ''];
    if (@fputcsv($file, $row, ',', '"', '') === false || !@fflush($file)) {
        @ftruncate($file, $offset);
        sendJson(500, ['error' => '保存できませんでした。']);
        return;
    }
    sendJson(200, ['key' => 's' . $offset]);
} finally {
    fclose($file);
}
