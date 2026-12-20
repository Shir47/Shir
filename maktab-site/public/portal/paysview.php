<?php
// Admin: Maktab ONE payments. Members with their invoices and balance, matching bank lines to members, receipts.
// Included by index.php for ?p=pays and ?p=receipt.
declare(strict_types=1);
if (!function_exists('need')) { http_response_code(404); exit; }
$u = need('admin');
$pdo = db();
$EV = ['w' => t('every week', 'هر هفته'), 'h' => t('every 6 months', 'هر شش ماه'), 'y' => t('every year', 'هر سال'), 'm' => t('every month', 'هر ماه')];
$wa = function (string $mobile): string { $n = preg_replace('/\D/', '', $mobile) ?? ''; if (str_starts_with($n, '0')) $n = '61' . substr($n, 1); return strlen($n) >= 10 ? $n : ''; };

/* ---------- one receipt ---------- */
if ($p === 'receipt') {
    $r = one('SELECT p.*, m.name, m.mobile, m.email, m.plang, m.kind FROM pays p JOIN members m ON m.id=p.member_id WHERE p.id=?', [(int)($_GET['id'] ?? 0)]);
    if (!$r) { flash(t('That receipt was not found.', 'این رسید پیدا نشد.'), 'bad'); go(url('pays')); }
    $rc = $r['kind'] === 'classes'; $forE = $rc ? 'Quran classes (classes only)' : 'Maktab ONE membership'; $forF = $rc ? 'کلاس‌های قرآن (فقط کلاس‌ها)' : 'عضویت مکتب وان'; $nlE = $rc ? 'Family reference' : 'Member number'; $nlF = $rc ? 'شماره مرجع خانواده' : 'شماره عضویت';
    $no = 'R-' . str_pad((string)$r['id'], 5, '0', STR_PAD_LEFT); $neg = (int)$r['amount'] < 0; $ref = bill_ref((int)$r['member_id']); $amt = bill_money((int)$r['amount']);
    $txt = fn(bool $f): string => $f
        ? "مکتب الزهرا\nرسید پرداخت $no\n\nنام: " . $r['name'] . "\n$nlF: $ref\nمبلغ: $amt\nتاریخ دریافت: " . nice_date((string)$r['day'], 'fa') . "\nبابت: $forF\nطریقه: انتقال بانکی\n\nتشکر از شما.\nhttps://maktabalzahra.org.au/fa/"
        : "Maktab Alzahra SA\nPayment receipt $no\n\nName: " . $r['name'] . "\n$nlE: $ref\nAmount: $amt\nDate received: " . nice_date((string)$r['day'], 'en') . "\nFor: $forE\nMethod: Bank transfer\n\nThank you.\nhttps://maktabalzahra.org.au/en/";
    $mf = $r['plang'] === 'fa';
    if ($POST && post('do') === 'mail') {
        $sent = bill_mail((string)$r['email'], $mf ? "رسید پرداخت مکتب الزهرا $no" : "Maktab Alzahra SA payment receipt $no", $txt($mf));
        if ($sent) logit('Emailed a receipt', $r['name'] . ' ' . $no);
        flash($sent ? t('The receipt was emailed to the member.', 'رسید به ایمیل عضو فرستاده شد.') : t('The email could not be sent.', 'ایمیل فرستاده نشد.'), $sent ? 'ok' : 'bad');
        go(url('receipt', ['id' => (int)$r['id']]));
    }
    $w = $wa((string)$r['mobile']);
    $row = fn(string $k, string $v) => '<tr><th>' . $k . '</th><td>' . $v . '</td></tr>';
    $b = '<p class="pp-noprint pp-rtools"><a class="pp-link" href="' . url('pays', ['v' => 'rec', 'id' => (int)$r['member_id']]) . '">' . t('Back to the family record', 'بازگشت به سابقه خانواده') . '</a><button type="button" class="btn b1" data-print>' . ico('file') . ' ' . t('Print or save as PDF', 'چاپ یا ذخیره PDF') . '</button>'
        . ($w !== '' ? '<a class="btn b2" target="_blank" rel="noopener" href="https://wa.me/' . h($w) . '?text=' . rawurlencode($txt($mf)) . '">' . t('Send on WhatsApp', 'فرستادن در واتساپ') . '</a>' : '')
        . ($r['email'] !== '' ? '<form method="post" action="' . url('receipt', ['id' => (int)$r['id']]) . '" style="display:inline-block;margin:0">' . csrf() . '<input type="hidden" name="do" value="mail"><button class="btn b2">' . t('Send by email', 'فرستادن با ایمیل') . '</button></form>' : '') . '</p>'
        . '<div class="pp-card pp-rcpt"><div class="pp-rcpt-h"><img src="/portal/icon-192.png" alt="" width="64" height="64"><div><b>Maktab Alzahra SA</b><span dir="ltr">maktabalzahra.org.au</span></div><div class="pp-rcpt-n"><small>' . ($neg ? t('Refund record', 'سند بازپرداخت') : t('Receipt', 'رسید')) . '</small><b dir="ltr">' . $no . '</b></div></div>'
        . '<p class="pp-rcpt-a"><small>' . ($neg ? t('Amount refunded', 'مبلغ بازپرداخت شده') : t('Amount received', 'مبلغ دریافت شده')) . '</small><b dir="ltr">' . $amt . '</b></p>'
        . '<table class="pp-rcpt-t">' . $row(t('Received from', 'دریافت از'), h($r['name'])) . $row(t($nlE, $nlF), '<span dir="ltr">' . $ref . '</span>') . $row(t('Date received', 'تاریخ دریافت'), h(nice_date((string)$r['day']))) . $row(t('For', 'بابت'), t($forE, $forF)) . $row(t('Method', 'طریقه'), t('Bank transfer', 'انتقال بانکی')) . ((string)$r['payer'] !== '' ? $row(t('Bank description', 'توضیح بانک'), '<span dir="ltr">' . h($r['payer']) . '</span>') : '') . ((string)$r['note'] !== '' ? $row(t('Note', 'یادداشت'), h($r['note'])) : '') . '</table>'
        . '<p class="pp-rcpt-f">' . t('Thank you for supporting Maktab Alzahra.', 'تشکر از حمایت شما از مکتب الزهرا.') . '</p></div>';
    page(t('Receipt', 'رسید') . ' ' . $no, $b, 'pays');
}

