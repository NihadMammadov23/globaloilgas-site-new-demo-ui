<?php
// Котировки для бегущей строки сайта: курсы Нацбанка РК (USD, EUR, RUB) и нефть Brent / WTI.
// Ответ кешируется на 3 часа в quotes-cache.json рядом с этим файлом. Если источник недоступен,
// остаются последние известные значения.
// Нефть: бесплатный ключ Alpha Vantage (https://www.alphavantage.co/support/#api-key) положите
// одной строкой в файл av-key.txt в этой же папке. Без ключа нефть остаётся с последнего значения.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
$cache = __DIR__ . '/quotes-cache.json';
$ttl = 3 * 3600;
if (is_file($cache) && time() - filemtime($cache) < $ttl) { readfile($cache); exit; }

$order = ['Brent', 'WTI', 'USD/KZT', 'EUR/KZT', 'RUB/KZT'];
$base = [
  ['n' => 'Brent', 'c' => '$', 'v' => 90.18, 'ch' => 0.54],
  ['n' => 'WTI', 'c' => '$', 'v' => 81.13, 'ch' => -0.95],
  ['n' => 'USD/KZT', 'c' => '₸', 'v' => 466.43, 'ch' => -0.65],
  ['n' => 'EUR/KZT', 'c' => '₸', 'v' => 507.15, 'ch' => -0.59],
  ['n' => 'RUB/KZT', 'c' => '₸', 'v' => 5.66, 'ch' => 0.0],
];
if (is_file($cache)) { $p = json_decode(file_get_contents($cache), true); if (is_array($p) && count($p)) $base = $p; }
$out = [];
foreach ($base as $q) $out[$q['n']] = $q;

function fetch_url($u) {
  if (function_exists('curl_init')) {
    $c = curl_init($u);
    curl_setopt_array($c, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_FOLLOWLOCATION => true, CURLOPT_USERAGENT => 'Mozilla/5.0 (site quotes)']);
    $r = curl_exec($c); curl_close($c); return $r;
  }
  return @file_get_contents($u, false, stream_context_create(['http' => ['timeout' => 8]]));
}

// 1) Официальные курсы Национального банка РК
$xml = fetch_url('https://nationalbank.kz/rss/rates_all.xml');
$x = $xml ? @simplexml_load_string($xml) : false;
if ($x && isset($x->channel->item)) {
  foreach ($x->channel->item as $it) {
    $code = trim((string)$it->title);
    if (!in_array($code, ['USD', 'EUR', 'RUB'])) continue;
    $quant = (float)str_replace(',', '.', (string)$it->quant); if ($quant <= 0) $quant = 1;
    $v = (float)str_replace(',', '.', (string)$it->description) / $quant;
    $chg = (float)str_replace(',', '.', (string)$it->change) / $quant;
    if ($v <= 0) continue;
    $prev = $v - $chg;
    $out["$code/KZT"] = ['n' => "$code/KZT", 'c' => '₸', 'v' => round($v, 2), 'ch' => $prev > 0 ? round($chg / $prev * 100, 2) : 0];
  }
}

// 2) Нефть (по ключу Alpha Vantage, если он есть)
$key = is_file(__DIR__ . '/av-key.txt') ? trim(file_get_contents(__DIR__ . '/av-key.txt')) : '';
if ($key !== '') {
  foreach (['BRENT' => 'Brent', 'WTI' => 'WTI'] as $fn => $n) {
    $j = json_decode((string)fetch_url("https://www.alphavantage.co/query?function=$fn&interval=daily&apikey=" . urlencode($key)), true);
    $vals = [];
    foreach (($j['data'] ?? []) as $row) { if (is_numeric($row['value'] ?? null)) $vals[] = (float)$row['value']; if (count($vals) == 2) break; }
    if (count($vals) == 2 && $vals[1] > 0) $out[$n] = ['n' => $n, 'c' => '$', 'v' => round($vals[0], 2), 'ch' => round(($vals[0] - $vals[1]) / $vals[1] * 100, 2)];
  }
}

$res = [];
foreach ($order as $n) if (isset($out[$n])) $res[] = $out[$n];
$json = json_encode($res, JSON_UNESCAPED_UNICODE);
@file_put_contents($cache, $json);
echo $json;
