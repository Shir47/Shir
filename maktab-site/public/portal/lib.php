<?php
declare(strict_types=1);
// Maktab Alzahra SA portal: shared helpers (database, sign-in, safety checks, page frame).
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'lib.php') { http_response_code(404); exit; }
require_once __DIR__ . '/billing.php';

const SETUP_HASH = 'fb75047c9c718505a436ff06e5c95c5c55fbcd1563b7c7dc4a985024ff490fd9';
const INVITE_HASHES = ['158902248e3eeb9da0b90e60376a1b43d0b5d8eba92ee8523c27efae7800b527', 'f2e8a2e8599cab9d22422956c4d0c18804d930e85c17d9f2f901bc21422fc017'];
const ROLES = ['admin', 'teacher', 'coordinator', 'student'];
const STAFF = ['admin', 'teacher', 'coordinator'];
const FILE_OK = ['pdf', 'jpg', 'jpeg', 'png', 'docx', 'xlsx', 'pptx', 'txt', 'mp3'];
const FILE_MAX = 10485760;
// what a student or teacher may attach to homework: documents, photos and voice recordings
const SUB_OK = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic', 'docx', 'txt', 'mp3', 'm4a', 'aac', 'wav', 'ogg', 'oga', 'opus', 'webm', 'amr', '3gp', 'mp4'];
const SUB_MIME = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'mp3' => 'audio/mpeg', 'm4a' => 'audio/mp4', 'mp4' => 'audio/mp4', 'aac' => 'audio/aac', 'wav' => 'audio/wav', 'ogg' => 'audio/ogg', 'oga' => 'audio/ogg', 'opus' => 'audio/ogg', 'webm' => 'audio/webm'];
const SUB_MSGS = 30;
const SUB_EDITS = 2;  // after sending, a student may edit their work this many times
const RATINGS = ['exc', 'good', 'sat'];
const REASONS = ['missing', 'incomplete', 'wrong', 'unclear', 'late', 'other'];
const LEVELS = ['new', 'read', 'memo'];
const GENDERS = ['m', 'f'];
const PW_LOCK_DAYS = 30;      // after choosing a password, the person waits this long before changing it again
const PHOTO_LOCK_DAYS = 182;  // about 6 months for the profile picture
const ATT = ['P', 'L', 'A', 'E'];
const WHY = ['sick', 'doctor', 'family', 'travel', 'transport', 'other'];
const WHY_OK = ['pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic'];

date_default_timezone_set('Australia/Adelaide');

function data_dir(): string {
    $d = getenv('PORTAL_DATA');
    if (!$d) $d = dirname(rtrim((string)($_SERVER['DOCUMENT_ROOT'] ?? ''), '/')) . '/maktab-portal-data';
    if (!is_dir($d)) {
        @mkdir($d, 0700, true);
        @file_put_contents($d . '/.htaccess', "Require all denied\n");
    }
    return $d;
}

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    if (!extension_loaded('pdo_sqlite')) fail('The server is missing the SQLite database module.');
    $dir = data_dir();
    if (!is_dir($dir) || !is_writable($dir)) fail('The portal data folder could not be created.');
    $pdo = new PDO('sqlite:' . $dir . '/portal.sqlite');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys=ON; PRAGMA journal_mode=WAL; PRAGMA busy_timeout=4000;');
    $pdo->exec("
      CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, name TEXT NOT NULL, login TEXT NOT NULL UNIQUE COLLATE NOCASE, phone TEXT DEFAULT '', role TEXT NOT NULL, pass TEXT NOT NULL, must_change INTEGER DEFAULT 1, active INTEGER DEFAULT 1, created TEXT);
      CREATE TABLE IF NOT EXISTS classes(id INTEGER PRIMARY KEY, name TEXT NOT NULL, teacher_id INTEGER REFERENCES users(id) ON DELETE SET NULL);
      CREATE TABLE IF NOT EXISTS sessions(id INTEGER PRIMARY KEY, class_id INTEGER NOT NULL REFERENCES classes(id) ON DELETE CASCADE, day INTEGER NOT NULL, start TEXT NOT NULL, finish TEXT NOT NULL, room TEXT DEFAULT '');
      CREATE TABLE IF NOT EXISTS students(id INTEGER PRIMARY KEY, name TEXT NOT NULL, class_id INTEGER REFERENCES classes(id) ON DELETE SET NULL, parent_id INTEGER REFERENCES users(id) ON DELETE SET NULL, active INTEGER DEFAULT 1);
      CREATE TABLE IF NOT EXISTS attendance(id INTEGER PRIMARY KEY, student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE, class_id INTEGER NOT NULL REFERENCES classes(id) ON DELETE CASCADE, day TEXT NOT NULL, status TEXT NOT NULL, note TEXT DEFAULT '', by_id INTEGER, UNIQUE(student_id, class_id, day));
      CREATE TABLE IF NOT EXISTS units(id INTEGER PRIMARY KEY, class_id INTEGER NOT NULL REFERENCES classes(id) ON DELETE CASCADE, title TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'todo', pos INTEGER DEFAULT 0);
      CREATE TABLE IF NOT EXISTS work(id INTEGER PRIMARY KEY, class_id INTEGER NOT NULL REFERENCES classes(id) ON DELETE CASCADE, unit_id INTEGER REFERENCES units(id) ON DELETE SET NULL, title TEXT NOT NULL, details TEXT DEFAULT '', due TEXT DEFAULT '', created TEXT);
      CREATE TABLE IF NOT EXISTS work_done(work_id INTEGER NOT NULL REFERENCES work(id) ON DELETE CASCADE, student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE, PRIMARY KEY(work_id, student_id));
      CREATE TABLE IF NOT EXISTS attempts(k TEXT NOT NULL, t INTEGER NOT NULL);
      CREATE TABLE IF NOT EXISTS keep(uid INTEGER NOT NULL, h TEXT NOT NULL, exp INTEGER NOT NULL);
      CREATE TABLE IF NOT EXISTS meta(k TEXT PRIMARY KEY, v TEXT);
      CREATE TABLE IF NOT EXISTS notes(id INTEGER PRIMARY KEY, uid INTEGER NOT NULL, at TEXT NOT NULL, ico TEXT DEFAULT 'bell', en TEXT NOT NULL, fa TEXT NOT NULL, url TEXT DEFAULT '', seen INTEGER DEFAULT 0, k TEXT DEFAULT '');
      CREATE INDEX IF NOT EXISTS notes_u ON notes(uid, seen);
      CREATE TABLE IF NOT EXISTS log(id INTEGER PRIMARY KEY, at TEXT NOT NULL, uid INTEGER, who TEXT DEFAULT '', act TEXT NOT NULL, detail TEXT DEFAULT '', ip TEXT DEFAULT '');
      CREATE TABLE IF NOT EXISTS subs(id INTEGER PRIMARY KEY, kind TEXT NOT NULL, ref_id INTEGER NOT NULL, student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE, class_id INTEGER NOT NULL, status TEXT NOT NULL DEFAULT 'open', sent TEXT DEFAULT '', updated TEXT, UNIQUE(kind, ref_id, student_id));
      CREATE TABLE IF NOT EXISTS sub_msgs(id INTEGER PRIMARY KEY, sub_id INTEGER NOT NULL REFERENCES subs(id) ON DELETE CASCADE, by_id INTEGER, staff INTEGER DEFAULT 0, body TEXT DEFAULT '', name TEXT DEFAULT '', stored TEXT DEFAULT '', size INTEGER DEFAULT 0, created TEXT);
      CREATE TABLE IF NOT EXISTS invites(h TEXT PRIMARY KEY, used TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS terms(id INTEGER PRIMARY KEY, name TEXT NOT NULL, start TEXT NOT NULL, finish TEXT NOT NULL, status TEXT NOT NULL DEFAULT 'active');
      CREATE TABLE IF NOT EXISTS exams(id INTEGER PRIMARY KEY, class_id INTEGER NOT NULL REFERENCES classes(id) ON DELETE CASCADE, title TEXT NOT NULL, day TEXT NOT NULL, max REAL NOT NULL DEFAULT 100);
      CREATE TABLE IF NOT EXISTS results(exam_id INTEGER NOT NULL REFERENCES exams(id) ON DELETE CASCADE, student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE, mark REAL, feedback TEXT DEFAULT '', PRIMARY KEY(exam_id, student_id));
      CREATE TABLE IF NOT EXISTS points(id INTEGER PRIMARY KEY, student_id INTEGER NOT NULL REFERENCES students(id) ON DELETE CASCADE, class_id INTEGER NOT NULL REFERENCES classes(id) ON DELETE CASCADE, amount INTEGER NOT NULL, reason TEXT NOT NULL, by_id INTEGER, day TEXT NOT NULL);
      CREATE TABLE IF NOT EXISTS notices(id INTEGER PRIMARY KEY, class_id INTEGER REFERENCES classes(id) ON DELETE CASCADE, title TEXT NOT NULL, body TEXT DEFAULT '', by_id INTEGER, created TEXT);
      CREATE TABLE IF NOT EXISTS files(id INTEGER PRIMARY KEY, class_id INTEGER NOT NULL REFERENCES classes(id) ON DELETE CASCADE, student_id INTEGER REFERENCES students(id) ON DELETE CASCADE, title TEXT NOT NULL, name TEXT NOT NULL, stored TEXT NOT NULL, size INTEGER NOT NULL, by_id INTEGER, created TEXT);
      CREATE TABLE IF NOT EXISTS registrations(id INTEGER PRIMARY KEY, name TEXT NOT NULL, dob TEXT DEFAULT '', level TEXT DEFAULT '', guardian TEXT DEFAULT '', phone TEXT DEFAULT '', email TEXT DEFAULT '', suburb TEXT DEFAULT '', health TEXT DEFAULT '', status TEXT NOT NULL DEFAULT 'new', student_id INTEGER, created TEXT);
    ");
    // later additions: each student signs in with their own account (students.parent_id is that account)
    $cols = array_column($pdo->query('PRAGMA table_info(students)')->fetchAll(), 'name');
    foreach (['dob', 'level', 'guardian', 'phone', 'email', 'suburb', 'health', 'gender', 'ename', 'ephone'] as $c) if (!in_array($c, $cols, true)) $pdo->exec("ALTER TABLE students ADD COLUMN $c TEXT DEFAULT ''");
    $uc = array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name');
    foreach (['pw_at', 'photo_at'] as $c) if (!in_array($c, $uc, true)) $pdo->exec("ALTER TABLE users ADD COLUMN $c TEXT");
    $sc = array_column($pdo->query('PRAGMA table_info(subs)')->fetchAll(), 'name');
    if (!in_array('attempt', $sc, true)) {  // submissions became formal: attempts, two edits, a decision with a reason
        $pdo->exec("ALTER TABLE subs ADD COLUMN attempt INTEGER DEFAULT 1; ALTER TABLE subs ADD COLUMN edits INTEGER DEFAULT 0; ALTER TABLE subs ADD COLUMN rating TEXT DEFAULT '';
          ALTER TABLE sub_msgs ADD COLUMN attempt INTEGER DEFAULT 1; ALTER TABLE sub_msgs ADD COLUMN kind TEXT DEFAULT 'work'; ALTER TABLE sub_msgs ADD COLUMN verdict TEXT DEFAULT ''; ALTER TABLE sub_msgs ADD COLUMN rating TEXT DEFAULT ''; ALTER TABLE sub_msgs ADD COLUMN reason TEXT DEFAULT ''; ALTER TABLE sub_msgs ADD COLUMN edited INTEGER DEFAULT 0; ALTER TABLE sub_msgs ADD COLUMN edited_at TEXT DEFAULT '';
          UPDATE sub_msgs SET kind='decision' WHERE staff=1; UPDATE subs SET attempt=2 WHERE status='redo';");
    }
    if (!in_array('email', $uc, true)) $pdo->exec("ALTER TABLE users ADD COLUMN email TEXT DEFAULT ''");
    if (!in_array('forgot_at', $uc, true)) $pdo->exec('ALTER TABLE users ADD COLUMN forgot_at TEXT');  // "I forgot my password": staff see who asked
    if (!in_array('sess_v', $uc, true)) $pdo->exec('ALTER TABLE users ADD COLUMN sess_v INTEGER DEFAULT 0');  // "sign out on all my devices" raises this number
    if (!in_array('totp', $uc, true)) {  // two-step login and the lock after wrong tries
        $pdo->exec("ALTER TABLE users ADD COLUMN totp TEXT DEFAULT ''; ALTER TABLE users ADD COLUMN totp_on INTEGER DEFAULT 0; ALTER TABLE users ADD COLUMN totp_last INTEGER DEFAULT 0; ALTER TABLE users ADD COLUMN fails INTEGER DEFAULT 0; ALTER TABLE users ADD COLUMN lock_until INTEGER DEFAULT 0;
          CREATE TABLE IF NOT EXISTS tfa_codes(uid INTEGER NOT NULL, h TEXT NOT NULL); CREATE TABLE IF NOT EXISTS tfa_dev(uid INTEGER NOT NULL, h TEXT NOT NULL, exp INTEGER NOT NULL);");
    }
    // chat: a room is "staff" (everyone on the staff) or "dm:3-7" (two staff members, smaller id first)
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_msgs(id INTEGER PRIMARY KEY, room TEXT NOT NULL, uid INTEGER NOT NULL, body TEXT NOT NULL, at TEXT NOT NULL, del INTEGER DEFAULT 0); CREATE INDEX IF NOT EXISTS chat_room ON chat_msgs(room, id); CREATE TABLE IF NOT EXISTS chat_seen(uid INTEGER NOT NULL, room TEXT NOT NULL, last_id INTEGER NOT NULL DEFAULT 0, PRIMARY KEY(uid, room));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_rooms(room TEXT PRIMARY KEY, live INTEGER NOT NULL DEFAULT 0, locked INTEGER NOT NULL DEFAULT 0); CREATE TABLE IF NOT EXISTS chat_mute(room TEXT NOT NULL, sid INTEGER NOT NULL, PRIMARY KEY(room, sid));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS report_notes(student_id INTEGER NOT NULL, term_id INTEGER NOT NULL, body TEXT NOT NULL DEFAULT '', by_id INTEGER, at TEXT, PRIMARY KEY(student_id, term_id));");
    $pdo->exec("CREATE TABLE IF NOT EXISTS members(id INTEGER PRIMARY KEY, name TEXT NOT NULL, mobile TEXT NOT NULL, email TEXT DEFAULT '', suburb TEXT DEFAULT '', kind TEXT NOT NULL DEFAULT 'single', kids TEXT DEFAULT '[]', plang TEXT DEFAULT 'en', via TEXT DEFAULT 'wa', vol INTEGER DEFAULT 0, seen INTEGER DEFAULT 0, created TEXT)");  // people who joined through the membership form of the website
    if (!in_array('status', array_column($pdo->query('PRAGMA table_info(members)')->fetchAll(), 'name'), true)) $pdo->exec("ALTER TABLE members ADD COLUMN status TEXT NOT NULL DEFAULT 'new'");
    if (!in_array('invited', array_column($pdo->query('PRAGMA table_info(users)')->fetchAll(), 'name'), true)) $pdo->exec("ALTER TABLE users ADD COLUMN invited TEXT NOT NULL DEFAULT ''");  // when a family was last invited to become a member
    $pdo->exec("CREATE TABLE IF NOT EXISTS cancels(id INTEGER PRIMARY KEY, student_id INTEGER NOT NULL, user_id INTEGER NOT NULL, why TEXT NOT NULL DEFAULT '', note TEXT NOT NULL DEFAULT '', last_day TEXT NOT NULL, one INTEGER NOT NULL DEFAULT 0, status TEXT NOT NULL DEFAULT 'open', reply TEXT NOT NULL DEFAULT '', by_id INTEGER, created TEXT NOT NULL, done_at TEXT NOT NULL DEFAULT ''); CREATE INDEX IF NOT EXISTS cancels_s ON cancels(status, last_day)");  // requests to stop classes (cancel.php)
    bill_schema($pdo);  // Maktab ONE billing: plan and frequency on members, invoices, payments, remembered payers (billing.php)
    $pdo->exec("CREATE TABLE IF NOT EXISTS visit_day(day TEXT PRIMARY KEY, visitors INTEGER NOT NULL DEFAULT 0, views INTEGER NOT NULL DEFAULT 0, phone INTEGER NOT NULL DEFAULT 0, desk INTEGER NOT NULL DEFAULT 0, en INTEGER NOT NULL DEFAULT 0, fa INTEGER NOT NULL DEFAULT 0); CREATE TABLE IF NOT EXISTS visit_page(day TEXT NOT NULL, path TEXT NOT NULL, n INTEGER NOT NULL DEFAULT 0, PRIMARY KEY(day, path)); CREATE TABLE IF NOT EXISTS visit_src(day TEXT NOT NULL, src TEXT NOT NULL, n INTEGER NOT NULL DEFAULT 0, PRIMARY KEY(day, src));");  // daily totals of website visitors (see hit.php)
    $pdo->exec("CREATE TABLE IF NOT EXISTS events(id INTEGER PRIMARY KEY, t_en TEXT NOT NULL, t_fa TEXT NOT NULL, b_en TEXT DEFAULT '', b_fa TEXT DEFAULT '', day TEXT NOT NULL, start TEXT DEFAULT '', finish TEXT DEFAULT '', place TEXT DEFAULT '', by_id INTEGER, created TEXT)");  // programs shown on the public website
    $cc = array_column($pdo->query('PRAGMA table_info(chat_msgs)')->fetchAll(), 'name');
    if (!in_array('sid', $cc, true)) $pdo->exec('ALTER TABLE chat_msgs ADD COLUMN sid INTEGER NOT NULL DEFAULT 0');  // the student a message was written as (0 = staff)
    if (!in_array('re', $cc, true)) $pdo->exec("ALTER TABLE chat_msgs ADD COLUMN re INTEGER NOT NULL DEFAULT 0; ALTER TABLE chat_msgs ADD COLUMN file TEXT NOT NULL DEFAULT ''; ALTER TABLE chat_msgs ADD COLUMN ftype TEXT NOT NULL DEFAULT ''; ALTER TABLE chat_rooms ADD COLUMN pin INTEGER NOT NULL DEFAULT 0;");  // reply-to, a photo or voice file, the pinned message
    $pdo->exec("CREATE TABLE IF NOT EXISTS chat_react(msg_id INTEGER NOT NULL, uid INTEGER NOT NULL, sid INTEGER NOT NULL DEFAULT 0, emo INTEGER NOT NULL, PRIMARY KEY(msg_id, uid, sid)); CREATE TABLE IF NOT EXISTS chat_typing(room TEXT NOT NULL, uid INTEGER NOT NULL, sid INTEGER NOT NULL DEFAULT 0, at INTEGER NOT NULL, PRIMARY KEY(room, uid, sid));");
    if (!in_array('rep', $cc, true)) $pdo->exec('ALTER TABLE chat_msgs ADD COLUMN rep INTEGER NOT NULL DEFAULT 0');  // who reported it (0 = nobody)
    $nc = array_column($pdo->query('PRAGMA table_info(notices)')->fetchAll(), 'name');
    foreach (['title_fa', 'body_fa'] as $c) if (!in_array($c, $nc, true)) $pdo->exec("ALTER TABLE notices ADD COLUMN $c TEXT DEFAULT ''");  // a notice can be written in both languages
    $rc = array_column($pdo->query('PRAGMA table_info(registrations)')->fetchAll(), 'name');
    if (!in_array('iph', $rc, true)) $pdo->exec("ALTER TABLE registrations ADD COLUMN iph TEXT DEFAULT ''");
    foreach (['gender', 'ename', 'ephone', 'pref', 'fam', 'fpass', 'pname'] as $c) if (!in_array($c, $rc, true)) $pdo->exec("ALTER TABLE registrations ADD COLUMN $c TEXT DEFAULT ''");
    $pdo->exec("UPDATE users SET role='student' WHERE role='parent'");
    $ac = array_column($pdo->query('PRAGMA table_info(attendance)')->fetchAll(), 'name');
    if (!in_array('why', $ac, true)) {  // the reason for an absence or a late arrival
        foreach (['why', 'why_note', 'why_at', 'why_file', 'why_name'] as $c) $pdo->exec("ALTER TABLE attendance ADD COLUMN $c TEXT DEFAULT ''");
        $pdo->exec('ALTER TABLE attendance ADD COLUMN why_by INTEGER');
        $pdo->exec("UPDATE attendance SET why='old' WHERE status IN ('A','L')");  // marks from before this existed need no reason
        $pdo->exec("INSERT OR IGNORE INTO meta VALUES('reg_close','2027-01-04')");
    }
    if (!$pdo->query("SELECT 1 FROM meta WHERE k='rc4'")->fetchColumn()) $pdo->exec("UPDATE meta SET v='2027-01-04' WHERE k='reg_close' AND v='2027-01-01'; INSERT OR IGNORE INTO meta VALUES('rc4','1')");  // one time: the Maktab confirmed 4 January 2027
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement { $s = db()->prepare($sql); $s->execute($p); return $s; }
function one(string $sql, array $p = []) { $r = q($sql, $p)->fetch(); return $r ?: null; }
function all(string $sql, array $p = []): array { return q($sql, $p)->fetchAll(); }
function val(string $sql, array $p = []) { return q($sql, $p)->fetchColumn(); }

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function lang(): string { return $_SESSION['lang'] ?? 'en'; }
function t(string $en, string $fa): string { return lang() === 'fa' ? $fa : $en; }
function post(string $k, int $max = 200): string { return mb_substr(trim((string)($_POST[$k] ?? '')), 0, $max); }
function url(string $p = '', array $x = []): string { $x = ($p ? ['p' => $p] : []) + $x; return './' . ($x ? '?' . http_build_query($x) : ''); }
function go(string $to): void { header('Location: ' . $to); exit; }
function flash(string $m, string $kind = 'ok'): void { $_SESSION['flash'][] = [$kind, $m]; }
function fail(string $m): void { http_response_code(500); echo '<!doctype html><meta charset="utf-8"><title>Portal</title><p style="font:16px system-ui;padding:40px">' . h($m) . '</p>'; exit; }

function start(): void {
    $https = (($_SERVER['HTTPS'] ?? '') === 'on') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('mzportal');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/portal/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Lax']);
    ini_set('session.use_strict_mode', '1');
    session_start();
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    if ($https) header('Strict-Transport-Security: max-age=15552000');
    header('Permissions-Policy: camera=(), microphone=(' . (AREA === 'staff' ? 'self' : '') . '), geolocation=()');  // staff may record a voice message in the chat
    header('Cross-Origin-Opener-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'; base-uri 'none'");
    if (isset($_GET['lang']) && in_array($_GET['lang'], ['en', 'fa'], true)) $_SESSION['lang'] = $_GET['lang'];
    if (isset($_SESSION['uid'])) {
        if (time() - ($_SESSION['seen'] ?? 0) > (AREA === 'staff' ? 2 : 8) * 3600) {
            if (keep_uid() === (int)$_SESSION['uid']) { $_SESSION['kept'] = 1; unset($_SESSION['pw_t']); $_SESSION['seen'] = time(); }  // a kept device stays in, but private actions ask for the password again
            else { $l = lang(); $_SESSION = ['lang' => $l]; session_regenerate_id(true); }
        }
        elseif (($_GET['p'] ?? '') !== 'ping') $_SESSION['seen'] = time();  // the quiet background check does not keep a session alive
    } elseif (empty($_SESSION['pre']) && ($ku = keep_uid())) {  // "keep me signed in on this device": open the portal without asking again
        $l = lang(); session_regenerate_id(true); $_SESSION = ['uid' => $ku, 'seen' => time(), 'lang' => $l, 'kept' => 1, 'sv' => (int)val('SELECT sess_v FROM users WHERE id=?', [$ku])];
        logit('Signed in', 'kept device', one('SELECT * FROM users WHERE id=?', [$ku]));
    }
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(24));
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? ''))) {
        if (!$_POST && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 1048576) { flash(t('That file is too big. The limit is 10 MB.', 'این فایل بسیار بزرگ است. حد آن ۱۰ مگابایت است.'), 'bad'); go('./' . ($_SERVER['QUERY_STRING'] ?? '' ? '?' . $_SERVER['QUERY_STRING'] : '')); }
        flash(t('Your session expired. Please try again.', 'نشست شما تمام شد. لطفاً دوباره تلاش کنید.'), 'bad');
        go(url());
    }
}

