<?php
// Public: tells the website whether the Maktab is live right now (set by an admin in the staff portal). Read-only, no login, no personal data.
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=30');
$d = getenv('PORTAL_DATA');
if (!$d) $d = dirname(rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/')) . '/maktab-portal-data';
$j = @json_decode((string)@file_get_contents($d . '/onair.json'), true);
if (!is_array($j) || (int)($j['until'] ?? 0) <= time()) { echo '{"on":false}'; exit; }
echo json_encode(['on' => true, 'plat' => (string)($j['plat'] ?? 'ig'), 'en' => (string)($j['en'] ?? ''), 'fa' => (string)($j['fa'] ?? ''),
    'url' => (string)($j['url'] ?? ''), 'yt' => (string)($j['yt'] ?? ''), 'until' => (int)$j['until']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
