<?php
// The member's own invoice page. It opens only with the private link the member was given
// (no sign-in), shows their invoices and payments, and how to pay with their reference.
declare(strict_types=1);
date_default_timezone_set('Australia/Adelaide');
require __DIR__ . '/billing.php';
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self'; font-src 'self'; script-src 'self'; base-uri 'none'; form-action 'none'; frame-ancestors 'none'");
$h = fn($s): string => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$k = (string)($_GET['k'] ?? ''); $m = null; $pdo = null;
if (preg_match('/^[a-f0-9]{24}$/', $k)) {
    try { $pdo = bill_pdo(); bill_schema($pdo); $s = $pdo->prepare('SELECT * FROM members WHERE tok=?'); $s->execute([$k]); $m = $s->fetch() ?: null; } catch (Throwable $e) { $m = null; }
}
$fa = in_array($_GET['lang'] ?? '', ['en', 'fa'], true) ? $_GET['lang'] === 'fa' : (($m['plang'] ?? 'en') === 'fa');
$t = fn(string $en, string $dari): string => $fa ? $dari : $en;
$num = fn(string $s): string => $fa ? strtr($s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']) : $s;
$FM = ['جنوری', 'فبروری', 'مارچ', 'اپریل', 'می', 'جون', 'جولای', 'اگست', 'سپتمبر', 'اکتوبر', 'نومبر', 'دسمبر'];
$date = function (string $d) use ($fa, $num, $FM): string { $x = strtotime($d); if (!$x) return $d; return $fa ? $num(date('j', $x)) . ' ' . $FM[(int)date('n', $x) - 1] . ' ' . $num(date('Y', $x)) : date('j M Y', $x); };
$head = fn(string $title) => '<!doctype html><html lang="' . ($fa ? 'fa' : 'en') . '" dir="' . ($fa ? 'rtl' : 'ltr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . $title . ' | Maktab Alzahra SA</title><link rel="icon" href="/assets/logo-288.png"><link rel="stylesheet" href="/assets/fonts.css"><link rel="stylesheet" href="/portal/bill.css?v=2"></head><body>';
if (!$m) {
    http_response_code(404);
    echo $head($t('Invoice not found', 'صورت‌حساب پیدا نشد')) . '<main class="bl"><div class="bl-doc bl-miss"><img src="/portal/icon-192.png" alt="" width="72" height="72"><h1>' . $t('This invoice link is not right', 'این لینک صورت‌حساب درست نیست') . '</h1><p>' . $t('Please open the link exactly as the Maktab sent it, or contact the Maktab on', 'لطفاً لینک را همان‌طور که مکتب فرستاده باز کنید، یا با مکتب تماس بگیرید:') . ' <a dir="ltr" href="tel:0494942280">0494 942 280</a>.</p></div></main></body></html>';
    exit;
}
try { bill_sync($pdo, $m); $st = bill_state($pdo, (int)$m['id']); } catch (Throwable $e) { http_response_code(500); echo $head('Error') . '<main class="bl"><div class="bl-doc bl-miss"><p>' . $t('Sorry, something went wrong. Please try again later.', 'متأسفیم، مشکلی پیش آمد. لطفاً بعداً دوباره امتحان کنید.') . '</p></div></main></body></html>'; exit; }
$cls = bill_cls($m); $numlab = $cls ? $t('Family reference', 'شماره مرجع خانواده') : $t('Member number', 'شماره عضویت');
$ref = bill_ref((int)$m['id']); $inv = $st['inv']; $cur = null; $want = (int)($_GET['i'] ?? 0);
foreach ($inv as $i) if ((int)$i['id'] === $want) $cur = $i;
if (!$cur) foreach ($inv as $i) if ($i['st'] !== 'paid') { $cur = $i; break; }      // the oldest invoice that still needs paying
if (!$cur && $inv) $cur = $inv[count($inv) - 1];
$self = fn(array $x = []) => '/portal/bill.php?' . http_build_query(['k' => $k] + $x + ['lang' => $fa ? 'fa' : 'en']);
$chip = fn(string $s) => '<span class="bl-st ' . $s . '">' . ['paid' => $t('Paid', 'پرداخت شده'), 'part' => $t('Part paid', 'قسمتی پرداخت شده'), 'due' => $t('To pay', 'قابل پرداخت'), 'late' => $t('Overdue', 'تأخیر شده')][$s] . '</span>';
$copy = fn(string $v) => '<button type="button" class="bl-cp" data-copy="' . $h($v) . '" data-done="' . $t('Copied', 'کپی شد') . '">' . $t('Copy', 'کپی') . '</button>';
$row = fn(string $k2, string $v, string $cp = '', string $cls = '') => '<div class="bl-br ' . $cls . '"><span>' . $k2 . '</span><b dir="ltr">' . $h($v) . '</b>' . ($cp !== '' ? $copy($cp) : '') . '</div>';
$every = ['w' => $t('every week', 'هر هفته'), 'h' => $t('every 6 months', 'هر شش ماه'), 'y' => $t('every year', 'هر سال'), 'm' => $t('every month', 'هر ماه')];
$evf = fn($f) => $every[(string)$f] ?? $every['w'];
echo $head($t('Your invoice', 'صورت‌حساب شما'));
echo '<header class="bl-top"><a class="bl-brand" href="/' . ($fa ? 'fa' : 'en') . '/"><img src="/portal/icon-192.png" alt="" width="44" height="44"><b>Maktab Alzahra SA</b></a><span class="bl-tools"><a class="bl-lang" href="' . $h($self(($want ? ['i' => $want] : [])) ) . '" hidden></a><a class="bl-lang" href="' . $h('/portal/bill.php?' . http_build_query(['k' => $k] + ($want ? ['i' => $want] : []) + ['lang' => $fa ? 'en' : 'fa'])) . '">' . ($fa ? 'English' : 'دری') . '</a><button type="button" class="bl-btn" data-print>' . $t('Print or save as PDF', 'چاپ یا ذخیره PDF') . '</button></span></header><main class="bl">';
if (!$cur) {
    echo '<div class="bl-doc bl-miss"><h1>' . $t('Salaam', 'سلام') . ' ' . $h($m['name']) . '</h1><p>' . ($cls ? $t('Your family reference is', 'شماره مرجع خانواده شما:') : $t('Your member number is', 'شماره عضویت شما:')) . ' <b dir="ltr">' . $ref . '</b>.</p><p>' . ($cls ? $t('There is no invoice yet. The Maktab will send you this link again when there is one.', 'هنوز صورت‌حسابی نیست. وقتی آماده شد مکتب این لینک را دوباره می‌فرستد.') : $t('Your plan is not set yet, so there is no invoice. The Maktab will set it and send you this link again.', 'پلان شما هنوز تعیین نشده، پس صورت‌حسابی نیست. مکتب آن را تعیین می‌کند و این لینک را دوباره می‌فرستد.')) . '</p></div></main><script src="/portal/bill.js?v=1"></script></body></html>';
    exit;
}
$owe = (int)$cur['amount'] - (int)$cur['paid']; $full = bill_full((int)$cur['plan'], (string)$cur['freq']); $save = $full - (int)$cur['amount'];
echo '<article class="bl-doc"><div class="bl-h"><div class="bl-org"><img src="/portal/icon-192.png" alt="" width="60" height="60"><div><b>Maktab Alzahra SA</b><span dir="ltr">maktabalzahra.org.au</span><span dir="ltr">0494 942 280</span></div></div><div class="bl-no"><small>' . $t('Invoice', 'صورت‌حساب') . '</small><b dir="ltr">' . bill_no((int)$cur['id']) . '</b>' . $chip($cur['st']) . '</div></div>'
    . '<div class="bl-meta"><div><small>' . $t('Billed to', 'به نام') . '</small><b>' . $h($m['name']) . '</b><span>' . $numlab . ' <i dir="ltr">' . $ref . '</i></span></div><div><small>' . $t('Invoice date', 'تاریخ صورت‌حساب') . '</small><b>' . $date((string)$cur['p_from']) . '</b></div><div><small>' . $t('Pay by', 'مهلت پرداخت') . '</small><b>' . $date((string)$cur['due']) . '</b></div></div>'
    . '<table class="bl-lines"><thead><tr><th>' . $t('Description', 'شرح') . '</th><th>' . $t('Amount', 'مبلغ') . '</th></tr></thead><tbody><tr><td><b>' . ((string)$cur['freq'] === 'm' ? $t('Quran classes (classes only)', 'کلاس‌های قرآن (فقط کلاس‌ها)') : $t('Maktab ONE membership', 'عضویت مکتب وان')) . '</b><span>' . $h(bill_plan_text((int)$cur['plan'], (string)$cur['freq'], $fa)) . ((string)$cur['freq'] === 'm' ? ' · <i dir="ltr">' . bill_money(BILL_CLASS * 100) . '</i> ' . $t('for each student', 'برای هر شاگرد') : '') . '</span><span>' . $date((string)$cur['p_from']) . ' ' . $t('to', 'تا') . ' ' . $date((string)$cur['p_to']) . '</span>' . ($save > 0 ? '<span class="bl-save">' . $t('Paid in advance: you save', 'پیش‌پرداخت: صرفه‌جویی شما') . ' <i dir="ltr">' . bill_money($save) . '</i> (' . $t('was', 'قبلاً') . ' <i dir="ltr">' . bill_money($full) . '</i>)</span>' : '') . '</td><td dir="ltr">' . bill_money((int)$cur['amount']) . '</td></tr></tbody>'
    . '<tfoot><tr><th>' . $t('Total', 'مجموع') . '</th><td dir="ltr">' . bill_money((int)$cur['amount']) . '</td></tr><tr><th>' . $t('Paid', 'پرداخت شده') . '</th><td dir="ltr">' . bill_money((int)$cur['paid']) . '</td></tr><tr class="bl-due"><th>' . $t('Amount to pay', 'مبلغ قابل پرداخت') . '</th><td dir="ltr">' . bill_money($owe) . '</td></tr></tfoot></table>';
if ($owe > 0) {
    echo '<section class="bl-pay"><h2>' . $t('How to pay', 'طریقه پرداخت') . '</h2><p>' . $t('Pay by bank transfer from your banking app. Paste each line.', 'از اپ بانکی خود انتقال بانکی کنید. هر خط را جای‌گذاری کنید.') . '</p>'
        . $row($t('Account name', 'نام حساب'), BILL_BANK['name'], BILL_BANK['name']) . $row('BSB', BILL_BANK['bsb'], BILL_BANK['bsb']) . $row($t('Account number', 'شماره حساب'), BILL_BANK['acc'], BILL_BANK['acc']) . $row($t('Amount', 'مبلغ'), bill_money($owe), number_format($owe / 100, $owe % 100 ? 2 : 0, '.', ''))
        . $row($t('Description (your reference)', 'توضیح (شماره مرجع شما)'), $ref, $ref, 'ref')
        . '<p class="bl-warn"><b>' . $t('Always write', 'همیشه') . ' <i dir="ltr">' . $ref . '</i> ' . $t('in the description.', 'را در توضیح بنویسید.') . '</b> ' . $t('It is how the Maktab knows the payment is yours, even if it comes from another person’s account. Use the same reference every time.', 'مکتب با همین شماره می‌فهمد پرداخت از شماست، حتی اگر از حساب شخص دیگری باشد. هر بار همین شماره را بنویسید.') . '</p>'
        . '<p class="bl-tip">' . $t('Tip: in your banking app, set this transfer to repeat', 'راهنمایی: در اپ بانکی، این انتقال را تنظیم کنید که تکرار شود،') . ' <b>' . $evf($m['freq']) . '</b>' . $t(', so you never miss a payment.', ' تا هیچ پرداختی فراموش نشود.') . '</p></section>';
} else echo '<p class="bl-thanks">' . $t('This invoice is paid. Thank you for supporting Maktab Alzahra.', 'این صورت‌حساب پرداخت شده است. تشکر از حمایت شما از مکتب الزهرا.') . '</p>';
echo '</article>';
// the whole account
echo '<section class="bl-acc"><h2>' . $t('Your account', 'حساب شما') . '</h2><div class="bl-sum"><div><small>' . $t('Your plan', 'پلان شما') . '</small><b>' . (bill_has($m) ? '<span dir="ltr">' . bill_money(bill_amount((int)$m['plan'], (string)$m['freq'])) . '</span> ' . $evf($m['freq']) : '-') . '</b><span>' . $h($cls ? bill_plan_text((int)$m['plan'], 'm', $fa) : bill_plan_text((int)$m['plan'], '', $fa)) . '</span></div>'
    . '<div><small>' . $t('Paid so far', 'تا حال پرداخت شده') . '</small><b dir="ltr">' . bill_money($st['paid']) . '</b></div>'
    . '<div class="' . ($st['overdue'] > 0 ? 'bad' : ($st['balance'] > 0 ? '' : 'good')) . '"><small>' . ($st['balance'] < 0 ? $t('In credit', 'اضافه پرداخت') : $t('To pay now', 'قابل پرداخت حالا')) . '</small><b dir="ltr">' . bill_money(abs($st['balance'])) . '</b>' . ($st['overdue'] > 0 ? '<span>' . $t('Overdue:', 'تأخیر شده:') . ' <i dir="ltr">' . bill_money($st['overdue']) . '</i></span>' : '') . '</div></div>';
echo '<h3>' . $t('Invoices', 'صورت‌حساب‌ها') . '</h3><ul class="bl-list">';
foreach (array_reverse($inv) as $i) echo '<li' . ((int)$i['id'] === (int)$cur['id'] ? ' class="on"' : '') . '><a href="' . $h($self(['i' => (int)$i['id']])) . '"><b dir="ltr">' . bill_no((int)$i['id']) . '</b><span>' . $date((string)$i['p_from']) . ' ' . $t('to', 'تا') . ' ' . $date((string)$i['p_to']) . '</span><i dir="ltr">' . bill_money((int)$i['amount']) . '</i>' . $chip($i['st']) . '</a></li>';
echo '</ul>';
if ($st['pays']) { echo '<h3>' . $t('Payments received', 'پرداخت‌های دریافت شده') . '</h3><ul class="bl-list pays">'; foreach ($st['pays'] as $p) echo '<li><span><b dir="ltr">' . bill_money((int)$p['amount']) . '</b><span>' . $date((string)$p['day']) . '</span><i>' . $t('Bank transfer', 'انتقال بانکی') . '</i></span></li>'; echo '</ul>'; }
echo '<p class="bl-help">' . $t('A payment can take a few days to show here, because the Maktab checks the bank by hand. Questions? Call', 'ممکن است چند روز طول بکشد تا پرداخت اینجا دیده شود، چون مکتب بانک را دستی بررسی می‌کند. سؤال دارید؟ تماس بگیرید:') . ' <a dir="ltr" href="tel:0494942280">0494 942 280</a></p></section></main><script src="/portal/bill.js?v=1"></script></body></html>';
