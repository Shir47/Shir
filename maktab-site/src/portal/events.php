<?php
// Public: the Maktab's own programs and events, posted by an admin in the staff portal.
// Read-only, no login, no personal data.
declare(strict_types=1);
date_default_timezone_set('Australia/Adelaide');
$d = getenv('PORTAL_DATA') ?: dirname(rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/')) . '/maktab-portal-data';
if (isset($_GET['ics'])) {   // one program as a calendar file, for "Add to my calendar"
    $e = null;
    try { if (is_file($d . '/portal.sqlite')) { $pdo = new PDO('sqlite:' . $d . '/portal.sqlite'); $q = $pdo->prepare('SELECT * FROM events WHERE id=?'); $q->execute([(int)$_GET['ics']]); $e = $q->fetch(PDO::FETCH_ASSOC) ?: null; } } catch (Throwable $x) { }
    if (!$e) { http_response_code(404); header('Content-Type: text/plain; charset=utf-8'); echo 'Not found'; exit; }
    $fa = ($_GET['lang'] ?? '') === 'fa';
    $x = fn(string $v) => str_replace(["\\", ';', ',', "\n"], ["\\\\", '\;', '\,', '\n'], str_replace("\r", '', $v));
    $u = fn(string $t) => gmdate('Ymd\THis\Z', strtotime($e['day'] . ' ' . $t));
    $l = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Maktab Alzahra SA//Programs//EN', 'BEGIN:VEVENT', 'UID:program-' . (int)$e['id'] . '@maktabalzahra.org.au', 'DTSTAMP:' . gmdate('Ymd\THis\Z')];
    if ($e['start'] !== '') { $l[] = 'DTSTART:' . $u($e['start']); $l[] = 'DTEND:' . ($e['finish'] !== '' && $e['finish'] > $e['start'] ? $u($e['finish']) : gmdate('Ymd\THis\Z', strtotime($e['day'] . ' ' . $e['start']) + 7200)); }
    else { $l[] = 'DTSTART;VALUE=DATE:' . str_replace('-', '', $e['day']); $l[] = 'DTEND;VALUE=DATE:' . date('Ymd', strtotime($e['day'] . ' +1 day')); }
    $l[] = 'SUMMARY:' . $x(($fa ? $e['t_fa'] : $e['t_en']) . ' - Maktab Alzahra SA');
    if ($e['place'] !== '') $l[] = 'LOCATION:' . $x($e['place']);
    $b = $fa ? $e['b_fa'] : $e['b_en']; if ($b !== '') $l[] = 'DESCRIPTION:' . $x($b);
    array_push($l, 'END:VEVENT', 'END:VCALENDAR');
    header('Content-Type: text/calendar; charset=utf-8'); header('Content-Disposition: attachment; filename="maktab-program.ics"'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: no-store');
    echo implode("\r\n", $l) . "\r\n"; exit;
}
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=60');
$out = ['today' => date('Y-m-d'), 'next' => [], 'past' => []];
try {
    if (!is_file($d . '/portal.sqlite')) throw new RuntimeException('none');
    $pdo = new PDO('sqlite:' . $d . '/portal.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA busy_timeout=3000;');
    $cols = 'id, t_en, t_fa, b_en, b_fa, day, start, finish, place';
    $a = $pdo->prepare("SELECT $cols FROM events WHERE day>=? ORDER BY day, start LIMIT 30"); $a->execute([$out['today']]);
    $b = $pdo->prepare("SELECT $cols FROM events WHERE day<? AND day>=? ORDER BY day DESC, start DESC LIMIT 6"); $b->execute([$out['today'], date('Y-m-d', strtotime('-90 days'))]);
    $out['next'] = $a->fetchAll(PDO::FETCH_ASSOC); $out['past'] = $b->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { }
echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