$view = in_array($_GET['v'] ?? '', ['match', 'rec'], true) ? (string)$_GET['v'] : 'list';
$members = []; foreach (all('SELECT * FROM members ORDER BY name COLLATE NOCASE') as $m) $members[(int)$m['id']] = $m;
$srcKey = fn(array $l, int $n): string => sha1($l[0] . '|' . $l[1] . '|' . strtoupper((string)$l[2]) . '|' . $n);
// number the lines that look the same (same day, amount and words), so two real payments on one day are both kept
$keys = function (array $lines) use ($srcKey): array { $seen = []; $out = []; foreach ($lines as $i => $l) { $k = $l[0] . '|' . $l[1] . '|' . strtoupper((string)$l[2]); $seen[$k] = ($seen[$k] ?? 0) + 1; $out[$i] = $srcKey($l, $seen[$k]); } return $out; };

/* ---------- actions ---------- */
if ($POST) {
    $do = post('do'); $back = url('pays', array_filter(['q' => post('q', 60), 'f' => post('f', 6)]));
    if ($do === 'parse') {
        $text = (string)($_POST['lines'] ?? '');
        if (!empty($_FILES['csv']['tmp_name']) && is_uploaded_file($_FILES['csv']['tmp_name']) && (int)$_FILES['csv']['size'] <= 400000) $text .= "\n" . (string)file_get_contents($_FILES['csv']['tmp_name']);
        if (!mb_check_encoding($text, 'UTF-8')) $text = mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        $lines = bill_parse_bank(mb_substr($text, 0, 400000));
        if (!$lines) flash(t('No payments were found in that text. Each line needs a date, an amount like 30.00 and the description.', 'در این متن پرداختی پیدا نشد. هر خط باید تاریخ، مبلغی مثل 30.00 و توضیح داشته باشد.'), 'bad');
        else { $_SESSION['bank'] = $lines; flash(t('Found', 'پیدا شد:') . ' ' . count($lines) . ' ' . t('payments. Check each one, then record them.', 'پرداخت. هر کدام را بررسی و سپس ثبت کنید.')); }
        go(url('pays', ['v' => 'match']));
    }
    if ($do === 'clear') { unset($_SESSION['bank']); go(url('pays', ['v' => 'match'])); }
    if ($do === 'apply') {
        $lines = (array)($_SESSION['bank'] ?? []); $ks = $keys($lines); $n = 0; $sum = 0; $left = [];
        $tick = (array)($_POST['ok'] ?? []); $who = (array)($_POST['who'] ?? []);
        foreach ($lines as $i => $l) {
            $mid = (int)($who[$i] ?? 0);
            if (!isset($tick[$i]) || !isset($members[$mid]) || val('SELECT COUNT(*) FROM pays WHERE src=?', [$ks[$i]])) { if (!val('SELECT COUNT(*) FROM pays WHERE src=?', [$ks[$i]])) $left[] = $l; continue; }
            q('INSERT INTO pays(member_id, amount, day, note, payer, src, by_id, at) VALUES(?,?,?,?,?,?,?,?)', [$mid, (int)$l[1], $l[0], '', mb_substr((string)$l[2], 0, 160), $ks[$i], $u['id'], date('c')]);
            $ak = bill_alias_key((string)$l[2]); if ($ak !== '') q('INSERT OR REPLACE INTO payer_alias(k, member_id) VALUES(?,?)', [$ak, $mid]);   // next time this account is known
            $n++; $sum += (int)$l[1];
        }
        if ($left) $_SESSION['bank'] = array_values($left); else unset($_SESSION['bank']);
        if ($n) { logit('Recorded bank payments', $n . ' payments, ' . bill_money($sum)); flash($n . ' ' . t('payments recorded', 'پرداخت ثبت شد') . ' (' . bill_money($sum) . ').'); }
        else flash(t('Nothing was ticked, so nothing was recorded.', 'چیزی علامت نخورده بود، پس چیزی ثبت نشد.'), 'bad');
        go(url('pays', $left ? ['v' => 'match'] : []));
    }
    $m = $members[(int)post('id')] ?? null;
    if ($m && in_array($do, ['note', 'ndone', 'nrefund', 'nno'], true)) {
        if ($do === 'note') {
            $kind = in_array(post('kind'), ['enq', 'refund', 'note'], true) ? post('kind') : 'note'; $body = post('body', 600); $amt = $kind === 'refund' ? bill_cents(post('amount', 10)) : 0;
            if ($body === '' || ($kind === 'refund' && ($amt < 100 || $amt > 2000000))) flash(t('Please write what was asked, and for a refund also the amount.', 'لطفاً بنویسید چه خواسته شد، و برای بازپرداخت مبلغ را هم بنویسید.'), 'bad');
            else { q('INSERT INTO member_notes(member_id, kind, body, amount, status, by_id, at) VALUES(?,?,?,?,?,?,?)', [$m['id'], $kind, $body, $amt, $kind === 'note' ? 'done' : 'open', $u['id'], date('c')]); logit('Added to a family record', $m['name'] . ' ' . $kind); flash(t('Saved in the family record.', 'در سابقه خانواده ذخیره شد.')); }
        } else {
            $n = one("SELECT * FROM member_notes WHERE id=? AND member_id=? AND status='open'", [(int)post('note'), $m['id']]);
            if ($n && $do === 'nrefund' && $n['kind'] === 'refund') {   // the refund is money going back, so it is kept as a minus payment
                q('INSERT INTO pays(member_id, amount, day, note, payer, src, by_id, at) VALUES(?,?,?,?,?,?,?,?)', [$m['id'], -(int)$n['amount'], date('Y-m-d'), 'Refund', '', '', $u['id'], date('c')]);
                q("UPDATE member_notes SET status='paid', done_at=? WHERE id=?", [date('c'), $n['id']]); logit('Recorded a refund', $m['name'] . ' ' . bill_money((int)$n['amount'])); flash(t('The refund was recorded.', 'بازپرداخت ثبت شد.'));
            } elseif ($n) { q('UPDATE member_notes SET status=?, done_at=? WHERE id=?', [$do === 'nno' ? 'no' : 'done', date('c'), $n['id']]); flash(t('Saved.', 'ذخیره شد.')); }
        }
        go(url('pays', ['v' => 'rec', 'id' => (int)$m['id']]));
    }
    if ($m && bill_cls($m) && in_array($do, ['cstop', 'cstart'], true)) {
        if ($do === 'cstop') { q("UPDATE members SET bill_from='' WHERE id=?", [$m['id']]); logit('Stopped class billing', $m['name']); flash(t('Class billing was stopped. No new invoices will be made. The old invoices and payments stay.', 'صورت‌حساب کلاس متوقف شد. صورت‌حساب نو ساخته نمی‌شود. صورت‌حساب‌ها و پرداخت‌های قبلی می‌مانند.')); }
        else { q('UPDATE members SET bill_from=? WHERE id=?', [date('Y-m-') . sprintf('%02d', min(28, (int)date('j'))), $m['id']]); logit('Started class billing again', $m['name']); flash(t('Class billing was started again from today.', 'صورت‌حساب کلاس از امروز دوباره شروع شد.')); }
    } elseif ($m && $do === 'plan' && !bill_cls($m)) {
        $pl = in_array(post('plan'), ['30', '40', '50'], true) ? (int)post('plan') : 0; $fr = in_array(post('freq'), ['w', 'h', 'y'], true) ? post('freq') : 'w';
        $from = post('from', 10); $has = (int)val('SELECT COUNT(*) FROM invoices WHERE member_id=?', [$m['id']]);
        if (!$has) { if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !strtotime($from) || $from > date('Y-m-d') || $from < '2026-01-01') $from = date('Y-m-d'); }
        else { $from = (string)$m['bill_from']; $cur = one('SELECT * FROM invoices WHERE member_id=? ORDER BY p_from DESC LIMIT 1', [$m['id']]); if ($cur && $cur['p_to'] >= date('Y-m-d') && ((int)$cur['plan'] !== $pl || $cur['freq'] !== $fr)) q('DELETE FROM invoices WHERE id=?', [$cur['id']]); }  // the invoice of the current period is made again with the new plan
        q('UPDATE members SET plan=?, freq=?, bill_from=? WHERE id=?', [$pl, $fr, $from, $m['id']]);
        logit('Set a member plan', $m['name'] . ' $' . $pl . ' ' . $fr); flash(t('The plan was saved.', 'پلان ذخیره شد.'));
    } elseif ($m && $do === 'add') {
        $amt = bill_cents(post('amount', 10)); $day = post('day', 10);
        $okd = preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) && strtotime($day) && $day <= date('Y-m-d') && $day >= '2026-01-01';
        if ($amt < 100 || $amt > 2000000 || !$okd) flash(t('Please check the amount and the date. The date cannot be in the future.', 'لطفاً مبلغ و تاریخ را بررسی کنید. تاریخ نمی‌تواند در آینده باشد.'), 'bad');
        else { q('INSERT INTO pays(member_id, amount, day, note, payer, src, by_id, at) VALUES(?,?,?,?,?,?,?,?)', [$m['id'], $amt, $day, post('note', 80), '', '', $u['id'], date('c')]); logit('Recorded a payment', $m['name'] . ' ' . bill_money($amt) . ' ' . $day); flash(t('Payment recorded.', 'پرداخت ثبت شد.')); }
    } elseif ($m && $do === 'undo') {
        $py = one('SELECT * FROM pays WHERE id=? AND member_id=?', [(int)post('pay'), $m['id']]);
        if ($py) { q('DELETE FROM pays WHERE id=?', [$py['id']]); logit('Removed a payment', $m['name'] . ' ' . bill_money((int)$py['amount']) . ' ' . $py['day']); flash(t('The payment was removed.', 'پرداخت حذف شد.')); }
    } elseif ($m && $do === 'mail') {
        $f = $m['plang'] === 'fa'; $sent = bill_mail((string)$m['email'], bill_cls($m) ? ($f ? 'صورت‌حساب فیس کلاس‌های مکتب الزهرا (' . bill_ref((int)$m['id']) . ')' : 'Your class fees invoice from Maktab Alzahra (' . bill_ref((int)$m['id']) . ')') : ($f ? 'صورت‌حساب عضویت مکتب وان (' . bill_ref((int)$m['id']) . ')' : 'Your Maktab ONE membership invoice (' . bill_ref((int)$m['id']) . ')'), bill_msg($pdo, $m, $f));
        if ($sent) logit('Emailed an invoice link', $m['name']);
        flash($sent ? t('The invoice was emailed to the member.', 'صورت‌حساب به ایمیل عضو فرستاده شد.') : t('The email could not be sent.', 'ایمیل فرستاده نشد.'), $sent ? 'ok' : 'bad');
    }
    go($back . ($m ? '#m' . (int)$m['id'] : ''));
}

