<?php
declare(strict_types=1);
// Maktab Alzahra SA portal: every page goes through this file (?p=...).
require __DIR__ . '/lib.php';
start();
$p = (string)($_GET['p'] ?? '');
$POST = $_SERVER['REQUEST_METHOD'] === 'POST';
$have_admin = (int)val("SELECT COUNT(*) FROM users WHERE role='admin'") > 0;
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

/* ---------- first-time setup: creates the first admin, then closes for good ---------- */
if (!$have_admin) {
    if ($POST && $p === 'setup') {
        $name = post('name', 80); $login = post('login', 60); $pw = (string)($_POST['pw'] ?? '');
        if (too_many('setup|' . $ip)) flash(t('Too many tries. Please wait 15 minutes.', 'تلاش زیاد. لطفاً ۱۵ دقیقه صبر کنید.'), 'bad');
        elseif (!hash_equals(SETUP_HASH, hash('sha256', post('key', 80)))) { q('INSERT INTO attempts VALUES(?,?)', ['setup|' . $ip, time()]); flash(t('The setup code is not right.', 'کد راه‌اندازی درست نیست.'), 'bad'); }
        elseif ($name === '' || strlen($login) < 3 || strlen($pw) < 10) flash(t('Please fill every box. The password needs at least 10 characters.', 'لطفاً همه خانه‌ها را پر کنید. رمز باید حداقل ۱۰ حرف باشد.'), 'bad');
        else {
            q("INSERT INTO users(name,login,role,pass,must_change,created) VALUES(?,?,'admin',?,0,?)", [$name, $login, password_hash($pw, PASSWORD_DEFAULT), date('c')]);
            session_regenerate_id(true); $_SESSION['uid'] = (int)db()->lastInsertId(); $_SESSION['seen'] = time();
            flash(t('The portal is ready. You are the first admin.', 'پورتال آماده است. شما اولین مدیر هستید.'));
        }
        go(url());
    }
    page(t('Set up', 'راه‌اندازی'), '<div class="pp-auth"><div class="pp-card"><span class="pill">' . t('First-time setup', 'راه‌اندازی اول') . '</span><h1>' . t('Create the admin account', 'ساختن حساب مدیر') . '</h1><p class="pp-mut">' . t('This page works once. After the first admin is created it closes.', 'این صفحه فقط یک بار کار می‌کند.') . '</p><form method="post" action="' . url('setup') . '" autocomplete="off">' . csrf() . '<label>' . t('Setup code', 'کد راه‌اندازی') . '<input name="key" required></label><label>' . t('Your name', 'نام شما') . '<input name="name" required maxlength="80"></label><label>' . t('Username', 'نام کاربری') . '<input name="login" required minlength="3" maxlength="60" dir="ltr"></label><label>' . t('Password (10 or more characters)', 'رمز (حداقل ۱۰ حرف)') . '<input name="pw" type="password" required minlength="10" dir="ltr"></label><button class="btn b1">' . t('Create account', 'ساختن حساب') . '</button></form></div></div>');
}

