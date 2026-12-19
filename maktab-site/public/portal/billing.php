<?php
// Maktab ONE billing, shared by the join form, the member's invoice page and the staff portal.
// Money is kept in cents. Every family has one fixed payment reference (M-1001) that is printed on every invoice,
// so a repeat bank transfer keeps the same description and each payment can be matched to the family.
declare(strict_types=1);
const BILL_PLANS = [30 => 1, 40 => 2, 50 => 3];            // weekly price in dollars => number of children
const BILL_BANK = ['name' => 'Australian Youths Alliance', 'bsb' => '065-167', 'acc' => '10581185'];
const BILL_HALF = [30 => 740, 40 => 990, 50 => 1230];       // 6 months paid at once (about 5% off 26 weeks)
const BILL_YEAR = [30 => 1400, 40 => 1870, 50 => 2340];     // a year paid at once (about 10% off 52 weeks)
function bill_full(int $plan, string $freq): int {          // cents for one period at the plain weekly price
    return $plan * 100 * ($freq === 'y' ? 52 : ($freq === 'h' ? 26 : 1));
}
function bill_amount(int $plan, string $freq): int {        // cents for one period: w = week, h = 6 months, y = year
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
    foreach (['plan' => 'INTEGER NOT NULL DEFAULT 0', 'freq' => "TEXT NOT NULL DEFAULT 'w'", 'tok' => "TEXT NOT NULL DEFAULT ''", 'bill_from' => "TEXT NOT NULL DEFAULT ''"] as $c => $def)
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
// make the invoices that are due up to today (weekly, monthly or yearly, from the member's billing start)
function bill_sync(PDO $pdo, array $m): void {
    $plan = (int)$m['plan']; $freq = (string)$m['freq'];
    if (!isset(BILL_PLANS[$plan]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$m['bill_from'])) return;
    $s = $pdo->prepare('SELECT p_to FROM invoices WHERE member_id=? ORDER BY p_from DESC LIMIT 1'); $s->execute([$m['id']]); $last = $s->fetchColumn();
    $start = $last ? (new DateTimeImmutable((string)$last))->modify('+1 day') : new DateTimeImmutable((string)$m['bill_from']);
    $today = new DateTimeImmutable(date('Y-m-d')); $ins = $pdo->prepare('INSERT INTO invoices(member_id, plan, freq, amount, p_from, p_to, due, created) VALUES(?,?,?,?,?,?,?,?)');
    for ($n = 0; $start <= $today && $n < 400; $n++) {
        $next = $start->modify($freq === 'y' ? '+1 year' : ($freq === 'h' ? '+6 months' : '+7 days')); $end = $next->modify('-1 day');
        $due = min($end, $start->modify('+7 days'));
        $ins->execute([$m['id'], $plan, $freq, bill_amount($plan, $freq), $start->format('Y-m-d'), $end->format('Y-m-d'), $due->format('Y-m-d'), date('c')]);
        $start = $next;
    }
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
    $amt = isset(BILL_PLANS[(int)$m['plan']]) ? bill_money(bill_amount((int)$m['plan'], (string)$m['freq'])) : '';
    $ev = $fa ? ['w' => 'هر هفته', 'h' => 'هر شش ماه', 'y' => 'هر سال'][(string)$m['freq']] ?? '' : ['w' => 'every week', 'h' => 'every 6 months', 'y' => 'every year'][(string)$m['freq']] ?? '';
    return $fa
        ? "سلام " . $m['name'] . "،\n\nصورت‌حساب عضویت مکتب وان شما آماده است" . ($amt !== '' ? " ($amt $ev)" : '') . ":\n$link\n\nلطفاً هنگام انتقال بانکی، همیشه شماره مرجع خود را در توضیح بنویسید: $ref\n\nمکتب الزهرا"
        : "Salaam " . $m['name'] . ",\n\nYour Maktab ONE membership invoice is ready" . ($amt !== '' ? " ($amt $ev)" : '') . ":\n$link\n\nWhen you pay by bank transfer, please always write your reference in the description: $ref\n\nMaktab Alzahra SA";
}
function bill_mail(string $to, string $sub, string $txt): bool {
    if ($to === '' || !filter_var($to, FILTER_VALIDATE_EMAIL)) return false;
    $from = 'info@maktabalzahra.org.au';
    $head = "From: Maktab Alzahra SA <$from>\r\nReply-To: $from\r\nMIME-Version: 1.0\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit";
    $test = getenv('CONTACT_TEST_FILE');
    return $test ? (bool)file_put_contents($test, json_encode(['to' => $to, 'subject' => $sub, 'text' => $txt], JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND) : @mail($to, '=?UTF-8?B?' . base64_encode($sub) . '?=', $txt, $head, '-f' . $from);
}
