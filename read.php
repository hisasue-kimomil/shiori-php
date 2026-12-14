<?php
declare(strict_types=1);

require __DIR__ . '/functions.php';
require __DIR__ . '/api/config.php';
require __DIR__ . '/api/names.php';

header('Content-Type: text/html; charset=UTF-8');
header('Cache-Control: no-store');

$rows = [];
$readError = false;
// ① CSV があれば読み込みモードで開く。
if (is_file(SHIORI_FILE)) {
    $file = @fopen(SHIORI_FILE, 'r');
    if ($file === false) {
        $readError = true;
    } else {
        try {
            // ② 書き込みと重ならないようにして、CSV を1行ずつ読む。
            if (@flock($file, LOCK_SH)) {
                while (($row = fgetcsv($file, 0, ',', '"', '')) !== false) {
                    if (count($row) === 6) {
                        $rows[] = $row;
                    }
                }
            } else {
                $readError = true;
            }
        } finally {
            // ③ 読み終えたファイルを閉じる。
            fclose($file);
        }
    }
}

if ($readError) {
    http_response_code(500);
}

// ④ 新しい日時を上にし、同じ日時なら後で書き込まれた行を上にする。
$rows = array_reverse($rows);
usort($rows, static fn(array $left, array $right): int => strcmp($right[0], $left[0]));
$tokyo = new DateTimeZone('Asia/Tokyo');
$unknown = '（不明）';
?>
<!DOCTYPE html>
<html lang="ja">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>きもちのしおり　預けたしおりの一覧（PHP で表示）</title>
  <link rel="stylesheet" href="css/style.css">
</head>
<body>
  <main class="read-page">
    <h1 id="read-title">きもちのしおり　預けたしおりの一覧（PHP で表示）</h1>
    <?php if ($readError): ?>
      <p>しおりを読み出せませんでした。</p>
    <?php elseif ($rows === []): ?>
      <p>まだしおりはありません。</p>
    <?php else: ?>
      <div class="read-scroll" role="region" aria-labelledby="read-title" tabindex="0">
        <table class="read-table">
          <thead>
            <tr>
              <th scope="col">日時</th>
              <th scope="col">都道府県</th>
              <th scope="col">空</th>
              <th scope="col">きもち</th>
              <th scope="col">しおりの色</th>
              <th scope="col">ひとこと</th>
            </tr>
          </thead>
          <tbody>
            <?php
            // ⑤ 表示名に置き換え、h() を通して表の1行ずつを出す。
            foreach ($rows as [$at, $feeling, $colors, $hitokoto, $region, $sky]) {
                try {
                    $date = (new DateTimeImmutable($at, $tokyo))->setTimezone($tokyo)->format('Y年n月j日 H:i');
                } catch (Exception) {
                    $date = $unknown;
                }

                $skyName = $sky === '' ? '' : (SKY_NAMES[$sky] ?? $unknown);
                $swatches = [];
                foreach (explode('|', $colors) as $color) {
                    $index = array_search($color, COLOR_KEYS, true);
                    if ($index === false) {
                        $swatches[] = h($unknown);
                        continue;
                    }
                    $code = COLOR_KEYS[$index];
                    $swatches[] = '<span class="read-swatch" aria-hidden="true" style="background-color: #'
                        . h($code) . '"></span>' . h(COLOR_NAMES[$code]);
                }

                echo '<tr><td>' . h($date) . '</td><td>' . h(REGION_NAMES[$region] ?? $unknown)
                    . '</td><td>' . h($skyName === '' ? '―' : $skyName)
                    . '</td><td>' . h(FEELING_NAMES[$feeling] ?? $unknown)
                    . '</td><td>' . implode(h('・'), $swatches)
                    . '</td><td>' . nl2br(h($hitokoto)) . "</td></tr>\n";
            }
            ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
    <p><a href="index.html">← しおりを預ける（index.html）</a></p>
  </main>
</body>
</html>
