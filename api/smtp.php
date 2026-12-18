<?php
// Minimal SMTP client (SSL/STARTTLS + AUTH LOGIN), no libraries needed.
if (!defined('GL_SITE')) { http_response_code(404); exit; }

function gl_hdr($s) {  // RFC 2047, folded so no header line gets too long
  $parts = [];
  foreach (mb_str_split((string)$s, 16, 'UTF-8') ?: [''] as $p) $parts[] = '=?UTF-8?B?' . base64_encode($p) . '?=';
  return implode("\r\n ", $parts);
}

function gl_addr_list($s) {
  $out = [];
  foreach (preg_split('/[,;\s]+/', (string)$s) as $a) if (filter_var($a, FILTER_VALIDATE_EMAIL)) $out[] = $a;
  return $out;
}

// Returns true on success; $log collects the dialogue (passwords are hidden).
function gl_smtp_send(array $c, array $to, $subject, $body, $replyTo = '', $replyName = '', &$log = []) {
  $host = $c['smtp_host']; $port = (int)$c['smtp_port']; $sec = $c['smtp_secure'] ?? 'ssl';
  $verify = $c['verify_peer'] ?? true;
  $ctx = stream_context_create(['ssl' => ['verify_peer' => $verify, 'verify_peer_name' => $verify, 'allow_self_signed' => !$verify, 'SNI_enabled' => true, 'peer_name' => $host]]);
  $remote = ($sec === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
  $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT, $ctx);
  if (!$fp) { $log[] = "connect $remote failed: $errstr ($errno)"; return false; }
  stream_set_timeout($fp, 20);
  $read = function () use ($fp, &$log) {
    $data = '';
    while (($line = fgets($fp, 1024)) !== false) { $data .= $line; if (strlen($line) < 4 || $line[3] !== '-') break; }
    $log[] = 'S: ' . trim($data);
    return $data;
  };
  $cmd = function ($s, $expect, $show = null) use ($fp, $read, &$log) {
    fwrite($fp, $s . "\r\n"); $log[] = 'C: ' . ($show ?? $s);
    $r = $read(); return in_array((int)substr($r, 0, 3), (array)$expect, true);
  };
  $ehloName = preg_replace('/[^a-z0-9.\-]/i', '', $_SERVER['SERVER_NAME'] ?? 'localhost') ?: 'localhost';
  $ok = (int)substr($read(), 0, 3) === 220 && $cmd("EHLO $ehloName", 250);
  if ($ok && $sec === 'tls') {
    $ok = $cmd('STARTTLS', 220) && @stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)
          && $cmd("EHLO $ehloName", 250);
  }
  $ok = $ok && $cmd('AUTH LOGIN', 334)
            && $cmd(base64_encode($c['smtp_user']), 334, '(login)')
            && $cmd(base64_encode($c['smtp_pass']), 235, '(password)');
  $ok = $ok && $cmd('MAIL FROM:<' . $c['smtp_user'] . '>', 250);
  foreach ($to as $a) $ok = $ok && $cmd("RCPT TO:<$a>", [250, 251]);
  if ($ok && $cmd('DATA', 354)) {
    $h = [
      'Date: ' . date('r'),
      'From: ' . gl_hdr($c['from_name'] ?? 'Site') . ' <' . $c['smtp_user'] . '>',
      'To: ' . implode(', ', $to),
      'Subject: ' . gl_hdr($subject),
      'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . substr(strrchr($c['smtp_user'], '@'), 1) . '>',
      'MIME-Version: 1.0',
      'Content-Type: text/plain; charset=UTF-8',
      'Content-Transfer-Encoding: base64',
    ];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) $h[] = 'Reply-To: ' . ($replyName !== '' ? gl_hdr($replyName) . ' ' : '') . "<$replyTo>";
    $msg = implode("\r\n", $h) . "\r\n\r\n" . chunk_split(base64_encode(str_replace("\n", "\r\n", str_replace("\r", '', $body))));
    fwrite($fp, $msg . "\r\n.\r\n"); $log[] = 'C: (message, ' . strlen($msg) . ' bytes)';
    $ok = (int)substr($read(), 0, 3) === 250;
  } else $ok = false;
  @$cmd('QUIT', 221);
  fclose($fp);
  return $ok;
}