/* ---------- sign in / out / password ---------- */
if ($p === 'login') {
    if (me()) go(url());
    if ($POST) {
        $login = post('login', 60); $k = strtolower($login) . '|' . $ip;
        if (too_many($k)) flash(t('Too many tries. Please wait 15 minutes.', 'تلاش زیاد. لطفاً ۱۵ دقیقه صبر کنید.'), 'bad');
        else {
            $u = one('SELECT * FROM users WHERE login=? AND active=1', [$login]);
            $ok = password_verify((string)($_POST['pw'] ?? ''), $u['pass'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            if ($u && $ok) {
                $l = lang(); session_regenerate_id(true); $_SESSION = ['uid' => (int)$u['id'], 'seen' => time(), 'lang' => $l, 'csrf' => bin2hex(random_bytes(24))];
                q('DELETE FROM attempts WHERE k=?', [$k]);
                go(url());
            }
            q('INSERT INTO attempts VALUES(?,?)', [$k, time()]);
            flash(t('The username or password is not right.', 'نام کاربری یا رمز درست نیست.'), 'bad');
        }
        go(url('login'));
    }
    page(t('Sign in', 'ورود'), '<div class="pp-auth"><div class="pp-card"><span class="pill">' . t('Families and staff', 'خانواده‌ها و کارمندان') . '</span><h1>' . t('Sign in', 'ورود') . '</h1><p class="pp-mut">' . t('Use the username and password the Maktab gave you.', 'نام کاربری و رمزی را که مکتب به شما داده وارد کنید.') . '</p><form method="post" action="' . url('login') . '">' . csrf() . '<label>' . t('Username', 'نام کاربری') . '<input name="login" required autocomplete="username" dir="ltr" autofocus></label><label>' . t('Password', 'رمز') . '<input name="pw" type="password" required autocomplete="current-password" dir="ltr"></label><button class="btn b1">' . t('Sign in', 'ورود') . '</button></form><p class="pp-mut sm">' . t('Forgot your password? Call the Maktab on', 'رمز را فراموش کرده‌اید؟ به مکتب زنگ بزنید:') . ' <a href="tel:+61414012964" dir="ltr">041 401 2964</a></p></div></div>');
}
if ($p === 'logout') { if ($POST) { $l = lang(); $_SESSION = ['lang' => $l]; session_regenerate_id(true); } go(url('login')); }
$u = me();
if (!$u) go(url('login'));
if ($p === 'password') {
    if ($POST) {
        $a = (string)($_POST['pw'] ?? ''); $b = (string)($_POST['pw2'] ?? '');
        if (!password_verify((string)($_POST['old'] ?? ''), $u['pass'])) flash(t('The current password is not right.', 'رمز فعلی درست نیست.'), 'bad');
        elseif (strlen($a) < 8 || $a !== $b) flash(t('The new password needs at least 8 characters, typed the same twice.', 'رمز نو باید حداقل ۸ حرف باشد و دو بار یکسان نوشته شود.'), 'bad');
        else { q('UPDATE users SET pass=?, must_change=0 WHERE id=?', [password_hash($a, PASSWORD_DEFAULT), $u['id']]); session_regenerate_id(true); flash(t('Your password was changed.', 'رمز شما تغییر کرد.')); go(url()); }
        go(url('password'));
    }
    page(t('Password', 'رمز'), '<div class="pp-auth"><div class="pp-card"><h1>' . t('Choose a new password', 'رمز نو انتخاب کنید') . '</h1>' . ($u['must_change'] ? '<p class="pp-mut">' . t('Please choose your own password before you continue.', 'لطفاً پیش از ادامه، رمز خودتان را انتخاب کنید.') . '</p>' : '') . '<form method="post" action="' . url('password') . '">' . csrf() . '<label>' . t('Current password', 'رمز فعلی') . '<input name="old" type="password" required dir="ltr" autocomplete="current-password"></label><label>' . t('New password (8 or more characters)', 'رمز نو (حداقل ۸ حرف)') . '<input name="pw" type="password" required minlength="8" dir="ltr" autocomplete="new-password"></label><label>' . t('New password again', 'تکرار رمز نو') . '<input name="pw2" type="password" required minlength="8" dir="ltr" autocomplete="new-password"></label><button class="btn b1">' . t('Save password', 'ذخیره رمز') . '</button></form></div></div>');
}
need();
$role = $u['role'];

/* ---------- admin: accounts ---------- */
if ($p === 'users') {
    need('admin');
    if ($POST) {
        $do = post('do'); $id = (int)post('id');
        $target = $id ? one('SELECT * FROM users WHERE id=?', [$id]) : null;
        $last_admin = fn() => $target && $target['role'] === 'admin' && $target['active'] && (int)val("SELECT COUNT(*) FROM users WHERE role='admin' AND active=1") < 2;
        if ($do === 'add' || ($do === 'edit' && $target)) {
            $name = post('name', 80); $login = post('login', 60); $r = post('role'); $phone = post('phone', 30);
            $clash = val('SELECT COUNT(*) FROM users WHERE login=? AND id<>?', [$login, $id]);
            if ($name === '' || strlen($login) < 3 || !in_array($r, ROLES, true)) flash(t('Please fill in the name, a username of 3 or more characters, and the role.', 'لطفاً نام، نام کاربری (حداقل ۳ حرف) و نقش را پر کنید.'), 'bad');
            elseif ($clash) flash(t('That username is already taken.', 'این نام کاربری قبلاً گرفته شده.'), 'bad');
            elseif ($do === 'edit' && $r !== 'admin' && $last_admin()) flash(t('The portal needs at least one admin.', 'پورتال حداقل یک مدیر لازم دارد.'), 'bad');
            elseif ($do === 'add') {
                $pw = new_password();
                q('INSERT INTO users(name,login,phone,role,pass,must_change,created) VALUES(?,?,?,?,?,1,?)', [$name, $login, $phone, $r, password_hash($pw, PASSWORD_DEFAULT), date('c')]);
                flash(t('Account created. Give these details to', 'حساب ساخته شد. این مشخصات را بدهید به') . ' <b>' . h($name) . '</b>: ' . t('username', 'نام کاربری') . ' <code dir="ltr">' . h($login) . '</code>, ' . t('temporary password', 'رمز موقت') . ' <code dir="ltr">' . h($pw) . '</code>. ' . t('It is shown only once.', 'فقط یک بار نشان داده می‌شود.'));
            } else { q('UPDATE users SET name=?, login=?, phone=?, role=? WHERE id=?', [$name, $login, $phone, $r, $id]); flash(t('Saved.', 'ذخیره شد.')); }
        } elseif ($do === 'reset' && $target) {
            $pw = new_password();
            q('UPDATE users SET pass=?, must_change=1 WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]);
            flash(t('New temporary password for', 'رمز موقت نو برای') . ' <b>' . h($target['name']) . '</b>: <code dir="ltr">' . h($pw) . '</code>. ' . t('It is shown only once.', 'فقط یک بار نشان داده می‌شود.'));
        } elseif ($do === 'toggle' && $target) {
            if ($id === (int)$u['id'] || $last_admin()) flash(t('You cannot switch off this account.', 'این حساب را نمی‌توانید غیرفعال کنید.'), 'bad');
            else { q('UPDATE users SET active=1-active WHERE id=?', [$id]); flash(t('Saved.', 'ذخیره شد.')); }
        }
        go(url('users'));
    }
    $edit = isset($_GET['edit']) ? one('SELECT * FROM users WHERE id=?', [(int)$_GET['edit']]) : null;
    $roles = array_combine(ROLES, array_map('role_name', ROLES));
    $b = '<div class="pp-head"><h1>' . t('Accounts', 'حساب‌ها') . '</h1><p class="pp-mut">' . t('Only admins can create accounts. Each new person gets a temporary password and chooses their own the first time they sign in.', 'فقط مدیران حساب می‌سازند. هر نفر رمز موقت می‌گیرد و بار اول رمز خودش را انتخاب می‌کند.') . '</p></div>';
    $b .= '<div class="pp-card"><h2>' . ($edit ? t('Edit account', 'ویرایش حساب') : t('Add an account', 'افزودن حساب')) . '</h2><form method="post" class="pp-row" action="' . url('users') . '">' . csrf() . '<input type="hidden" name="do" value="' . ($edit ? 'edit' : 'add') . '"><input type="hidden" name="id" value="' . (int)($edit['id'] ?? 0) . '"><label>' . t('Full name', 'نام کامل') . '<input name="name" required maxlength="80" value="' . h($edit['name'] ?? '') . '"></label><label>' . t('Username', 'نام کاربری') . '<input name="login" required minlength="3" maxlength="60" dir="ltr" value="' . h($edit['login'] ?? '') . '"></label><label>' . t('Phone', 'تلفن') . '<input name="phone" maxlength="30" dir="ltr" value="' . h($edit['phone'] ?? '') . '"></label><label>' . t('Role', 'نقش') . '<select name="role">' . opts($roles, $edit['role'] ?? 'parent') . '</select></label><button class="btn b1">' . ($edit ? t('Save', 'ذخیره') : t('Add account', 'افزودن')) . '</button>' . ($edit ? '<a class="btn b2" href="' . url('users') . '">' . t('Cancel', 'لغو') . '</a>' : '') . '</form></div>';
    $b .= '<div class="pp-card"><div class="pp-scroll"><table class="pp-t"><thead><tr><th>' . t('Name', 'نام') . '</th><th>' . t('Username', 'نام کاربری') . '</th><th>' . t('Role', 'نقش') . '</th><th>' . t('Phone', 'تلفن') . '</th><th></th></tr></thead><tbody>';
    foreach (all("SELECT * FROM users ORDER BY CASE role WHEN 'admin' THEN 0 WHEN 'teacher' THEN 1 ELSE 2 END, name") as $r) {
        $f = fn(string $do, string $label, string $cls = '') => '<form method="post" action="' . url('users') . '">' . csrf() . '<input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="pp-link ' . $cls . '">' . $label . '</button></form>';
        $b .= '<tr' . ($r['active'] ? '' : ' class="off"') . '><td><b>' . h($r['name']) . '</b></td><td dir="ltr">' . h($r['login']) . '</td><td><span class="pp-chip ' . h($r['role']) . '">' . h(role_name($r['role'])) . '</span></td><td dir="ltr">' . h($r['phone']) . '</td><td class="pp-act"><a class="pp-link" href="' . url('users', ['edit' => $r['id']]) . '">' . t('Edit', 'ویرایش') . '</a>' . $f('reset', t('New password', 'رمز نو')) . $f('toggle', $r['active'] ? t('Switch off', 'غیرفعال') : t('Switch on', 'فعال'), $r['active'] ? 'bad' : '') . '</td></tr>';
    }
    page(t('Accounts', 'حساب‌ها'), $b . '</tbody></table></div></div>', 'users');
}

/* ---------- admin: students ---------- */
if ($p === 'students') {
    need('admin');
    if ($POST) {
        $do = post('do'); $id = (int)post('id'); $name = post('name', 80);
        $cid = (int)post('class_id') ?: null; $pid = (int)post('parent_id') ?: null;
        if ($cid && !val('SELECT 1 FROM classes WHERE id=?', [$cid])) $cid = null;
        if ($pid && !val("SELECT 1 FROM users WHERE id=? AND role='parent'", [$pid])) $pid = null;
        if ($do === 'del' && $id) { q('DELETE FROM students WHERE id=?', [$id]); flash(t('The student and their records were removed.', 'شاگرد و سوابق او حذف شد.')); }
        elseif ($name === '') flash(t('Please type the student name.', 'لطفاً نام شاگرد را بنویسید.'), 'bad');
        elseif ($do === 'add') { q('INSERT INTO students(name,class_id,parent_id) VALUES(?,?,?)', [$name, $cid, $pid]); flash(t('Student added.', 'شاگرد افزوده شد.')); }
        elseif ($do === 'edit' && $id) { q('UPDATE students SET name=?, class_id=?, parent_id=?, active=? WHERE id=?', [$name, $cid, $pid, isset($_POST['active']) ? 1 : 0, $id]); flash(t('Saved.', 'ذخیره شد.')); }
        go(url('students'));
    }
    $edit = isset($_GET['edit']) ? one('SELECT * FROM students WHERE id=?', [(int)$_GET['edit']]) : null;
    $classes = array_column(all('SELECT id,name FROM classes ORDER BY name'), 'name', 'id');
    $parents = array_column(all("SELECT id, name || ' (' || login || ')' AS n FROM users WHERE role='parent' AND active=1 ORDER BY name"), 'n', 'id');
    $b = '<div class="pp-head"><h1>' . t('Students', 'شاگردان') . '</h1><p class="pp-mut">' . t('Only the name, class and parent are kept. Link each student to a parent account so the family can see their record.', 'فقط نام، صنف و والدین نگه داشته می‌شود. هر شاگرد را به حساب والدین وصل کنید.') . '</p></div>';
    $b .= '<div class="pp-card"><h2>' . ($edit ? t('Edit student', 'ویرایش شاگرد') : t('Add a student', 'افزودن شاگرد')) . '</h2><form method="post" class="pp-row" action="' . url('students') . '">' . csrf() . '<input type="hidden" name="do" value="' . ($edit ? 'edit' : 'add') . '"><input type="hidden" name="id" value="' . (int)($edit['id'] ?? 0) . '"><label>' . t('Student name', 'نام شاگرد') . '<input name="name" required maxlength="80" value="' . h($edit['name'] ?? '') . '"></label><label>' . t('Class', 'صنف') . '<select name="class_id">' . opts($classes, $edit['class_id'] ?? '', t('No class yet', 'هنوز صنف ندارد')) . '</select></label><label>' . t('Parent account', 'حساب والدین') . '<select name="parent_id">' . opts($parents, $edit['parent_id'] ?? '', t('Not linked yet', 'هنوز وصل نشده')) . '</select></label>' . ($edit ? '<label class="pp-check"><input type="checkbox" name="active"' . ($edit['active'] ? ' checked' : '') . '> ' . t('Currently enrolled', 'فعلاً شامل است') . '</label>' : '') . '<button class="btn b1">' . ($edit ? t('Save', 'ذخیره') : t('Add student', 'افزودن')) . '</button>' . ($edit ? '<a class="btn b2" href="' . url('students') . '">' . t('Cancel', 'لغو') . '</a>' : '') . '</form>';
    if ($edit) $b .= '<form method="post" action="' . url('students') . '" class="pp-del">' . csrf() . '<input type="hidden" name="do" value="del"><input type="hidden" name="id" value="' . (int)$edit['id'] . '"><label class="pp-check"><input type="checkbox" required> ' . t('Yes, remove this student and all their records', 'بله، این شاگرد و همه سوابق او حذف شود') . '</label><button class="pp-link bad">' . t('Remove student', 'حذف شاگرد') . '</button></form>';
    $b .= '</div><div class="pp-card"><div class="pp-scroll"><table class="pp-t"><thead><tr><th>' . t('Student', 'شاگرد') . '</th><th>' . t('Class', 'صنف') . '</th><th>' . t('Parent', 'والدین') . '</th><th></th></tr></thead><tbody>';
    $rows = all('SELECT s.*, c.name AS cname, u.name AS pname FROM students s LEFT JOIN classes c ON c.id=s.class_id LEFT JOIN users u ON u.id=s.parent_id ORDER BY s.active DESC, c.name, s.name');
    foreach ($rows as $r) $b .= '<tr' . ($r['active'] ? '' : ' class="off"') . '><td><b>' . h($r['name']) . '</b></td><td>' . h($r['cname'] ?? '-') . '</td><td>' . h($r['pname'] ?? '-') . '</td><td class="pp-act"><a class="pp-link" href="' . url('students', ['edit' => $r['id']]) . '">' . t('Edit', 'ویرایش') . '</a></td></tr>';
    if (!$rows) $b .= '<tr><td colspan="4" class="pp-mut">' . t('No students yet.', 'هنوز شاگردی نیست.') . '</td></tr>';
    page(t('Students', 'شاگردان'), $b . '</tbody></table></div></div>', 'students');
}

/* ---------- admin: classes list ---------- */
if ($p === 'classes') {
    need('admin');
    $teachers = array_column(all("SELECT id,name FROM users WHERE role IN ('teacher','admin') AND active=1 ORDER BY name"), 'name', 'id');
    if ($POST) {
        $name = post('name', 80); $tid = (int)post('teacher_id') ?: null;
        if ($tid && !isset($teachers[$tid])) $tid = null;
        if ($name === '') flash(t('Please type the class name.', 'لطفاً نام صنف را بنویسید.'), 'bad');
        else { q('INSERT INTO classes(name,teacher_id) VALUES(?,?)', [$name, $tid]); flash(t('Class added.', 'صنف افزوده شد.')); }
        go(url('classes'));
    }
    $b = '<div class="pp-head"><h1>' . t('Classes', 'صنف‌ها') . '</h1></div><div class="pp-card"><h2>' . t('Add a class', 'افزودن صنف') . '</h2><form method="post" class="pp-row" action="' . url('classes') . '">' . csrf() . '<label>' . t('Class name', 'نام صنف') . '<input name="name" required maxlength="80"></label><label>' . t('Teacher', 'استاد') . '<select name="teacher_id">' . opts($teachers, '', t('Choose later', 'بعداً')) . '</select></label><button class="btn b1">' . t('Add class', 'افزودن') . '</button></form></div><div class="pp-grid">';
    foreach (all('SELECT c.*, u.name AS teacher, (SELECT COUNT(*) FROM students s WHERE s.class_id=c.id AND s.active=1) AS n FROM classes c LEFT JOIN users u ON u.id=c.teacher_id ORDER BY c.name') as $c)
        $b .= '<a class="pp-card pp-tile" href="' . url('class', ['id' => $c['id']]) . '"><h3>' . h($c['name']) . '</h3><p>' . h($c['teacher'] ?? t('No teacher yet', 'هنوز استاد ندارد')) . '</p><span class="pp-chip">' . (int)$c['n'] . ' ' . t('students', 'شاگرد') . '</span></a>';
    page(t('Classes', 'صنف‌ها'), $b . '</div>', 'classes');
}

/* ---------- staff: one class (attendance, work, units, timetable) ---------- */
if ($p === 'class') {
    $c = own_class((int)($_GET['id'] ?? 0)); $cid = (int)$c['id'];
    $tab = in_array($_GET['tab'] ?? '', ['att', 'work', 'units', 'time'], true) ? $_GET['tab'] : 'att';
    $studs = all('SELECT * FROM students WHERE class_id=? AND active=1 ORDER BY name', [$cid]);
    $sids = array_map('intval', array_column($studs, 'id'));
    $day = (string)($_GET['day'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || !strtotime($day)) $day = date('Y-m-d');
    $back = fn(array $x = []) => url('class', ['id' => $cid, 'tab' => $tab] + $x);
    if ($POST) {
        $do = post('do');
        if ($do === 'att') {
            $d = post('day'); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || $d > date('Y-m-d')) $d = date('Y-m-d');
            foreach ($sids as $sid) {
                $st = (string)($_POST['s'][$sid] ?? '');
                if (!in_array($st, ATT, true)) continue;
                q('INSERT INTO attendance(student_id,class_id,day,status,note,by_id) VALUES(?,?,?,?,?,?) ON CONFLICT(student_id,class_id,day) DO UPDATE SET status=excluded.status, note=excluded.note, by_id=excluded.by_id', [$sid, $cid, $d, $st, mb_substr(trim((string)($_POST['n'][$sid] ?? '')), 0, 120), $u['id']]);
            }
            flash(t('Attendance saved for', 'حاضری ذخیره شد برای') . ' ' . h(nice_date($d)) . '.'); go($back(['day' => $d]));
        }
        if ($do === 'work_add') {
            $title = post('title', 120); $due = post('due'); $uid = (int)post('unit_id') ?: null;
            if ($uid && !val('SELECT 1 FROM units WHERE id=? AND class_id=?', [$uid, $cid])) $uid = null;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) $due = '';
            if ($title === '') flash(t('Please type a title.', 'لطفاً عنوان بنویسید.'), 'bad');
            else { q('INSERT INTO work(class_id,unit_id,title,details,due,created) VALUES(?,?,?,?,?,?)', [$cid, $uid, $title, post('details', 1000), $due, date('c')]); flash(t('Work added.', 'کار خانگی افزوده شد.')); }
        }
        if ($do === 'work_done' && ($w = one('SELECT id FROM work WHERE id=? AND class_id=?', [(int)post('work_id'), $cid]))) {
            q('DELETE FROM work_done WHERE work_id=?', [$w['id']]);
            foreach ($sids as $sid) if (isset($_POST['d'][$sid])) q('INSERT INTO work_done VALUES(?,?)', [$w['id'], $sid]);
            flash(t('Saved.', 'ذخیره شد.'));
        }
        if ($do === 'work_del') { q('DELETE FROM work WHERE id=? AND class_id=?', [(int)post('work_id'), $cid]); flash(t('Removed.', 'حذف شد.')); }
        if ($do === 'unit_add') {
            $title = post('title', 120);
            if ($title === '') flash(t('Please type a title.', 'لطفاً عنوان بنویسید.'), 'bad');
            else q('INSERT INTO units(class_id,title,pos) VALUES(?,?,?)', [$cid, $title, (int)val('SELECT COALESCE(MAX(pos),0)+1 FROM units WHERE class_id=?', [$cid])]);
        }
        if ($do === 'unit_set' && in_array(post('status'), ['todo', 'now', 'done'], true)) q('UPDATE units SET status=? WHERE id=? AND class_id=?', [post('status'), (int)post('unit_id'), $cid]);
        if ($do === 'unit_del') q('DELETE FROM units WHERE id=? AND class_id=?', [(int)post('unit_id'), $cid]);
        if ($role === 'admin') {
            if ($do === 'time_add') {
                $d = (int)post('wday'); $a = post('start'); $z = post('finish');
                if ($d < 0 || $d > 6 || !preg_match('/^\d{2}:\d{2}$/', $a) || !preg_match('/^\d{2}:\d{2}$/', $z) || $z <= $a) flash(t('Please choose a day, a start time and a later finish time.', 'لطفاً روز، وقت شروع و وقت ختم را درست انتخاب کنید.'), 'bad');
                else q('INSERT INTO sessions(class_id,day,start,finish,room) VALUES(?,?,?,?,?)', [$cid, $d, $a, $z, post('room', 60)]);
            }
            if ($do === 'time_del') q('DELETE FROM sessions WHERE id=? AND class_id=?', [(int)post('sid'), $cid]);
            if ($do === 'class_edit') {
                $name = post('name', 80); $tid = (int)post('teacher_id') ?: null;
                if ($tid && !val("SELECT 1 FROM users WHERE id=? AND role IN ('teacher','admin')", [$tid])) $tid = null;
                if ($name !== '') { q('UPDATE classes SET name=?, teacher_id=? WHERE id=?', [$name, $tid, $cid]); flash(t('Saved.', 'ذخیره شد.')); }
            }
            if ($do === 'class_del') {
                if ($studs) flash(t('Move the students to another class first.', 'اول شاگردان را به صنف دیگر ببرید.'), 'bad');
                else { q('DELETE FROM classes WHERE id=?', [$cid]); flash(t('Class removed.', 'صنف حذف شد.')); go(url('classes')); }
            }
        }
        go($back());
    }
    $tabs = ['att' => t('Attendance', 'حاضری'), 'work' => t('Homework', 'کار خانگی'), 'units' => t('Units', 'بخش‌های درسی'), 'time' => t('Timetable', 'تقسیم اوقات')];
    $b = '<div class="pp-head"><span class="pill">' . h($c['teacher'] ?? t('No teacher yet', 'هنوز استاد ندارد')) . '</span><h1>' . h($c['name']) . '</h1><p class="pp-mut">' . count($studs) . ' ' . t('students', 'شاگرد') . '</p></div><div class="pp-tabs">';
    foreach ($tabs as $k => $n) $b .= '<a href="' . url('class', ['id' => $cid, 'tab' => $k]) . '"' . ($tab === $k ? ' class="on"' : '') . '>' . h($n) . '</a>';
    $b .= '</div>';
    $none = '<p class="pp-mut">' . t('This class has no students yet. An admin can add them under Students.', 'این صنف هنوز شاگرد ندارد. مدیر می‌تواند از بخش شاگردان اضافه کند.') . '</p>';
    if ($tab === 'att') {
        $got = []; foreach (all('SELECT * FROM attendance WHERE class_id=? AND day=?', [$cid, $day]) as $r) $got[(int)$r['student_id']] = $r;
        $tot = []; foreach (all('SELECT student_id, status, COUNT(*) n FROM attendance WHERE class_id=? GROUP BY student_id, status', [$cid]) as $r) $tot[(int)$r['student_id']][$r['status']] = (int)$r['n'];
        $b .= '<div class="pp-card"><form method="get" class="pp-row" action="./"><input type="hidden" name="p" value="class"><input type="hidden" name="id" value="' . $cid . '"><label>' . t('Class date', 'تاریخ درس') . '<input type="date" name="day" value="' . h($day) . '" max="' . date('Y-m-d') . '"></label><button class="btn b2">' . t('Show', 'نمایش') . '</button></form>';
        if (!$studs) $b .= $none;
        else {
            $b .= '<form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="att"><input type="hidden" name="day" value="' . h($day) . '"><div class="pp-att">';
            foreach ($studs as $s) {
                $sid = (int)$s['id']; $cur = $got[$sid]['status'] ?? '';
                $b .= '<div class="pp-arow"><b>' . h($s['name']) . '</b><div class="pp-seg">';
                foreach (ATT as $a) $b .= '<label class="a' . $a . '"><input type="radio" name="s[' . $sid . ']" value="' . $a . '"' . ($cur === $a ? ' checked' : '') . '><span>' . h(att_name($a)) . '</span></label>';
                $b .= '</div><input class="pp-note" name="n[' . $sid . ']" maxlength="120" placeholder="' . t('Note (optional)', 'یادداشت (اختیاری)') . '" value="' . h($got[$sid]['note'] ?? '') . '"></div>';
            }
            $b .= '</div><button class="btn b1">' . t('Save attendance', 'ذخیره حاضری') . '</button></form></div><div class="pp-card"><h2>' . t('Totals so far', 'مجموع تا حالا') . '</h2><div class="pp-scroll"><table class="pp-t"><thead><tr><th>' . t('Student', 'شاگرد') . '</th>';
            foreach (ATT as $a) $b .= '<th>' . h(att_name($a)) . '</th>';
            $b .= '</tr></thead><tbody>';
            foreach ($studs as $s) { $b .= '<tr><td><b>' . h($s['name']) . '</b></td>'; foreach (ATT as $a) $b .= '<td>' . (int)($tot[(int)$s['id']][$a] ?? 0) . '</td>'; $b .= '</tr>'; }
            $b .= '</tbody></table></div>';
        }
        $b .= '</div>';
    }
    if ($tab === 'work') {
        $units = array_column(all('SELECT id,title FROM units WHERE class_id=? ORDER BY pos', [$cid]), 'title', 'id');
        $b .= '<div class="pp-card"><h2>' . t('Set homework', 'دادن کار خانگی') . '</h2><form method="post" class="pp-row" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="work_add"><label>' . t('Title', 'عنوان') . '<input name="title" required maxlength="120"></label><label>' . t('Due date', 'تاریخ تحویل') . '<input type="date" name="due"></label><label>' . t('Unit', 'بخش') . '<select name="unit_id">' . opts($units, '', t('None', 'هیچ')) . '</select></label><label class="wide">' . t('Details', 'جزئیات') . '<textarea name="details" maxlength="1000" rows="2"></textarea></label><button class="btn b1">' . t('Add homework', 'افزودن') . '</button></form></div>';
        $works = all('SELECT w.*, un.title AS unit FROM work w LEFT JOIN units un ON un.id=w.unit_id WHERE w.class_id=? ORDER BY w.id DESC', [$cid]);
        foreach ($works as $w) {
            $done = array_map('intval', array_column(all('SELECT student_id FROM work_done WHERE work_id=?', [$w['id']]), 'student_id'));
            $b .= '<div class="pp-card"><div class="pp-wh"><div><h3>' . h($w['title']) . '</h3><p class="pp-mut">' . ($w['due'] ? t('Due', 'تحویل') . ' ' . h(nice_date($w['due'])) : t('No due date', 'بدون تاریخ')) . ($w['unit'] ? ' · ' . h($w['unit']) : '') . '</p></div><form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="work_del"><input type="hidden" name="work_id" value="' . (int)$w['id'] . '"><button class="pp-link bad">' . t('Remove', 'حذف') . '</button></form></div>' . ($w['details'] !== '' ? '<p>' . nl2br(h($w['details'])) . '</p>' : '');
            if ($studs) {
                $b .= '<form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="work_done"><input type="hidden" name="work_id" value="' . (int)$w['id'] . '"><p class="pp-mut sm">' . t('Tick the students who finished it:', 'شاگردانی که تمام کرده‌اند را علامت بزنید:') . '</p><div class="pp-ticks">';
                foreach ($studs as $s) $b .= '<label class="pp-check"><input type="checkbox" name="d[' . (int)$s['id'] . ']"' . (in_array((int)$s['id'], $done, true) ? ' checked' : '') . '> ' . h($s['name']) . '</label>';
                $b .= '</div><button class="btn b2">' . t('Save', 'ذخیره') . '</button></form>';
            }
            $b .= '</div>';
        }
        if (!$works) $b .= '<div class="pp-card"><p class="pp-mut">' . t('No homework has been set yet.', 'هنوز کار خانگی داده نشده.') . '</p></div>';
    }
    if ($tab === 'units') {
        $b .= '<div class="pp-card"><h2>' . t('Add a unit', 'افزودن بخش درسی') . '</h2><form method="post" class="pp-row" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="unit_add"><label class="wide">' . t('Unit title', 'عنوان بخش') . '<input name="title" required maxlength="120" placeholder="' . t('For example: Surah al-Fatiha', 'مثلاً: سوره فاتحه') . '"></label><button class="btn b1">' . t('Add unit', 'افزودن') . '</button></form></div><div class="pp-card">';
        $us = all('SELECT * FROM units WHERE class_id=? ORDER BY pos', [$cid]);
        foreach ($us as $i => $un) $b .= '<div class="pp-urow"><span class="pp-n">' . ($i + 1) . '</span><b>' . h($un['title']) . '</b><form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="unit_set"><input type="hidden" name="unit_id" value="' . (int)$un['id'] . '"><select name="status">' . opts(['todo' => unit_name('todo'), 'now' => unit_name('now'), 'done' => unit_name('done')], $un['status']) . '</select><button class="btn b2">' . t('Save', 'ذخیره') . '</button></form><form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="unit_del"><input type="hidden" name="unit_id" value="' . (int)$un['id'] . '"><button class="pp-link bad">' . t('Remove', 'حذف') . '</button></form></div>';
        $b .= ($us ? '' : '<p class="pp-mut">' . t('No units yet.', 'هنوز بخشی نیست.') . '</p>') . '</div>';
    }
    if ($tab === 'time') {
        $b .= '<div class="pp-card"><h2>' . t('Class times', 'اوقات صنف') . '</h2>';
        $ss = all('SELECT * FROM sessions WHERE class_id=? ORDER BY (day+1)%7, start', [$cid]);
        foreach ($ss as $s) $b .= '<div class="pp-urow"><b>' . h(day_name((int)$s['day'])) . '</b><span dir="ltr">' . h(nice_time($s['start'])) . ' - ' . h(nice_time($s['finish'])) . '</span><span class="pp-mut">' . h($s['room']) . '</span>' . ($role === 'admin' ? '<form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="time_del"><input type="hidden" name="sid" value="' . (int)$s['id'] . '"><button class="pp-link bad">' . t('Remove', 'حذف') . '</button></form>' : '') . '</div>';
        $b .= ($ss ? '' : '<p class="pp-mut">' . t('No class times have been added yet.', 'هنوز وقتی اضافه نشده.') . '</p>') . '</div>';
        if ($role === 'admin') {
            $days = []; foreach ([6, 0, 1, 2, 3, 4, 5] as $d) $days[$d] = day_name($d);
            $teachers = array_column(all("SELECT id,name FROM users WHERE role IN ('teacher','admin') AND active=1 ORDER BY name"), 'name', 'id');
            $b .= '<div class="pp-card"><h2>' . t('Add a class time', 'افزودن وقت') . '</h2><form method="post" class="pp-row" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="time_add"><label>' . t('Day', 'روز') . '<select name="wday">' . opts($days, 6) . '</select></label><label>' . t('Starts', 'شروع') . '<input type="time" name="start" required value="10:00"></label><label>' . t('Finishes', 'ختم') . '<input type="time" name="finish" required value="12:00"></label><label>' . t('Room', 'اتاق') . '<input name="room" maxlength="60"></label><button class="btn b1">' . t('Add time', 'افزودن') . '</button></form></div>';
            $b .= '<div class="pp-card"><h2>' . t('Class settings', 'تنظیمات صنف') . '</h2><form method="post" class="pp-row" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="class_edit"><label>' . t('Class name', 'نام صنف') . '<input name="name" required maxlength="80" value="' . h($c['name']) . '"></label><label>' . t('Teacher', 'استاد') . '<select name="teacher_id">' . opts($teachers, $c['teacher_id'] ?? '', t('Choose later', 'بعداً')) . '</select></label><button class="btn b1">' . t('Save', 'ذخیره') . '</button></form><form method="post" action="' . $back() . '" class="pp-del">' . csrf() . '<input type="hidden" name="do" value="class_del"><label class="pp-check"><input type="checkbox" required> ' . t('Yes, remove this class with its homework, units and attendance', 'بله، این صنف با کار خانگی، بخش‌ها و حاضری حذف شود') . '</label><button class="pp-link bad">' . t('Remove class', 'حذف صنف') . '</button></form></div>';
        }
    }
    page($c['name'], $b, $role === 'admin' ? 'classes' : '');
}

/* ---------- home ---------- */
$b = '<div class="pp-head"><span class="pill">' . h(role_name($role)) . '</span><h1>' . t('Salaam,', 'سلام،') . ' ' . h($u['name']) . '</h1></div>';
if ($role === 'admin') {
    $n = fn(string $sql) => (int)val($sql);
    $b .= '<div class="pp-grid">';
    foreach ([['students', t('Students', 'شاگردان'), $n('SELECT COUNT(*) FROM students WHERE active=1')], ['classes', t('Classes', 'صنف‌ها'), $n('SELECT COUNT(*) FROM classes')], ['users', t('Accounts', 'حساب‌ها'), $n('SELECT COUNT(*) FROM users WHERE active=1')]] as [$pg, $label, $num])
        $b .= '<a class="pp-card pp-tile" href="' . url($pg) . '"><span class="pp-big">' . $num . '</span><h3>' . h($label) . '</h3></a>';
    $b .= '</div><div class="pp-card"><h2>' . t('Getting started', 'شروع کار') . '</h2><ol class="pp-steps"><li>' . t('Add teacher and parent accounts under Accounts.', 'در بخش حساب‌ها، حساب استادان و والدین را بسازید.') . '</li><li>' . t('Add each class, choose its teacher and set its times.', 'هر صنف را اضافه کنید، استاد و اوقات آن را تعیین کنید.') . '</li><li>' . t('Add students and link each one to a class and a parent.', 'شاگردان را اضافه کنید و هر کدام را به صنف و والدین وصل کنید.') . '</li></ol></div>';
}
if ($role === 'teacher' || $role === 'admin') {
    $mine = all('SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_id=c.id AND s.active=1) AS n FROM classes c WHERE c.teacher_id=? ORDER BY c.name', [$u['id']]);
    if ($mine || $role === 'teacher') {
        $b .= '<h2 class="pp-h2">' . t('My classes', 'صنف‌های من') . '</h2><div class="pp-grid">';
        foreach ($mine as $c) $b .= '<a class="pp-card pp-tile" href="' . url('class', ['id' => $c['id']]) . '"><h3>' . h($c['name']) . '</h3><span class="pp-chip">' . (int)$c['n'] . ' ' . t('students', 'شاگرد') . '</span><p>' . t('Mark attendance, set homework, update units', 'حاضری، کار خانگی و بخش‌های درسی') . '</p></a>';
        $b .= ($mine ? '' : '<div class="pp-card"><p class="pp-mut">' . t('No class has been given to you yet. Please ask the admin.', 'هنوز صنفی به شما داده نشده. لطفاً از مدیر بپرسید.') . '</p></div>') . '</div>';
    }
}
if ($role === 'parent') {
    $kids = all('SELECT s.*, c.name AS cname, t.name AS teacher FROM students s LEFT JOIN classes c ON c.id=s.class_id LEFT JOIN users t ON t.id=c.teacher_id WHERE s.parent_id=? AND s.active=1 ORDER BY s.name', [$u['id']]);
    if (!$kids) $b .= '<div class="pp-card"><p class="pp-mut">' . t('No student is linked to your account yet. Please call the Maktab.', 'هنوز شاگردی به حساب شما وصل نشده. لطفاً به مکتب زنگ بزنید.') . '</p></div>';
    foreach ($kids as $k) {
        $sid = (int)$k['id']; $cid = (int)$k['class_id'];
        $b .= '<section class="pp-kid"><div class="pp-kh"><h2>' . h($k['name']) . '</h2><p>' . h($k['cname'] ?? t('No class yet', 'هنوز صنف ندارد')) . ($k['teacher'] ? ' · ' . t('Teacher:', 'استاد:') . ' ' . h($k['teacher']) : '') . '</p></div><div class="pp-cols">';
        $tot = array_fill_keys(ATT, 0); foreach (all('SELECT status, COUNT(*) n FROM attendance WHERE student_id=? GROUP BY status', [$sid]) as $r) $tot[$r['status']] = (int)$r['n'];
        $b .= '<div class="pp-card"><h3>' . t('Attendance', 'حاضری') . '</h3><div class="pp-stats">';
        foreach (ATT as $a) $b .= '<div class="a' . $a . '"><b>' . $tot[$a] . '</b><span>' . h(att_name($a)) . '</span></div>';
        $b .= '</div>';
        $rec = all('SELECT * FROM attendance WHERE student_id=? ORDER BY day DESC LIMIT 8', [$sid]);
        foreach ($rec as $r) $b .= '<div class="pp-line"><span>' . h(nice_date($r['day'])) . ($r['note'] !== '' ? '<small>' . h($r['note']) . '</small>' : '') . '</span><span class="pp-chip a' . h($r['status']) . '">' . h(att_name($r['status'])) . '</span></div>';
        $b .= ($rec ? '' : '<p class="pp-mut">' . t('No attendance has been marked yet.', 'هنوز حاضری ثبت نشده.') . '</p>') . '</div>';
        $b .= '<div class="pp-card"><h3>' . t('Homework', 'کار خانگی') . '</h3>';
        $ws = $cid ? all('SELECT w.*, (SELECT 1 FROM work_done d WHERE d.work_id=w.id AND d.student_id=?) AS done FROM work w WHERE w.class_id=? ORDER BY w.id DESC LIMIT 12', [$sid, $cid]) : [];
        foreach ($ws as $w) $b .= '<div class="pp-line"><span><b>' . h($w['title']) . '</b><small>' . ($w['due'] ? t('Due', 'تحویل') . ' ' . h(nice_date($w['due'])) : '') . ($w['details'] !== '' ? ($w['due'] ? ' · ' : '') . h($w['details']) : '') . '</small></span><span class="pp-chip ' . ($w['done'] ? 'aP' : 'aL') . '">' . ($w['done'] ? t('Done', 'انجام شد') : t('To do', 'باقی‌مانده')) . '</span></div>';
        $b .= ($ws ? '' : '<p class="pp-mut">' . t('No homework right now.', 'فعلاً کار خانگی نیست.') . '</p>') . '</div>';
        $b .= '<div class="pp-card"><h3>' . t('Units', 'بخش‌های درسی') . '</h3>';
        $us = $cid ? all('SELECT * FROM units WHERE class_id=? ORDER BY pos', [$cid]) : [];
        foreach ($us as $un) $b .= '<div class="pp-line"><span>' . h($un['title']) . '</span><span class="pp-chip u' . h($un['status']) . '">' . h(unit_name($un['status'])) . '</span></div>';
        $b .= ($us ? '' : '<p class="pp-mut">' . t('The teacher has not listed the units yet.', 'استاد هنوز بخش‌ها را ننوشته.') . '</p>') . '</div>';
        $b .= '<div class="pp-card"><h3>' . t('Class timetable', 'تقسیم اوقات') . '</h3>';
        $ss = $cid ? all('SELECT * FROM sessions WHERE class_id=? ORDER BY (day+1)%7, start', [$cid]) : [];
        foreach ($ss as $s) $b .= '<div class="pp-line"><span><b>' . h(day_name((int)$s['day'])) . '</b>' . ($s['room'] !== '' ? '<small>' . h($s['room']) . '</small>' : '') . '</span><span dir="ltr">' . h(nice_time($s['start'])) . ' - ' . h(nice_time($s['finish'])) . '</span></div>';
        $b .= ($ss ? '' : '<p class="pp-mut">' . t('Class times will appear here.', 'اوقات صنف اینجا نشان داده می‌شود.') . '</p>') . '</div></div></section>';
    }
}
$b .= '<p class="pp-mut sm"><a class="pp-link" href="' . url('password') . '">' . t('Change my password', 'تغییر رمز من') . '</a></p>';
page(t('Home', 'خانه'), $b, '');
