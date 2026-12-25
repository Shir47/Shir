<?php
// Maktab ONE billing, shared by the join form, the member's invoice page and the staff portal.
// Money is kept in cents. Every family has one fixed payment reference (M-1001) that is printed on every invoice,
// so a repeat bank transfer keeps the same description and each payment can be matched to the family.
declare(strict_types=1);
const BILL_PLANS = [30 => 1, 40 => 2, 50 => 3];            // weekly price in dollars => number of children
const BILL_BANK = ['name' => 'Australian Youths Alliance', 'bsb' => '065-167', 'acc' => '10581185'];
const BILL_HALF = [30 => 740, 40 => 990, 50 => 1230];       // 6 months paid at once (about 5% off 26 weeks)
const BILL_YEAR = [30 => 1400, 40 => 1870, 50 => 2340];     // a year paid at once (about 10% off 52 weeks)
const BILL_CLASS = 100;                                     // classes only (not Maktab ONE): dollars a month for each student
// A classes-only family is a row in members with kind 'classes', freq 'm' and plan = how many students are billed.
function bill_ok(int $plan, string $freq): bool { return $freq === 'm' ? $plan >= 1 && $plan <= 30 : isset(BILL_PLANS[$plan]); }
function bill_has(array $m): bool { return bill_ok((int)$m['plan'], (string)$m['freq']); }
function bill_cls(array $m): bool { return ($m['kind'] ?? '') === 'classes'; }
function bill_full(int $plan, string $freq): int {          // cents for one period at the plain weekly price
    if ($freq === 'm') return $plan * BILL_CLASS * 100;
    return $plan * 100 * ($freq === 'y' ? 52 : ($freq === 'h' ? 26 : 1));
}
function bill_amount(int $plan, string $freq): int {        // cents for one period: w = week, h = 6 months, y = year
    if ($freq === 'm') return $plan * BILL_CLASS * 100;
    if ($freq === 'y') return (BILL_YEAR[$plan] ?? $plan * 52) * 100;
    if ($freq === 'h') return (BILL_HALF[$plan] ?? $plan * 26) * 100;
    return $plan * 100;
}
function bill_ref(int $id): string { return 'M-' . (1000 + $id); }
function bill_no(int $id): string { return 'INV-' . (10000 + $id); }
function bill_money(int $c): string { return ($c < 0 ? '-' : '') . '$' . number_format(abs($c) / 100, abs($c) % 100 ? 2 : 0); }
function bill_cents(string $s): int { $s = preg_replace('/[^0-9.\-]/', '', $s) ?? ''; return is_numeric($s) ? (int)round((float)$s * 100) : 0; }
function bill_dir(): string {
    $d = getenv('PORTAL_DATA') ?: dirname(rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/')) . '/maktab-portal-data';
    if (!is_dir($d)) { @mkdir($d, 0700, true); @file_put_contents($d . '/.htaccess', "Require all denied\n"); }
    return $d;
}
function bill_pdo(): PDO {
    $pdo = new PDO('sqlite:' . bill_dir() . '/portal.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA busy_timeout=4000;');
    return $pdo;
}
function bill_schema(PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS members(id INTEGER PRIMARY KEY, name TEXT NOT NULL, mobile TEXT NOT NULL, email TEXT DEFAULT '', suburb TEXT DEFAULT '', kind TEXT NOT NULL DEFAULT 'single', kids TEXT DEFAULT '[]', plang TEXT DEFAULT 'en', via TEXT DEFAULT 'wa', vol INTEGER DEFAULT 0, seen INTEGER DEFAULT 0, created TEXT, status TEXT NOT NULL DEFAULT 'new')");
    $cols = array_column($pdo->query('PRAGMA table_info(members)')->fetchAll(), 'name');
    foreach (['plan' => 'INTEGER NOT NULL DEFAULT 0', 'freq' => "TEXT NOT NULL DEFAULT 'w'", 'tok' => "TEXT NOT NULL DEFAULT ''", 'bill_from' => "TEXT NOT NULL DEFAULT ''", 'welcomed' => "TEXT NOT NULL DEFAULT ''", 'address' => "TEXT NOT NULL DEFAULT ''", 'user_id' => 'INTEGER NOT NULL DEFAULT 0'] as $c => $def)
        if (!in_array($c, $cols, true)) $pdo->exec("ALTER TABLE members ADD COLUMN $c $def");
    $pdo->exec("CREATE TABLE IF NOT EXISTS invoices(id INTEGER PRIMARY KEY, member_id INTEGER NOT NULL, plan INTEGER NOT NULL, freq TEXT NOT NULL, amount INTEGER NOT NULL, p_from TEXT NOT NULL, p_to TEXT NOT NULL, due TEXT NOT NULL, created TEXT NOT NULL);
        CREATE INDEX IF NOT EXISTS inv_m ON invoices(member_id, p_from);
        CREATE TABLE IF NOT EXISTS pays(id INTEGER PRIMARY KEY, member_id INTEGER NOT NULL, amount INTEGER NOT NULL, day TEXT NOT NULL, note TEXT DEFAULT '', payer TEXT DEFAULT '', src TEXT DEFAULT '', by_id INTEGER, at TEXT);
        CREATE INDEX IF NOT EXISTS pays_m ON pays(member_id, day);
        CREATE TABLE IF NOT EXISTS payer_alias(k TEXT PRIMARY KEY, member_id INTEGER NOT NULL);
        CREATE TABLE IF NOT EXISTS member_notes(id INTEGER PRIMARY KEY, member_id INTEGER NOT NULL, kind TEXT NOT NULL, body TEXT NOT NULL, amount INTEGER NOT NULL DEFAULT 0, status TEXT NOT NULL DEFAULT 'open', by_id INTEGER, at TEXT, done_at TEXT DEFAULT '');
        CREATE INDEX IF NOT EXISTS mnote_m ON member_notes(member_id)");
    $pc = array_column($pdo->query('PRAGMA table_info(pays)')->fetchAll(), 'name');
    foreach (['payer', 'src'] as $c) if (!in_array($c, $pc, true)) $pdo->exec("ALTER TABLE pays ADD COLUMN $c TEXT DEFAULT ''");
}
function bill_tok(PDO $pdo, array $m): string {             // the private key in the member's invoice link
    if (preg_match('/^[a-f0-9]{24}$/', (string)($m['tok'] ?? ''))) return (string)$m['tok'];
    $t = bin2hex(random_bytes(12));
    $pdo->prepare('UPDATE members SET tok=? WHERE id=?')->execute([$t, $m['id']]);
    return $t;
}
function bill_link(PDO $pdo, array $m, string $lang = ''): string {
    $host = (string)($_SERVER['HTTP_HOST'] ?? 'maktabalzahra.org.au');
    $https = (($_SERVER['HTTPS'] ?? '') && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https' || !preg_match('/^(127\.|localhost)/', $host);
    return ($https ? 'https://' : 'http://') . $host . '/portal/bill.php?k=' . bill_tok($pdo, $m) . ($lang !== '' ? '&lang=' . $lang : '');
}
// make the invoices that are due up to today (weekly, 6 months, yearly, or monthly for classes only, from the member's billing start)
function bill_sync(PDO $pdo, array $m): void {
    if (bill_cls($m)) $m = bill_cls_refresh($pdo, $m);
    $plan = (int)$m['plan']; $freq = (string)$m['freq'];
    if (!bill_ok($plan, $freq) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$m['bill_from'])) return;
    $s = $pdo->prepare('SELECT p_to FROM invoices WHERE member_id=? ORDER BY p_from DESC LIMIT 1'); $s->execute([$m['id']]); $last = $s->fetchColumn();
    $start = new DateTimeImmutable((string)$m['bill_from']);
    if ($last) $start = max($start, (new DateTimeImmutable((string)$last))->modify('+1 day'));   // billing that was stopped and started again does not fill the gap
    $today = new DateTimeImmutable(date('Y-m-d')); $ins = $pdo->prepare('INSERT INTO invoices(member_id, plan, freq, amount, p_from, p_to, due, created) VALUES(?,?,?,?,?,?,?,?)');
    for ($n = 0; $start <= $today && $n < 400; $n++) {
        $next = $start->modify($freq === 'y' ? '+1 year' : ($freq === 'h' ? '+6 months' : ($freq === 'm' ? '+1 month' : '+7 days'))); $end = $next->modify('-1 day');
        $due = min($end, $start->modify('+7 days'));
        $ins->execute([$m['id'], $plan, $freq, bill_amount($plan, $freq), $start->format('Y-m-d'), $end->format('Y-m-d'), $due->format('Y-m-d'), date('c')]);
        $start = $next;
    }
}
// a classes-only family: the amount follows the number of active students, and the name and contacts follow the family login
function bill_cls_refresh(PDO $pdo, array $m): array {
    try {
        $s = $pdo->prepare('SELECT COUNT(*) FROM students WHERE parent_id=? AND active=1'); $s->execute([(int)$m['user_id']]); $n = min(30, (int)$s->fetchColumn());
        $s = $pdo->prepare("SELECT name, login, email FROM users WHERE id=? AND role='family'"); $s->execute([(int)$m['user_id']]); $u = $s->fetch();
        if (!$u) $n = 0;
        $new = ['plan' => $n, 'name' => $u ? (string)$u['name'] : (string)$m['name'], 'mobile' => $u ? (string)$u['login'] : (string)$m['mobile'], 'email' => $u ? (string)$u['email'] : (string)$m['email']];
        if ($new['plan'] !== (int)$m['plan'] || $new['name'] !== $m['name'] || $new['mobile'] !== $m['mobile'] || $new['email'] !== (string)$m['email'])
            $pdo->prepare('UPDATE members SET plan=?, name=?, mobile=?, email=? WHERE id=?')->execute([$new['plan'], $new['name'], $new['mobile'], $new['email'], $m['id']]);
        return $new + $m;
    } catch (Throwable $e) { return $m; }
}
// invoices with what has been paid against each (oldest first), the payments, and the totals
function bill_state(PDO $pdo, int $mid): array {
    $s = $pdo->prepare('SELECT * FROM invoices WHERE member_id=? ORDER BY p_from, id'); $s->execute([$mid]); $inv = $s->fetchAll();
    $s = $pdo->prepare('SELECT * FROM pays WHERE member_id=? ORDER BY day DESC, id DESC'); $s->execute([$mid]); $pays = $s->fetchAll();
    $paid = array_sum(array_map(fn($p) => (int)$p['amount'], $pays)); $left = $paid; $billed = 0; $over = 0; $since = ''; $today = date('Y-m-d');
    foreach ($inv as &$i) {
        $a = (int)$i['amount']; $billed += $a; $got = max(0, min($a, $left)); $left -= $got; $i['paid'] = $got;
        $i['st'] = $got >= $a ? 'paid' : ($i['due'] < $today ? 'late' : ($got > 0 ? 'part' : 'due'));
        if ($i['st'] === 'late') { $over += $a - $got; if ($since === '') $since = (string)$i['due']; }
    }
    unset($i);
    return ['inv' => $inv, 'pays' => $pays, 'billed' => $billed, 'paid' => $paid, 'balance' => $billed - $paid, 'overdue' => $over, 'since' => $since];
}
function bill_plan_text(int $plan, string $freq, bool $fa): string {
    if ($freq === 'm') return $fa ? ($plan === 1 ? 'یک شاگرد' : $plan . ' شاگرد') . '، ماهانه' : ($plan === 1 ? '1 student' : $plan . ' students') . ', monthly';
    $k = BILL_PLANS[$plan] ?? 0;
    $c = $fa ? [1 => 'یک فرزند', 2 => 'دو فرزند', 3 => 'سه فرزند'][$k] ?? '' : [1 => '1 child', 2 => '2 children', 3 => '3 children'][$k] ?? '';
    $f = $fa ? ['w' => 'هفته‌وار', 'h' => 'شش‌ماهه', 'y' => 'سالانه'][$freq] ?? '' : ['w' => 'weekly', 'h' => '6 months', 'y' => 'yearly'][$freq] ?? '';
    return trim($c . ($c !== '' && $f !== '' ? ($fa ? '، ' : ', ') : '') . $f);
}
// ---- matching bank lines to members
function bill_parse_bank(string $text): array {             // => [[day, cents, description], ...] (money in only)
    $out = []; $mon = ['jan' => 1, 'feb' => 2, 'mar' => 3, 'apr' => 4, 'may' => 5, 'jun' => 6, 'jul' => 7, 'aug' => 8, 'sep' => 9, 'oct' => 10, 'nov' => 11, 'dec' => 12];
    foreach (preg_split('/\R/u', $text) ?: [] as $line) {
        $line = trim(mb_substr($line, 0, 400)); if ($line === '' || count($out) >= 300) continue;
        $day = '';
        if (preg_match('~\b(\d{1,2})[/.\-](\d{1,2})[/.\-](\d{4})\b~', $line, $d) && checkdate((int)$d[2], (int)$d[1], (int)$d[3])) { $day = sprintf('%04d-%02d-%02d', $d[3], $d[2], $d[1]); $line = str_replace($d[0], ' ', $line); }
        elseif (preg_match('~\b(\d{4})-(\d{2})-(\d{2})\b~', $line, $d) && checkdate((int)$d[2], (int)$d[3], (int)$d[1])) { $day = $d[0]; $line = str_replace($d[0], ' ', $line); }
        elseif (preg_match('~\b(\d{1,2})\s+([A-Za-z]{3})[a-z]*\.?,?\s+(\d{4})\b~', $line, $d) && isset($mon[strtolower($d[2])])) { $day = sprintf('%04d-%02d-%02d', $d[3], $mon[strtolower($d[2])], $d[1]); $line = str_replace($d[0], ' ', $line); }
        if ($day === '' || $day > date('Y-m-d')) continue;
        $cells = (str_contains($line, "\t") ? explode("\t", $line) : str_getcsv($line, ',', '"', ''));
        $amt = null; $desc = [];
        foreach ($cells as $c) {
            $c = trim((string)$c); if ($c === '') continue;
            if (preg_match('/^[+\-]?\s*\$?\s*[\d,]+\.\d{2}\s*(CR|DR)?$/i', $c)) { if ($amt === null) $amt = (stripos($c, 'DR') !== false ? -1 : 1) * bill_cents($c); continue; }
            $desc[] = $c;
        }
        $d = trim(preg_replace('/\s+/', ' ', implode(' ', $desc)) ?? '');
        if ($amt === null && preg_match('/(?<![\w.])([+\-]?)\s*\$?\s*([\d,]+\.\d{2})(?!\d)/', $d, $a)) { $amt = ($a[1] === '-' ? -1 : 1) * bill_cents($a[2]); $d = trim(preg_replace('/\s*[+\-]?\s*\$?\s*[\d,]+\.\d{2}(\s*(CR|DR))?/i', '', $d) ?? ''); }
        if ($amt === null || $amt <= 0 || $amt > 2000000) continue;
        $out[] = [$day, $amt, mb_substr($d, 0, 160)];
    }
    return $out;
}
function bill_alias_key(string $desc): string {             // the payer's words from a bank line, without numbers and bank words
    $w = preg_split('/[^A-Z]+/', strtoupper($desc), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $stop = ['DIRECT', 'CREDIT', 'TRANSFER', 'FROM', 'MAKTAB', 'ONE', 'PAYMENT', 'NETBANK', 'COMMBANK', 'APP', 'FAST', 'OSKO', 'DEPOSIT', 'PAYID', 'REF', 'WEEKLY', 'MONTHLY', 'YEARLY', 'MEMBERSHIP', 'MEMBER', 'FEE', 'FEES', 'THE', 'AND', 'FOR', 'ALZAHRA', 'INV', 'BANK', 'PTY', 'LTD'];
    $w = array_values(array_unique(array_filter($w, fn($x) => strlen($x) >= 3 && !in_array($x, $stop, true)))); sort($w);
    $k = implode(' ', $w);
    return strlen($k) >= 4 ? mb_substr($k, 0, 120) : '';
}
// => [member id or 0, 'ref' | 'alias' | 'name' | '']
function bill_guess(PDO $pdo, string $desc, array $members): array {
    if (preg_match_all('/(?<![A-Z0-9])M\s*-?\s*(\d{4,6})(?!\d)/i', $desc, $r)) foreach ($r[1] as $n) { $id = (int)$n - 1000; if (isset($members[$id])) return [$id, 'ref']; }
    if (preg_match_all('/INV\s*-?\s*(\d{5,7})(?!\d)/i', $desc, $r)) foreach ($r[1] as $n) { $s = $pdo->prepare('SELECT member_id FROM invoices WHERE id=?'); $s->execute([(int)$n - 10000]); $id = (int)$s->fetchColumn(); if ($id && isset($members[$id])) return [$id, 'ref']; }  // the invoice number works too
    $k = bill_alias_key($desc);
    if ($k !== '') { $s = $pdo->prepare('SELECT member_id FROM payer_alias WHERE k=?'); $s->execute([$k]); $id = (int)$s->fetchColumn(); if ($id && isset($members[$id])) return [$id, 'alias']; }
    $dw = array_flip(preg_split('/[^A-Z]+/', strtoupper($desc), -1, PREG_SPLIT_NO_EMPTY) ?: []); $best = 0; $bid = 0; $tie = false;
    foreach ($members as $id => $m) {
        $sc = 0; foreach (preg_split('/[^A-Z]+/', strtoupper((string)$m['name']), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $w) if (strlen($w) >= 4 && isset($dw[$w])) $sc++;
        if ($sc > $best) { $best = $sc; $bid = $id; $tie = false; } elseif ($sc === $best && $sc > 0) $tie = true;
    }
    return $best > 0 && !$tie ? [$bid, 'name'] : [0, ''];
}
// the short message that carries the member's invoice link (WhatsApp, SMS or email)
function bill_msg(PDO $pdo, array $m, bool $fa): string {
    $ref = bill_ref((int)$m['id']); $link = bill_link($pdo, $m, $fa ? 'fa' : 'en');
    $amt = bill_has($m) ? bill_money(bill_amount((int)$m['plan'], (string)$m['freq'])) : '';
    $ev = $fa ? ['w' => 'هر هفته', 'h' => 'هر شش ماه', 'y' => 'هر سال', 'm' => 'هر ماه'][(string)$m['freq']] ?? '' : ['w' => 'every week', 'h' => 'every 6 months', 'y' => 'every year', 'm' => 'every month'][(string)$m['freq']] ?? '';
    if (bill_cls($m)) return $fa
        ? "سلام " . $m['name'] . "،\n\nصورت‌حساب فیس کلاس‌های مکتب الزهرا آماده است" . ($amt !== '' ? " ($amt $ev)" : '') . ":\n$link\n\nلطفاً هنگام انتقال بانکی، همیشه شماره مرجع خود را در توضیح بنویسید: $ref\n\nمکتب الزهرا"
        : "Salaam " . $m['name'] . ",\n\nYour class fees invoice from Maktab Alzahra is ready" . ($amt !== '' ? " ($amt $ev)" : '') . ":\n$link\n\nWhen you pay by bank transfer, please always write your reference in the description: $ref\n\nMaktab Alzahra SA";
    return $fa
        ? "سلام " . $m['name'] . "،\n\nصورت‌حساب عضویت مکتب وان شما آماده است" . ($amt !== '' ? " ($amt $ev)" : '') . ":\n$link\n\nلطفاً هنگام انتقال بانکی، همیشه شماره مرجع خود را در توضیح بنویسید: $ref\n\nمکتب الزهرا"
        : "Salaam " . $m['name'] . ",\n\nYour Maktab ONE membership invoice is ready" . ($amt !== '' ? " ($amt $ev)" : '') . ":\n$link\n\nWhen you pay by bank transfer, please always write your reference in the description: $ref\n\nMaktab Alzahra SA";
}
function bill_mail(string $to, string $sub, string $txt, string $html = ''): bool {
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $from = 'info@maktabalzahra.org.au'; $body = $txt;
    $head = "From: Maktab Alzahra SA <$from>\r\nReply-To: $from\r\nMIME-Version: 1.0\r\n";
    if ($html !== '') {   // a designed email, with the plain words kept for mail apps that do not show designs
        $bd = 'mz' . bin2hex(random_bytes(8)); $head .= "Content-Type: multipart/alternative; boundary=\"$bd\"";
        $body = "--$bd\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($txt)) . "--$bd\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: base64\r\n\r\n" . chunk_split(base64_encode($html)) . "--$bd--\r\n";
    } else $head .= "Content-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    $test = getenv('CONTACT_TEST_FILE');
    return $test ? (bool)file_put_contents($test, json_encode(['to' => $to, 'subject' => $sub, 'text' => $txt, 'html' => $html], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND) : @mail($to, '=?UTF-8?B?' . base64_encode($sub) . '?=', $body, $head, '-f' . $from);
}
// the welcome a member gets when an admin approves them => [subject, plain words (also the WhatsApp message), designed email]
function bill_welcome(PDO $pdo, array $m, bool $fa): array {
    $e = fn($s): string => htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    $ref = bill_ref((int)$m['id']); $has = bill_has($m); $l = $fa ? 'fa' : 'en';
    $link = $has ? bill_link($pdo, $m, $l) : ''; $app = 'https://maktabalzahra.org.au/portal/?p=app&lang=' . $l; $wa = 'https://whatsapp.com/channel/0029Vb8WEWSCMY0P63lpM80x';
    $ev = $fa ? ['w' => 'هر هفته', 'h' => 'هر شش ماه', 'y' => 'هر سال'] : ['w' => 'every week', 'h' => 'every 6 months', 'y' => 'every year'];
    $plan = $has ? bill_money(bill_amount((int)$m['plan'], (string)$m['freq'])) . ' ' . ($ev[(string)$m['freq']] ?? '') . ' (' . bill_plan_text((int)$m['plan'], '', $fa) . ')' : '';
    $sub = $fa ? 'به مکتب الزهرا خوش آمدید. عضویت شما تأیید شد' : 'Welcome to Maktab Alzahra SA. Your membership is confirmed';
    $txt = $fa
        ? "سلام " . $m['name'] . "،\n\nعضویت شما در مکتب وان تأیید شد. به خانواده مکتب الزهرا خوش آمدید.\n\nشماره عضویت شما: $ref" . ($has ? "\nپلان شما: $plan\n\nصورت‌حساب و طریقه پرداخت:\n$link\n\nهنگام انتقال بانکی، همیشه $ref را در توضیح بنویسید." : '') . "\n\nبرنامه مکتب را بگیرید:\n$app\n\nکانال واتساپ برای اعلان‌ها:\n$wa\n\nمکتب الزهرا، ادلاید\n0494 942 280"
        : "Salaam " . $m['name'] . ",\n\nYour Maktab ONE membership is confirmed. Welcome to the Maktab Alzahra family.\n\nYour member number: $ref" . ($has ? "\nYour plan: $plan\n\nYour invoice and how to pay:\n$link\n\nWhen you pay by bank transfer, always write $ref in the description." : '') . "\n\nGet the Maktab app:\n$app\n\nWhatsApp channel for news:\n$wa\n\nMaktab Alzahra SA, Adelaide\n0494 942 280";
    $T = fn(string $en, string $dari): string => $fa ? $dari : $en; $al = $fa ? 'right' : 'left';
    $font = $fa ? "Tahoma,'Segoe UI',Arial,sans-serif" : "'Segoe UI',Helvetica,Arial,sans-serif";
    $btn = fn(string $href, string $lab, string $bg, string $fg) => '<a href="' . $e($href) . '" style="display:inline-block;background:' . $bg . ';color:' . $fg . ';font-weight:bold;font-size:16px;text-decoration:none;padding:14px 26px;border-radius:999px">' . $lab . '</a>';
    $row = fn(string $k, string $v) => '<tr><td style="padding:10px 0;border-bottom:1px solid #dfe8e4;color:#4a5d6d;font-size:14px">' . $k . '</td><td style="padding:10px 0;border-bottom:1px solid #dfe8e4;font-weight:bold;font-size:16px;text-align:' . ($fa ? 'left' : 'right') . '">' . $v . '</td></tr>';
    $html = '<!doctype html><html lang="' . $l . '" dir="' . ($fa ? 'rtl' : 'ltr') . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . $e($sub) . '</title></head>'
        . '<body style="margin:0;padding:0;background:#eef3f1"><table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#eef3f1"><tr><td align="center" style="padding:24px 12px">'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:18px;overflow:hidden;font-family:' . $font . ';color:#10263b;text-align:' . $al . '" dir="' . ($fa ? 'rtl' : 'ltr') . '">'
        . '<tr><td style="background:#0f5a33;padding:26px 28px" align="center"><img src="https://maktabalzahra.org.au/portal/icon-192.png" width="64" height="64" alt="" style="border-radius:16px;display:block;margin:0 auto 10px"><div style="color:#f3dc98;font-size:13px;letter-spacing:2px;font-weight:bold">MAKTAB ONE</div><div style="color:#ffffff;font-size:24px;font-weight:bold;line-height:1.3;margin-top:6px">' . $T('Welcome to the Maktab family', 'به خانواده مکتب خوش آمدید') . '</div></td></tr>'
        . '<tr><td style="padding:28px"><p style="margin:0 0 12px;font-size:17px;line-height:1.6">' . $T('Salaam', 'سلام') . ' <b>' . $e($m['name']) . '</b>' . $T(',', '،') . '</p><p style="margin:0 0 20px;font-size:16px;line-height:1.7;color:#33475b">' . $T('Your Maktab ONE membership is <b style="color:#0f5a33">confirmed</b>. Thank you for supporting Maktab Alzahra.', 'عضویت شما در مکتب وان <b style="color:#0f5a33">تأیید شد</b>. تشکر از حمایت شما از مکتب الزهرا.') . '</p>'
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#0f5a33;border-radius:14px"><tr><td style="padding:18px 20px;color:#d9ecdf;font-size:14px">' . $T('Your member number and payment reference', 'شماره عضویت و مرجع پرداخت شما') . '<div dir="ltr" style="color:#f3dc98;font-size:30px;font-weight:bold;letter-spacing:2px;margin-top:4px;text-align:' . $al . '">' . $ref . '</div></td></tr></table>'
        . ($has ? '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:16px 0 4px">' . $row($T('Your plan', 'پلان شما'), '<span dir="ltr">' . bill_money(bill_amount((int)$m['plan'], (string)$m['freq'])) . '</span> ' . ($ev[(string)$m['freq']] ?? '')) . $row($T('Children', 'فرزندان'), $e(bill_plan_text((int)$m['plan'], '', $fa))) . $row($T('How to pay', 'طریقه پرداخت'), $T('Bank transfer', 'انتقال بانکی')) . '</table>'
            . '<p style="margin:14px 0 20px;padding:14px 16px;background:#fbefc9;border-radius:12px;font-size:15px;line-height:1.6;color:#4d3a08">' . $T('When you pay, always write', 'هنگام پرداخت، همیشه') . ' <b dir="ltr">' . $ref . '</b> ' . $T('in the bank description, so the Maktab knows the payment is yours.', 'را در توضیح بانک بنویسید تا مکتب بداند پرداخت از شماست.') . '</p>'
            . '<p style="margin:0 0 26px" align="center">' . $btn($link, $T('View my invoice', 'دیدن صورت‌حساب'), '#0f5a33', '#ffffff') . '</p>' : '<p style="margin:16px 0 24px;font-size:15px;line-height:1.6;color:#33475b">' . $T('The Maktab will send your invoice soon.', 'مکتب به زودی صورت‌حساب شما را می‌فرستد.') . '</p>')
        . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f6f4;border-radius:14px"><tr><td style="padding:18px 20px"><div style="font-weight:bold;font-size:16px">' . $T('Get the Maktab app', 'برنامه مکتب را بگیرید') . '</div><div style="font-size:14.5px;line-height:1.6;color:#4a5d6d;margin:4px 0 12px">' . $T('Classes, notices and your children’s progress on your phone. Free.', 'کلاس‌ها، اعلان‌ها و پیشرفت فرزندان شما روی موبایل. رایگان.') . '</div>' . $btn($app, $T('Get the app', 'گرفتن برنامه'), '#f3dc98', '#0a3f24') . '</td></tr></table>'
        . '<p style="margin:20px 0 0;font-size:15px;line-height:1.6;color:#33475b">' . $T('For news and programs, join our', 'برای خبرها و برنامه‌ها به') . ' <a href="' . $wa . '" style="color:#0f5a33;font-weight:bold">' . $T('WhatsApp channel', 'کانال واتساپ ما') . '</a>' . $T('.', ' بپیوندید.') . '</p></td></tr>'
        . '<tr><td style="padding:18px 28px;background:#f6f9f8;border-top:1px solid #dfe8e4;font-size:13px;line-height:1.6;color:#6a7b89" align="center">Maktab Alzahra SA · Adelaide<br><a href="https://maktabalzahra.org.au/' . $l . '/" style="color:#0f5a33">maktabalzahra.org.au</a> · <span dir="ltr">0494 942 280</span><br>' . $T('You get this email because you joined Maktab ONE on our website.', 'این ایمیل را می‌گیرید چون در وب‌سایت ما عضو مکتب وان شدید.') . '</td></tr></table></td></tr></table></body></html>';
    return [$sub, $txt, $html];
}