/* ---------- the numbers ---------- */
$state = []; $owing = 0; $nlate = 0; $cnt = ['late' => 0, 'due' => 0, 'ok' => 0, 'noplan' => 0]; $ncls = 0;
foreach ($members as $id => $m) {
    if (!preg_match('/^[a-f0-9]{24}$/', (string)$m['tok'])) { $m['tok'] = bill_tok($pdo, $m); $members[$id]['tok'] = $m['tok']; }
    if (bill_cls($m)) { $members[$id] = $m = bill_cls_refresh($pdo, $m); $ncls++; }
    bill_sync($pdo, $m); $s = bill_state($pdo, $id);
    $s['st'] = !bill_has($m) && !$s['inv'] ? 'noplan' : ($s['overdue'] > 0 ? 'late' : ($s['balance'] > 0 ? 'due' : 'ok'));
    $state[$id] = $s; $cnt[$s['st']]++; if ($s['balance'] > 0) $owing += $s['balance'];
}
$month = (int)val('SELECT COALESCE(SUM(amount),0) FROM pays WHERE day LIKE ?', [date('Y-m') . '%']);
$nav = '<p class="pp-ptabs pp-noprint"><a class="' . ($view !== 'match' ? 'cur' : '') . '" href="' . url('pays') . '">' . t('Members and invoices', 'اعضا و صورت‌حساب‌ها') . '</a><a class="' . ($view === 'match' ? 'cur' : '') . '" href="' . url('pays', ['v' => 'match']) . '">' . t('Match bank payments', 'تطبیق پرداخت‌های بانک') . '</a></p>';
$b = '<div class="pp-head"><h1>' . t('Payments', 'پرداخت‌ها') . '</h1><p class="pp-mut">' . t('Every member has one reference (for example M-1024) and gets an invoice for each week, 6 months or year of their plan. Classes-only families get an invoice each month, $100 for each student. Paste the bank statement under “Match bank payments” and the portal finds whose payment each line is. Only admins can see this page.', 'هر عضو یک شماره مرجع دارد (مثلاً M-1024) و برای هر هفته، شش ماه یا سال پلان خود صورت‌حساب می‌گیرد. خانواده‌های «فقط کلاس‌ها» هر ماه صورت‌حساب می‌گیرند، ۱۰۰ دالر برای هر شاگرد. صورت‌حساب بانک را در «تطبیق پرداخت‌های بانک» جای‌گذاری کنید تا پورتال پیدا کند هر پرداخت از کیست. تنها مدیران این صفحه را می‌بینند.') . '</p></div>'
    . '<div class="pp-stats pp-pays3"><div class="aP"><b dir="ltr">' . bill_money($month) . '</b><span>' . t('received this month', 'دریافت این ماه') . '</span></div><div class="aL"><b dir="ltr">' . bill_money($owing) . '</b><span>' . t('to be paid now', 'قابل پرداخت حالا') . '</span></div><div class="aA"><b>' . $cnt['late'] . '</b><span>' . t('members overdue', 'عضو با تأخیر') . '</span></div></div>' . $nav;