function csrf(): string { return '<input type="hidden" name="csrf" value="' . h($_SESSION['csrf']) . '">'; }

function me(): ?array {
    static $u = false;
    if ($u !== false) return $u;
    $u = null;
    if (!empty($_SESSION['uid'])) {
        $u = one('SELECT * FROM users WHERE id=? AND active=1', [$_SESSION['uid']]);
        if ($u && (int)($_SESSION['sv'] ?? 0) !== (int)($u['sess_v'] ?? 0)) $u = null;  // signed out from another device
        if (!$u) unset($_SESSION['uid']);
    }
    return $u;
}

function need(string ...$roles): array {
    $u = me();
    if (!$u) go(url('login'));
    if ($u['must_change'] && ($_GET['p'] ?? '') !== 'password') go(url('password'));
    if ($roles && !in_array($u['role'], $roles, true)) { http_response_code(403); page(t('Not allowed', 'اجازه ندارید'), '<div class="pp-card"><p>' . t('You do not have access to this page.', 'شما به این صفحه دسترسی ندارید.') . '</p></div>'); }
    return $u;
}

// teachers may only open their own classes; admins may open any
function own_class(int $id): array {
    $u = need('admin', 'teacher', 'coordinator');
    $c = one('SELECT c.*, u.name AS teacher FROM classes c LEFT JOIN users u ON u.id=c.teacher_id WHERE c.id=?', [$id]);
    if (!$c || ($u['role'] === 'teacher' && (int)$c['teacher_id'] !== (int)$u['id'])) { http_response_code(404); page(t('Not found', 'پیدا نشد'), '<div class="pp-card"><p>' . t('This class was not found.', 'این صنف پیدا نشد.') . '</p></div>'); }
    return $c;
}

