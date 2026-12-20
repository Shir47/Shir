<?php
// Membership form of the public website: saves the request in the portal's private database
// (only admins can see the list) and tells the Maktab's mailbox that someone joined.
declare(strict_types=1);
date_default_timezone_set('Australia/Adelaide');
const TO = 'info@maktabalzahra.org.au';
const WA = 'https://whatsapp.com/channel/0029Vb8WEWSCMY0P63lpM80x';
require __DIR__ . '/billing.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'");
$fa = ($_POST['lang'] ?? '') === 'fa';
$ajax = ($_POST['ajax'] ?? '') === '1';
$t = fn(string $en, string $dari): string => $fa ? $dari : $en;
function done(bool $ok, string $msg, bool $ajax, bool $fa, int $code = 200, string $ref = '', string $bill = ''): never {
    http_response_code($code);
    if ($ajax) { header('Content-Type: application/json; charset=utf-8'); echo json_encode(['ok' => $ok, 'msg' => $msg] + ($ref !== '' ? ['ref' => $ref, 'bill' => $bill] : []), JSON_UNESCAPED_UNICODE); exit; }
    header('Content-Type: text/html; charset=utf-8');
    $back = '/' . ($fa ? 'fa' : 'en') . '/membership/';
    echo '<!doctype html><html lang="' . ($fa ? 'fa' : 'en') . '" dir="' . ($fa ? 'rtl' : 'ltr') . '"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Maktab Alzahra SA</title>'
        . '<body style="font:18px/1.6 system-ui,sans-serif;background:#f4f7f6;color:#10321f;display:grid;place-items:center;min-height:100vh;margin:0;padding:20px"><div style="max-width:520px;background:#fff;border-radius:22px;padding:34px;text-align:center;box-shadow:0 20px 50px -30px rgba(6,35,26,.5)"><p style="font-size:40px;margin:0">' . ($ok ? '✅' : '⚠️') . '</p><p>' . htmlspecialchars($msg) . '</p>'
        . ($ok && $ref !== '' ? '<p>' . ($fa ? 'شماره عضویت شما:' : 'Your member number:') . ' <b dir="ltr" style="font-size:24px">' . htmlspecialchars($ref) . '</b></p><p><a href="' . htmlspecialchars($bill) . '" style="display:inline-block;background:#f3dc98;color:#0a3f24;font-weight:700;padding:12px 22px;border-radius:99px;text-decoration:none">' . ($fa ? 'دیدن صورت‌حساب' : 'View my invoice') . '</a></p>' : '')
        . ($ok ? '<p><a href="' . WA . '" style="display:inline-block;background:#0f5a33;color:#fff;font-weight:600;padding:12px 22px;border-radius:99px;text-decoration:none">' . ($fa ? 'پیوستن به کانال واتساپ' : 'Join the WhatsApp channel') . '</a></p><p><a href="/' . ($fa ? 'fa' : 'en') . '/" style="color:#0f5a33;font-weight:600">' . ($fa ? 'بازگشت به صفحه اول' : 'Back to the home page') . '</a></p>'
               : '<p><a href="' . $back . '" style="color:#0f5a33;font-weight:600">' . ($fa ? 'بازگشت به فورم عضویت' : 'Back to the membership form') . '</a></p>')
        . '</div></body></html>';
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') { header('Location: /en/membership/'); exit; }
$clean = fn($v, int $max): string => trim(mb_substr(preg_replace('/[\p{C}]+/u', ' ', is_string($v) ? $v : '') ?? '', 0, $max));
$one = fn(string $k, int $max): string => $clean($_POST[$k] ?? '', $max);
$thanks = $t('Thank you. Your membership request is with the Maktab. We will confirm it soon.', 'تشکر. درخواست عضویت شما به مکتب رسید. به زودی آن را تأیید می‌کنیم.');
// a hidden box that people never see: only robots fill it in. Pretend it worked.
if (trim((string)($_POST['website'] ?? '')) !== '') done(true, $thanks, $ajax, $fa);
$name = $one('name', 80); $mobile = $one('mobile', 24); $email = $one('email', 120); $suburb = $one('suburb', 60); $address = $one('address', 120);
$kind = ($_POST['kind'] ?? '') === 'family' ? 'family' : 'single';
$plang = ($_POST['plang'] ?? '') === 'fa' ? 'fa' : 'en';
$via = in_array($_POST['via'] ?? '', ['wa', 'sms', 'email'], true) ? (string)$_POST['via'] : 'wa';
$vol = ($_POST['vol'] ?? '') === '1' ? 1 : 0;
$plan = in_array($_POST['plan'] ?? '', ['30', '40', '50'], true) ? (int)$_POST['plan'] : 0;
$freq = in_array($_POST['freq'] ?? '', ['w', 'h', 'y'], true) ? (string)$_POST['freq'] : 'w';
if (!$plan) done(false, $t('Please choose your plan.', 'لطفاً پلان خود را انتخاب کنید.'), $ajax, $fa, 422);
if ($name === '' || $suburb === '' || mb_strlen($address) < 4) done(false, $t('Please fill in your full name, home address and suburb.', 'لطفاً نام کامل، آدرس خانه و منطقه سکونت خود را بنویسید.'), $ajax, $fa, 422);
if (!preg_match('/^\+?[0-9 ()\-]{8,24}$/', $mobile) || preg_match_all('/\d/', $mobile) < 8) done(false, $t('Please check your mobile number.', 'لطفاً شماره موبایل خود را بررسی کنید.'), $ajax, $fa, 422);
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) done(false, $t('Please write your email address. We send your welcome and invoice to it.', 'لطفاً ایمیل خود را بنویسید. خوش‌آمدید و صورت‌حساب شما به آن فرستاده می‌شود.'), $ajax, $fa, 422);
if ($via === 'email' && $email === '') done(false, $t('Please add your email address, or choose WhatsApp or SMS.', 'لطفاً ایمیل خود را بنویسید، یا واتساپ یا پیامک را انتخاب کنید.'), $ajax, $fa, 422);
if (($_POST['ok'] ?? '') !== '1') done(false, $t('Please tick the box to agree that we may contact you.', 'لطفاً خانه موافقت را علامت بزنید.'), $ajax, $fa, 422);
if (preg_match('~https?://|www\.~i', $name . ' ' . $suburb . ' ' . $address)) done(false, $t('Please remove the links and try again.', 'لطفاً لینک‌ها را بردارید و دوباره امتحان کنید.'), $ajax, $fa, 422);
$kids = [];
if ($kind === 'family') {
    $kn = is_array($_POST['kid'] ?? null) ? array_values($_POST['kid']) : []; $ka = is_array($_POST['age'] ?? null) ? array_values($_POST['age']) : [];
    foreach (array_slice($kn, 0, 10) as $i => $k) {
        $k = $clean($k, 40); if ($k === '') continue;
        $a = (int)preg_replace('/\D/', '', strtr(is_string($ka[$i] ?? null) ? $ka[$i] : '', ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']));
        $kids[] = [$k, max(0, min(99, $a))];
    }
}
// at most 3 forms per hour from one address, 30 per hour altogether
$dir = bill_dir();
$busy = $t('Too many forms for now. Please try again later, or email us at ' . TO . '.', 'فعلاً فورم‌های زیادی فرستاده شده. لطفاً بعداً دوباره امتحان کنید، یا به ' . TO . ' ایمیل بفرستید.');
$sorry = $t('Sorry, the form could not be saved. Please try again, or email us at ' . TO . '.', 'متأسفیم، فورم ذخیره نشد. لطفاً دوباره امتحان کنید، یا به ' . TO . ' ایمیل بفرستید.');
$f = $dir . '/member-rate.json'; $now = time(); $ip = hash('sha256', 'mz' . ($_SERVER['REMOTE_ADDR'] ?? ''));
$fh = @fopen($f, 'c+');
if ($fh && flock($fh, LOCK_EX)) {
    $hits = array_values(array_filter((array)json_decode((string)stream_get_contents($fh), true), fn($h) => is_array($h) && ($h[0] ?? 0) > $now - 3600));
    $mine = count(array_filter($hits, fn($h) => ($h[1] ?? '') === $ip));
    if ($mine >= 3 || count($hits) >= 30) { flock($fh, LOCK_UN); fclose($fh); done(false, $busy, $ajax, $fa, 429); }
    $hits[] = [$now, $ip]; ftruncate($fh, 0); rewind($fh); fwrite($fh, json_encode($hits)); flock($fh, LOCK_UN); fclose($fh);
}
try {
    $pdo = bill_pdo(); bill_schema($pdo);
    $pdo->prepare('INSERT INTO members(name, mobile, email, suburb, address, kind, kids, plang, via, vol, created, plan, freq, tok, bill_from) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$name, $mobile, $email, $suburb, $address, $kind, json_encode($kids, JSON_UNESCAPED_UNICODE), $plang, $via, $vol, date('c'), $plan, $freq, bin2hex(random_bytes(12)), date('Y-m-d')]);
    $s = $pdo->prepare('SELECT * FROM members WHERE id=?'); $s->execute([(int)$pdo->lastInsertId()]); $m = $s->fetch();
    bill_sync($pdo, $m);                    // the first invoice, straight away
    $ref = bill_ref((int)$m['id']);         // the reference the family writes in every bank transfer
    $bill = bill_link($pdo, $m, $fa ? 'fa' : 'en');
    if ($email !== '') bill_mail($email, $plang === 'fa' ? "صورت‌حساب عضویت مکتب وان ($ref)" : "Your Maktab ONE membership invoice ($ref)", bill_msg($pdo, $m, $plang === 'fa'));
} catch (Throwable $e) { done(false, $sorry, $ajax, $fa, 500); }
// a short note to the Maktab's mailbox. The private details stay in the portal, not in the email.
$subject = 'New membership request: ' . $name;
$text = "Someone asked to become a member through the form on maktabalzahra.org.au\n\nName: $name\nMember number: $ref\nPlan: " . bill_money(bill_amount($plan, $freq)) . ' ' . ['w' => 'weekly', 'h' => 'every 6 months', 'y' => 'yearly'][$freq] . "\nAddress: $address, $suburb\nMembership: " . ($kind === 'family' ? 'Family' . (count($kids) ? ' (' . count($kids) . ' children)' : '') : 'Single') . "\nSent: " . date('j M Y, g:i a') . "\n\nPlease approve or decline it in the staff portal, under Members:\nhttps://maktabalzahra.org.au/portal/staff/\n";
$head = "From: Maktab Alzahra website <" . TO . ">\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
$test = getenv('CONTACT_TEST_FILE');
if ($test) file_put_contents($test, json_encode(['to' => TO, 'subject' => $subject, 'head' => $head, 'text' => $text], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);
else @mail(TO, '=?UTF-8?B?' . base64_encode($subject) . '?=', $text, $head, '-f' . TO);
done(true, $t('Thank you. Your membership request is with the Maktab, and your invoice is ready.', 'تشکر. درخواست عضویت شما به مکتب رسید و صورت‌حساب شما آماده است.'), $ajax, $fa, 200, $ref, $bill);
