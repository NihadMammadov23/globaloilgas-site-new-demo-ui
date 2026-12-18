<?php
// «Подбор решения» form -> email (Mail.ru SMTP from api/mail-config.php; PHP mail() if no password is set).
// Every request is also saved to api/requests/ as a backup copy.
define('GL_SITE', 1);
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { http_response_code(405); echo '{"ok":false}'; exit; }
$raw = file_get_contents('php://input', false, null, 0, 200000);
$d = json_decode((string)$raw, true);
if (!is_array($d)) { http_response_code(400); echo '{"ok":false}'; exit; }

$c = require __DIR__ . '/mail-config.php';
require __DIR__ . '/smtp.php';

// simple flood guard: one request per IP every 20 s
$dir = __DIR__ . '/requests';
if (!is_dir($dir)) @mkdir($dir, 0750);
$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$lock = sys_get_temp_dir() . '/gl-rq-' . md5($ip);
if (is_file($lock) && time() - filemtime($lock) < 20) { http_response_code(429); echo '{"ok":false,"err":"wait"}'; exit; }
@touch($lock);

$clean = function ($v, $max) { $v = is_string($v) ? $v : ''; $v = str_replace(["\r", "\0"], '', $v); return mb_substr($v, 0, $max, 'UTF-8'); };
$subject = trim(preg_replace('/[\n\t]+/', ' ', $clean($d['subject'] ?? '', 300))) ?: 'Запрос с сайта';
$text    = $clean($d['text'] ?? '', 60000);
$name    = trim(preg_replace('/[\n\t]+/', ' ', $clean($d['name'] ?? '', 200)));
$email   = trim($clean($d['email'] ?? '', 200));
$host    = preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['SERVER_NAME'] ?? 'globaloilgas.kz');
date_default_timezone_set('Asia/Aqtau');
$body = $text . "\n\n--\nОтправлено с сайта " . $host . ', ' . date('d.m.Y H:i') . " (Актау)\n";

// backup copy (the .php extension + exit line keeps it unreadable from the web)
$f = $dir . '/' . date('Y-m') . '.log.php';
if (!is_file($f)) @file_put_contents($f, "<?php exit; ?>\n");
@file_put_contents($f, "\n==================== " . date('d.m.Y H:i:s') . " | $ip\n$subject\n$body", FILE_APPEND | LOCK_EX);

$to = gl_addr_list($c['to'] ?? '');
$ok = false; $log = [];
if ($to && ($c['smtp_user'] ?? '') !== '' && ($c['smtp_pass'] ?? '') !== '') {
  $ok = gl_smtp_send($c, $to, $subject, $body, $email, $name, $log);
  if (!$ok) {
    $ef = $dir . '/smtp-errors.log.php';
    if (!is_file($ef)) @file_put_contents($ef, "<?php exit; ?>\n");
    @file_put_contents($ef, date('d.m.Y H:i:s') . "\n" . implode("\n", $log) . "\n\n", FILE_APPEND | LOCK_EX);
  }
} elseif ($to) {
  $headers = ['MIME-Version: 1.0', 'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: 8bit',
              'From: ' . gl_hdr($c['from_name'] ?? 'Site') . ' <no-reply@' . $host . '>'];
  if (filter_var($email, FILTER_VALIDATE_EMAIL)) $headers[] = 'Reply-To: ' . ($name !== '' ? gl_hdr($name) . ' ' : '') . "<$email>";
  $ok = mail(implode(', ', $to), gl_hdr($subject), $body, implode("\r\n", $headers));
}
echo json_encode(['ok' => (bool)$ok]);