/* ---------- one family: the whole record ---------- */
if ($view === 'rec') {
    $id = (int)($_GET['id'] ?? 0); $m = $members[$id] ?? null;
    if (!$m) { flash(t('That member was not found.', 'این عضو پیدا نشد.'), 'bad'); go(url('pays')); }
    $s = $state[$id]; $notes = all('SELECT n.*, u.name AS who FROM member_notes n LEFT JOIN users u ON u.id=n.by_id WHERE n.member_id=? ORDER BY n.id', [$id]);
    $ev = [];   // [sort key, date, icon class, title, detail, right side]
    $ev[] = [(string)$m['created'], substr((string)$m['created'], 0, 10), 'j', bill_cls($m) ? t('Class billing started (classes only)', 'صورت‌حساب کلاس شروع شد (فقط کلاس‌ها)') : t('Joined Maktab ONE', 'عضو مکتب وان شد'), h(bill_plan_text((int)$m['plan'], (string)$m['freq'], lang() === 'fa')), ''];
    $IST = ['paid' => ['aP', t('Paid', 'پرداخت شده')], 'part' => ['aL', t('Part paid', 'قسمتی پرداخت شده')], 'due' => ['aL', t('To pay', 'قابل پرداخت')], 'late' => ['aA', t('Overdue', 'تأخیر شده')]];
    foreach ($s['inv'] as $i) $ev[] = [$i['p_from'] . 'T00:00:01', (string)$i['p_from'], 'i', t('Invoice', 'صورت‌حساب') . ' <span dir="ltr">' . bill_no((int)$i['id']) . '</span>', h(bill_plan_text((int)$i['plan'], (string)$i['freq'], lang() === 'fa')) . ' · ' . h(nice_date((string)$i['p_from'])) . ' ' . t('to', 'تا') . ' ' . h(nice_date((string)$i['p_to'])), '<b dir="ltr">' . bill_money((int)$i['amount']) . '</b><span class="pp-chip ' . $IST[$i['st']][0] . '">' . $IST[$i['st']][1] . '</span>'];
    foreach ($s['pays'] as $py) { $neg = (int)$py['amount'] < 0;
        $ev[] = [$py['day'] . 'T12:00:00' . $py['id'], (string)$py['day'], $neg ? 'r' : 'p', $neg ? t('Refund paid', 'بازپرداخت انجام شد') : t('Payment received', 'پرداخت دریافت شد'), ((string)$py['payer'] !== '' ? '<code dir="ltr">' . h($py['payer']) . '</code>' : t('Recorded by hand', 'ثبت دستی')) . ' · <a class="pp-link" href="' . url('receipt', ['id' => (int)$py['id']]) . '">' . ($neg ? t('Refund record', 'سند بازپرداخت') : t('Receipt', 'رسید')) . ' R-' . str_pad((string)$py['id'], 5, '0', STR_PAD_LEFT) . '</a>', '<b dir="ltr">' . bill_money((int)$py['amount']) . '</b>']; }
    $NK = ['enq' => t('Parent enquiry', 'پرسش والدین'), 'refund' => t('Refund request', 'درخواست بازپرداخت'), 'note' => t('Note', 'یادداشت')];
    $NS = ['open' => ['aL', t('Open', 'باز')], 'done' => ['aP', t('Answered', 'جواب داده شد')], 'paid' => ['aP', t('Refunded', 'بازپرداخت شد')], 'no' => ['aE', t('Declined', 'رد شد')]];
    foreach ($notes as $n) {
        $btn = fn(string $do, string $lab, string $sure = '') => '<form method="post" action="' . url('pays') . '">' . csrf() . '<input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="note" value="' . (int)$n['id'] . '"><button class="pp-link"' . ($sure !== '' ? ' data-sure="' . $sure . '"' : '') . '>' . $lab . '</button></form>';
        $act = $n['status'] !== 'open' ? '' : '<div class="pp-rec-a pp-noprint">' . ($n['kind'] === 'refund' ? $btn('nrefund', t('Refund was paid', 'بازپرداخت انجام شد'), t('Record that this refund was paid back to the family?', 'ثبت شود که این بازپرداخت به خانواده داده شد؟')) . $btn('nno', t('Decline', 'رد کردن')) : $btn('ndone', t('Mark as answered', 'جواب داده شد'))) . '</div>';
        $ev[] = [(string)$n['at'], substr((string)$n['at'], 0, 10), $n['kind'] === 'refund' ? 'r' : 'q', $NK[$n['kind']] ?? '', nl2br(h($n['body'])) . ((string)$n['who'] !== '' ? ' <small>· ' . h($n['who']) . '</small>' : '') . $act, ($n['kind'] === 'refund' ? '<b dir="ltr">' . bill_money((int)$n['amount']) . '</b>' : '') . ($n['kind'] !== 'note' ? '<span class="pp-chip ' . $NS[$n['status']][0] . '">' . $NS[$n['status']][1] . '</span>' : '')];
    }
    usort($ev, fn($x, $y) => strcmp($y[0], $x[0]));
    $tl = ''; foreach ($ev as $e) $tl .= '<li class="k' . $e[2] . '"><i></i><div><b>' . $e[3] . '</b><span>' . h(nice_date($e[1])) . '</span><p>' . $e[4] . '</p></div><div class="pp-rec-r">' . $e[5] . '</div></li>';
    $w = $wa((string)$m['mobile']); $tel = preg_replace('/[^0-9+]/', '', (string)$m['mobile']);
    $b = '<p class="pp-noprint pp-payb"><a class="pp-link" href="' . url('pays') . '#m' . $id . '">' . t('Back to payments', 'بازگشت به پرداخت‌ها') . '</a> <button type="button" class="btn b2" data-print>' . ico('file') . ' ' . t('Print or save as PDF', 'چاپ یا ذخیره PDF') . '</button> <a class="btn b2" target="_blank" rel="noopener" href="' . h(bill_link($pdo, $m, lang())) . '">' . t('Open invoice', 'باز کردن صورت‌حساب') . '</a></p>'
        . '<div class="pp-card pp-rec"><h1>' . h($m['name']) . ' <span class="pp-chip aL" dir="ltr">' . bill_ref($id) . '</span>' . (bill_cls($m) ? ' <span class="pp-chip aA">' . t('Classes only', 'فقط کلاس‌ها') . '</span>' : '') . '</h1>'
        . '<p class="pp-mut"><a class="pp-link" dir="ltr" href="tel:' . h($tel) . '">' . h($m['mobile']) . '</a>' . ((string)$m['email'] !== '' ? ' · <span dir="ltr">' . h($m['email']) . '</span>' : '') . ' · ' . h($m['suburb']) . (bill_has($m) ? ' · ' . t('Plan:', 'پلان:') . ' <b dir="ltr">' . bill_money(bill_amount((int)$m['plan'], (string)$m['freq'])) . '</b> ' . ($EV[(string)$m['freq']] ?? '') : '') . '</p>'
        . '<div class="pp-stats pp-pays3"><div class="aE"><b dir="ltr">' . bill_money($s['billed']) . '</b><span>' . t('invoiced', 'صورت‌حساب شده') . '</span></div><div class="aP"><b dir="ltr">' . bill_money($s['paid']) . '</b><span>' . t('paid', 'پرداخت شده') . '</span></div><div class="' . ($s['overdue'] > 0 ? 'aA' : ($s['balance'] > 0 ? 'aL' : 'aP')) . '"><b dir="ltr">' . bill_money(abs($s['balance'])) . '</b><span>' . ($s['balance'] < 0 ? t('in credit', 'اضافه پرداخت') : ($s['overdue'] > 0 ? t('to pay, part overdue', 'قابل پرداخت، با تأخیر') : t('to pay now', 'قابل پرداخت حالا'))) . '</span></div></div>'
        . '<h2>' . t('Everything on record', 'تمام سوابق') . '</h2><ul class="pp-rec-l">' . $tl . '</ul></div>'
        . '<div class="pp-card pp-noprint"><h2>' . t('Add to this record', 'افزودن به این سابقه') . '</h2><p class="pp-mut sm">' . t('Write down every question from the parent and every refund request, so the answer is always here.', 'هر پرسش والدین و هر درخواست بازپرداخت را بنویسید تا جواب همیشه اینجا باشد.') . '</p>'
        . '<form method="post" action="' . url('pays') . '" class="pp-payf">' . csrf() . '<input type="hidden" name="do" value="note"><input type="hidden" name="id" value="' . $id . '">'
        . '<label>' . t('What is it?', 'چه است؟') . '<select name="kind"><option value="enq">' . $NK['enq'] . '</option><option value="refund">' . $NK['refund'] . '</option><option value="note">' . $NK['note'] . '</option></select></label>'
        . '<label>' . t('Refund amount ($), if any', 'مبلغ بازپرداخت (دالر)، اگر هست') . '<input name="amount" inputmode="decimal" dir="ltr"></label>'
        . '<label style="flex:1 1 100%">' . t('What was asked or agreed', 'چه خواسته یا توافق شد') . '<textarea name="body" rows="3" maxlength="600" required></textarea></label><button class="btn b1">' . t('Save in the record', 'ذخیره در سابقه') . '</button></form></div>';
    page(t('Family record', 'سابقه خانواده') . ' ' . bill_ref($id), $b, 'pays');
}

