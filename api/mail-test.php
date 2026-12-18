<?php
// Mail test: open  https://globaloilgas.kz/api/mail-test.php?key=YOUR_TEST_KEY
// Works only while 'test_key' in mail-config.php is filled in. Clear the key after the test.
define('GL_SITE', 1);
header('Content-Type: text/plain; charset=utf-8');
header('Cache-Control: no-store');
$c = require __DIR__ . '/mail-config.php';
require __DIR__ . '/smtp.php';
$key = (string)($c['test_key'] ?? '');
if ($key === '' || !hash_equals($key, (string)($_GET['key'] ?? ''))) { http_response_code(404); echo "Not found\n"; exit; }

echo "PHP " . PHP_VERSION . ", openssl: " . (extension_loaded('openssl') ? 'yes' : 'NO') . "\n";
echo "To: " . ($c['to'] ?? '') . "\nLogin: " . ($c['smtp_user'] ?? '') . "\nServer: {$c['smtp_host']}:{$c['smtp_port']} ({$c['smtp_secure']})\n";
echo "Password: " . (($c['smtp_pass'] ?? '') !== '' ? 'set' : 'EMPTY') . "\n\n";
$to = gl_addr_list($c['to'] ?? '');
if (!$to || ($c['smtp_pass'] ?? '') === '') { echo "Fill in 'to', 'smtp_user' and 'smtp_pass' in mail-config.php first.\n"; exit; }
date_default_timezone_set('Asia/Aqtau');
$log = [];
$ok = gl_smtp_send($c, $to, 'Тест почты сайта / Sayt poçtunun testi / Site mail test', "Если вы читаете это письмо, заявки с сайта будут приходить сюда.\nBu məktubu oxuyursunuzsa, saytdan sorğular bura gələcək.\nIf you can read this, site requests will arrive here.\n\n" . date('d.m.Y H:i'), '', '', $log);
echo ($ok ? "RESULT: OK, test email sent. Check the inbox (and Spam).\n" : "RESULT: FAILED. See the dialogue below and section 6 of PDF file 2 (requests to e-mail).\n") . "\n" . implode("\n", $log) . "\n";
