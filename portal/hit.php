<?php
// Visitor counter of the public website. It keeps only daily totals: how many visitors, which pages,
// phone or computer, and roughly where they came from. No cookies, no names, no addresses are stored.
// To count a person once a day it makes a scrambled code from the address and browser with a secret
// that changes every day; the codes are thrown away when the day ends and cannot be turned back.
declare(strict_types=1);
date_default_timezone_set('Australia/Adelaide');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
http_response_code(204);
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') exit;
$ua = (string)($_SERVER['HTTP_USER_AGENT'] ?? '');
if ($ua === '' || strlen($ua) > 400 || preg_match('~bot|crawl|spider|slurp|preview|headless|lighthouse|pingdom|uptime|monitor|curl|wget|python|scrapy|facebookexternalhit|whatsapp/~i', $ua)) exit;
$path = is_string($_POST['p'] ?? null) ? $_POST['p'] : '';
if (!preg_match('~^/(en|fa)/(?:[a-z0-9-]{1,30}/)?$~', $path, $m)) exit;
$lang = $m[1];
$ref = strtolower(is_string($_POST['r'] ?? null) ? substr($_POST['r'], 0, 80) : '');
$src = 'direct';
if ($ref !== '') {
    $src = 'other';
    foreach (['google' => 'google.', 'instagram' => 'instagram.com', 'facebook' => 'facebook.com', 'youtube' => 'youtube.com', 'whatsapp' => 'whatsapp.com', 'bing' => 'bing.com'] as $k => $needle) if (str_contains($ref, $needle)) { $src = $k; break; }
    if (str_ends_with($ref, 'youtu.be')) $src = 'youtube';
    if (str_ends_with($ref, 'wa.me')) $src = 'whatsapp';
    if (str_ends_with($ref, 'fb.com') || str_ends_with($ref, 'fb.me')) $src = 'facebook';
}
$dev = preg_match('~Mobi|Android|iPhone|iPad|iPod~i', $ua) ? 'phone' : 'desk';
$dir = getenv('PORTAL_DATA') ?: dirname(rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/')) . '/maktab-portal-data';
if (!is_dir($dir)) exit;
$day = date('Y-m-d');
try {
    $pdo = new PDO('sqlite:' . $dir . '/portal.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA busy_timeout=3000;');
    $pdo->exec("CREATE TABLE IF NOT EXISTS visit_day(day TEXT PRIMARY KEY, visitors INTEGER NOT NULL DEFAULT 0, views INTEGER NOT NULL DEFAULT 0, phone INTEGER NOT NULL DEFAULT 0, desk INTEGER NOT NULL DEFAULT 0, en INTEGER NOT NULL DEFAULT 0, fa INTEGER NOT NULL DEFAULT 0);
      CREATE TABLE IF NOT EXISTS visit_page(day TEXT NOT NULL, path TEXT NOT NULL, n INTEGER NOT NULL DEFAULT 0, PRIMARY KEY(day, path));
      CREATE TABLE IF NOT EXISTS visit_src(day TEXT NOT NULL, src TEXT NOT NULL, n INTEGER NOT NULL DEFAULT 0, PRIMARY KEY(day, src));
      CREATE TABLE IF NOT EXISTS visit_seen(h TEXT PRIMARY KEY, n INTEGER NOT NULL DEFAULT 0);
      CREATE TABLE IF NOT EXISTS visit_salt(id INTEGER PRIMARY KEY CHECK(id=1), day TEXT NOT NULL, salt TEXT NOT NULL);");
    $pdo->exec('BEGIN IMMEDIATE');
    $s = $pdo->query('SELECT day, salt FROM visit_salt WHERE id=1')->fetch(PDO::FETCH_ASSOC);
    if (!$s || $s['day'] !== $day) {  // a new day: new secret, yesterday's codes are thrown away
        $s = ['day' => $day, 'salt' => bin2hex(random_bytes(16))];
        $pdo->exec('DELETE FROM visit_seen');
        $pdo->prepare('INSERT OR REPLACE INTO visit_salt VALUES(1,?,?)')->execute([$day, $s['salt']]);
        $old = date('Y-m-d', strtotime('-800 days'));
        $pdo->prepare('DELETE FROM visit_page WHERE day<?')->execute([$old]); $pdo->prepare('DELETE FROM visit_src WHERE day<?')->execute([$old]);
    }
    $h = hash('sha256', $s['salt'] . '|' . ($_SERVER['REMOTE_ADDR'] ?? '') . '|' . $ua);
    $q = $pdo->prepare('SELECT n FROM visit_seen WHERE h=?'); $q->execute([$h]); $n = $q->fetchColumn();
    $pdo->prepare('INSERT OR IGNORE INTO visit_day(day) VALUES(?)')->execute([$day]);
    if ($n === false) {
        $pdo->prepare('INSERT INTO visit_seen VALUES(?,0)')->execute([$h]);
        $pdo->prepare("UPDATE visit_day SET visitors=visitors+1, $dev=$dev+1, $lang=$lang+1 WHERE day=?")->execute([$day]);
        $pdo->prepare('INSERT INTO visit_src VALUES(?,?,1) ON CONFLICT(day, src) DO UPDATE SET n=n+1')->execute([$day, $src]);
        $n = 0;
    }
    if ((int)$n < 60) {  // one browser cannot inflate the numbers
        $pdo->prepare('UPDATE visit_seen SET n=n+1 WHERE h=?')->execute([$h]);
        $pdo->prepare('UPDATE visit_day SET views=views+1 WHERE day=?')->execute([$day]);
        $c = $pdo->prepare('SELECT COUNT(*) FROM visit_page WHERE day=?'); $c->execute([$day]);
        $e = $pdo->prepare('SELECT 1 FROM visit_page WHERE day=? AND path=?'); $e->execute([$day, $path]);
        if ($e->fetchColumn() || (int)$c->fetchColumn() < 80) $pdo->prepare('INSERT INTO visit_page VALUES(?,?,1) ON CONFLICT(day, path) DO UPDATE SET n=n+1')->execute([$day, $path]);
    }
    $pdo->exec('COMMIT');
} catch (Throwable $e) { }