/* ---------- match bank payments ---------- */
if ($view === 'match') {
    $lines = (array)($_SESSION['bank'] ?? []);
    if (!$lines) {
        $b .= '<div class="pp-card"><h2>' . t('1. Paste the bank statement', '۱. صورت‌حساب بانک را جای‌گذاری کنید') . '</h2><p class="pp-mut">' . t('Open the Maktab account in internet banking, copy the lines of money received (or download the CSV file) and put them here. Money going out is ignored. Nothing is recorded until you check it in the next step.', 'حساب مکتب را در بانکداری انترنتی باز کنید، خط‌های پول دریافت شده را کپی کنید (یا فایل CSV را دانلود کنید) و اینجا بگذارید. پول خارج شده نادیده گرفته می‌شود. تا در قدم بعد بررسی نکنید چیزی ثبت نمی‌شود.') . '</p>'
            . '<form method="post" action="' . url('pays', ['v' => 'match']) . '" enctype="multipart/form-data">' . csrf() . '<input type="hidden" name="do" value="parse">'
            . '<label>' . t('Lines from the bank', 'خط‌های بانک') . '<textarea name="lines" rows="8" dir="ltr" class="pp-bank" placeholder="18/12/2026  Direct Credit 141000 A HUSSAINI M-1003  30.00&#10;18/12/2026  Fast Transfer From ZAHRA R  MAKTAB ONE M1007  130.00"></textarea></label>'
            . '<label>' . t('or choose the CSV file from the bank', 'یا فایل CSV بانک را انتخاب کنید') . '<input type="file" name="csv" accept=".csv,.txt,text/csv,text/plain"></label>'
            . '<button class="btn b1">' . t('Find the payments', 'پیدا کردن پرداخت‌ها') . '</button></form></div>';
        page(t('Payments', 'پرداخت‌ها'), $b, 'pays');
    }
    $ks = $keys($lines); $rows = ''; $ready = 0; $open = 0;
    $WHY = ['ref' => ['aP', t('Reference found', 'شماره مرجع پیدا شد')], 'alias' => ['aP', t('Paid from this account before', 'قبلاً از همین حساب پرداخت شده')], 'name' => ['aL', t('Name looks similar, please check', 'نام مشابه است، بررسی کنید')], '' => ['aA', t('No match, choose the member', 'پیدا نشد، عضو را انتخاب کنید')]];
    foreach ($lines as $i => $l) {
        $dup = (bool)val('SELECT COUNT(*) FROM pays WHERE src=?', [$ks[$i]]);
        [$gid, $why] = $dup ? [0, ''] : bill_guess($pdo, (string)$l[2], $members);
        $sure = in_array($why, ['ref', 'alias'], true); if ($sure) $ready++; if (!$dup) $open++;
        $sel = '<select name="who[' . $i . ']"' . ($dup ? ' disabled' : '') . ' aria-label="' . t('Member', 'عضو') . '"><option value="0">' . t('Choose the member', 'عضو را انتخاب کنید') . '</option>';
        foreach ($members as $id => $m) $sel .= '<option value="' . $id . '"' . ($id === $gid ? ' selected' : '') . '>' . h($m['name']) . ' · ' . bill_ref($id) . (bill_cls($m) ? ' · ' . t('Classes only', 'فقط کلاس‌ها') : '') . (bill_has($m) ? ' · ' . bill_money(bill_amount((int)$m['plan'], (string)$m['freq'])) : '') . '</option>';
        $sel .= '</select>';
        $rows .= '<li class="' . ($dup ? 'dup' : ($sure ? 'sure' : ($why === 'name' ? 'maybe' : 'none'))) . '"><label class="pp-mt-ck"><input type="checkbox" name="ok[' . $i . ']" value="1"' . ($sure ? ' checked' : '') . ($dup ? ' disabled' : '') . '><span class="sr">' . t('Record this payment', 'ثبت این پرداخت') . '</span></label>'
            . '<div class="pp-mt-l"><b dir="ltr">' . bill_money((int)$l[1]) . '</b><span>' . h(nice_date((string)$l[0])) . '</span><code dir="ltr">' . h((string)$l[2]) . '</code></div>'
            . '<div class="pp-mt-w">' . ($dup ? '<span class="pp-chip aE">' . t('Already recorded', 'قبلاً ثبت شده') . '</span>' : '<span class="pp-chip ' . $WHY[$why][0] . '">' . $WHY[$why][1] . '</span>' . $sel) . '</div></li>';
    }
    $b .= '<div class="pp-card"><h2>' . t('2. Check and record', '۲. بررسی و ثبت') . '</h2><p class="pp-mut">' . count($lines) . ' ' . t('payments from the bank.', 'پرداخت از بانک.') . ' <b>' . $ready . '</b> ' . t('were matched and are already ticked. For the others, choose the member and tick the box. The portal remembers the account, so next time it is matched by itself.', 'تطبیق شده و علامت خورده‌اند. برای بقیه، عضو را انتخاب کنید و خانه را علامت بزنید. پورتال حساب را به خاطر می‌سپارد تا دفعه بعد خودش تطبیق شود.') . '</p>'
        . '<form method="post" action="' . url('pays', ['v' => 'match']) . '">' . csrf() . '<input type="hidden" name="do" value="apply"><ul class="pp-mt">' . $rows . '</ul>'
        . '<div class="pp-mt-b">' . ($open ? '<button class="btn b1">' . t('Record the ticked payments', 'ثبت پرداخت‌های علامت خورده') . '</button>' : '') . '</div></form>'
        . '<form method="post" action="' . url('pays', ['v' => 'match']) . '" style="margin-top:10px">' . csrf() . '<input type="hidden" name="do" value="clear"><button class="pp-link pp-asl">' . t('Clear this list and paste again', 'پاک کردن این لست و جای‌گذاری دوباره') . '</button></form></div>';
    page(t('Payments', 'پرداخت‌ها'), $b, 'pays');
}