// the activity log: who did what, and when (kept for one year)
function logit(string $act, string $detail = '', ?array $by = null): void {
    $by ??= me();
    q('INSERT INTO log(at,uid,who,act,detail,ip) VALUES(?,?,?,?,?,?)', [date('c'), $by['id'] ?? null, $by ? $by['name'] . ' (' . $by['login'] . ')' : '', $act, mb_substr($detail, 0, 200), (string)($_SERVER['REMOTE_ADDR'] ?? '')]);
    if (random_int(1, 50) === 1) q('DELETE FROM log WHERE at<?', [date('c', time() - 366 * 86400)]);
}
// asks an admin for their own password again before private data leaves the portal
function pw_again(array $u): bool { $ok = password_verify((string)($_POST['mypw'] ?? ''), (string)val('SELECT pass FROM users WHERE id=?', [$u['id']])); if ($ok) $_SESSION['pw_t'] = time(); return $ok; }
function pw_field(): string { return '<label>' . t('Your password, to confirm it is you', 'رمز شما، برای تأیید') . '<input type="password" name="mypw" required autocomplete="current-password"></label>'; }
function tries(string $k, int $secs): int { q('DELETE FROM attempts WHERE t<?', [time() - 1800]); return (int)val('SELECT COUNT(*) FROM attempts WHERE k=? AND t>=?', [$k, time() - $secs]); }
function too_many(string $k): bool { return tries($k, 900) >= 8; }
// ---- the lock: 5 wrong tries close an account for 30 minutes; an admin (or the student's teacher) can open it sooner ----
const LOCK_TRIES = 5; const LOCK_SECS = 1800; const TRUST_DAYS = 30;
function locked(array $u): bool { return (int)($u['lock_until'] ?? 0) > time(); }
function lock_msg(): string { return t('Too many wrong tries. This account is locked for 30 minutes. To open it sooner, please contact the Maktab admin' . (AREA === 'staff' ? '.' : ' or your teacher.'), 'تلاش اشتباه زیاد شد. این حساب برای ۳۰ دقیقه قفل است. برای باز شدن زودتر، لطفاً با مدیر مکتب' . (AREA === 'staff' ? ' تماس بگیرید.' : ' یا استاد خود تماس بگیرید.')); }
function fail_login(array $u): bool {
    q('UPDATE users SET fails=fails+1 WHERE id=?', [$u['id']]);
    if ((int)val('SELECT fails FROM users WHERE id=?', [$u['id']]) < LOCK_TRIES) return false;
    q('UPDATE users SET fails=0, lock_until=? WHERE id=?', [time() + LOCK_SECS, $u['id']]);
    logit('Account locked', $u['login'] . ': ' . LOCK_TRIES . ' wrong tries', []);
    $en = $u['name'] . ' (' . role_name_en($u['role']) . ') is locked after 5 wrong tries. Open to unlock.'; $fa = $u['name'] . ' بعد از ۵ تلاش اشتباه قفل شد. برای باز کردن اینجا بزنید.';
    notify(admin_ids(), 'lock', $en, $fa, './?p=help&q=' . rawurlencode($u['login']), 'lock' . $u['id']);
    $tch = array_column(all('SELECT DISTINCT c.teacher_id FROM students s JOIN classes c ON c.id=s.class_id WHERE s.parent_id=? AND c.teacher_id IS NOT NULL', [$u['id']]), 'teacher_id');
    if ($tch) notify($tch, 'lock', $en, $fa, './', 'lock' . $u['id']);
    return true;
}
// someone pressed "Forgot password": tell the admins (and the student's teacher). Staff check who it is, then an admin gives a temporary password.
function forgot_ask(array $u): void {
    if ($u['forgot_at'] && strtotime((string)$u['forgot_at']) > time() - 1800) return;  // asked a moment ago: no second alert
    q('UPDATE users SET forgot_at=? WHERE id=?', [date('c'), $u['id']]);
    logit('Asked for a new password', $u['login'], []);
    $en = $u['name'] . ' (' . role_name_en($u['role']) . ') forgot their password and asks for a new one.'; $fa = $u['name'] . ' رمز خود را فراموش کرده و رمز نو می‌خواهد.';
    notify(array_diff(admin_ids(), [(int)$u['id']]), 'lock', $en . ' Check it is really them, then open to give a temporary password.', $fa . ' مطمئن شوید خودش است، بعد برای دادن رمز موقت اینجا بزنید.', './?p=help&q=' . rawurlencode($u['login']), 'fg' . $u['id']);
    $tch = array_column(all('SELECT DISTINCT c.teacher_id FROM students s JOIN classes c ON c.id=s.class_id WHERE s.parent_id=? AND c.teacher_id IS NOT NULL', [$u['id']]), 'teacher_id');
    if ($tch) notify($tch, 'lock', $en . ' An admin gives the new password under Login help.', $fa . ' مدیر در «کمک ورود» رمز نو می‌دهد.', './', 'fg' . $u['id']);
}
function forgot_done(int $id): void { q('UPDATE users SET forgot_at=NULL WHERE id=?', [$id]); q('DELETE FROM notes WHERE k=?', ['fg' . $id]); }
// ---- chat helpers ----
function chat_emb(): array { return isset($_GET['emb']) ? ['emb' => 1] : []; }
// ---- progress, badges and the term report ----
function stu_access(array $u, int $sid): ?array {  // the student, only if this person may see them
    $s = one('SELECT s.*, c.name AS cname, c.teacher_id, t.name AS teacher FROM students s LEFT JOIN classes c ON c.id=s.class_id LEFT JOIN users t ON t.id=c.teacher_id WHERE s.id=?', [$sid]);
    if (!$s) return null;
    if (in_array($u['role'], ['admin', 'coordinator'], true)) return $s;
    if ($u['role'] === 'teacher') return (int)$s['teacher_id'] === (int)$u['id'] ? $s : null;
    return (int)$s['parent_id'] === (int)$u['id'] && $s['active'] ? $s : null;
}
function stu_stats(array $s, string $from, string $to): array {
    $sid = (int)$s['id']; $cid = (int)$s['class_id'];
    $att = array_fill_keys(ATT, 0);
    foreach (all('SELECT status, COUNT(*) n FROM attendance WHERE student_id=? AND day BETWEEN ? AND ? GROUP BY status', [$sid, $from, $to]) as $r) if (isset($att[$r['status']])) $att[$r['status']] = (int)$r['n'];
    $tot = array_sum($att); $streak = 0;
    foreach (all('SELECT status FROM attendance WHERE student_id=? AND day BETWEEN ? AND ? ORDER BY day DESC LIMIT 80', [$sid, $from, $to]) as $r) { if (in_array($r['status'], ['P', 'L'], true)) $streak++; elseif ($r['status'] !== 'E') break; }
    $pts = all('SELECT day, amount, reason FROM points WHERE student_id=? AND day BETWEEN ? AND ? ORDER BY day', [$sid, $from, $to]); $ptot = (int)array_sum(array_column($pts, 'amount'));
    $weeks = []; foreach ($pts as $r) { $w = date('Y-m-d', strtotime('monday this week', strtotime($r['day']))); $weeks[$w] = ($weeks[$w] ?? 0) + (int)$r['amount']; }
    $rank = $cid && $ptot > 0 ? 1 + (int)val('SELECT COUNT(*) FROM (SELECT SUM(p.amount) t FROM points p JOIN students x ON x.id=p.student_id AND x.active=1 WHERE p.class_id=? AND p.day BETWEEN ? AND ? GROUP BY p.student_id) WHERE t>?', [$cid, $from, $to, $ptot]) : 0;
    $hw = all('SELECT w.title, w.due, (SELECT 1 FROM work_done d WHERE d.work_id=w.id AND d.student_id=?) AS done FROM work w WHERE w.class_id=? AND substr(w.created,1,10) BETWEEN ? AND ? ORDER BY w.id', [$sid, $cid, $from, $to]);
    $ex = all('SELECT e.title, e.day, e.max, r.mark, r.feedback FROM results r JOIN exams e ON e.id=r.exam_id WHERE r.student_id=? AND e.day BETWEEN ? AND ? ORDER BY e.day', [$sid, $from, $to]);
    $best = 0; foreach ($ex as $e) if ($e['mark'] !== null && $e['max'] > 0) $best = max($best, (int)round(100 * $e['mark'] / $e['max']));
    return ['att' => $att, 'tot' => $tot, 'pct' => $tot ? (int)round(100 * ($att['P'] + $att['L']) / $tot) : null, 'streak' => $streak, 'pts' => $pts, 'ptot' => $ptot, 'weeks' => $weeks, 'rank' => $rank, 'hw' => $hw, 'hwd' => count(array_filter($hw, fn($w) => $w['done'])), 'ex' => $ex, 'best' => $best];
}
function stu_badges(array $x): array {  // [sign, name, how to earn it, earned]
    return [
        ['🔥', t('5 in a row', '۵ بار پشت سر هم'), t('Come to 5 classes in a row', '۵ درس پشت سر هم حاضر باشید'), $x['streak'] >= 5],
        ['🚀', t('10 in a row', '۱۰ بار پشت سر هم'), t('Come to 10 classes in a row', '۱۰ درس پشت سر هم حاضر باشید'), $x['streak'] >= 10],
        ['🕊️', t('Never absent', 'بدون غیرحاضری'), t('No absences this term', 'بدون غیرحاضری در این ترم'), $x['tot'] >= 3 && $x['att']['A'] === 0],
        ['✅', t('Homework hero', 'قهرمان کار خانگی'), t('Finish every homework', 'همه کارهای خانگی را تمام کنید'), count($x['hw']) > 0 && $x['hwd'] === count($x['hw'])],
        ['⭐', t('50 points', '۵۰ امتیاز'), t('Collect 50 points', '۵۰ امتیاز جمع کنید'), $x['ptot'] >= 50],
        ['🏆', t('100 points', '۱۰۰ امتیاز'), t('Collect 100 points', '۱۰۰ امتیاز جمع کنید'), $x['ptot'] >= 100],
        ['🥇', t('Top 3', 'سه نفر اول'), t('Be in the top 3 of your class', 'در سه نفر اول صنف باشید'), $x['rank'] >= 1 && $x['rank'] <= 3],
        ['📖', t('Great exam', 'امتحان عالی'), t('Get 90% or more in an exam', 'در یک امتحان ۹۰٪ یا بیشتر بگیرید'), $x['best'] >= 90],
    ];
}
function bars_svg(array $rows, string $unit = ''): string {  // [[label, value], ...] as a small bar chart
    if (!$rows) return '';
    $max = max(1, max(array_column($rows, 1))); $n = count($rows); $bw = 46; $w = $n * $bw + 10; $o = '<svg class="pp-bars" viewBox="0 0 ' . $w . ' 150" role="img" preserveAspectRatio="xMidYMid meet" style="max-width:' . (int)($w * 1.7) . 'px">';
    foreach ($rows as $i => [$lb, $v]) { $h = (int)round(96 * $v / $max); $x = 5 + $i * $bw;
        $o .= '<rect x="' . ($x + 8) . '" y="' . (118 - $h) . '" width="30" height="' . max(2, $h) . '" rx="6" class="b"><title>' . h($lb) . ': ' . h((string)$v) . $unit . '</title></rect><text x="' . ($x + 23) . '" y="' . (112 - $h) . '" class="v">' . h((string)$v) . $unit . '</text><text x="' . ($x + 23) . '" y="136" class="l">' . h($lb) . '</text>'; }
    return $o . '</svg>';
}
function chat_dm(int $a, int $b): string { return 'dm:' . min($a, $b) . '-' . max($a, $b); }
// which child a student or family login is chatting as (0 for staff, or when a family has not chosen a child yet)
function chat_sid(array $u): int {
    if (!in_array($u['role'], ['student', 'family'], true)) return 0;
    $ids = array_map('intval', array_column(all('SELECT id FROM students WHERE parent_id=? AND active=1 ORDER BY id', [$u['id']]), 'id'));
    if ($u['role'] === 'student') return $ids[0] ?? 0;
    $k = (int)($_SESSION['kid'] ?? 0);
    return in_array($k, $ids, true) ? $k : (count($ids) === 1 ? $ids[0] : 0);
}
// every chat this person may open. w = may write, mod = may remove messages and manage the chat, cnt = counts in the red number
function chat_rooms(array $u, int $sid = 0): array {
    static $memo = []; $mk = $u['id'] . ':' . $sid; if (isset($memo[$mk])) return $memo[$mk];
    $uid = (int)$u['id']; $role = $u['role']; $R = [];
    $gav = fn(string $i) => '<span class="pp-av sm pp-avg">' . ico($i) . '</span>';
    if (in_array($role, STAFF, true)) {
        $R['staff'] = ['q' => ['r' => 'staff'], 't' => t('Staff room', 'اتاق کارمندان'), 's' => t('Everyone on the staff', 'همه کارمندان'), 'hd' => t('Everyone on the staff can read this', 'همه کارمندان این را می‌خوانند'), 'av' => $gav('people'), 'w' => true, 'why' => '', 'mod' => $role === 'admin', 'cnt' => true, 'kind' => 'staff'];
        foreach (all("SELECT id,name,role FROM users WHERE active=1 AND role IN ('admin','teacher','coordinator') AND id<>? ORDER BY name", [$uid]) as $r)
            $R[chat_dm($uid, (int)$r['id'])] = ['q' => ['u' => (int)$r['id']], 't' => $r['name'], 's' => role_name($r['role']), 'hd' => role_name($r['role']) . ' · ' . t('Private, only you two', 'خصوصی، فقط شما دو نفر'), 'av' => avatar((int)$r['id'], $r['name'], 'sm'), 'w' => true, 'why' => '', 'mod' => false, 'cnt' => true, 'kind' => 'dm'];
        foreach (all("SELECT c.*, r.live, r.locked FROM classes c LEFT JOIN chat_rooms r ON r.room='class:'||c.id" . ($role === 'teacher' ? ' WHERE c.teacher_id=' . $uid : '') . ' ORDER BY c.name') as $c) {
            $live = (int)$c['live']; $lk = (int)$c['locked'];
            if ($role === 'coordinator' && !$live) continue;
            $R['class:' . $c['id']] = ['q' => ['r' => 'c' . $c['id']], 't' => $c['name'], 's' => $live ? ($lk ? t('Only teachers write', 'فقط استادان می‌نویسند') : t('Class chat', 'گفتگوی صنف')) : t('Chat is off', 'گفتگو خاموش است'), 'hd' => t('Class chat with the students', 'گفتگوی صنف با شاگردان'), 'av' => $gav('cap'), 'w' => $role !== 'coordinator' && $live, 'why' => '', 'mod' => $role !== 'coordinator', 'cnt' => $role === 'teacher' && $live, 'kind' => 'class', 'cid' => (int)$c['id'], 'live' => $live, 'locked' => $lk];
        }
        if ($role !== 'coordinator') foreach (all("SELECT room, MAX(id) mid FROM chat_msgs WHERE room LIKE 'pm:%' GROUP BY room ORDER BY mid DESC") as $x) {
            if (!preg_match('/^pm:(\d+)-(\d+)$/', $x['room'], $mm) || ($role === 'teacher' && (int)$mm[2] !== $uid)) continue;
            $st = one('SELECT s.*, c.name AS cname FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.id=?', [(int)$mm[1]]); if (!$st) continue;
            $tn = $role === 'admin' ? (string)val('SELECT name FROM users WHERE id=?', [(int)$mm[2]]) : '';
            $R[$x['room']] = ['q' => ['r' => 'p' . $mm[1] . '-' . $mm[2]], 't' => $st['name'], 's' => $role === 'admin' ? t('with', 'با') . ' ' . $tn : (string)($st['cname'] ?? ''), 'hd' => $role === 'admin' ? t('Student and', 'شاگرد و') . ' ' . $tn . ' · ' . t('you are only reading', 'شما فقط می‌خوانید') : (string)($st['cname'] ?? '') . ' · ' . t('The Maktab office can also read this', 'دفتر مکتب هم می‌تواند این را بخواند'), 'av' => avatar(pid($st), $st['name'], 'sm'), 'w' => $role === 'teacher', 'why' => '', 'mod' => $role === 'admin', 'cnt' => $role === 'teacher', 'kind' => 'pm', 'sid' => (int)$mm[1], 'tid' => (int)$mm[2]];
        }
    } elseif ($sid) {
        $st = one("SELECT s.*, c.name AS cname, c.teacher_id, r.live, r.locked FROM students s JOIN classes c ON c.id=s.class_id LEFT JOIN chat_rooms r ON r.room='class:'||c.id WHERE s.id=? AND s.parent_id=? AND s.active=1", [$sid, $uid]);
        if ($st && (int)$st['live']) {
            $rk = 'class:' . $st['class_id']; $mu = (bool)val('SELECT 1 FROM chat_mute WHERE room=? AND sid=?', [$rk, $sid]); $lk = (int)$st['locked'];
            $R[$rk] = ['q' => ['r' => 'c' . $st['class_id']], 't' => $st['cname'], 's' => t('Class chat', 'گفتگوی صنف'), 'hd' => t('Class chat', 'گفتگوی صنف'), 'av' => $gav('cap'), 'w' => !$mu && !$lk, 'why' => $mu ? t('Your teacher has paused your writing in this chat. You can still read it.', 'استاد نوشتن شما را در این گفتگو متوقف کرده است. هنوز می‌توانید بخوانید.') : ($lk ? t('Only the teacher can write here right now.', 'فعلاً فقط استاد می‌تواند اینجا بنویسد.') : ''), 'mod' => false, 'cnt' => true, 'kind' => 'class', 'cid' => (int)$st['class_id'], 'live' => 1, 'locked' => $lk];
            $tc = $st['teacher_id'] ? one('SELECT id,name FROM users WHERE id=? AND active=1', [$st['teacher_id']]) : null;
            if ($tc) $R['pm:' . $sid . '-' . $tc['id']] = ['q' => ['r' => 'p' . $sid . '-' . $tc['id']], 't' => $tc['name'], 's' => t('Your teacher · private', 'استاد شما · خصوصی'), 'hd' => t('Private with your teacher. The Maktab office can also read this.', 'خصوصی با استاد شما. دفتر مکتب هم می‌تواند این را بخواند.'), 'av' => avatar((int)$tc['id'], $tc['name'], 'sm'), 'w' => true, 'why' => '', 'mod' => false, 'cnt' => true, 'kind' => 'pm', 'sid' => $sid, 'tid' => (int)$tc['id']];
        }
    }
    return $memo[$mk] = $R;
}
function chat_unread(array $u, int $sid = 0, string $room = ''): int {
    $rs = $room !== '' ? [$room] : array_keys(array_filter(chat_rooms($u, $sid), fn($r) => $r['cnt']));
    if (!$rs) return 0;
    $in = implode(',', array_map(fn($r) => db()->quote($r), $rs)); $uid = (int)$u['id'];
    return (int)val("SELECT COUNT(*) FROM chat_msgs m WHERE m.room IN ($in) AND NOT (" . ($sid ? 'm.sid=' . $sid : 'm.uid=' . $uid . ' AND m.sid=0') . ") AND m.del=0 AND m.id>COALESCE((SELECT last_id FROM chat_seen s WHERE s.uid=? AND s.room=m.room),0)", [$uid]);
}
const CHAT_EMO = ['👍', '❤️', '🤲', '😊'];
function chat_rx(array $ids, int $uid, int $sid): array {
    $o = []; if (!$ids) return $o;
    foreach (all('SELECT msg_id, emo, COUNT(*) n, MAX(CASE WHEN uid=' . $uid . ' AND sid=' . $sid . ' THEN 1 ELSE 0 END) me FROM chat_react WHERE msg_id IN (' . implode(',', array_map('intval', $ids)) . ') GROUP BY msg_id, emo ORDER BY emo') as $r) $o[(int)$r['msg_id']][(int)$r['emo']] = [(int)$r['n'], (bool)$r['me']];
    return $o;
}
function chat_rxbar(int $id, array $rx, bool $can): string {
    $f = fn(int $e, string $in, string $cls) => $can ? '<form method="post" action="' . url('chat', chat_emb()) . '">' . csrf() . '<input type="hidden" name="do" value="react"><input type="hidden" name="id" value="' . $id . '"><input type="hidden" name="emo" value="' . $e . '"><button class="pp-rxb ' . $cls . '">' . $in . '</button></form>' : '<span class="pp-rxb ' . $cls . '">' . $in . '</span>';
    $h = '';
    foreach ($rx as $e => [$n, $me]) if (isset(CHAT_EMO[$e])) $h .= $f($e, CHAT_EMO[$e] . ' <b>' . $n . '</b>', $me ? 'on' : '');
    if ($can) { $h .= '<details class="pp-rxa"><summary title="' . t('React', 'واکنش') . '" aria-label="' . t('React', 'واکنش') . '">☺</summary><div>'; foreach (CHAT_EMO as $e => $x) $h .= $f($e, $x, ''); $h .= '</div></details>'; }
    return $h;
}
// the small line under the messages: who is typing, or "Seen" under your last private message
function chat_status(string $room, array $R, array $u, int $sid): string {
    $uid = (int)$u['id'];
    $ty = all('SELECT uid, sid FROM chat_typing WHERE room=? AND at>? AND NOT (uid=? AND sid=?)', [$room, time() - 6, $uid, $sid]);
    if (count($ty) > 1) return t('Several people are typing…', 'چند نفر در حال نوشتن هستند…');
    if ($ty) return (string)($ty[0]['sid'] ? val('SELECT name FROM students WHERE id=?', [$ty[0]['sid']]) : val('SELECT name FROM users WHERE id=?', [$ty[0]['uid']])) . ' ' . t('is typing…', 'در حال نوشتن است…');
    if (in_array($R['kind'], ['dm', 'pm'], true) && $R['w']) {
        $lm = one('SELECT id, uid, sid FROM chat_msgs WHERE room=? AND del=0 ORDER BY id DESC LIMIT 1', [$room]);
        if ($lm && ($sid ? (int)$lm['sid'] === $sid : ((int)$lm['uid'] === $uid && !$lm['sid']))) {
            $other = $R['kind'] === 'dm' ? (int)$R['q']['u'] : ($sid ? (int)$R['tid'] : (int)val('SELECT parent_id FROM students WHERE id=?', [$R['sid']]));
            if ((int)val('SELECT last_id FROM chat_seen WHERE uid=? AND room=?', [$other, $room]) >= (int)$lm['id']) return '✓ ' . t('Seen', 'دیده شد');
        }
    }
    return '';
}
// a photo is saved again as a clean JPEG (no hidden data such as the place it was taken); a sound file is kept as it is. Returns [stored name, type, error]
function chat_save_file(array $f): array {
    if (($f['error'] ?? 4) !== 0 || !is_uploaded_file($f['tmp_name'])) return ['', '', t('The file could not be uploaded. It may be too big.', 'فایل بارگذاری نشد. شاید بسیار بزرگ باشد.')];
    if ($f['size'] > 8388608) return ['', '', t('The file is too big (8 MB at most).', 'فایل بسیار بزرگ است (حداکثر ۸ MB).')];
    $stored = bin2hex(random_bytes(16)); $dst = files_dir() . '/' . $stored;
    $in = @getimagesize($f['tmp_name']);
    if ($in && in_array($in[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
        if ($in[0] * $in[1] > 40000000) return ['', '', t('This picture is too large.', 'این عکس بسیار بزرگ است.')];
        $im = $in[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($f['tmp_name']) : ($in[2] === IMAGETYPE_PNG ? @imagecreatefrompng($f['tmp_name']) : @imagecreatefromwebp($f['tmp_name']));
        if (!$im) return ['', '', t('This picture could not be read.', 'این عکس خوانده نشد.')];
        if ($in[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) { $deg = [3 => 180, 6 => 270, 8 => 90][(int)((@exif_read_data($f['tmp_name']) ?: [])['Orientation'] ?? 1)] ?? 0; if ($deg && ($r = imagerotate($im, $deg, 0))) $im = $r; }
        $w = imagesx($im); $hh = imagesy($im); $k = min(1, 1600 / max($w, $hh)); $nw = max(1, (int)round($w * $k)); $nh = max(1, (int)round($hh * $k));
        $o = imagecreatetruecolor($nw, $nh); imagefill($o, 0, 0, imagecolorallocate($o, 255, 255, 255)); imagecopyresampled($o, $im, 0, 0, 0, 0, $nw, $nh, $w, $hh);
        return imagejpeg($o, $dst, 82) ? [$stored, 'img', ''] : ['', '', t('The file could not be saved. Please try again.', 'فایل ذخیره نشد. لطفاً دوباره تلاش کنید.')];
    }
    $mime = class_exists('finfo') ? (string)(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : '';
    $ok = ['audio/mpeg' => 'audio/mpeg', 'audio/mp4' => 'audio/mp4', 'audio/x-m4a' => 'audio/mp4', 'video/mp4' => 'audio/mp4', 'audio/ogg' => 'audio/ogg', 'application/ogg' => 'audio/ogg', 'audio/webm' => 'audio/webm', 'video/webm' => 'audio/webm', 'audio/wav' => 'audio/wav', 'audio/x-wav' => 'audio/wav', 'audio/aac' => 'audio/aac', 'audio/x-hx-aac-adts' => 'audio/aac'];
    if (!isset($ok[$mime])) return ['', '', t('Please send a photo (JPG or PNG) or a sound file.', 'لطفاً عکس (JPG یا PNG) یا فایل صوتی بفرستید.')];
    return move_uploaded_file($f['tmp_name'], $dst) ? [$stored, $ok[$mime], ''] : ['', '', t('The file could not be saved. Please try again.', 'فایل ذخیره نشد. لطفاً دوباره تلاش کنید.')];
}
function chat_bubble(array $m, array $u, array $R, int $sid = 0): string {
    $ms = (int)$m['sid']; $mine = $sid ? $ms === $sid : ((int)$m['uid'] === (int)$u['id'] && !$ms);
    $name = (string)($ms ? ($m['sname'] ?? '?') : ($m['who'] ?? '?'));
    $group = in_array($R['kind'], ['staff', 'class'], true); $act = '';
    $f = fn(string $do, string $label, string $cls = '') => '<form method="post" action="' . url('chat', chat_emb()) . '">' . csrf() . '<input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . (int)$m['id'] . '"><button class="pp-link sm ' . $cls . '">' . $label . '</button></form>';
    if (!$m['del']) {
        if ($R['w']) $act .= '<a class="pp-link sm pp-rep" href="' . url('chat', $R['q'] + chat_emb() + ['re' => (int)$m['id']]) . '" data-re="' . (int)$m['id'] . '">' . t('Reply', 'پاسخ') . '</a>';
        if ($R['mod'] && $m['rep']) $act .= $f('fine', t('It is fine', 'مشکلی ندارد'));
        if ($mine || $R['mod']) $act .= $f('del', t('Remove', 'حذف'), 'bad');
        if ($R['mod'] && $R['kind'] === 'class' && $ms) $act .= $f('mute', t('Pause this student', 'توقف نوشتن این شاگرد'));
        if ($R['mod'] && in_array($R['kind'], ['staff', 'class'], true)) $act .= $f('pin', t('Pin', 'سنجاق'));
        if ($sid && !$mine && !$m['rep']) $act .= $f('rep', t('Report', 'گزارش'));
    }
    $quote = !empty($m['re']) && isset($m['rbody']) ? '<blockquote class="pp-cq"><b>' . h((string)($m['rname'] ?? '')) . '</b>' . h(!empty($m['rdel']) ? t('Message removed', 'پیام حذف شد') : ($m['rbody'] !== '' ? mb_substr(preg_replace('/\s+/u', ' ', $m['rbody']), 0, 90) : t('Photo or voice message', 'عکس یا پیام صوتی'))) . '</blockquote>' : '';
    $media = ''; $fu = url('chatfile', ['id' => (int)$m['id']]);
    if (!$m['del'] && !empty($m['file'])) $media = ($m['ftype'] ?? '') === 'img' ? '<a class="pp-cimg" href="' . $fu . '" target="_blank" rel="noopener"><img src="' . $fu . '" alt="' . t('Photo', 'عکس') . '" loading="lazy"></a>' : '<audio class="pp-caud" controls preload="none" src="' . $fu . '"></audio>';
    $txt = $m['del'] ? '<p><i>' . t('Message removed', 'پیام حذف شد') . '</i></p>' : ($m['body'] !== '' ? '<p>' . nl2br(h($m['body'])) . '</p>' : '');
    return '<div class="pp-cm' . ($mine ? ' me' : '') . ($m['del'] ? ' gone' : '') . '" data-id="' . (int)$m['id'] . '">' . ($mine ? '' : ($ms ? avatar(pid(['id' => $ms, 'parent_id' => $m['sparent'] ?? 0]), $name, 'sm') : avatar((int)$m['uid'], $name, 'sm')))
        . '<div class="pp-cw"><div class="pp-cb">' . ($group && !$mine ? '<b>' . h($name) . ($R['kind'] === 'class' && !$ms ? ' <span class="pp-ctag">' . t('Teacher', 'استاد') . '</span>' : '') . '</b>' : '')
        . $quote . $media . $txt . '<small>' . h(nice_when($m['at'])) . '</small></div>'
        . ($m['del'] ? '' : '<div class="pp-rx" data-rx="' . (int)$m['id'] . '">' . chat_rxbar((int)$m['id'], $m['rx'] ?? [], (bool)$R['w']) . '</div>')
        . ($R['mod'] && $m['rep'] && !$m['del'] ? '<span class="pp-chip aA pp-crep">' . t('Reported', 'گزارش شده') . '</span>' : '') . ($act !== '' ? '<div class="pp-ca">' . $act . '</div>' : '') . '</div></div>';
}
function role_name_en(string $r): string { return ['family' => 'family', 'admin' => 'admin', 'teacher' => 'teacher', 'coordinator' => 'coordinator', 'student' => 'student'][$r] ?? $r; }
function unlock_user(int $id): void { q('UPDATE users SET fails=0, lock_until=0 WHERE id=?', [$id]); q('DELETE FROM notes WHERE k=?', ['lock' . $id]); }
// ---- two-step login: a 6-digit code from an authenticator app (made on the phone, works without internet) ----
function b32(string $b): string { $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; foreach (str_split($b) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT); $o = ''; foreach (str_split($bits, 5) as $x) $o .= $a[bindec(str_pad($x, 5, '0'))]; return $o; }
function b32d(string $s): string { $a = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; $bits = ''; foreach (str_split(strtoupper($s)) as $c) { $i = strpos($a, $c); if ($i !== false) $bits .= str_pad(decbin($i), 5, '0', STR_PAD_LEFT); } $o = ''; foreach (str_split($bits, 8) as $x) if (strlen($x) === 8) $o .= chr(bindec($x)); return $o; }
function totp_at(string $sec, int $step): string { $h = hash_hmac('sha1', pack('J', $step), b32d($sec), true); $o = ord($h[19]) & 15; $n = ((ord($h[$o]) & 127) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]); return str_pad((string)($n % 1000000), 6, '0', STR_PAD_LEFT); }
// the time step a code belongs to (one step either side is fine), or 0; a code is never accepted twice
function totp_step(string $sec, string $code, int $after = 0): int { if ($sec === '') return 0; $now = intdiv(time(), 30); for ($i = -1; $i <= 1; $i++) if ($now + $i > $after && hash_equals(totp_at($sec, $now + $i), $code)) return $now + $i; return 0; }
function tfa_backup(int $uid): array { q('DELETE FROM tfa_codes WHERE uid=?', [$uid]); $o = []; for ($i = 0; $i < 8; $i++) { $c = substr(new_password(), 0, 8); q('INSERT INTO tfa_codes VALUES(?,?)', [$uid, hash('sha256', $c)]); $o[] = substr($c, 0, 4) . '-' . substr($c, 4); } return $o; }
function tfa_clear(int $uid): void { q("UPDATE users SET totp='', totp_on=0, totp_last=0 WHERE id=?", [$uid]); q('DELETE FROM tfa_codes WHERE uid=?', [$uid]); q('DELETE FROM tfa_dev WHERE uid=?', [$uid]); q('DELETE FROM keep WHERE uid=?', [$uid]); }
function tfa_trusted(int $uid): bool { $c = (string)($_COOKIE['mz_td'] ?? ''); return $c !== '' && (bool)val('SELECT 1 FROM tfa_dev WHERE uid=? AND h=? AND exp>?', [$uid, hash('sha256', $c), time()]); }
function tfa_trust(int $uid): void {
    $c = bin2hex(random_bytes(32)); $exp = time() + TRUST_DAYS * 86400;
    q('DELETE FROM tfa_dev WHERE exp<?', [time()]); q('INSERT INTO tfa_dev VALUES(?,?,?)', [$uid, hash('sha256', $c), $exp]);
    setcookie('mz_td', $c, ['expires' => $exp, 'path' => '/portal/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
}
// ---- keep me signed in on this device (staff only, 30 days from a full sign-in) ----
const KEEP_DAYS = 30;
function keep_cookie(string $v, int $exp): void { setcookie('mz_keep', $v, ['expires' => $exp, 'path' => '/portal/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']); }
function keep_set(int $uid): void { $c = bin2hex(random_bytes(32)); $exp = time() + KEEP_DAYS * 86400; q('DELETE FROM keep WHERE exp<?', [time()]); q('INSERT INTO keep VALUES(?,?,?)', [$uid, hash('sha256', $c), $exp]); keep_cookie($c, $exp); }
function keep_uid(): int { $c = (string)($_COOKIE['mz_keep'] ?? ''); if ($c === '' || AREA !== 'staff') return 0; return (int)val("SELECT k.uid FROM keep k JOIN users u ON u.id=k.uid WHERE k.h=? AND k.exp>? AND u.active=1 AND u.lock_until<? AND u.role IN ('admin','teacher','coordinator')", [hash('sha256', $c), time(), time()]); }
function keep_drop(): void { $c = (string)($_COOKIE['mz_keep'] ?? ''); if ($c === '') return; q('DELETE FROM keep WHERE h=?', [hash('sha256', $c)]); keep_cookie('', 1); }
// every device of this person is signed out: kept devices, trusted devices and open sessions
function out_all(int $uid): void { q('DELETE FROM keep WHERE uid=?', [$uid]); q('DELETE FROM tfa_dev WHERE uid=?', [$uid]); q('UPDATE users SET sess_v=sess_v+1 WHERE id=?', [$uid]); }
// on a kept device, private actions (passwords, accounts, student details) first ask for the password
function fresh(): void {
    if (empty($_SESSION['kept']) || time() - (int)($_SESSION['pw_t'] ?? 0) < 1800) return;
    flash(t('For safety, type your password first. Then do the action again.', 'برای امنیت، اول رمز خود را بنویسید. بعد دوباره همان کار را انجام دهید.'), 'bad');
    go(url('confirm', ['to' => (string)($_GET['p'] ?? '')]));
}
// admins must have two-step login; for teachers and coordinators it is a choice
function tfa_must(array $u): bool { return $u['role'] === 'admin' && !$u['totp_on'] && !(getenv('PORTAL_DATA') && getenv('PORTAL_TEST_NO2FA')); }
function new_password(): string { $a = 'abcdefghjkmnpqrstuvwxyz23456789'; $s = ''; for ($i = 0; $i < 10; $i++) $s .= $a[random_int(0, strlen($a) - 1)]; return $s; }
function role_name(string $r): string { return ['family' => t('Family', 'خانواده'), 'admin' => t('Admin', 'مدیر'), 'teacher' => t('Teacher', 'استاد'), 'coordinator' => t('Coordinator', 'هماهنگ‌کننده'), 'student' => t('Student', 'شاگرد')][$r] ?? $r; }
function level_name(string $l): string { return ['new' => t('Beginner', 'مبتدی'), 'read' => t('Can read the Quran', 'قرآن خوانده می‌تواند'), 'memo' => t('Memorising', 'در حال حفظ')][$l] ?? ''; }
function gender_name(string $g): string { return ['m' => t('Boy / man', 'پسر / مرد'), 'f' => t('Girl / woman', 'دختر / زن')][$g] ?? ''; }
function initials(string $name): string { $w = preg_split('/\s+/u', trim($name)) ?: []; $o = ''; foreach (array_slice($w, 0, 2) as $x) $o .= mb_strtoupper(mb_substr($x, 0, 1)); return $o !== '' ? $o : '?'; }
function ico(string $n): string {
    $p = ['home' => '<path d="M4 11l8-7 8 7v9h-5v-6H9v6H4z"/>', 'swap' => '<path d="M4 8h13l-3-3M20 16H7l3 3"/>', 'chat' => '<path d="M4 5h16v11H9l-5 4z"/><path d="M8 9h8M8 12h5"/>', 'clip' => '<path d="M20 11l-8 8a5 5 0 01-7-7l8-8a3.5 3.5 0 015 5l-8 8a2 2 0 01-3-3l7-7"/>', 'inbox' => '<path d="M3 13l3-8h12l3 8v6H3z"/><path d="M3 13h5l1 3h6l1-3h5"/>', 'people' => '<circle cx="9" cy="8" r="3.2"/><path d="M3 19c0-3.3 2.7-5.5 6-5.5s6 2.2 6 5.5"/><circle cx="17.5" cy="9" r="2.4"/><path d="M16.5 13.6c2.6.2 4.5 2 4.5 4.9"/>', 'book' => '<path d="M4 5c3-1 5.5-.6 8 1 2.500-1.600 5-2 8-1v13c-3-1-5.500-.600-8 1-2.500-1.600-5-2-8-1z"/><path d="M12 6v13"/>', 'badge' => '<rect x="4" y="5" width="16" height="14" rx="3"/><circle cx="9.500" cy="11" r="2"/><path d="M6.500 16c.6-1.500 1.700-2.200 3-2.200s2.400.7 3 2.200M15 10h3M15 13.500h3"/>', 'bell' => '<path d="M6 16V11a6 6 0 0112 0v5l1.500 2h-15z"/><path d="M10 20a2 2 0 0 0 4 0"/>', 'cal' => '<rect x="4" y="5.500" width="16" height="14" rx="3"/><path d="M4 10h16M8.500 3.500v4M15.500 3.500v4"/>', 'check' => '<circle cx="12" cy="12" r="8.500"/><path d="M8.300 12.300l2.600 2.600 4.800-5.300"/>', 'star' => '<path d="M12 3.800l2.500 5.200 5.700.8-4.100 4 1 5.700-5.100-2.700-5.100 2.700 1-5.700-4.100-4 5.700-.8z"/>', 'pen' => '<path d="M4 20l1-4.500L16.500 4l3.500 3.500L8.500 19z"/><path d="M14 6.500l3.500 3.500"/>', 'file' => '<path d="M7 3.500h7l4 4V20.500H7z"/><path d="M14 3.500v4h4"/>', 'clock' => '<circle cx="12" cy="12" r="8.500"/><path d="M12 7.500V12l3 2"/>', 'lock' => '<rect x="5" y="10.500" width="14" height="9.500" rx="2.500"/><path d="M8.500 10.500V8a3.500 3.500 0 017 0v2.500"/>', 'cap' => '<path d="M2.500 9.500L12 5l9.500 4.500L12 14z"/><path d="M6.500 11.800V16c1.700 1.500 3.500 2.200 5.500 2.200s3.800-.7 5.500-2.200v-4.200"/>'][$n] ?? '';
    return '<svg class="pp-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . str_replace('00', '', $p) . '</svg>';
}
function age_of(string $dob): string { $x = strtotime($dob); return $x ? (string)(int)floor((time() - $x) / 31557600) : ''; }
// ---- family logins: one sign-in (email or phone + password) for all the children of a family ----
// date of birth as three simple lists (day, month, year): easy on a phone, no calendar to scroll
function dob_field(string $val = '', string $pre = ''): string {
    [$y, $m, $d] = preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $val, $x) ? [(int)$x[1], (int)$x[2], (int)$x[3]] : [0, 0, 0];
    $mn = lang() === 'fa' ? ['جنوری', 'فبروری', 'مارچ', 'اپریل', 'می', 'جون', 'جولای', 'اگست', 'سپتمبر', 'اکتوبر', 'نومبر', 'دسمبر'] : ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
    $D = []; for ($i = 1; $i <= 31; $i++) $D[$i] = (string)$i;
    $M = []; foreach ($mn as $i => $n) $M[$i + 1] = $n;
    $Y = []; for ($i = (int)date('Y'); $i >= 1930; $i--) $Y[$i] = (string)$i;
    return '<div class="pp-lab wide2"><span>' . t('Date of birth', 'تاریخ تولد') . ' *</span><span class="pp-dob"><select name="' . $pre . 'bd" required aria-label="' . t('Day', 'روز') . '">' . opts($D, $d ?: '', t('Day', 'روز')) . '</select><select name="' . $pre . 'bm" required aria-label="' . t('Month', 'ماه') . '">' . opts($M, $m ?: '', t('Month', 'ماه')) . '</select><select name="' . $pre . 'by" required aria-label="' . t('Year', 'سال') . '">' . opts($Y, $y ?: '', t('Year', 'سال')) . '</select></span></div>';
}
function dob_post(string $pre = ''): string {
    $raw = post($pre . 'dob', 10); if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw)) return $raw;
    $y = (int)post($pre . 'by', 4); $m = (int)post($pre . 'bm', 2); $d = (int)post($pre . 'bd', 2);
    return $y && checkdate($m ?: 13, $d, $y) ? sprintf('%04d-%02d-%02d', $y, $m, $d) : '';
}
function dob_ok(string $dob): bool { $t = strtotime($dob); return (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob) && $t && $t <= time() && $t >= strtotime('1920-01-01'); }
function age_chip(string $dob): string { return $dob === '' ? '' : '<span class="pp-chip aP">' . h(age_of($dob)) . ' ' . t('years old', 'ساله') . '</span>'; }
function reg_steps(int $on): string {
    $o = '<ol class="pp-stepper">';
    foreach ([t('Parent', 'والدین'), t('Children', 'فرزندان'), t('Check and send', 'بررسی و فرستادن')] as $i => $n) $o .= '<li class="' . ($i + 1 < $on ? 'done' : ($i + 1 === $on ? 'on' : '')) . '"><i>' . ($i + 1 < $on ? ico('check') : $i + 1) . '</i><span>' . $n . '</span></li>';
    return $o . '</ol>';
}
function norm_phone(string $s): string { $d = preg_replace('/\D/', '', $s) ?? ''; if (strlen($d) === 11 && str_starts_with($d, '61')) $d = '0' . substr($d, 2); return $d; }
function fam_ids(): array { static $f = null; return $f ??= array_map('intval', array_column(all("SELECT id FROM users WHERE role='family'"), 'id')); }
// whose picture to show for a student row: their own account, or (in a family) the child
function pid(array $s): int { $p = (int)($s['parent_id'] ?? 0); return $p && in_array($p, fam_ids(), true) ? -(int)($s['student_id'] ?? $s['id']) : $p; }
function find_user(string $in): ?array {
    $in = trim($in); $bare = ltrim($in, '@'); $u = null;
    // a username: as typed, without an @ in front, or with one (some old usernames were saved with the @). Capital letters do not matter, as long as only one username fits
    foreach (array_unique([$in, $bare, '@' . $bare]) as $try) {
        if ($try === '' || $try === '@') continue;
        $m = all('SELECT * FROM users WHERE lower(login)=lower(?) AND active=1 LIMIT 2', [$try]);
        if (count($m) === 1) { $u = $m[0]; break; }
    }
    if (!$u && str_contains($bare, '@')) return one("SELECT * FROM users WHERE role='family' AND active=1 AND email<>'' AND lower(email)=lower(?)", [$bare]);
    if (!$u && strlen($n = norm_phone($in)) >= 8) $u = one("SELECT * FROM users WHERE role='family' AND active=1 AND login=?", [$n]);
    return $u;
}
// '' when the phone and email are free to use, otherwise why not
function fam_clash(string $phone, string $email, int $skip = 0): string {
    $n = norm_phone($phone);
    if (strlen($n) < 8 || strlen($n) > 15) return t('Please type a correct phone number.', 'لطفاً شماره تلفن درست بنویسید.');
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) return t('The email address does not look right.', 'ایمیل درست به نظر نمی‌رسد.');
    $x = one("SELECT name FROM users WHERE id<>? AND (login=? OR (?<>'' AND lower(email)=lower(?)))", [$skip, $n, $email, $email]);
    return $x ? t('This phone number or email is already used by the login of', 'این شماره تلفن یا ایمیل قبلاً برای حساب این شخص استفاده شده:') . ' <b>' . h($x['name']) . '</b>. ' . t('One phone and one email can have only one login. Add the child to that family instead.', 'یک تلفن و یک ایمیل فقط یک حساب می‌تواند داشته باشد. شاگرد را به همان خانواده اضافه کنید.') : '';
}
function make_family(string $name, string $phone, string $email): array {
    $pw = new_password(); $n = norm_phone($phone);
    q("INSERT INTO users(name,login,phone,email,role,pass,must_change,created) VALUES(?,?,?,?,'family',?,1,?)", [$name, $n, $n, strtolower($email), password_hash($pw, PASSWORD_DEFAULT), date('c')]);
    return [(int)db()->lastInsertId(), $n, $pw];
}
// moves a student into a family login; their own student login (if any) is closed
function join_family(array $st, int $fid): void {
    $old = $st['parent_id'] ? one('SELECT * FROM users WHERE id=?', [$st['parent_id']]) : null;
    if ($old && $old['role'] === 'student') {
        $pf = photo_path((int)$old['id']); if (is_file($pf)) @rename($pf, photo_path(-(int)$st['id']));
        q('UPDATE sub_msgs SET by_id=? WHERE by_id=?', [$fid, $old['id']]);
        q("DELETE FROM users WHERE id=? AND role='student'", [$old['id']]);
    }
    q('UPDATE students SET parent_id=? WHERE id=?', [$fid, $st['id']]);
}
function free_login(string $want, string $name): string {
    $base = strtolower(preg_replace('/[^A-Za-z0-9._-]/', '', $want));
    if (strlen($base) < 3) { $base = strtolower(preg_replace('/[^A-Za-z]/', '', strtok($name, ' ') ?: '')); if (strlen($base) < 3) $base = 'student'; }
    $base = substr($base, 0, 40); $try = $base; $n = 1;
    while (val('SELECT 1 FROM users WHERE login=?', [$try])) $try = $base . (++$n);
    return $try;
}
// creates the student and their own sign-in; returns [student id, username, temporary password]
function make_student(array $d, ?int $class_id, string $want_login = ''): array {
    if ($fid = (int)($d['family_id'] ?? 0)) {  // joins an existing family login: no new username
        q('INSERT INTO students(name,class_id,parent_id,dob,level,guardian,phone,email,suburb,health,gender,ename,ephone) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)', [$d['name'], $class_id, $fid, $d['dob'] ?? '', $d['level'] ?? '', $d['guardian'] ?? '', $d['phone'] ?? '', $d['email'] ?? '', $d['suburb'] ?? '', $d['health'] ?? '', $d['gender'] ?? '', $d['ename'] ?? '', $d['ephone'] ?? '']);
        return [(int)db()->lastInsertId(), '', ''];
    }
    $login = free_login($want_login, $d['name']); $pw = new_password();
    q("INSERT INTO users(name,login,phone,role,pass,must_change,created) VALUES(?,?,?,'student',?,1,?)", [$d['name'], $login, $d['phone'] ?? '', password_hash($pw, PASSWORD_DEFAULT), date('c')]);
    $uid = (int)db()->lastInsertId();
    q('INSERT INTO students(name,class_id,parent_id,dob,level,guardian,phone,email,suburb,health,gender,ename,ephone) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?)', [$d['name'], $class_id, $uid, $d['dob'] ?? '', $d['level'] ?? '', $d['guardian'] ?? '', $d['phone'] ?? '', $d['email'] ?? '', $d['suburb'] ?? '', $d['health'] ?? '', $d['gender'] ?? '', $d['ename'] ?? '', $d['ephone'] ?? '']);
    return [(int)db()->lastInsertId(), $login, $pw];
}
function creds(string $name, string $login, string $pw): string { return t('Give these details to', 'این مشخصات را بدهید به') . ' <b>' . h($name) . '</b>: ' . t('username', 'نام کاربری') . ' <code dir="ltr">' . h($login) . '</code>, ' . t('temporary password', 'رمز موقت') . ' <code dir="ltr">' . h($pw) . '</code>. ' . t('It is shown only once.', 'فقط یک بار نشان داده می‌شود.'); }
function day_name(int $d): string { return [t('Sunday', 'یکشنبه'), t('Monday', 'دوشنبه'), t('Tuesday', 'سه‌شنبه'), t('Wednesday', 'چهارشنبه'), t('Thursday', 'پنجشنبه'), t('Friday', 'جمعه'), t('Saturday', 'شنبه')][$d] ?? ''; }
function why_name(string $w): string { return ['sick' => t('Sick', 'مریضی'), 'doctor' => t('Doctor or medical appointment', 'داکتر یا وقت طبی'), 'family' => t('Family reason', 'دلیل خانوادگی'), 'travel' => t('Travel', 'سفر'), 'transport' => t('Transport or traffic', 'ترانسپورت یا ترافیک'), 'other' => t('Other reason', 'دلیل دیگر'), 'teacher' => t('Noted by the teacher', 'یادداشت استاد')][$w] ?? ''; }
function meta(string $k): string { return (string)val('SELECT v FROM meta WHERE k=?', [$k]); }
// the reminder for one absence or late mark: it stays until a reason is written
function att_alarm(int $aid): void {
    q('DELETE FROM notes WHERE k=?', ['att:' . $aid]);
    $a = one('SELECT a.*, s.name AS sname, s.parent_id FROM attendance a JOIN students s ON s.id=a.student_id WHERE a.id=?', [$aid]);
    if (!$a || !in_array($a['status'], ['A', 'L'], true) || $a['why'] !== '') return;
    $late = $a['status'] === 'L';
    notify_student(['id' => $a['student_id'], 'name' => $a['sname'], 'parent_id' => $a['parent_id']], 'clock', ($late ? 'Late on ' : 'Absent on ') . nice_date($a['day'], 'en') . '. Please tell us why.', ($late ? 'ناوقت در ' : 'غیرحاضر در ') . nice_date($a['day'], 'fa') . '. لطفاً دلیل را بنویسید.', './?p=why&id=' . $aid, 'att:' . $aid);
}
function reg_clock(): string {
    $d = meta('reg_close'); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return '';
    $end = strtotime($d . ' 23:59:59'); $left = $end - time();
    if ($left <= 0) return '<div class="pp-clock late"><i>' . ico('clock') . '</i><div class="pp-clt"><b>' . t('Registration for this term closed on', 'ثبت نام این ترم بسته شد در') . ' ' . h(nice_date($d)) . '</b><small>' . t('You can still send the form. Late registrations go on the waiting list.', 'هنوز می‌توانید فورم را بفرستید. ثبت نام‌های ناوقت در لیست انتظار می‌روند.') . '</small></div></div>';
    $u = [['d', intdiv($left, 86400), t('days', 'روز')], ['h', intdiv($left % 86400, 3600), t('hours', 'ساعت')], ['m', intdiv($left % 3600, 60), t('minutes', 'دقیقه')], ['s', $left % 60, t('seconds', 'ثانیه')]];
    $o = '<div class="pp-clock' . ($left < 7 * 86400 ? ' soon' : '') . '" data-until="' . $end . '"><i>' . ico('clock') . '</i><div class="pp-clt"><b>' . t('Registration closes on', 'ثبت نام بسته می‌شود در') . ' ' . h(nice_date($d)) . '</b><small>' . t('Please send your form before this date.', 'لطفاً فورم خود را پیش از این تاریخ بفرستید.') . '</small></div><div class="pp-clb" dir="ltr">';
    foreach ($u as [$k, $v, $n]) $o .= '<span><b data-u="' . $k . '">' . ($k === 'd' ? $v : sprintf('%02d', $v)) . '</b><small>' . $n . '</small></span>';
    return $o . '</div></div>';
}
function reg_thanks(bool $fam): string {
    $st = [[t('We have your form', 'فورم شما رسید'), t('Done, just now.', 'همین حالا انجام شد.'), 'done'], [t('The Maktab checks it', 'مکتب آن را بررسی می‌کند'), t('Usually within 2 business days. Staff may call you to confirm.', 'معمولاً در ۲ روز کاری. شاید کارمندان برای تأیید زنگ بزنند.'), 'on'], [t('Then you can sign in', 'بعد می‌توانید وارد شوید'), $fam ? t('After the Maktab approves your form, sign in with your phone number or email and the password you chose. Before that, signing in will not work.', 'بعد از تأیید مکتب، با شماره تلفن یا ایمیل و رمزی که انتخاب کردید وارد شوید. پیش از آن، ورود کار نمی‌کند.') : t('Staff will give you the student login.', 'کارمندان مشخصات ورود شاگرد را به شما می‌دهند.'), '']];
    $o = '<div class="pp-auth pp-thanks"><div class="pp-card pp-done"><i>' . ico('check') . '</i><span class="pill">' . t('Registration received', 'ثبت نام رسید') . '</span><h1>' . t('Thank you', 'تشکر') . '</h1><p>' . ($fam ? t('The Maktab has your family details.', 'مشخصات خانواده شما به مکتب رسید.') : t('The Maktab has your details.', 'مشخصات شما به مکتب رسید.')) . '</p><ol class="pp-tl">';
    foreach ($st as $i => [$a, $b, $c]) $o .= '<li class="' . $c . '"><i>' . ($c === 'done' ? ico('check') : $i + 1) . '</i><span><b>' . $a . '</b><small>' . $b . '</small></span></li>';
    return $o . '</ol><div class="pp-tln">' . ico('bell') . '<span>' . t('Not approved after 1 week? Please contact the Maktab and we will help you.', 'بعد از ۱ هفته تأیید نشد؟ لطفاً با مکتب تماس بگیرید تا کمک کنیم.') . '</span></div><p class="pp-next" style="justify-content:center"><a class="btn b2" href="/' . lang() . '/contact/">' . t('Contact the Maktab', 'تماس با مکتب') . '</a><a class="btn b1" href="/' . lang() . '/">' . t('Back to the website', 'بازگشت به وب‌سایت') . '</a></p></div></div>';
}
function att_name(string $s): string { return ['P' => t('Present', 'حاضر'), 'L' => t('Late', 'ناوقت'), 'A' => t('Absent', 'غیرحاضر'), 'E' => t('Excused', 'رخصت')][$s] ?? $s; }
function unit_name(string $s): string { return ['todo' => t('Coming up', 'در پیش'), 'now' => t('Learning now', 'در حال آموزش'), 'done' => t('Finished', 'تمام شده')][$s] ?? $s; }
function ltr_keep(string $s): string { return lang() === 'fa' ? "\u{2066}" . $s . "\u{2069}" : $s; }  // in a right-to-left page, English dates and numbers stay in one piece
const FA_MON = ['جنوری', 'فبروری', 'مارچ', 'اپریل', 'می', 'جون', 'جولای', 'اگست', 'سپتمبر', 'اکتوبر', 'نومبر', 'دسمبر'];
function fa_num(string $s): string { return strtr($s, ['0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴', '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹']); }
// dates read naturally in each language: "6 Dec 2026" or "۶ دسمبر ۲۰۲۶". $l forces a language (for notifications stored in both).
function mref(int $id): string { return bill_ref($id); }  // member number, written in the bank description
function nice_date(string $d, string $l = ''): string { $x = strtotime($d); if (!$x) return $d; return ($l ?: lang()) === 'fa' ? fa_num(date('j', $x)) . ' ' . FA_MON[(int)date('n', $x) - 1] . ' ' . fa_num(date('Y', $x)) : date('j M Y', $x); }
function nice_time(string $x): string { $s = strtotime('2000-01-01 ' . $x); return $s ? date('g:i a', $s) : $x; }
function opts(array $rows, $sel, string $empty = ''): string {
    $o = $empty !== '' ? '<option value="">' . h($empty) . '</option>' : '';
    foreach ($rows as $k => $v) $o .= '<option value="' . h($k) . '"' . ((string)$k === (string)$sel ? ' selected' : '') . '>' . h($v) . '</option>';
    return $o;
}

// ----- terms: records belong to a term by their date -----
function terms(): array {
    static $t = null;
    if ($t === null) {
        $due = one("SELECT id FROM terms WHERE status='planned' AND start<=? ORDER BY start DESC LIMIT 1", [date('Y-m-d')]);
        if ($due) { q("UPDATE terms SET status='archived' WHERE status='active'"); q("UPDATE terms SET status='active' WHERE id=?", [$due['id']]); q("UPDATE terms SET status='archived' WHERE status='planned' AND start<=?", [date('Y-m-d')]); }
        $t = all('SELECT * FROM terms ORDER BY start DESC');
    }
    return $t;
}
function term(): ?array {
    foreach (terms() as $t) if ((int)$t['id'] === (int)($_GET['term'] ?? 0)) return $t;
    foreach (terms() as $t) if ($t['status'] === 'active') return $t;
    return null;
}
function tw(string $col): string { $t = term(); return $t ? " AND $col BETWEEN " . db()->quote($t['start']) . ' AND ' . db()->quote($t['finish']) : ''; }
function term_bar(string $p, array $x = []): string {
    if (!terms()) return '';
    $cur = term(); $o = '<div class="pp-terms"><span>' . t('Term', 'ترم') . '</span>';
    foreach (terms() as $t) if ($t['status'] !== 'planned') $o .= '<a href="' . url($p, $x + ['term' => $t['id']]) . '"' . ($cur && $cur['id'] === $t['id'] ? ' class="on"' : '') . '>' . h($t['name']) . ($t['status'] === 'archived' ? ' <small>' . t('archived', 'بایگانی') . '</small>' : '') . '</a>';
    return $o . '</div>';
}
// ----- points: one place works out the totals, used by staff and students alike -----
function leaderboard(int $cid): array {
    return all('SELECT s.id, s.name, COALESCE(SUM(p.amount),0) AS pts FROM students s LEFT JOIN points p ON p.student_id=s.id AND p.class_id=s.class_id' . tw('p.day') . ' WHERE s.class_id=? AND s.active=1 GROUP BY s.id ORDER BY pts DESC, s.name', [$cid]);
}
// ----- files live outside the website folder and are only handed out after an access check -----
// The date a lock ends, or null when the person is free to change again.
function locked_until(?string $at, int $days): ?string { $x = $at ? strtotime($at) : 0; if (!$x) return null; $end = $x + $days * 86400; return $end > time() ? nice_date(date('Y-m-d', $end)) : null; }
function photos_dir(): string { $d = data_dir() . '/photos'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }
function photo_path(int $uid): string { return photos_dir() . '/' . ($uid < 0 ? 's' . (-$uid) : $uid) . '.jpg'; }  // a negative number is a child in a family login
// A picture if the person has one, otherwise their initials in a circle.
function avatar(int $uid, string $name, string $cls = ''): string {
    $f = $uid ? photo_path($uid) : '';
    if ($f && is_file($f)) return '<img class="pp-av ' . $cls . '" src="' . url('photo', ['u' => $uid, 'v' => filemtime($f)]) . '" alt="" loading="lazy">';
    return '<i class="pp-av ' . $cls . '">' . h(initials($name)) . '</i>';
}
// Checks the upload is a real picture, then saves a fresh 400x400 JPEG copy (no hidden data kept). Returns '' or an error.
function save_photo(int $uid, array $f): string {
    if (($f['error'] ?? 4) !== 0 || !is_uploaded_file($f['tmp_name'])) return t('Please choose a picture.', 'لطفاً یک عکس انتخاب کنید.');
    if ($f['size'] > 8388608) return t('The picture is too big (8 MB at most).', 'عکس بسیار بزرگ است (حداکثر ۸ MB).');
    $in = @getimagesize($f['tmp_name']);
    if (!$in || !in_array($in[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true) || $in[0] < 40 || $in[1] < 40 || $in[0] * $in[1] > 40000000) return t('Please use a JPG or PNG photo.', 'لطفاً عکس JPG یا PNG استفاده کنید.');
    $im = $in[2] === IMAGETYPE_JPEG ? @imagecreatefromjpeg($f['tmp_name']) : ($in[2] === IMAGETYPE_PNG ? @imagecreatefrompng($f['tmp_name']) : @imagecreatefromwebp($f['tmp_name']));
    if (!$im) return t('This picture could not be read.', 'این عکس خوانده نشد.');
    if ($in[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
        $o = (int)((@exif_read_data($f['tmp_name']) ?: [])['Orientation'] ?? 1);
        $deg = [3 => 180, 6 => 270, 8 => 90][$o] ?? 0;
        if ($deg) { $r = imagerotate($im, $deg, 0); if ($r) $im = $r; }
    }
    $w = imagesx($im); $hh = imagesy($im); $s = min($w, $hh);
    $out = imagecreatetruecolor(400, 400); imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
    imagecopyresampled($out, $im, 0, 0, (int)(($w - $s) / 2), (int)(($hh - $s) / 3), 400, 400, $s, $s);
    return imagejpeg($out, photo_path($uid), 86) ? '' : t('The picture could not be saved.', 'عکس ذخیره نشد.');
}
function files_dir(): string { $d = data_dir() . '/files'; if (!is_dir($d)) @mkdir($d, 0700, true); return $d; }
function drop_files(string $where, array $p): void { foreach (all('SELECT id, stored FROM files WHERE ' . $where, $p) as $f) { @unlink(files_dir() . '/' . $f['stored']); q('DELETE FROM files WHERE id=?', [$f['id']]); } }
// removes submissions (and their files) that match
function drop_subs(string $where, array $p): void {
    foreach (all('SELECT m.stored FROM sub_msgs m JOIN subs s ON s.id=m.sub_id WHERE m.stored<>\'\' AND ' . $where, $p) as $f) @unlink(files_dir() . '/' . basename($f['stored']));
    q('DELETE FROM subs WHERE id IN (SELECT s.id FROM subs s WHERE ' . $where . ')', $p);
}
function sub_name(string $s): string { return ['sent' => t('Submitted', 'تحویل شد'), 'ok' => t('Accepted', 'قبول شد'), 'redo' => t('Sent back', 'برگردانده شد')][$s] ?? t('To do', 'باقی‌مانده'); }
function sub_chip(string $s, string $extra = ''): string { return '<span class="pp-chip ' . (['sent' => 'sSent', 'ok' => 'aP', 'redo' => 'aA'][$s] ?? 'aL') . '">' . h(sub_name($s)) . $extra . '</span>'; }
function rating_name(string $r): string { return ['exc' => t('Excellent', 'عالی'), 'good' => t('Good', 'خوب'), 'sat' => t('Satisfactory', 'قابل قبول')][$r] ?? ''; }
function reason_name(string $r): string { return ['missing' => t('Work is missing', 'کار موجود نیست'), 'incomplete' => t('Incomplete', 'ناتمام'), 'wrong' => t('Wrong file or wrong work', 'فایل یا کار اشتباه'), 'unclear' => t('Cannot hear or read it', 'شنیده یا خوانده نمی‌شود'), 'late' => t('Late', 'ناوقت'), 'other' => t('Other', 'دیگر')][$r] ?? ''; }
// ---- notifications ----
function notify($uids, string $ico, string $en, string $fa, string $url = '', string $k = ''): void {
    $me = me();
    foreach (array_unique(array_map('intval', (array)$uids)) as $id) {
        if (!$id || ($me && $id === (int)$me['id'])) continue;
        if ($k !== '') q('DELETE FROM notes WHERE uid=? AND k=? AND seen=0', [$id, $k]);
        q('INSERT INTO notes(uid,at,ico,en,fa,url,k) VALUES(?,?,?,?,?,?,?)', [$id, date('c'), $ico, mb_substr($en, 0, 300), mb_substr($fa, 0, 300), $url, $k]);
    }
    if (random_int(1, 40) === 1) q('DELETE FROM notes WHERE at<?', [date('c', time() - 120 * 86400)]);
}
function admin_ids(): array { return array_column(all("SELECT id FROM users WHERE role='admin' AND active=1"), 'id'); }
// to a student, or to their family (then the child's name is added and the link opens that child)
function notify_student(array $st, string $ico, string $en, string $fa, string $url = './', string $k = ''): void {
    $p = (int)($st['parent_id'] ?? 0); if (!$p) return;
    if (in_array($p, fam_ids(), true)) { $en = $st['name'] . ': ' . $en; $fa = $st['name'] . ': ' . $fa; $url .= (str_contains($url, '?') ? '&' : '?') . 'kid=' . (int)$st['id']; }
    notify($p, $ico, $en, $fa, $url, $k);
}
function unseen(int $uid): int { return (int)val('SELECT COUNT(*) FROM notes WHERE uid=? AND seen=0', [$uid]); }
function note_row(array $n): string {
    $href = $n['url'] !== '' ? h($n['url'] . (str_contains($n['url'], '?') ? '&' : '?') . 'n=' . (int)$n['id']) : '';
    $in = '<i class="pp-ni">' . ico(preg_match('/^[a-z]+$/', (string)$n['ico']) ? $n['ico'] : 'bell') . '</i><span><b>' . h(lang() === 'fa' ? $n['fa'] : $n['en']) . '</b><small>' . h(ago($n['at'])) . '</small></span>' . (!$n['seen'] && $n['k'] !== '' ? '<span class="pp-chip aL">' . t('To do', 'باقی‌مانده') . '</span>' : '');
    return $href ? '<a class="pp-note' . ($n['seen'] ? ' seen' : '') . '" href="' . $href . '">' . $in . '</a>' : '<div class="pp-note' . ($n['seen'] ? ' seen' : '') . '">' . $in . '</div>';
}
function ago(string $c): string {
    $x = strtotime($c); if (!$x) return $c; $d = time() - $x;
    if ($d < 60) return t('Just now', 'همین حالا');
    if ($d < 3600) return (int)($d / 60) . ' ' . t('min ago', 'دقیقه پیش');
    if ($d < 86400) return (int)($d / 3600) . ' ' . t('h ago', 'ساعت پیش');
    if ($d < 172800) return t('Yesterday', 'دیروز') . ', ' . date('g:i a', $x);
    return nice_when($c);
}
function nice_when(string $c): string { $x = strtotime($c); if (!$x) return $c; return lang() === 'fa' ? nice_date($c) . '، ' . fa_num(date('g:i', $x)) . ' ' . (date('a', $x) === 'am' ? 'ق.ظ' : 'ب.ظ') : date('j M Y, g:i a', $x); }
// a notice may have a Dari version: show the reader's language, fall back to the other one
function ntx(array $n, string $k): string { $f = (string)($n[$k . '_fa'] ?? ''); $e = (string)($n[$k] ?? ''); return lang() === 'fa' ? ($f !== '' ? $f : $e) : ($e !== '' ? $e : $f); }
// what a child still has to do: homework not handed in, work sent back, absences with no reason
function kid_todo(array $k): array {
    $sid = (int)$k['id']; $cid = (int)($k['class_id'] ?? 0); $o = [];
    foreach (all("SELECT * FROM attendance WHERE student_id=? AND status IN ('A','L') AND why='' ORDER BY day DESC LIMIT 5", [$sid]) as $a) $o[] = ['clock', ($a['status'] === 'L' ? t('Late on', 'ناوقت در') : t('Absent on', 'غیرحاضر در')) . ' ' . nice_date($a['day']), t('Tell us why', 'دلیل را بنویسید'), url('why', ['id' => $a['id']]), 'aA'];
    if (!$cid) return $o;
    $ss = []; foreach (all('SELECT * FROM subs WHERE student_id=?', [$sid]) as $x) $ss[$x['kind'] . $x['ref_id']] = $x['status'];
    foreach (all('SELECT w.*, (SELECT 1 FROM work_done d WHERE d.work_id=w.id AND d.student_id=?) AS done FROM work w WHERE w.class_id=?' . tw('substr(w.created,1,10)') . ' ORDER BY (w.due IS NULL OR w.due=\'\'), w.due, w.id DESC LIMIT 30', [$sid, $cid]) as $w) {
        $s = (string)($ss['work' . $w['id']] ?? '');
        if ($s === 'redo') $o[] = ['pen', $w['title'], t('Sent back: do it again', 'برگشت خورده: دوباره انجام دهید'), url('sub', ['k' => 'work', 'r' => $w['id']]), 'aA'];
        elseif (!$w['done'] && ($s === '' || $s === 'open')) { $late = $w['due'] && $w['due'] < date('Y-m-d'); $o[] = ['pen', $w['title'], $w['due'] ? ($late ? t('Was due', 'موعد آن بود') : t('Due', 'تحویل')) . ' ' . nice_date($w['due']) : t('Homework to do', 'کار خانگی'), url('sub', ['k' => 'work', 'r' => $w['id']]), $late ? 'aA' : 'aL']; }
    }
    foreach (all('SELECT * FROM units WHERE class_id=? ORDER BY pos', [$cid]) as $un) if ((string)($ss['unit' . $un['id']] ?? '') === 'redo') $o[] = ['book', $un['title'], t('Sent back: do it again', 'برگشت خورده: دوباره انجام دهید'), url('sub', ['k' => 'unit', 'r' => $un['id']]), 'aA'];
    return $o;
}
function nice_size(int $b): string { return $b >= 1048576 ? round($b / 1048576, 1) . ' MB' : max(1, (int)round($b / 1024)) . ' KB'; }
function nice_mark($m): string { return $m === null || $m === '' ? '' : rtrim(rtrim(number_format((float)$m, 1, '.', ''), '0'), '.'); }

function page(string $title, string $body, string $active = ''): void {
    $u = me(); $fa = lang() === 'fa';
    $links = []; $groups = [];
    if ($u && !$u['must_change'] && !tfa_must($u)) {
        $links[] = ['', t('Home', 'خانه')];
        if ($u['role'] === 'admin') {
            $nr = (int)val("SELECT COUNT(*) FROM registrations WHERE status='new'"); $nm = (int)val("SELECT COUNT(*) FROM members WHERE kind<>'classes' AND (status='new' OR (status='ok' AND welcomed=''))"); $nx = (int)val("SELECT COUNT(*) FROM cancels WHERE status='open'");
            $groups = [
                [t('People', 'افراد'), 'people', [
                    ['regs', t('Registrations', 'ثبت نام‌ها'), $nr, 'inbox', t('New forms waiting for you to approve', 'فورم‌های نو که منتظر تأیید شماست')],
                    ['students', t('Students', 'شاگردان'), 0, 'cap', t('All students and their logins', 'همه شاگردان و حساب‌های شان')],
                    ['families', t('Families', 'خانواده‌ها'), 0, 'people', t('Parents and their children', 'والدین و فرزندان شان')],
                    ['members', t('Members', 'اعضا'), $nm, 'badge', t('People who joined as members', 'کسانی که عضو شده‌اند')],
                    ['cancels', t('Cancellations', 'لغو کلاس‌ها'), $nx, 'swap', t('Families asking to stop classes', 'خانواده‌هایی که توقف کلاس می‌خواهند')]]],
                [t('Payments', 'پرداخت‌ها'), 'file', [
                    ['pays', t('Payments', 'پرداخت‌ها'), 0, 'file', t('Who has paid, invoices and receipts', 'چه کسی پرداخت کرده، بل‌ها و رسیدها')]]],
                [t('Classes', 'صنف‌ها'), 'cap', [
                    ['classes', t('Classes', 'صنف‌ها'), 0, 'book', t('Classes and their teachers', 'صنف‌ها و استادان شان')],
                    ['terms', t('Terms', 'ترم‌ها'), 0, 'cal', t('Start and end dates of each term', 'تاریخ شروع و ختم هر ترم')],
                    ['notices', t('Notices', 'اعلان‌ها'), 0, 'bell', t('Send a message to families and staff', 'فرستادن پیام به خانواده‌ها و کارمندان')]]],
                [t('Website', 'وب‌سایت'), 'star', [
                    ['events', t('Programs', 'برنامه‌ها'), 0, 'star', t('Events shown on the website', 'برنامه‌هایی که در وب‌سایت نشان داده می‌شود')],
                    ['onair', t('Live on website', 'پخش زنده'), 0, 'clock', t('Turn the live broadcast on or off', 'روشن یا خاموش کردن پخش زنده')],
                    ['visitors', t('Visitors', 'بازدیدکنندگان'), 0, 'home', t('How many people visit the website', 'چند نفر از وب‌سایت دیدن می‌کنند')]]],
                [t('Settings', 'تنظیمات'), 'lock', [
                    ['users', t('Staff accounts', 'حساب‌های کارمندان'), 0, 'lock', t('Add or remove teachers and admins', 'افزودن یا حذف استادان و مدیران')],
                    ['help', t('Login help', 'کمک ورود'), 0, 'chat', t('Help someone who cannot sign in', 'کمک به کسی که وارد شده نمی‌تواند')],
                    ['backup', t('Records and backup', 'سوابق و بک‌اپ'), 0, 'clip', t('History of changes and a safe copy', 'تاریخچه تغییرات و نسخه امن')]]],
            ];
        }
        elseif (in_array($u['role'], STAFF, true)) $links[] = ['notices', t('Notices', 'اعلان‌ها')];
        else $links[] = ['progress', t('My progress', 'پیشرفت من')];
    }
    $q = $_GET; unset($q['lang']);
    $sw = fn(string $l) => './?' . h(http_build_query($q + ['lang' => $l]));
    $dark = !empty($_COOKIE['mz_dark']);
    echo '<!doctype html><html lang="' . ($fa ? 'fa' : 'en') . '" dir="' . ($fa ? 'rtl' : 'ltr') . '"' . ($dark ? ' class="pp-dark"' : '') . '><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . h($title) . ' | ' . t('Maktab Alzahra portal', 'پورتال مکتب الزهرا') . '</title><link rel="icon" href="/assets/logo-288.png"><link rel="manifest" href="/portal/app-' . (AREA === 'staff' ? 'staff' : 'student') . '.json"><meta name="theme-color" content="#0f5a33"><link rel="apple-touch-icon" href="/portal/icon-180.png"><meta name="mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-capable" content="yes"><meta name="apple-mobile-web-app-title" content="Maktab"><link rel="stylesheet" href="/assets/style.css?v=26"><link rel="stylesheet" href="/portal/portal.css?v=42">' . (($_GET['p'] ?? '') === 'twostep' ? '<script src="/portal/qr.js?v=1" defer></script>' : '') . '<script src="/portal/live.js?v=15" defer></script></head><body class="pp' . ($fa ? ' fa' : '') . (isset($_GET['emb']) && $active === 'chat' ? ' pp-emb' : '') . '" data-sure="' . t('Are you sure?', 'مطمئن هستید؟') . '" data-show="' . t('Show', 'نمایش') . '" data-hide="' . t('Hide', 'پنهان') . '"' . ($u && !$u['must_change'] ? ' data-n="' . unseen((int)$u['id']) . '" data-new="' . t('New notification', 'اطلاعیه نو') . '"' : '') . '>';
    echo '<div class="pp-top"><div class="pp-in"><a class="pp-brand" href="' . ($u ? url() : '/' . lang() . '/') . '"><img src="/assets/logo-160.webp" alt=""><span><b>' . t('Maktab Alzahra SA', 'مکتب الزهرا') . '</b><small>' . (AREA === 'staff' ? t('Staff portal', 'پورتال کارمندان') : t('Student portal', 'پورتال شاگردان')) . '</small></span></a><div class="pp-nav' . ($groups ? ' pp-g' : '') . '">';
    foreach ($links as [$p, $n]) echo '<a href="' . url($p) . '"' . ($active === $p ? ' class="on"' : '') . '>' . h($n) . '</a>';
    $chev = '<svg class="pp-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>';
    foreach ($groups as [$gn, $gi, $items]) {
        $in = in_array($active, array_column($items, 0), true); $gc = array_sum(array_column($items, 2));
        if (count($items) === 1) { echo '<a href="' . url($items[0][0]) . '"' . ($in ? ' class="on"' : '') . '>' . h($gn) . '</a>'; continue; }
        echo '<details class="pp-dd pp-ng"><summary' . ($in ? ' class="on"' : '') . '>' . h($gn) . ($gc ? '<b>' . $gc . '</b>' : '') . $chev . '</summary><div class="pp-ngp">';
        foreach ($items as [$ip, $il, $ic, $ii, $id]) echo '<a href="' . url($ip) . '"' . ($active === $ip ? ' class="cur"' : '') . '><i>' . ico($ii) . '</i><span><strong>' . h($il) . '</strong><small>' . h($id) . '</small></span>' . ($ic ? '<b>' . $ic . '</b>' : '') . '</a>';
        echo '</div></details>';
    }
    echo '</div><div class="pp-mid"><span class="pp-lang" role="group" aria-label="Language"><a href="' . $sw('en') . '"' . ($fa ? '' : ' class="on"') . '>English</a><a href="' . $sw('fa') . '"' . ($fa ? ' class="on"' : '') . '>دری</a></span><a class="pp-moon" href="./?p=dark" title="' . ($dark ? t('Light look', 'حالت روشن') : t('Dark look', 'حالت تاریک')) . '" aria-label="' . ($dark ? t('Switch to the light look', 'تغییر به حالت روشن') : t('Switch to the dark look', 'تغییر به حالت تاریک')) . '"><svg class="pp-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . ($dark ? '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4M5.6 18.4L7 17M17 7l1.4-1.4"/>' : '<path d="M20 14.5A8 8 0 0 1 9.5 4a7 7 0 1 0 10.5 10.5z"/>') . '</svg></a></div><div class="pp-r">';
    if ($u && !$u['must_change']) {
        $nn = unseen((int)$u['id']); $nl = '';
        foreach (all('SELECT * FROM notes WHERE uid=? ORDER BY seen, id DESC LIMIT 5', [$u['id']]) as $n) $nl .= note_row($n);
        echo '<details class="pp-dd"><summary class="pp-bell' . ($nn ? ' on' : '') . '" title="' . t('Notifications', 'اطلاعیه‌ها') . '" aria-label="' . t('Notifications', 'اطلاعیه‌ها') . ($nn ? ' (' . $nn . ')' : '') . '">' . ico('bell') . ($nn ? '<b>' . ($nn > 99 ? '99+' : $nn) . '</b>' : '') . '</summary><div class="pp-ddp pp-ddn"><div class="pp-ddh"><b>' . t('Notifications', 'اطلاعیه‌ها') . '</b>' . ($nn ? '<span class="pp-chip aA">' . $nn . ' ' . t('new', 'نو') . '</span>' : '<span class="pp-chip aP">' . t('All read', 'همه خوانده شده') . '</span>') . '</div>'
            . ($nl !== '' ? '<div class="pp-notel">' . $nl . '</div>' : '<div class="pp-dde"><i>' . ico('check') . '</i><p>' . t('Nothing new. News about homework, results and notices will appear here.', 'چیز نوی نیست. خبرهای کار خانگی، نتایج و اعلان‌ها اینجا می‌آید.') . '</p></div>')
            . '<a class="pp-dda" href="' . url('inbox') . '">' . t('See all notifications', 'دیدن همه اطلاعیه‌ها') . '</a></div></details>';
    }
    if ($u) {
        echo '<details class="pp-dd pp-ud"><summary title="' . t('My account', 'حساب من') . '">' . avatar((int)$u['id'], $u['name']) . '<span class="pp-who"><b>' . h($u['name']) . '</b><small>' . h(role_name($u['role'])) . '</small></span><svg class="pp-chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg></summary><div class="pp-ddp pp-ddu"><div class="pp-ddw"><b>' . h($u['name']) . '</b><small>' . h(role_name($u['role'])) . '</small></div>'
            . (!$u['must_change'] ? '<a href="' . url('profile') . '">' . ico('people') . ' ' . t('My profile and picture', 'پروفایل و عکس من') . '</a>' . ($u['role'] !== 'family' ? '<a href="' . url('password') . '">' . ico('lock') . ' ' . t('Change my password', 'تغییر رمز من') . '</a>' : '') . '<a href="' . url('inbox') . '">' . ico('bell') . ' ' . t('Notifications', 'اطلاعیه‌ها') . '</a>' . (in_array($u['role'], ['student', 'family'], true) ? '<a href="' . url('cancel') . '">' . ico('swap') . ' ' . t('Cancel classes', 'لغو کلاس‌ها') . '</a>' : '') . (in_array($u['role'], STAFF, true) ? '<a href="' . url('twostep') . '">' . ico('lock') . ' ' . t('Two-step login', 'ورود دو مرحله‌ای') . '</a>' : '') : '')
            . '<form method="post" action="' . url('logout') . '">' . csrf() . '<button class="pp-out">' . ico('swap') . ' ' . t('Sign out', 'خروج') . '</button></form></div></details>';
    }
    echo '</div></div></div><main class="pp-main"><div class="pp-in">';
    foreach ($_SESSION['flash'] ?? [] as [$k, $m]) echo '<div class="pp-flash ' . h($k) . '">' . $m . '</div>';
    unset($_SESSION['flash']);
    if (($u && $active === '' && !$u['must_change']) || (!$u && (($_GET['p'] ?? 'login') === 'login'))) echo '<div class="pp-inst"' . (!$u && AREA !== 'staff' ? ' data-get="' . url('app') . '"' : '') . ' hidden><img src="/portal/icon-192.png" alt=""><span><b>' . t('Put the Maktab app on your phone', 'برنامه مکتب را روی تلفن خود بگذارید') . '</b><small data-and="' . t('It opens like a normal app, straight from your home screen.', 'مثل یک برنامه عادی از صفحه اصلی تلفن باز می‌شود.') . '" data-ios="' . t('Tap the Share button below, then “Add to Home Screen”.', 'دکمه «Share» پایین را بزنید، بعد «Add to Home Screen».') . '" data-menu="' . t('Tap the ⋮ menu at the top, then “Add to Home screen” or “Install app”.', 'منوی ⋮ بالا را بزنید، بعد «Add to Home screen» یا «Install app».') . '" data-saf="' . t('On iPhone, open this page in Safari, then tap Share and “Add to Home Screen”.', 'در آیفون این صفحه را در Safari باز کنید، بعد Share و «Add to Home Screen» را بزنید.') . '"></small></span><button type="button" class="btn sm pp-instb">' . t('Install', 'نصب') . '</button><button type="button" class="pp-instx" aria-label="' . t('Not now', 'حالا نه') . '">×</button></div>';
    echo $body . '<p class="pp-helpl">' . ico('chat') . '<span>' . t('Need help with the portal?', 'در استفاده از پورتال کمک لازم دارید؟') . ' <a href="/' . lang() . '/contact/">' . t('Contact the Maktab', 'با مکتب تماس بگیرید') . '</a></span></p></div></main>';
    if ($links) {
        $r = $u['role']; $nn = unseen((int)$u['id']); $cur = (string)($_GET['p'] ?? '');
        $bb = [['', 'home', t('Home', 'خانه'), '']];
        if ($r === 'admin') { $bb[] = ['regs', 'inbox', t('Registrations', 'ثبت نام‌ها'), '']; $bb[] = ['students', 'cap', t('Students', 'شاگردان'), '']; }
        elseif (in_array($r, STAFF, true)) { $bb[] = ['notices', 'file', t('Notices', 'اعلان‌ها'), '']; $bb[] = ['profile', 'people', t('Profile', 'پروفایل'), '']; }
        else { $bb[] = ['', 'pen', t('Homework', 'کار خانگی'), '#hw']; $bb[] = ['progress', 'star', t('Progress', 'پیشرفت'), '']; }
        $bb[] = ['inbox', 'bell', t('Alerts', 'اطلاعیه‌ها'), ''];
        echo '<nav class="pp-bb" aria-label="' . t('Quick menu', 'منوی سریع') . '">';
        foreach ($bb as [$bp, $bi, $bn, $bh]) echo '<a href="' . url($bp) . $bh . '"' . ($bh === '' && $cur === $bp ? ' class="on"' : '') . '>' . ico($bi) . ($bp === 'inbox' && $nn ? '<b>' . ($nn > 99 ? '99+' : $nn) . '</b>' : '') . '<span>' . h($bn) . '</span></a>';
        if ($groups) {
            $gt = 0; foreach ($groups as $g) $gt += array_sum(array_column($g[2], 2));
            echo '<details class="pp-dd pp-bbm"><summary' . (in_array($cur, ['', 'regs', 'students', 'inbox'], true) ? '' : ' class="on"') . '><svg class="pp-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>' . ($gt ? '<b>' . $gt . '</b>' : '') . '<span>' . t('Menu', 'منو') . '</span></summary><div class="pp-bbp"><div class="pp-bbh"><h3>' . t('Menu', 'منو') . '</h3><button type="button" class="pp-bbx" data-shut aria-label="' . t('Close the menu', 'بستن منو') . '">&times;</button></div>';
            $chv = '<svg class="pp-mic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>';
            $mi = fn(string $ip, string $il, int $ic, string $ii, string $id) => '<a class="pp-mi' . ($cur === $ip ? ' cur' : '') . '" href="' . url($ip) . '"><i>' . ico($ii) . '</i><span><b>' . h($il) . '</b><small>' . ($cur === $ip ? t('You are here', 'شما اینجا هستید') : h($id)) . '</small></span>' . ($ic ? '<em>' . $ic . '</em>' : '') . $chv . '</a>';
            echo '<div class="pp-mil">' . $mi('', t('Home', 'خانه'), 0, 'home', t('Today at a glance', 'خلاصه امروز'));
            foreach ($groups as $gx => [$gn, $gi, $items]) {
                if ($gx === count($groups) - 1) echo '</div><h4>' . h($gn) . '</h4><div class="pp-mil">';
                foreach ($items as $it) echo $mi(...$it);
            }
            echo '</div>';
            echo '</div></details>';
        }
        echo '</nav>';
        $csid = chat_sid($u); if ($active !== 'chat' && chat_rooms($u, $csid)) { $cu = chat_unread($u, $csid); echo '<a class="pp-fab" href="' . url('chat') . '" data-fab="' . url('chat', ['emb' => 1]) . '" data-x="' . t('Close chat', 'بستن گفتگو') . '" title="' . t('Chat', 'گفتگو') . '" aria-label="' . t('Chat', 'گفتگو') . '">' . ico('chat') . '<b' . ($cu ? '' : ' hidden') . '>' . ($cu > 99 ? '99+' : $cu) . '</b></a>'; }
    }
    echo '<div class="pp-foot"><div class="pp-in"><a href="/' . lang() . '/">' . t('Back to the website', 'بازگشت به وب‌سایت') . '</a><span>© ' . date('Y') . ' Maktab Alzahra SA · ' . t('Design by', 'طراحی:') . ' <a href="https://afgweb.com.au" target="_blank" rel="noopener"><bdi dir="ltr">AFG Web</bdi></a></span></div></div></body></html>';
    exit;
}
// registration forms: a friendly note that Maktab ONE gives the family more than classes only
function reg_nudge(): string {
    return '<div class="pp-nudge"><b>' . t('Quick one before you start', 'یک نکته کوتاه پیش از شروع') . '</b><p>' . t('This form is for <b>classes only</b>, at $100 a month for each student. With <b>Maktab ONE</b> your family gets all the classes plus the camp, the trips and the family programs, from $30 a week for the whole family. With two or more children it even costs less. Most families go with that one.', 'این فورم <b>فقط برای کلاس‌ها</b> است، ماهانه ۱۰۰ دالر برای هر شاگرد. با <b>مکتب وان</b> خانواده شما همه کلاس‌ها، اردو، تفریح‌ها و برنامه‌های خانوادگی را می‌گیرد، از ۳۰ دالر در هفته برای تمام خانواده. با دو فرزند یا بیشتر حتی ارزان‌تر است. بیشتر خانواده‌ها همین را انتخاب می‌کنند.') . '</p><div><a class="btn b1" href="https://maktabalzahra.org.au/' . lang() . '/membership/">' . t('Take me to Maktab ONE', 'مرا به مکتب وان ببر') . '</a><span>' . t('or just keep going below for classes only', 'یا برای فقط کلاس‌ها، پایین ادامه دهید') . '</span></div></div>';
}
