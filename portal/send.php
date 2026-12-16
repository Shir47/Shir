<?php
// Contact form of the public website: sends the message to the Maktab's mailbox. Nothing is stored.
declare(strict_types=1);
date_default_timezone_set('Australia/Adelaide');
const TO = 'info@maktabalzahra.org.au';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'");
$fa = ($_POST['lang'] ?? '') === 'fa';
$ajax = ($_POST['ajax'] ?? '') === '1';
$t = fn(string $en, string $dari): string => $fa ? $dari : $en;
function done(bool $ok, string $msg, bool $ajax, bool $fa, int $code = 200): never {
    http_response_code($code);
    if ($ajax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => $ok, 'msg' => $msg], JSON_UNESCAPED_UNICODE); exit; }
    header('Content-Type: text/html; charset=utf-8');
    $back = '/' . ($fa ? 'fa' : 'en') . '/contact/';
    echo '<!doctype html><html lang="' . ($fa ? 'fa' : 'en') . '" dir="' . ($fa ? 'rtl' : 'ltr') . '"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Maktab Alzahra SA</title>'
        . '<body style="font:18px/1.6 system-ui,sans-serif;background:#f4f7f6;color:#10321f;display:grid;place-items:center;min-height:100vh;margin:0;padding:20px"><div style="max-width:520px;background:#fff;border-radius:22px;padding:34px;text-align:center;box-shadow:0 20px 50px -30px rgba(6,35,26,.5)"><p style="font-size:40px;margin:0">' . ($ok ? '✅' : '⚠️') . '</p><p>' . htmlspecialchars($msg) . '</p><p><a href="' . $back . '" style="color:#0f5a33;font-weight:600">' . ($fa ? 'بازگشت به صفحه تماس' : 'Back to the contact page') . '</a></p></div></body></html>';
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Location: /en/contact/'); exit; }
$one = fn(string $k, int $max): string => trim(mb_substr(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)($_POST[$k] ?? '')) ?? '', 0, $max));
$name = $one('name', 80); $reach = $one('reach', 120);
$body = trim(mb_substr(str_replace("\r", '', (string)($_POST['message'] ?? '')), 0, 3000));
$body = preg_replace('/[^\P{C}\n\t]+/u', '', $body) ?? '';
// a hidden box that people never see: only robots fill it in. Pretend it worked.
if (trim((string)($_POST['website'] ?? '')) !== '') done(true, $t('Thank you. Your message has been sent.', 'تشکر. پیام شما فرستاده شد.'), $ajax, $fa);
if ($name === '' || $reach === '' || mb_strlen($body) < 5) done(false, $t('Please fill in your name, how we can reach you, and your message.', 'لطفاً نام، راه تماس و پیام خود را بنویسید.'), $ajax, $fa, 422);
$email = filter_var($reach, FILTER_VALIDATE_EMAIL) ? $reach : '';
if (!$email && preg_match_all('/\d/', $reach) < 8) done(false, $t('Please give an email address or a phone number so we can reply.', 'لطفاً یک ایمیل یا شماره تلفن بدهید تا بتوانیم پاسخ دهیم.'), $ajax, $fa, 422);
if (preg_match_all('~https?://|www\.~i', $body . ' ' . $name) > 2) done(false, $t('Please remove the links from your message and try again.', 'لطفاً لینک‌ها را از پیام خود بردارید و دوباره امتحان کنید.'), $ajax, $fa, 422);
// at most 3 messages per hour from one address, 40 per hour altogether
$dir = getenv('PORTAL_DATA') ?: dirname(rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/')) . '/maktab-portal-data';
if (!is_dir($dir)) { @mkdir($dir, 0700, true); @file_put_contents($dir . '/.htaccess', "Require all denied\n"); }
$f = $dir . '/contact-rate.json'; $now = time(); $ip = hash('sha256', 'mz' . ($_SERVER['REMOTE_ADDR'] ?? ''));
$fh = @fopen($f, 'c+');
if ($fh && flock($fh, LOCK_EX)) {
    $hits = array_values(array_filter((array)json_decode((string)stream_get_contents($fh), true), fn($h) => is_array($h) && ($h[0] ?? 0) > $now - 3600));
    $mine = count(array_filter($hits, fn($h) => ($h[1] ?? '') === $ip));
    if ($mine >= 3 || count($hits) >= 40) { flock($fh, LOCK_UN); fclose($fh); done(false, $t('Too many messages for now. Please try again later, or email us at ' . TO . '.', 'فعلاً پیام‌های زیادی فرستاده شده. لطفاً بعداً دوباره امتحان کنید، یا به ' . TO . ' ایمیل بفرستید.'), $ajax, $fa, 429); }
    $hits[] = [$now, $ip]; ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($hits)); flock($fh, LOCK_UN); fclose($fh);
}
$subject = 'Website message from ' . $name;
$text = "A message from the contact form on maktabalzahra.org.au\n\nName: $name\nReply to: $reach\nLanguage: " . ($fa ? 'Dari' : 'English') . "\nSent: " . date('j M Y, g:i a') . "\n\n" . $body . "\n";
$head = "From: Maktab Alzahra website <" . TO . ">\r\n" . ($email ? "Reply-To: $email\r\n" : '') . "MIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
$test = getenv('CONTACT_TEST_FILE');
$sent = $test ? (bool)file_put_contents($test, json_encode(['to' => TO, 'subject' => $subject, 'head' => $head, 'text' => $text], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND)
    : @mail(TO, '=?UTF-8?B?' . base64_encode($subject) . '?=', $text, $head, '-f' . TO);
if (!$sent) done(false, $t('Sorry, the message could not be sent. Please email us at ' . TO . '.', 'متأسفیم، پیام فرستاده نشد. لطفاً به ' . TO . ' ایمیل بفرستید.'), $ajax, $fa, 500);
done(true, $t('Thank you. Your message has been sent. We will reply as soon as we can.', 'تشکر. پیام شما فرستاده شد. به زودی پاسخ می‌دهیم.'), $ajax, $fa);