/* ---------- members and invoices ---------- */
$find = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60); $flt = in_array($_GET['f'] ?? '', ['late', 'due', 'ok', 'noplan', 'cls'], true) ? (string)$_GET['f'] : '';
$num = preg_match('/^m?\s*-?\s*(\d{4,})$/i', $find, $mm) ? (int)$mm[1] - 1000 : 0;
$keep = '<input type="hidden" name="q" value="' . h($find) . '"><input type="hidden" name="f" value="' . h($flt) . '">';
$cards = []; $shown = 0; $open = []; foreach (all("SELECT member_id, COUNT(*) n FROM member_notes WHERE status='open' GROUP BY member_id") as $r) $open[(int)$r['member_id']] = (int)$r['n'];
foreach ($members as $id => $m) {
    if ($find !== '' && $id !== $num && mb_stripos($m['name'] . ' ' . $m['mobile'], $find) === false) continue;
    $shown++; $s = $state[$id]; $cl = bill_cls($m); if ($flt !== '' && ($flt === 'cls' ? !$cl : $s['st'] !== $flt)) continue;
    $has = bill_has($m); $stopped = $cl && (string)$m['bill_from'] === ''; $f = $m['plang'] === 'fa'; $w = $wa((string)$m['mobile']);
    $chip = ['late' => '<span class="pp-chip aA">' . t('Overdue', 'تأخیر شده') . ' <i dir="ltr">' . bill_money($s['overdue']) . '</i></span>', 'due' => '<span class="pp-chip aL">' . t('To pay', 'قابل پرداخت') . ' <i dir="ltr">' . bill_money($s['balance']) . '</i></span>', 'ok' => '<span class="pp-chip aP">' . ($s['balance'] < 0 ? t('In credit', 'اضافه پرداخت') . ' <i dir="ltr">' . bill_money(-$s['balance']) . '</i>' : t('Paid up', 'پرداخت کامل')) . '</span>', 'noplan' => '<span class="pp-chip aE">' . ($cl ? t('No active students', 'شاگرد فعال ندارد') : t('Plan not set', 'پلان تعیین نشده')) . '</span>'][$s['st']];
    if ($cl) $chip = '<span class="pp-chip aA">' . t('Classes only', 'فقط کلاس‌ها') . '</span> ' . $chip . ($stopped ? ' <span class="pp-chip aE">' . t('Billing stopped', 'صورت‌حساب متوقف') . '</span>' : '');
    $opt = fn($cur, $v, string $lab) => '<option value="' . $v . '"' . ((string)$cur === (string)$v ? ' selected' : '') . '>' . $lab . '</option>';
    $list = '';
    foreach (array_slice($s['pays'], 0, 5) as $py) $list .= '<li><b dir="ltr">' . bill_money((int)$py['amount']) . '</b> <span>' . ((int)$py['amount'] < 0 ? t('Refund', 'بازپرداخت') . ' · ' : '') . h(nice_date((string)$py['day'])) . ((string)$py['payer'] !== '' ? ' · <code dir="ltr">' . h($py['payer']) . '</code>' : ((string)$py['note'] !== '' ? ' · ' . h($py['note']) : '')) . '</span> <a class="pp-link" href="' . url('receipt', ['id' => (int)$py['id']]) . '">' . t('Receipt', 'رسید') . '</a>'
        . '<form method="post" action="' . url('pays') . '">' . csrf() . $keep . '<input type="hidden" name="do" value="undo"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="pay" value="' . (int)$py['id'] . '"><button class="pp-payx" data-sure="' . t('Remove this payment?', 'این پرداخت حذف شود؟') . '" aria-label="' . t('Remove', 'حذف') . '">×</button></form></li>';
    $cards[] = '<div class="pp-card pp-pay" id="m' . $id . '"><h2>' . h($m['name']) . ' <span class="pp-chip aL" dir="ltr">' . bill_ref($id) . '</span> ' . $chip . ($m['status'] !== 'ok' ? ' <span class="pp-chip aE">' . t('Waiting for approval', 'در انتظار تأیید') . '</span>' : '') . '</h2>'
        . '<p class="pp-mut sm">' . ($has ? t('Plan:', 'پلان:') . ' <b dir="ltr">' . bill_money(bill_amount((int)$m['plan'], (string)$m['freq'])) . '</b> ' . $EV[(string)$m['freq']] . ' (' . h($cl ? ((int)$m['plan'] === 1 ? t('1 student', 'یک شاگرد') : (int)$m['plan'] . ' ' . t('students', 'شاگرد')) . ' × $' . BILL_CLASS : bill_plan_text((int)$m['plan'], '', lang() === 'fa')) . ') · ' : '') . t('Invoiced:', 'صورت‌حساب شده:') . ' <b dir="ltr">' . bill_money($s['billed']) . '</b> · ' . t('Paid:', 'پرداخت شده:') . ' <b dir="ltr">' . bill_money($s['paid']) . '</b>' . ($s['since'] !== '' ? ' · ' . t('Overdue since', 'تأخیر از') . ' <b>' . h(nice_date($s['since'])) . '</b>' : '') . '</p>'
        . '<p class="pp-payb"><a class="btn b1" href="' . url('pays', ['v' => 'rec', 'id' => $id]) . '">' . t('Family record', 'سابقه خانواده') . ($open[$id] ?? 0 ? ' (' . $open[$id] . ')' : '') . '</a>' . ($has || $s['inv'] ? '<a class="btn b2" target="_blank" rel="noopener" href="' . h(bill_link($pdo, $m, lang())) . '">' . t('Open invoice', 'باز کردن صورت‌حساب') . '</a>'
            . ($w !== '' ? '<a class="btn b2" target="_blank" rel="noopener" href="https://wa.me/' . h($w) . '?text=' . rawurlencode(bill_msg($pdo, $m, $f)) . '">' . t('Send on WhatsApp', 'فرستادن در واتساپ') . '</a>' : '')
            . ((string)$m['email'] !== '' ? '<form method="post" action="' . url('pays') . '" style="margin:0">' . csrf() . $keep . '<input type="hidden" name="do" value="mail"><input type="hidden" name="id" value="' . $id . '"><button class="btn b2">' . t('Email invoice', 'ایمیل صورت‌حساب') . '</button></form>' : '') : '') . '</p>'
        . ($list !== '' ? '<ul class="pp-payl">' . $list . '</ul>' . (count($s['pays']) > 5 ? '<p class="pp-mut sm">' . t('Showing the newest 5 of', 'تازه‌ترین ۵ مورد از') . ' ' . count($s['pays']) . '</p>' : '') : '')
        . ($cl ? '<p class="pp-mut sm">' . t('The amount follows the number of active students in this family. A change counts from the next invoice.', 'مبلغ از روی تعداد شاگردان فعال این خانواده است. تغییر از صورت‌حساب بعدی حساب می‌شود.') . '</p><form method="post" action="' . url('pays') . '" class="pp-noprint" style="margin:0 0 10px">' . csrf() . $keep . '<input type="hidden" name="do" value="' . ($stopped ? 'cstart' : 'cstop') . '"><input type="hidden" name="id" value="' . $id . '"><button class="pp-link' . ($stopped ? '' : ' bad') . '"' . ($stopped ? '' : ' data-sure="' . t('Stop class billing for this family? No new invoices will be made.', 'صورت‌حساب کلاس این خانواده متوقف شود؟ صورت‌حساب نو ساخته نمی‌شود.') . '"') . '>' . ($stopped ? t('Start class billing again', 'شروع دوباره صورت‌حساب کلاس') : t('Stop class billing', 'توقف صورت‌حساب کلاس')) . '</button></form>' : '<details class="pp-more"' . (!$has ? ' open' : '') . '><summary class="pp-link">' . ($has ? t('Change plan', 'تغییر پلان') : t('Set the plan to start invoices', 'برای شروع صورت‌حساب، پلان را تعیین کنید')) . '</summary><form method="post" action="' . url('pays') . '" class="pp-payf" style="margin-top:10px">' . csrf() . $keep . '<input type="hidden" name="do" value="plan"><input type="hidden" name="id" value="' . $id . '">'
            . '<label>' . t('Children', 'فرزندان') . '<select name="plan">' . $opt($m['plan'], 0, t('Not set', 'تعیین نشده')) . $opt($m['plan'], 30, t('1 child', 'یک فرزند') . ' · $30') . $opt($m['plan'], 40, t('2 children', 'دو فرزند') . ' · $40') . $opt($m['plan'], 50, t('3 children', 'سه فرزند') . ' · $50') . '</select></label>'
            . '<label>' . t('Pays', 'پرداخت') . '<select name="freq">' . $opt($m['freq'], 'w', t('Weekly', 'هفته‌وار')) . $opt($m['freq'], 'h', t('6 months', 'شش‌ماهه')) . $opt($m['freq'], 'y', t('Yearly', 'سالانه')) . '</select></label>'
            . (!$s['inv'] ? '<label>' . t('Invoices start on', 'شروع صورت‌حساب از') . '<input type="date" name="from" max="' . date('Y-m-d') . '" value="' . date('Y-m-d') . '"></label>' : '') . '<button class="btn b2">' . t('Save plan', 'ذخیره پلان') . '</button></form></details>')
        . '<details class="pp-more"><summary class="pp-link">' . t('Record a payment by hand', 'ثبت دستی پرداخت') . '</summary><form method="post" action="' . url('pays') . '" class="pp-payf" style="margin-top:10px">' . csrf() . $keep . '<input type="hidden" name="do" value="add"><input type="hidden" name="id" value="' . $id . '">'
            . '<label>' . t('Amount ($)', 'مبلغ (دالر)') . '<input name="amount" inputmode="decimal" required dir="ltr" value="' . ($has ? bill_amount((int)$m['plan'], (string)$m['freq']) / 100 : '') . '"></label><label>' . t('Date in the bank', 'تاریخ در بانک') . '<input type="date" name="day" required max="' . date('Y-m-d') . '" value="' . date('Y-m-d') . '"></label><button class="btn b2">' . t('Record payment', 'ثبت پرداخت') . '</button></form></details></div>';
}
$tab = fn(string $f, string $lab, int $n) => '<a class="pp-chip ' . ($flt === $f ? 'aP' : 'aE') . '" href="' . url('pays', array_filter(['f' => $f, 'q' => $find])) . '">' . $lab . ' (' . $n . ')</a>';
$b .= '<div class="pp-card"><p class="pp-payt">' . $tab('', t('All', 'همه'), count($members)) . ' ' . $tab('late', t('Overdue', 'تأخیر شده'), $cnt['late']) . ' ' . $tab('due', t('To pay', 'قابل پرداخت'), $cnt['due']) . ' ' . $tab('ok', t('Paid up', 'پرداخت کامل'), $cnt['ok']) . ' ' . $tab('noplan', t('Plan not set', 'پلان تعیین نشده'), $cnt['noplan']) . ' ' . $tab('cls', t('Classes only', 'فقط کلاس‌ها'), $ncls) . '</p>'
    . '<form method="get" action="./" class="pp-find"><input type="hidden" name="p" value="pays"><input name="q" type="search" maxlength="60" value="' . h($find) . '" placeholder="' . t('Search by reference, name or mobile', 'جستجو با شماره مرجع، نام یا موبایل') . '"><button class="btn b2">' . t('Search', 'جستجو') . '</button></form></div>';
$b .= $cards ? implode('', $cards) : '<div class="pp-card"><p class="pp-mut">' . ($shown ? t('Nobody in this group.', 'کسی در این گروه نیست.') : ($find !== '' ? t('Nobody matches that search.', 'کسی با این جستجو پیدا نشد.') : t('No members yet.', 'هنوز عضوی نیست.'))) . '</p></div>';
page(t('Payments', 'پرداخت‌ها'), $b, 'pays');
