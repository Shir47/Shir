<?php
declare(strict_types=1);
// Maktab Alzahra SA portal: every page goes through this file (?p=...).
if (!defined('AREA')) define('AREA', 'student');  // /portal/ is for students, /portal/staff/ for staff
require __DIR__ . '/lib.php';
start();
$p = (string)($_GET['p'] ?? '');
$POST = $_SERVER['REQUEST_METHOD'] === 'POST';
if ($p === 'dark') {  // the dark look is remembered on this device only
    $on = empty($_COOKIE['mz_dark']);
    setcookie('mz_dark', $on ? '1' : '', ['expires' => $on ? time() + 31536000 : 1, 'path' => '/portal/', 'secure' => !empty($_SERVER['HTTPS']), 'httponly' => true, 'samesite' => 'Lax']);
    $back = (string)parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH); $bq = (string)parse_url((string)($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_QUERY);
    header('Location: ' . (str_starts_with($back, '/portal/') && !str_contains($bq, 'p=dark') ? $back . ($bq !== '' ? '?' . $bq : '') : './')); exit;
}
$have_admin = (int)val("SELECT COUNT(*) FROM users WHERE role='admin'") > 0;
$ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');

/* ---------- first-time setup: creates the first admin, then closes for good ---------- */
$u = me();
if ($p === 'ping') {  // the page asks quietly every few seconds whether something new arrived
    header('Content-Type: application/json');
    if (!$u) { echo '{"out":1}'; exit; }
    $ln = one('SELECT * FROM notes WHERE uid=? AND seen=0 ORDER BY id DESC LIMIT 1', [$u['id']]);
    echo json_encode(['c' => chat_unread($u, chat_sid($u)), 'n' => unseen((int)$u['id']), 't' => $ln ? (lang() === 'fa' ? $ln['fa'] : $ln['en']) : '', 'u' => $ln && $ln['url'] !== '' ? $ln['url'] . (str_contains($ln['url'], '?') ? '&' : '?') . 'n=' . (int)$ln['id'] : './?p=inbox']);
    exit;
}
if ($u && $p !== 'register' && in_array($u['role'], STAFF, true) !== (AREA === 'staff')) go(AREA === 'staff' ? '/portal/' : '/portal/staff/');
if (AREA === 'staff' && $p === 'register') go('/portal/?p=register');

/* ---------- public: online registration (no sign-in needed) ---------- */
if ($p === 'register' && ($_GET['who'] ?? '') === 'fam') {
    $fr = $_SESSION['fr'] ?? ['p' => [], 'kids' => []];
    $U = fn(int $st, array $x = []) => url('register', ['who' => 'fam', 'step' => $st] + $x);
    $tel = fn(string $x) => (bool)preg_match('/^[0-9+() -]{8,20}$/', $x);
    $ready = ($fr['p']['pass'] ?? '') !== '';
    $iph = hash('sha256', 'mz|' . $ip); $since = date('c', time() - 86400);
    if ($POST) {
        $do = post('do', 10);
        if (post('website') !== '') go(url('register', ['done' => 2]));  // filled only by robots
        if ($do === 'parent') {
            $d = ['name' => post('name', 80), 'phone' => post('phone', 30), 'email' => strtolower(post('email', 120)), 'suburb' => post('suburb', 60), 'ename' => post('ename', 80), 'ephone' => post('ephone', 30), 'pass' => $fr['p']['pass'] ?? ''];
            $pw = (string)($_POST['pw'] ?? ''); $pw2 = (string)($_POST['pw2'] ?? '');
            $fr['p'] = $d; $_SESSION['fr'] = $fr;
            $human = !empty($fr['human']);
            if (!$human) { $hq = $_SESSION['hq'] ?? null; unset($_SESSION['hq']); $human = $hq && time() - $hq[1] >= 4 && time() - $hq[1] < 7200 && (int)strtr(post('human', 6), ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']) === $hq[0]; }
            $np = norm_phone($d['phone']); $used = (bool)val("SELECT 1 FROM users WHERE login=? OR (?<>'' AND lower(email)=?)", [$np, $d['email'], $d['email']]);
            if (!$used) foreach (all("SELECT phone, email FROM registrations WHERE status='new' AND fam<>''") as $w) if (norm_phone((string)$w['phone']) === $np || ($d['email'] !== '' && strtolower((string)$w['email']) === $d['email'])) $used = true;
            if (too_many('reg|' . $ip)) flash(t('Too many tries. Please wait 15 minutes.', 'تلاش زیاد. لطفاً ۱۵ دقیقه صبر کنید.'), 'bad');
            elseif (!$human) flash(t('Please answer the small sum at the bottom. It shows us you are a real person.', 'لطفاً جمع ساده پایین را جواب دهید. این نشان می‌دهد که شما انسان واقعی هستید.'), 'bad');
            elseif (preg_match('~https?://|www\.|<a\s|\[url~i', implode(' ', [$d['name'], $d['suburb'], $d['ename']]))) flash(t('Please do not put website links in the form.', 'لطفاً لینک وب‌سایت در فورم ننویسید.'), 'bad');
            elseif ($d['name'] === '') flash(t('Please type your name.', 'لطفاً نام خود را بنویسید.'), 'bad');
            elseif (!$tel($d['phone']) || strlen($np) < 8 || strlen($np) > 15) flash(t('Please type a phone number we can call.', 'لطفاً شماره تلفنی بنویسید که بتوانیم زنگ بزنیم.'), 'bad');
            elseif ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) flash(t('The email address does not look right.', 'ایمیل درست به نظر نمی‌رسد.'), 'bad');
            elseif ($used) { q('INSERT INTO attempts VALUES(?,?)', ['reg|' . $ip, time()]); flash(t('This phone number or email is already registered. Please sign in, or phone the Maktab for help.', 'این شماره تلفن یا ایمیل قبلاً ثبت شده است. لطفاً وارد شوید یا برای کمک به مکتب زنگ بزنید.'), 'bad'); }
            elseif ($d['ename'] === '' || !$tel($d['ephone'])) flash(t('Please type the name and phone number of an emergency contact.', 'لطفاً نام و شماره تلفن یک تماس عاجل را بنویسید.'), 'bad');
            elseif (norm_phone($d['ephone']) === $np) flash(t('The emergency contact should be a different phone number from yours.', 'شماره تماس عاجل باید با شماره خود شما فرق داشته باشد.'), 'bad');
            elseif ($pw === '' && $d['pass'] !== '') { $fr['human'] = true; $_SESSION['fr'] = $fr; go($U($fr['kids'] ? 3 : 2)); }
            elseif (strlen($pw) < 8 || $pw !== $pw2) flash(t('The password needs at least 8 characters, typed the same twice.', 'رمز باید حداقل ۸ حرف باشد و دو بار یکسان نوشته شود.'), 'bad');
            else { $fr['p']['pass'] = password_hash($pw, PASSWORD_DEFAULT); $fr['human'] = true; $_SESSION['fr'] = $fr; go($U($fr['kids'] ? 3 : 2)); }
            if ($human) { $fr['human'] = true; $_SESSION['fr'] = $fr; }
            go($U(1));
        }
        if (!$ready) go($U(1));
        if ($do === 'kid') {
            $i = (int)post('i', 3);
            $k = ['first' => post('first', 40), 'last' => post('last', 40), 'guardian' => post('guardian', 80), 'dob' => dob_post(), 'gender' => post('gender', 1), 'level' => post('level', 10), 'health' => post('health', 500)];
            $dup = false; foreach ($fr['kids'] as $j => $o) if ($j !== $i && mb_strtolower($o['first'] . ' ' . $o['last']) === mb_strtolower($k['first'] . ' ' . $k['last']) && $o['dob'] === $k['dob']) $dup = true;
            $e = '';
            if ($k['first'] === '' || $k['last'] === '') $e = t('Please type the first name and the last name of the child.', 'لطفاً نام و تخلص فرزند را بنویسید.');
            elseif (!dob_ok($k['dob'])) $e = t('Please choose the correct date of birth: day, month and year.', 'لطفاً تاریخ تولد درست را انتخاب کنید: روز، ماه و سال.');
            elseif (!in_array($k['gender'], GENDERS, true)) $e = t('Please choose boy or girl.', 'لطفاً پسر یا دختر را انتخاب کنید.');
            elseif (!in_array($k['level'], LEVELS, true)) $e = t('Please choose the Quran level.', 'لطفاً سطح قرآن را انتخاب کنید.');
            elseif (preg_match('~https?://|www\.|<a\s|\[url~i', implode(' ', $k))) $e = t('Please do not put website links in the form.', 'لطفاً لینک وب‌سایت در فورم ننویسید.');
            elseif ($dup) $e = t('This child is already in your list.', 'این فرزند قبلاً در لیست شما است.');
            elseif (!isset($fr['kids'][$i]) && count($fr['kids']) >= 10) $e = t('You can add up to 10 children. For more, please phone the Maktab.', 'تا ۱۰ فرزند می‌توانید اضافه کنید. برای بیشتر به مکتب زنگ بزنید.');
            if ($e !== '') { $_SESSION['frk'] = $k; flash($e, 'bad'); go($U(2, isset($fr['kids'][$i]) ? ['e' => $i] : ['add' => 1])); }
            if (isset($fr['kids'][$i])) $fr['kids'][$i] = $k; else $fr['kids'][] = $k;
            $_SESSION['fr'] = $fr; unset($_SESSION['frk']);
            go(post('next', 5) === 'more' ? $U(2, ['add' => 1]) : $U(3));
        }
        if ($do === 'rm') { unset($fr['kids'][(int)post('i', 3)]); $fr['kids'] = array_values($fr['kids']); $_SESSION['fr'] = $fr; go($U(2)); }
        if ($do === 'send') {
            if (!$fr['kids']) go($U(2));
            if (empty($_POST['agree'])) { flash(t('Please tick the box to confirm.', 'لطفاً خانه تأیید را علامت بزنید.'), 'bad'); go($U(3)); }
            if (too_many('reg|' . $ip) || (int)val('SELECT COUNT(*) FROM registrations WHERE iph=? AND created>?', [$iph, $since]) >= 80 || (int)val('SELECT COUNT(*) FROM registrations WHERE created>?', [$since]) >= 400) { flash(t('Too many registrations today. Please try tomorrow or phone the Maktab.', 'امروز ثبت نام زیاد شده. لطفاً فردا تلاش کنید یا به مکتب زنگ بزنید.'), 'bad'); go($U(3)); }
            $P = $fr['p']; $key = bin2hex(random_bytes(8)); $n = 0;
            foreach ($fr['kids'] as $k) {
                $nm = trim($k['first'] . ' ' . $k['last']);
                if (val("SELECT 1 FROM registrations WHERE status='new' AND lower(name)=lower(?) AND dob=?", [$nm, $k['dob']])) continue;
                q('INSERT INTO registrations(name,dob,level,guardian,phone,email,suburb,health,gender,ename,ephone,pref,created,iph,fam,fpass,pname) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [$nm, $k['dob'], $k['level'], $k['guardian'] !== '' ? $k['guardian'] : $P['name'], $P['phone'], $P['email'], $P['suburb'], $k['health'], $k['gender'], $P['ename'], $P['ephone'], '', date('c'), $iph, $key, $P['pass'], $P['name']]);
                $n++;
            }
            q('INSERT INTO attempts VALUES(?,?)', ['reg|' . $ip, time()]);
            if ($n) notify(admin_ids(), 'people', 'New family registration: ' . $P['name'] . ' (' . $n . ($n === 1 ? ' child)' : ' children)'), 'ثبت نام نو خانواده: ' . $P['name'] . ' (' . $n . ' فرزند)', './?p=regs');
            unset($_SESSION['fr'], $_SESSION['frk']);
            go(url('register', ['done' => 2]));
        }
        go($U(1));
    }
    $step = max(1, min(3, (int)($_GET['step'] ?? 1)));
    if ($step > 1 && !$ready) go($U(1));
    if ($step === 3 && !$fr['kids']) go($U(2));
    $lv = []; foreach (LEVELS as $l) $lv[$l] = level_name($l);
    $gk = ['m' => t('Boy', 'پسر'), 'f' => t('Girl', 'دختر')];
    $head = '<div class="pp-reg">' . ($step === 1 ? reg_clock() : '') . '<div class="pp-head"><span class="pill">' . t('Family registration', 'ثبت نام خانواده') . '</span><h1>' . [1 => t('About you, the parent', 'درباره شما، والدین'), 2 => t('Your children', 'فرزندان شما'), 3 => t('Check everything', 'همه چیز را بررسی کنید')][$step] . '</h1></div>' . reg_steps($step);
    $kidcard = function (int $i, array $k, bool $edit) use ($U, $gk, $lv): string {
        $nm = trim($k['first'] . ' ' . $k['last']);
        return '<div class="pp-kc ' . h($k['gender']) . '"><span class="pp-av">' . h(initials($nm)) . '</span><div class="pp-kcm"><b>' . h($nm) . '</b><small>' . h(nice_date($k['dob'])) . ' · ' . h($gk[$k['gender']] ?? '') . ' · ' . h($lv[$k['level']] ?? '') . ($k['guardian'] !== '' ? ' · ' . t('Parent:', 'والدین:') . ' ' . h($k['guardian']) : '') . '</small>' . ($k['health'] !== '' ? '<small>' . t('Health note:', 'یادداشت صحی:') . ' ' . h($k['health']) . '</small>' : '') . '</div>' . age_chip($k['dob'])
            . ($edit ? '<div class="pp-kca"><a class="pp-link" href="' . $U(2, ['e' => $i]) . '">' . t('Edit', 'ویرایش') . '</a><form method="post" action="' . $U(2) . '">' . csrf() . '<input type="hidden" name="do" value="rm"><input type="hidden" name="i" value="' . $i . '"><button class="pp-link bad">' . t('Remove', 'حذف') . '</button></form></div>' : '') . '</div>';
    };
    if ($step === 1) {
        $d = $fr['p']; $v = fn(string $k) => h($d[$k] ?? '');
        $hum = '';
        if (empty($fr['human'])) { $ha = random_int(2, 9); $hb = random_int(1, 9); $_SESSION['hq'] = [$ha + $hb, time()]; $hum = '<div class="pp-human"><label><span>' . t('To show you are a real person: how much is', 'برای اینکه بدانیم انسان واقعی هستید: حاصل جمع') . ' <b dir="ltr">' . $ha . ' + ' . $hb . '</b> ? *</span><input name="human" required inputmode="numeric" maxlength="3" autocomplete="off" dir="ltr"></label></div>'; }
        $has = ($d['pass'] ?? '') !== '';
        page(t('Register', 'ثبت نام'), $head . '<div class="pp-card"><form method="post" action="' . $U(1) . '">' . csrf() . '<input type="hidden" name="do" value="parent"><input class="pp-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">'
            . '<h2>' . ico('people') . ' ' . t('Your details', 'مشخصات شما') . '</h2><div class="pp-row"><label>' . t('Your full name', 'نام کامل شما') . ' *<input name="name" required maxlength="80" autocomplete="name" value="' . $v('name') . '"></label><label>' . t('Mobile phone', 'تلفن همراه') . ' *<input name="phone" required maxlength="30" inputmode="tel" autocomplete="tel" dir="ltr" value="' . $v('phone') . '"></label><label>' . t('Email (optional)', 'ایمیل (اختیاری)') . '<input type="email" name="email" maxlength="120" autocomplete="email" dir="ltr" value="' . $v('email') . '"></label><label>' . t('Suburb (optional)', 'منطقه (اختیاری)') . '<input name="suburb" maxlength="60" value="' . $v('suburb') . '"></label></div>'
            . '<h2 class="pp-h2">' . ico('lock') . ' ' . t('Your family login', 'حساب ورود خانواده') . '</h2><p class="pp-mut sm" style="margin:-6px 0 12px">' . t('You will sign in with your phone number or email and this password. One login shows all your children.', 'با شماره تلفن یا ایمیل و همین رمز وارد می‌شوید. یک حساب، همه فرزندان شما را نشان می‌دهد.') . ($has ? ' <b>' . t('Your password is saved. Leave these empty to keep it.', 'رمز شما ذخیره است. برای نگه داشتن آن، این خانه‌ها را خالی بگذارید.') . '</b>' : '') . '</p><div class="pp-row"><label>' . t('Choose a password (8 characters or more)', 'یک رمز انتخاب کنید (۸ حرف یا بیشتر)') . ($has ? '' : ' *') . '<input type="password" name="pw" minlength="8" autocomplete="new-password" dir="ltr"' . ($has ? '' : ' required') . '></label><label>' . t('Type the password again', 'رمز را دوباره بنویسید') . ($has ? '' : ' *') . '<input type="password" name="pw2" minlength="8" autocomplete="new-password" dir="ltr"' . ($has ? '' : ' required') . '></label></div>'
            . '<h2 class="pp-h2">' . ico('bell') . ' ' . t('Emergency contact', 'تماس عاجل') . '</h2><p class="pp-mut sm" style="margin:-6px 0 12px">' . t('Another adult we can call if we cannot reach you.', 'یک بزرگسال دیگر که اگر به شما دسترسی نبود، زنگ بزنیم.') . '</p><div class="pp-row"><label>' . t('Name', 'نام') . ' *<input name="ename" required maxlength="80" value="' . $v('ename') . '"></label><label>' . t('Phone', 'تلفن') . ' *<input name="ephone" required maxlength="30" inputmode="tel" dir="ltr" value="' . $v('ephone') . '"></label></div>'
            . $hum . '<div class="pp-next"><a class="pp-link" href="' . url('register') . '">' . t('Back', 'بازگشت') . '</a><button class="btn b1">' . t('Next: add your children', 'بعدی: افزودن فرزندان') . '</button></div></form></div></div>');
    }
    if ($step === 2) {
        $e = isset($_GET['e']) && isset($fr['kids'][(int)$_GET['e']]) ? (int)$_GET['e'] : -1;
        $form = !$fr['kids'] || $e >= 0 || isset($_GET['add']);
        $b = $head; $list = '';
        foreach ($fr['kids'] as $i => $k) if ($i !== $e) $list .= $kidcard($i, $k, true);
        if ($list !== '') $b .= '<div class="pp-card"><h2>' . t('Added so far', 'تا حالا اضافه شده') . ' <span class="pp-chip aP">' . count($fr['kids']) . '</span></h2><div class="pp-kcs">' . $list . '</div></div>';
        if ($form) {
            $k = $_SESSION['frk'] ?? ($e >= 0 ? $fr['kids'][$e] : ['guardian' => $fr['p']['name'], 'last' => '']); unset($_SESSION['frk']);
            $v = fn(string $x) => h($k[$x] ?? ''); $num = $e >= 0 ? $e + 1 : count($fr['kids']) + 1;
            $seg = ''; foreach ($gk as $g => $n) $seg .= '<label><input type="radio" name="gender" value="' . $g . '" required' . (($k['gender'] ?? '') === $g ? ' checked' : '') . '><span>' . $n . '</span></label>';
            $b .= '<div class="pp-card"><form method="post" action="' . $U(2) . '">' . csrf() . '<input type="hidden" name="do" value="kid"><input type="hidden" name="i" value="' . $e . '"><input class="pp-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">'
                . '<h2><span class="pp-num">' . $num . '</span> ' . ($e >= 0 ? t('Edit child', 'ویرایش فرزند') : [1 => t('First child', 'فرزند اول'), 2 => t('Second child', 'فرزند دوم'), 3 => t('Third child', 'فرزند سوم')][$num] ?? t('Child', 'فرزند') . ' ' . $num) . '</h2><div class="pp-row"><label>' . t('First name', 'نام') . ' *<input name="first" required maxlength="40" value="' . $v('first') . '"></label><label>' . t('Last name', 'تخلص') . ' *<input name="last" required maxlength="40" value="' . $v('last') . '"></label><label>' . t('Father\'s or parent\'s name', 'نام پدر یا والدین') . '<input name="guardian" maxlength="80" value="' . $v('guardian') . '"></label>'
                . dob_field((string)($k['dob'] ?? '')) . '<div class="pp-lab"><span>' . t('Gender', 'جنسیت') . ' *</span><span class="pp-pick2">' . $seg . '</span></div><label>' . t('Quran level', 'سطح قرآن') . ' *<select name="level" required>' . opts($lv, $k['level'] ?? '', t('Choose', 'انتخاب کنید')) . '</select></label><label class="wide">' . t('Health or allergy notes (optional, seen only by Maktab admins)', 'یادداشت صحی یا حساسیت (اختیاری، فقط مدیران مکتب می‌بینند)') . '<textarea name="health" rows="2" maxlength="500">' . $v('health') . '</textarea></label></div>'
                . '<div class="pp-next">' . ($fr['kids'] ? '<a class="pp-link" href="' . $U(2) . '">' . t('Cancel', 'لغو') . '</a>' : '<a class="pp-link" href="' . $U(1) . '">' . t('Back', 'بازگشت') . '</a>') . '<span><button class="btn b2" name="next" value="more">' . t('Save and add another child', 'ذخیره و افزودن فرزند دیگر') . '</button> <button class="btn b1" name="next" value="go">' . t('Save and continue', 'ذخیره و ادامه') . '</button></span></div></form></div>';
        } else $b .= '<div class="pp-next"><a class="pp-link" href="' . $U(1) . '">' . t('Back', 'بازگشت') . '</a><span><a class="btn b2" href="' . $U(2, ['add' => 1]) . '">+ ' . t('Add another child', 'افزودن فرزند دیگر') . '</a> <a class="btn b1" href="' . $U(3) . '">' . t('Next: check everything', 'بعدی: بررسی') . '</a></span></div>';
        page(t('Register', 'ثبت نام'), $b . '</div>');
    }
    $P = $fr['p']; $row = fn(string $k, string $val) => $val === '' ? '' : '<div><small>' . h($k) . '</small><b>' . $val . '</b></div>';
    $list = ''; foreach ($fr['kids'] as $i => $k) $list .= $kidcard($i, $k, false);
    page(t('Register', 'ثبت نام'), $head . '<div class="pp-card"><div class="pp-wh"><h2 style="margin:0">' . ico('people') . ' ' . t('Parent', 'والدین') . '</h2><a class="pp-link" href="' . $U(1) . '">' . t('Edit', 'ویرایش') . '</a></div><div class="pp-facts">' . $row(t('Name', 'نام'), h($P['name'])) . $row(t('Phone', 'تلفن'), '<span dir="ltr">' . h($P['phone']) . '</span>') . $row(t('Email', 'ایمیل'), '<span dir="ltr">' . h($P['email']) . '</span>') . $row(t('Suburb', 'منطقه'), h($P['suburb'])) . $row(t('Emergency contact', 'تماس عاجل'), h($P['ename']) . ' <span dir="ltr">' . h($P['ephone']) . '</span>') . $row(t('Sign in with', 'ورود با'), t('your phone or email, and the password you chose', 'تلفن یا ایمیل شما و رمزی که انتخاب کردید')) . '</div>'
        . '<div class="pp-wh"><h2 style="margin:0">' . ico('cap') . ' ' . t('Children', 'فرزندان') . ' <span class="pp-chip aP">' . count($fr['kids']) . '</span></h2><a class="pp-link" href="' . $U(2) . '">' . t('Edit or add', 'ویرایش یا افزودن') . '</a></div><div class="pp-kcs">' . $list . '</div>'
        . '<form method="post" action="' . $U(3) . '">' . csrf() . '<input type="hidden" name="do" value="send"><label class="pp-check pp-agree"><input type="checkbox" name="agree" required> <span>' . t('Everything above is correct. I am the parent or guardian of these children, and I agree that Maktab Alzahra SA keeps these details to run its classes.', 'همه موارد بالا درست است. من والدین یا سرپرست این فرزندان هستم و موافقم که مکتب الزهرا این مشخصات را برای اداره کلاس‌ها نگه دارد.') . '</span></label><div class="pp-next"><a class="pp-link" href="' . $U(2) . '">' . t('Back', 'بازگشت') . '</a><button class="btn b1">' . t('Send registration', 'فرستادن ثبت نام') . '</button></div></form></div></div>');
}
if ($p === 'register') {
    if ($POST) {
        $d = ['name' => post('name', 80), 'dob' => dob_post(), 'level' => post('level', 10), 'guardian' => post('guardian', 80), 'phone' => post('phone', 30), 'email' => post('email', 120), 'suburb' => post('suburb', 60), 'health' => post('health', 500), 'gender' => post('gender', 1), 'ename' => post('ename', 80), 'ephone' => post('ephone', 30), 'pref' => post('pref', 80)];
        if (!in_array($d['gender'], GENDERS, true)) $d['gender'] = '';
        $_SESSION['reg'] = $d;
        $t = strtotime($d['dob']);
        if (post('website') !== '') go(url('register', ['done' => 1]));  // filled only by robots
        $hq = $_SESSION['hq'] ?? null; unset($_SESSION['hq']);
        $human = $hq && time() - $hq[1] >= 4 && time() - $hq[1] < 7200 && (int)strtr(post('human', 6), ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9']) === $hq[0];
        $iph = hash('sha256', 'mz|' . $ip); $since = date('c', time() - 86400);
        $spam = (bool)preg_match('~https?://|www\.|<a\s|\[url~i', implode(' ', [$d['name'], $d['guardian'], $d['suburb'], $d['health'], $d['ename']]));
        if (too_many('reg|' . $ip)) flash(t('Too many tries. Please wait 15 minutes.', 'تلاش زیاد. لطفاً ۱۵ دقیقه صبر کنید.'), 'bad');
        elseif (!$human) flash(t('Please answer the small sum at the bottom of the form. It shows us you are a real person.', 'لطفاً جمع ساده پایین فورم را جواب دهید. این نشان می‌دهد که شما انسان واقعی هستید.'), 'bad');
        elseif ($spam) flash(t('Please do not put website links in the form.', 'لطفاً لینک وب‌سایت در فورم ننویسید.'), 'bad');
        elseif ((int)val('SELECT COUNT(*) FROM registrations WHERE iph=? AND created>?', [$iph, $since]) >= 40 || (int)val('SELECT COUNT(*) FROM registrations WHERE created>?', [$since]) >= 400) flash(t('Too many registrations today. Please try tomorrow or phone the Maktab.', 'امروز ثبت نام زیاد شده. لطفاً فردا تلاش کنید یا به مکتب زنگ بزنید.'), 'bad');
        elseif (val("SELECT 1 FROM registrations WHERE status='new' AND lower(name)=lower(?) AND dob=?", [$d['name'], $d['dob']])) { unset($_SESSION['reg']); go(url('register', ['done' => 1])); }
        elseif ($d['name'] === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d['dob']) || !$t || $t > time() || $t < strtotime('1920-01-01')) flash(t('Please type the student name and a correct date of birth.', 'لطفاً نام شاگرد و تاریخ تولد درست را بنویسید.'), 'bad');
        elseif (!preg_match('/^[0-9+() -]{8,20}$/', $d['phone'])) flash(t('Please type a phone number we can call.', 'لطفاً شماره تلفنی بنویسید که بتوانیم زنگ بزنیم.'), 'bad');
        elseif ((int)age_of($d['dob']) < 18 && $d['guardian'] === '') flash(t('For a child, please type the name of a parent or guardian.', 'برای کودک، لطفاً نام والدین یا سرپرست را بنویسید.'), 'bad');
        elseif ($d['ephone'] !== '' && !preg_match('/^[0-9+() -]{8,20}$/', $d['ephone'])) flash(t('The emergency phone number does not look right.', 'شماره تلفن عاجل درست به نظر نمی‌رسد.'), 'bad');
        elseif ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) flash(t('The email address does not look right.', 'ایمیل درست به نظر نمی‌رسد.'), 'bad');
        elseif (!in_array($d['level'], LEVELS, true) || empty($_POST['agree'])) flash(t('Please choose the Quran level and tick the box at the bottom.', 'لطفاً سطح قرآن را انتخاب کنید و خانه پایین را علامت بزنید.'), 'bad');
        else {
            q('INSERT INTO attempts VALUES(?,?)', ['reg|' . $ip, time()]);
            q('INSERT INTO registrations(name,dob,level,guardian,phone,email,suburb,health,gender,ename,ephone,pref,created,iph) VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)', [$d['name'], $d['dob'], $d['level'], $d['guardian'], $d['phone'], $d['email'], $d['suburb'], $d['health'], $d['gender'], $d['ename'], $d['ephone'], $d['pref'], date('c'), $iph]);
            notify(admin_ids(), 'inbox', 'New registration: ' . $d['name'], 'ثبت نام نو: ' . $d['name'], './?p=regs');
            unset($_SESSION['reg']); go(url('register', ['done' => 1]));
        }
        go(url('register', ['who' => 'one']));
    }
    if (($_GET['done'] ?? '') === '2') page(t('Thank you', 'تشکر'), reg_thanks(true));
    if (isset($_GET['done'])) page(t('Thank you', 'تشکر'), reg_thanks(false));
    if (($_GET['who'] ?? '') !== 'one') page(t('Register', 'ثبت نام'), reg_nudge() . '<div class="pp-who2"><span class="pp-hpill">' . t('Quran classes, all ages', 'کلاس‌های قرآن، همه سنین') . '</span><h1>' . t('Who are you registering?', 'چه کسی را ثبت نام می‌کنید؟') . '</h1><p class="pp-mut">' . t('Choose one. It takes about three minutes.', 'یکی را انتخاب کنید. حدود سه دقیقه وقت می‌گیرد.') . '</p>' . reg_clock() . '<div class="pp-pick"><a class="pp-card pp-pk" href="' . url('register', ['who' => 'fam']) . '"><i>' . ico('people') . '</i><h3>' . t('My children', 'فرزندانم') . '</h3><p>' . t('A parent registering one, two, three or more children. One family login for all of them.', 'والدین که یک، دو، سه یا چند فرزند را ثبت نام می‌کنند. یک حساب خانواده برای همه.') . '</p><span class="btn b1">' . t('Register as a family', 'ثبت نام خانواده') . '</span></a><a class="pp-card pp-pk" href="' . url('register', ['who' => 'one']) . '"><i>' . ico('cap') . '</i><h3>' . t('Myself', 'خودم') . '</h3><p>' . t('An adult or older student registering for their own class, with their own login.', 'بزرگسال یا شاگرد بزرگ‌تر که برای کلاس خودش ثبت نام می‌کند، با حساب خودش.') . '</p><span class="btn b2">' . t('Register one student', 'ثبت نام یک شاگرد') . '</span></a></div><p class="pp-mut sm" style="margin-top:22px">' . t('Already registered?', 'قبلاً ثبت نام کرده‌اید؟') . ' <a class="pp-link" href="' . url('login') . '">' . t('Sign in', 'ورود') . '</a></p></div>');
    $d = $_SESSION['reg'] ?? []; $v = fn(string $k) => h($d[$k] ?? '');
    $ha = random_int(2, 9); $hb = random_int(1, 9); $_SESSION['hq'] = [$ha + $hb, time()];
    $lv = []; foreach (LEVELS as $l) $lv[$l] = level_name($l);
    $gn = []; foreach (GENDERS as $g) $gn[$g] = gender_name($g);
    $pc = []; foreach (all('SELECT name FROM classes ORDER BY name') as $c) $pc[$c['name']] = $c['name'];
    page(t('Register', 'ثبت نام'), '<div class="pp-reg">' . reg_clock() . '<div class="pp-head"><span class="pill">' . t('Quran classes, all ages', 'کلاس‌های قرآن، همه سنین') . '</span><h1>' . t('Register online', 'ثبت نام آنلاین') . '</h1><p class="pp-mut">' . t('This form is for one student. Maktab staff will call you to confirm the place.', 'این فورم برای یک شاگرد است. کارمندان مکتب برای تأیید با شما تماس می‌گیرند.') . ' <a class="pp-link" href="' . url('register') . '">' . t('Registering children as a family?', 'فرزندان را به صورت خانواده ثبت نام می‌کنید؟') . '</a></p></div><div class="pp-card"><form method="post" action="' . url('register', ['who' => 'one']) . '">' . csrf() . '<input class="pp-hp" name="website" tabindex="-1" autocomplete="off" aria-hidden="true">'
        . '<h2>' . t('The student', 'شاگرد') . '</h2><div class="pp-row"><label>' . t('Student full name', 'نام کامل شاگرد') . ' *<input name="name" required maxlength="80" value="' . $v('name') . '"></label>' . dob_field((string)($d['dob'] ?? '')) . '<label>' . t('Quran level', 'سطح قرآن') . ' *<select name="level" required>' . opts($lv, $d['level'] ?? '', t('Choose', 'انتخاب کنید')) . '</select></label><label>' . t('Gender (optional)', 'جنسیت (اختیاری)') . '<select name="gender">' . opts($gn, $d['gender'] ?? '', '-') . '</select></label>' . '<label class="wide">' . t('Health or allergy notes (optional, seen only by Maktab admins)', 'یادداشت صحی یا حساسیت (اختیاری، فقط مدیران مکتب می‌بینند)') . '<textarea name="health" rows="2" maxlength="500">' . $v('health') . '</textarea></label></div>'
        . '<h2 class="pp-h2">' . t('Contact details', 'مشخصات تماس') . '</h2><div class="pp-row"><label>' . t('Parent or guardian name (needed for children)', 'نام والدین یا سرپرست (برای کودکان لازم است)') . '<input name="guardian" maxlength="80" value="' . $v('guardian') . '"></label><label>' . t('Phone', 'تلفن') . ' *<input name="phone" required maxlength="30" inputmode="tel" dir="ltr" value="' . $v('phone') . '"></label><label>' . t('Email (optional)', 'ایمیل (اختیاری)') . '<input type="email" name="email" maxlength="120" dir="ltr" value="' . $v('email') . '"></label><label>' . t('Suburb (optional)', 'منطقه (اختیاری)') . '<input name="suburb" maxlength="60" value="' . $v('suburb') . '"></label></div>'
        . '<h2 class="pp-h2">' . t('Emergency contact', 'تماس عاجل') . '</h2><p class="pp-mut sm" style="margin:-6px 0 12px">' . t('Someone else we can call if we cannot reach you. Optional.', 'کسی دیگر که اگر به شما دسترسی نبود، زنگ بزنیم. اختیاری.') . '</p><div class="pp-row"><label>' . t('Name', 'نام') . '<input name="ename" maxlength="80" value="' . $v('ename') . '"></label><label>' . t('Phone', 'تلفن') . '<input name="ephone" maxlength="30" inputmode="tel" dir="ltr" value="' . $v('ephone') . '"></label></div>'
        . '<div class="pp-human"><label><span>' . t('To show you are a real person: how much is', 'برای اینکه بدانیم انسان واقعی هستید: حاصل جمع') . ' <b dir="ltr">' . $ha . ' + ' . $hb . '</b> ? *</span><input name="human" required inputmode="numeric" maxlength="3" autocomplete="off" dir="ltr"></label></div>'
        . '<label class="pp-check pp-agree"><input type="checkbox" name="agree" required> <span>' . t('I am the student (18 or older) or their parent or guardian, and I agree that Maktab Alzahra SA keeps these details to run its classes.', 'من خودِ شاگرد (۱۸ ساله یا بیشتر) یا والدین/سرپرست او هستم و موافقم که مکتب الزهرا این مشخصات را برای اداره کلاس‌ها نگه دارد.') . '</span></label><button class="btn b1">' . t('Send registration', 'فرستادن ثبت نام') . '</button></form></div></div>');
}

if (!$have_admin && AREA === 'staff') {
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

if ($have_admin && AREA === 'staff' && $p === 'invite') {
    if ($POST) {
        $name = post('name', 80); $login = post('login', 60); $pw = (string)($_POST['pw'] ?? ''); $kh = hash('sha256', post('key', 80));
        $okc = false; foreach (INVITE_HASHES as $ih) if (hash_equals($ih, $kh)) $okc = true;
        if (too_many('setup|' . $ip)) flash(t('Too many tries. Please wait 15 minutes.', 'تلاش زیاد. لطفاً ۱۵ دقیقه صبر کنید.'), 'bad');
        elseif (!$okc || val('SELECT COUNT(*) FROM invites WHERE h=?', [$kh])) { q('INSERT INTO attempts VALUES(?,?)', ['setup|' . $ip, time()]); flash(t('This code is not right or was already used.', 'این کد درست نیست یا قبلاً استفاده شده است.'), 'bad'); }
        elseif ($name === '' || strlen($login) < 3 || strlen($pw) < 10) flash(t('Please fill every box. The password needs at least 10 characters.', 'لطفاً همه خانه‌ها را پر کنید. رمز باید حداقل ۱۰ حرف باشد.'), 'bad');
        elseif (val('SELECT COUNT(*) FROM users WHERE login=?', [$login])) flash(t('That username is taken. Please choose another.', 'این نام کاربری گرفته شده است. نام دیگری انتخاب کنید.'), 'bad');
        else {
            q('INSERT INTO invites VALUES(?,?)', [$kh, date('c')]); logit('New admin joined with an invitation code', $login, []);
            q("INSERT INTO users(name,login,role,pass,must_change,created) VALUES(?,?,'admin',?,0,?)", [$name, $login, password_hash($pw, PASSWORD_DEFAULT), date('c')]);
            session_regenerate_id(true); $_SESSION['uid'] = (int)db()->lastInsertId(); $_SESSION['seen'] = time();
            flash(t('Welcome. Your admin account is ready.', 'خوش آمدید. حساب مدیر شما آماده است.'));
            go(url());
        }
        go(url('invite'));
    }
    page(t('Admin invitation', 'دعوت مدیر'), '<div class="pp-auth"><div class="pp-card"><span class="pill">' . t('Admin invitation', 'دعوت مدیر') . '</span><h1>' . t('Create your admin account', 'حساب مدیر خود را بسازید') . '</h1><p class="pp-mut">' . t('Enter the code you were given. Each code works once.', 'کدی را که به شما داده شده وارد کنید. هر کد فقط یک بار کار می‌کند.') . '</p><form method="post" action="' . url('invite') . '" autocomplete="off">' . csrf() . '<label>' . t('Invitation code', 'کد دعوت') . '<input name="key" required dir="ltr"></label><label>' . t('Your name', 'نام شما') . '<input name="name" required maxlength="80"></label><label>' . t('Username', 'نام کاربری') . '<input name="login" required minlength="3" maxlength="60" dir="ltr"></label><label>' . t('Password (10 or more characters)', 'رمز (حداقل ۱۰ حرف)') . '<input name="pw" type="password" required minlength="10" dir="ltr"></label><button class="btn b1">' . t('Create account', 'ساختن حساب') . '</button></form></div></div>');
}

/* ---------- get the app: one simple screen for the QR code (install steps for Android and iPhone) ---------- */
if ($p === 'app') {
    $sv = fn(string $d) => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
    $share = $sv('<path d="M12 15V3.5M8 7l4-4 4 4"/><path d="M8 10.5H6.5a1.5 1.5 0 0 0-1.5 1.5v7a1.5 1.5 0 0 0 1.5 1.5h11a1.5 1.5 0 0 0 1.5-1.5v-7a1.5 1.5 0 0 0-1.5-1.5H16"/>');
    $plus = $sv('<rect x="4" y="4" width="16" height="16" rx="4"/><path d="M12 8.5v7M8.5 12h7"/>');
    $tick = $sv('<path d="M5 12.5l4.5 4.5L19 7.5"/>');
    $dots = $sv('<circle cx="12" cy="5" r="1.3" fill="currentColor"/><circle cx="12" cy="12" r="1.3" fill="currentColor"/><circle cx="12" cy="19" r="1.3" fill="currentColor"/>');
    $step = fn(int $n, string $ic, string $a) => '<li><i>' . $n . '</i><b>' . $a . '</b><em>' . $ic . '</em></li>';
    $b = '<div class="pp-get" data-go="' . url('login') . '">'
        . '<img class="pp-geti" src="/portal/icon-192.png" alt="" width="104" height="104">'
        . '<h1>' . t('Maktab Alzahra', 'مکتب الزهرا') . '</h1><p class="pp-gett">' . t('Add the app to your phone', 'برنامه را به مبایل خود اضافه کنید') . '</p>'
        . '<div class="pp-getbox">'
        . '<div class="pp-getdone" hidden><em>' . $tick . '</em><b>' . t('Done. The app is on your phone.', 'تمام شد. برنامه در مبایل شما است.') . '</b><p>' . t('Open the green Maktab picture on your home screen.', 'عکس سبز مکتب را در صفحهٔ اصلی مبایل باز کنید.') . '</p></div>'
        . '<p class="pp-getpc" hidden>' . t('Please open this page on your phone.', 'لطفاً این صفحه را در مبایل خود باز کنید.') . '</p>'
        . '<section class="pp-getc" data-os="android"><h2>Android</h2>'
        . '<button type="button" class="btn pp-getb">' . t('Install', 'نصب') . '</button>'
        . '<div class="pp-getalt"><p class="pp-getm">' . t('Or do it yourself in Chrome:', 'یا خودتان در Chrome:') . '</p><ol class="pp-gets">' . $step(1, $dots, t('Tap the three dots at the top', 'سه نقطهٔ بالا را بزنید')) . $step(2, $plus, t('Tap “Add to Home screen”', '«Add to Home screen» را بزنید')) . $step(3, $tick, t('Tap “Install”', '«Install» را بزنید')) . '</ol></div></section>'
        . '<section class="pp-getc" data-os="ios"><h2>iPhone</h2>'
        . '<p class="pp-getw" hidden>' . t('Open this page in Safari first.', 'اول این صفحه را در Safari باز کنید.') . '</p>'
        . '<ol class="pp-gets">' . $step(1, $share, t('Tap the Share button below', 'دکمهٔ Share در پایین را بزنید')) . $step(2, $plus, t('Tap “Add to Home Screen”', '«Add to Home Screen» را بزنید')) . $step(3, $tick, t('Tap “Add”', '«Add» را بزنید')) . '</ol></section></div>'
        . '<p class="pp-getf">' . t('Free. Then sign in with the username and password from the Maktab.', 'رایگان است. بعد با نام کاربری و رمزی که مکتب داده وارد شوید.') . '</p>'
        . '<a class="pp-getl" href="' . url('login') . '">' . t('Sign in without the app', 'ورود بدون برنامه') . '</a></div>';
    page(t('Get the app', 'گرفتن برنامه'), $b);
}

/* ---------- forgot password: a request to the staff (no email or SMS needed) ---------- */
if ($p === 'forgot') {
    if (me()) go(url());
    $sent = isset($_GET['sent']);
    if ($POST) {
        $login = post('login', 60); $fk = 'forgot|' . $ip;
        if (tries($fk, 900) >= 5) { flash(t('Too many tries. Please wait 15 minutes, or contact the Maktab.', 'تلاش زیاد. لطفاً ۱۵ دقیقه صبر کنید یا با مکتب تماس بگیرید.'), 'bad'); go(url('forgot')); }
        q('INSERT INTO attempts VALUES(?,?)', [$fk, time()]);
        if ($login === '') { flash(t('Please type your username, or your family email or phone.', 'لطفاً نام کاربری، یا ایمیل یا تلفن خانواده را بنویسید.'), 'bad'); go(url('forgot')); }
        $fu = find_user($login);
        if ($fu && $fu['active'] && in_array($fu['role'], STAFF, true) === (AREA === 'staff')) forgot_ask($fu);
        go(url('forgot', ['sent' => 1]));  // the same answer whether the account exists or not, so nobody can test names
    }
    $body = $sent
        ? '<span class="pill">' . t('Request sent', 'درخواست فرستاده شد') . '</span><h1>' . t('The Maktab has been told', 'به مکتب خبر داده شد') . '</h1><p>' . t('If we found your account, the staff now see your request.', 'اگر حساب شما پیدا شده باشد، کارمندان حالا درخواست شما را می‌بینند.') . '</p><ol class="pp-steps"><li>' . t('A staff member will contact you on the phone number the Maktab already has, to check it is really you.', 'یکی از کارمندان با شماره‌ای که مکتب از قبل دارد با شما تماس می‌گیرد تا مطمئن شود خود شما هستید.') . '</li><li>' . t('They give you a temporary password.', 'به شما یک رمز موقت می‌دهند.') . '</li><li>' . t('Sign in with it and choose your own new password.', 'با آن وارد شوید و رمز نو خودتان را انتخاب کنید.') . '</li></ol><p class="pp-mut sm">' . t('In a hurry? You can also ask your teacher or the Maktab in person.', 'عجله دارید؟ می‌توانید حضوری از استاد یا مکتب هم بخواهید.') . '</p><p><a class="btn b1" href="' . url('login') . '">' . t('Back to sign in', 'بازگشت به ورود') . '</a></p>'
        : '<span class="pill">' . t('Forgot password', 'فراموشی رمز') . '</span><h1>' . t('Ask for a new password', 'درخواست رمز نو') . '</h1><p class="pp-mut">' . t('Type your username' . (AREA === 'staff' ? '' : ', or your family email or phone') . '. The Maktab staff will contact you and give you a temporary password.', 'نام کاربری' . (AREA === 'staff' ? '' : '، یا ایمیل یا تلفن خانواده') . ' را بنویسید. کارمندان مکتب با شما تماس می‌گیرند و یک رمز موقت می‌دهند.') . '</p><form method="post" action="' . url('forgot') . '">' . csrf() . '<label>' . (AREA === 'staff' ? t('Username', 'نام کاربری') : t('Username, or family email or phone', 'نام کاربری، یا ایمیل یا تلفن خانواده')) . '<input name="login" required maxlength="60" autocomplete="username" dir="ltr" autofocus></label><button class="btn b1">' . t('Send my request', 'فرستادن درخواست') . '</button></form><p class="pp-mut sm">' . t('Do not remember your username either? Please contact the Maktab.', 'نام کاربری را هم به یاد ندارید؟ لطفاً با مکتب تماس بگیرید.') . '</p><p class="pp-mut sm"><a class="pp-link" href="' . url('login') . '">' . t('Back to sign in', 'بازگشت به ورود') . '</a></p>';
    page(t('Forgot password', 'فراموشی رمز'), '<div class="pp-auth"><div class="pp-card">' . $body . '</div></div>');
}

/* ---------- sign in / out / password ---------- */
if ($p === 'login') {
    if (me()) go(url());
    if ($POST) {
        $login = post('login', 60); $k = strtolower($login) . '|' . $ip;
        $u = find_user($login); $gk = 'ghost|' . strtolower($login);
        if ($u && in_array($u['role'], STAFF, true) !== (AREA === 'staff')) $u = null;
        if (($u && locked($u)) || (!$u && tries($gk, LOCK_SECS) >= LOCK_TRIES)) flash(lock_msg(), 'bad');  // an unknown username gets the same answer, so nobody can test which names exist
        elseif (too_many($k)) flash(t('Too many tries. Please wait 15 minutes.', 'تلاش زیاد. لطفاً ۱۵ دقیقه صبر کنید.'), 'bad');
        else {
            $ok = password_verify((string)($_POST['pw'] ?? ''), $u['pass'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
            if ($u && $ok) {
                q('UPDATE users SET fails=0 WHERE id=?', [$u['id']]); q('DELETE FROM attempts WHERE k=?', [$k]); if ($u['forgot_at']) forgot_done((int)$u['id']);  // they remembered it after all
                $l = lang(); session_regenerate_id(true);
                $keep = AREA === 'staff' && isset($_POST['keep']);
                if ($u['totp_on'] && !tfa_trusted((int)$u['id'])) { $_SESSION = ['pre' => (int)$u['id'], 'pre_t' => time(), 'keep' => $keep, 'lang' => $l, 'csrf' => bin2hex(random_bytes(24))]; go(url('code')); }
                $_SESSION = ['uid' => (int)$u['id'], 'seen' => time(), 'pw_t' => time(), 'sv' => (int)($u['sess_v'] ?? 0), 'lang' => $l, 'csrf' => bin2hex(random_bytes(24))];
                if ($keep) keep_set((int)$u['id']);
                logit('Signed in', $u['totp_on'] ? 'trusted device' : '', $u);
                go(url());
            }
            if (!$u && AREA !== 'staff') foreach (all("SELECT phone, email, fpass FROM registrations WHERE status='new' AND fpass<>''") as $w) {
                if ((norm_phone($w['phone']) === norm_phone($login) || ($w['email'] !== '' && strtolower($w['email']) === strtolower($login))) && password_verify((string)($_POST['pw'] ?? ''), $w['fpass'])) { flash(t('Your registration is still waiting for approval. You can sign in after the Maktab approves it (usually within 2 business days).', 'ثبت نام شما هنوز منتظر تأیید است. بعد از تأیید مکتب می‌توانید وارد شوید (معمولاً در ۲ روز کاری).'), 'bad'); go(url('login')); }
            }
            q('INSERT INTO attempts VALUES(?,?)', [$k, time()]); logit('Failed sign-in', 'username: ' . $login . (AREA === 'staff' ? ' (staff door)' : ''), []);
            if ($u ? fail_login($u) : (q('INSERT INTO attempts VALUES(?,?)', [$gk, time()]) && tries($gk, LOCK_SECS) >= LOCK_TRIES)) flash(lock_msg(), 'bad');
            else flash(t('The username or password is not right. After 5 wrong tries the account is locked for 30 minutes.', 'نام کاربری یا رمز درست نیست. بعد از ۵ تلاش اشتباه، حساب برای ۳۰ دقیقه قفل می‌شود.'), 'bad');
        }
        go(url('login'));
    }
    $staff = AREA === 'staff';
    $pts = $staff ? [['check', t('Mark attendance in seconds', 'حاضری در چند ثانیه')], ['pen', t('Homework, exams and results', 'کار خانگی، امتحان و نتایج')], ['star', t('Points and class leaderboard', 'امتیاز و جدول مقام صنف')], ['lock', t('Private and secure', 'خصوصی و محفوظ')]] : [['check', t('See your attendance', 'حاضری خود را ببینید')], ['pen', t('Homework and exam results', 'کار خانگی و نتایج امتحان')], ['star', t('Your points and place in class', 'امتیاز و مقام شما در صنف')], ['bell', t('Notices from the Maktab', 'اعلان‌های مکتب')]];
    $side = '<div class="pp-side"><img src="/assets/logo-160.webp" alt=""><div><h2>' . ($staff ? t('Staff portal', 'پورتال کارمندان') : t('Student portal', 'پورتال شاگردان')) . '</h2><p>' . t('Maktab Alzahra SA, Adelaide', 'مکتب الزهرا، ادلاید') . '</p></div><ul>'; foreach ($pts as [$ic, $tx]) $side .= '<li>' . ico($ic) . '<span>' . h($tx) . '</span></li>'; $side .= '</ul></div>';
    page(t('Sign in', 'ورود'), '<div class="pp-auth pp-split">' . $side . '<div class="pp-authm"><div class="pp-card"><span class="pill' . ($staff ? ' g' : '') . '">' . ($staff ? t('Teachers and admin', 'استادان و مدیر') : t('Students and families', 'شاگردان و خانواده‌ها')) . '</span><h1>' . ($staff ? t('Staff sign in', 'ورود کارمندان') : t('Student and family sign in', 'ورود شاگردان و خانواده‌ها')) . '</h1><p class="pp-mut">' . ($staff ? t('Use the username and password the Maktab gave you.', 'نام کاربری و رمزی را که مکتب به شما داده وارد کنید.') : t('Students: use the username and password the Maktab gave you. Families: use your phone number or email and the password you chose.', 'شاگردان: نام کاربری و رمزی را که مکتب داده وارد کنید. خانواده‌ها: شماره تلفن یا ایمیل و رمزی را که خودتان انتخاب کردید وارد کنید.')) . '</p><form method="post" action="' . url('login') . '">' . csrf() . '<label>' . (AREA === 'staff' ? t('Username', 'نام کاربری') : t('Username, or family email or phone', 'نام کاربری، یا ایمیل یا تلفن خانواده')) . '<input name="login" required autocomplete="username" dir="ltr" autofocus></label><label>' . t('Password', 'رمز') . '<input name="pw" type="password" required autocomplete="current-password" dir="ltr"></label>' . (AREA === 'staff' ? '<label class="pp-ck"><input type="checkbox" name="keep" value="1"> <span>' . t('Keep me signed in on this device for 30 days', 'مرا در این دستگاه ۳۰ روز وارد نگه دار') . '<small>' . t('Only on your own phone or computer with a screen lock. Never on a shared one.', 'فقط در مبایل یا کمپیوتر خودتان که قفل صفحه دارد. هیچ‌وقت در دستگاه مشترک.') . '</small></span></label>' : '') . '<button class="btn b1">' . t('Sign in', 'ورود') . '</button></form><p class="pp-mut sm"><a class="pp-link" href="' . url('forgot') . '">' . t('Forgot your password?', 'رمز را فراموش کرده‌اید؟') . '</a></p>' . ($staff ? '' : '<div class="pp-new"><b>' . t('New student?', 'شاگرد نو هستید؟') . '</b><a class="btn b2" href="' . url('register') . '">' . t('Register online', 'ثبت نام آنلاین') . '</a></div>') . '</div><p class="pp-mut sm pp-other">' . ($staff ? '<a class="pp-link" href="/portal/">' . t('Student sign in', 'ورود شاگردان') . '</a>' : '<a class="pp-link" href="/portal/staff/">' . t('Staff sign in', 'ورود کارمندان') . '</a>') . '</p></div></div>');
}
/* ---------- two-step login: the code after the password ---------- */
if ($p === 'code') {
    if ($u) go(url());
    $pu = !empty($_SESSION['pre']) && time() - (int)($_SESSION['pre_t'] ?? 0) < 600 ? one('SELECT * FROM users WHERE id=? AND active=1', [$_SESSION['pre']]) : null;
    if (!$pu || !$pu['totp_on'] || locked($pu)) { unset($_SESSION['pre'], $_SESSION['pre_t']); go(url('login')); }
    if ($POST) {
        if (post('do') === 'cancel') { unset($_SESSION['pre'], $_SESSION['pre_t']); go(url('login')); }
        $code = preg_replace('/[^a-z0-9]/', '', strtolower(post('code', 20))) ?? ''; $how = '';
        if (preg_match('/^\d{6}$/', $code)) { $st = totp_step((string)$pu['totp'], $code, (int)$pu['totp_last']); if ($st) { q('UPDATE users SET totp_last=? WHERE id=?', [$st, $pu['id']]); $how = 'code from the app'; } }
        elseif (strlen($code) === 8 && val('SELECT 1 FROM tfa_codes WHERE uid=? AND h=?', [$pu['id'], hash('sha256', $code)])) { q('DELETE FROM tfa_codes WHERE uid=? AND h=?', [$pu['id'], hash('sha256', $code)]); $how = 'backup code'; }
        if ($how !== '') {
            q('UPDATE users SET fails=0 WHERE id=?', [$pu['id']]);
            $l = lang(); session_regenerate_id(true); $_SESSION = ['uid' => (int)$pu['id'], 'seen' => time(), 'pw_t' => time(), 'sv' => (int)($pu['sess_v'] ?? 0), 'lang' => $l, 'csrf' => bin2hex(random_bytes(24))];
            if (isset($_POST['trust'])) { tfa_trust((int)$pu['id']); keep_set((int)$pu['id']); }
            logit('Signed in', $how, $pu);
            if ($how === 'backup code') { $left = (int)val('SELECT COUNT(*) FROM tfa_codes WHERE uid=?', [$pu['id']]); flash(t('You used a backup code. Backup codes left:', 'شما از کد پشتیبان استفاده کردید. کدهای باقی‌مانده:') . ' <b>' . $left . '</b>. ' . t('You can make new ones under Two-step login.', 'در بخش ورود دو مرحله‌ای می‌توانید کدهای نو بسازید.')); }
            go(url());
        }
        logit('Wrong two-step code', $pu['login'], []);
        if (fail_login($pu)) { unset($_SESSION['pre'], $_SESSION['pre_t']); flash(lock_msg(), 'bad'); go(url('login')); }
        flash(t('That code is not right. Wait for a new code in the app and try again.', 'این کد درست نیست. صبر کنید تا کد نو در اپ بیاید و دوباره تلاش کنید.'), 'bad'); go(url('code'));
    }
    page(t('Enter your code', 'کد خود را وارد کنید'), '<div class="pp-auth"><div class="pp-card pp-2s"><i class="pp-2i">' . ico('lock') . '</i><h1>' . t('Enter your code', 'کد خود را وارد کنید') . '</h1><p class="pp-mut">' . t('Salaam,', 'سلام،') . ' ' . h($pu['name']) . '. ' . t('Open the authenticator app on your phone and type the 6-digit code for Maktab Alzahra.', 'اپ تأیید هویت را در مبایل خود باز کنید و کد ۶ رقمی مکتب الزهرا را بنویسید.') . '</p><form method="post" action="' . url('code') . '">' . csrf() . '<label>' . t('6-digit code', 'کد ۶ رقمی') . '<input class="pp-otp" name="code" required autofocus dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="12" placeholder="000000"></label><label class="pp-ck"><input type="checkbox" name="trust" value="1"' . (!empty($_SESSION['keep']) ? ' checked' : '') . '> <span>' . t('Keep me signed in on this device for 30 days', 'مرا در این دستگاه ۳۰ روز وارد نگه دار') . '<small>' . t('Only on your own phone or computer with a screen lock. Never on a shared one.', 'فقط در مبایل یا کمپیوتر خودتان که قفل صفحه دارد. هیچ‌وقت در دستگاه مشترک.') . '</small></span></label><button class="btn b1">' . t('Continue', 'ادامه') . '</button></form><p class="pp-mut sm">' . t('Lost your phone? Type one of your backup codes instead. No backup codes? Ask another admin to reset your two-step login.', 'مبایل را گم کرده‌اید؟ یکی از کدهای پشتیبان را بنویسید. کد پشتیبان ندارید؟ از مدیر دیگر بخواهید ورود دو مرحله‌ای شما را از نو تنظیم کند.') . '</p><form method="post" action="' . url('code') . '">' . csrf() . '<input type="hidden" name="do" value="cancel"><button class="pp-link">' . t('Back to sign in', 'بازگشت به ورود') . '</button></form></div></div>');
}
if ($p === 'logout') { if ($POST) { keep_drop(); $l = lang(); $_SESSION = ['lang' => $l]; session_regenerate_id(true); } go(url('login')); }
if (!$u) go(url('login'));
if (tfa_must($u) && !$u['must_change'] && $p !== 'twostep') go(url('twostep'));
/* ---------- a kept device asks for the password before private actions ---------- */
if ($p === 'confirm') {
    if (!in_array($u['role'], STAFF, true) || empty($_SESSION['kept'])) go(url());
    $to = preg_match('/^[a-z]{1,12}$/', (string)($_GET['to'] ?? '')) ? (string)$_GET['to'] : '';
    if ($POST) {
        if (pw_again($u)) { q('UPDATE users SET fails=0 WHERE id=?', [$u['id']]); go(url($to)); }
        logit('Wrong password on a kept device');
        if (fail_login($u)) { keep_drop(); $l = lang(); $_SESSION = ['lang' => $l]; session_regenerate_id(true); flash(lock_msg(), 'bad'); go(url('login')); }
        flash(t('Your password is not right.', 'رمز شما درست نیست.'), 'bad'); go(url('confirm', ['to' => $to]));
    }
    page(t('Confirm it is you', 'تأیید کنید که خودتان هستید'), '<div class="pp-auth"><div class="pp-card pp-2s"><i class="pp-2i">' . ico('lock') . '</i><h1>' . t('Confirm it is you', 'تأیید کنید که خودتان هستید') . '</h1><p class="pp-mut">' . t('This device is kept signed in. Before changing accounts, passwords or student details, the portal asks for your password. It will not ask again for 30 minutes.', 'این دستگاه وارد نگه داشته شده. پیش از تغییر حساب‌ها، رمزها یا مشخصات شاگردان، پورتال رمز شما را می‌خواهد. تا ۳۰ دقیقه دوباره نمی‌پرسد.') . '</p><form method="post" action="' . url('confirm', ['to' => $to]) . '">' . csrf() . pw_field() . '<button class="btn b1">' . t('Continue', 'ادامه') . '</button></form></div></div>');
}
/* ---------- two-step login: set up, backup codes, trusted devices ---------- */
if ($p === 'twostep') {
    if (!in_array($u['role'], STAFF, true)) go(url());
    if ($u['must_change']) go(url('password'));
    $on = (bool)$u['totp_on']; $uid = (int)$u['id'];
    if ($POST) {
        $do = post('do');
        if ($do === 'seen') unset($_SESSION['ts_codes']);
        elseif ($do === 'verify' && !$on) {
            $sec = (string)($_SESSION['ts_new'] ?? ''); $code = preg_replace('/\D/', '', post('code', 12)) ?? ''; $st = strlen($code) === 6 ? totp_step($sec, $code) : 0;
            if (!$st) flash(t('That code is not right. Check that the app shows "Maktab Alzahra", wait for a new code and try again.', 'این کد درست نیست. ببینید اپ «Maktab Alzahra» را نشان می‌دهد، صبر کنید تا کد نو بیاید و دوباره تلاش کنید.'), 'bad');
            else { q('UPDATE users SET totp=?, totp_on=1, totp_last=? WHERE id=?', [$sec, $st, $uid]); q('DELETE FROM tfa_dev WHERE uid=?', [$uid]); $_SESSION['ts_codes'] = tfa_backup($uid); unset($_SESSION['ts_new']); session_regenerate_id(true); logit('Turned on two-step login'); flash(t('Two-step login is on.', 'ورود دو مرحله‌ای فعال شد.')); }
        } elseif ($on && $do === 'forget') { q('DELETE FROM tfa_dev WHERE uid=?', [$uid]); logit('Forgot trusted devices'); flash(t('Done. Every device will be asked for a code at the next sign-in.', 'انجام شد. در ورود بعدی از هر دستگاه کد خواسته می‌شود.')); }
        elseif ($on && in_array($do, ['codes', 'again', 'off'], true)) {
            if (!pw_again($u)) flash(t('Your password is not right.', 'رمز شما درست نیست.'), 'bad');
            elseif ($do === 'codes') { $_SESSION['ts_codes'] = tfa_backup($uid); logit('Made new backup codes'); }
            elseif ($do === 'off' && $u['role'] === 'admin') flash(t('Admins must keep two-step login on.', 'مدیران باید ورود دو مرحله‌ای را فعال نگه دارند.'), 'bad');
            else { tfa_clear($uid); logit($do === 'off' ? 'Turned off two-step login' : 'Started two-step login again'); flash($do === 'off' ? t('Two-step login is off.', 'ورود دو مرحله‌ای غیرفعال شد.') : t('Now set it up on the new phone.', 'حالا آن را در مبایل نو تنظیم کنید.')); }
        }
        go(url('twostep'));
    }
    $H = '<div class="pp-head"><h1>' . t('Two-step login', 'ورود دو مرحله‌ای') . '</h1><p class="pp-mut">' . t('After your password, the portal asks for a 6-digit code from an app on your phone. A stolen password alone cannot open your account.', 'بعد از رمز، پورتال یک کد ۶ رقمی از اپ مبایل شما می‌خواهد. رمز دزدی‌شده به تنهایی حساب شما را باز نمی‌کند.') . '</p></div>';
    if (!empty($_SESSION['ts_codes'])) {
        $c = ''; foreach ($_SESSION['ts_codes'] as $x) $c .= '<code dir="ltr">' . h($x) . '</code>';
        page(t('Backup codes', 'کدهای پشتیبان'), $H . '<div class="pp-card pp-2s wide"><span class="pp-chip aP">' . ico('check') . ' ' . t('Two-step login is on', 'ورود دو مرحله‌ای فعال است') . '</span><h2>' . t('Save your 8 backup codes now', 'همین حالا ۸ کد پشتیبان خود را نگه دارید') . '</h2><p class="pp-mut">' . t('If you lose your phone, one of these codes lets you in. Each code works once. Write them on paper or print this page, and keep it in a safe place. They are shown only this one time.', 'اگر مبایل را گم کنید، با یکی از این کدها وارد می‌شوید. هر کد یک بار کار می‌کند. روی کاغذ بنویسید یا این صفحه را چاپ کنید و در جای امن نگه دارید. فقط همین یک بار نشان داده می‌شود.') . '</p><div class="pp-codes">' . $c . '</div><p class="pp-mut sm">' . t('Do not keep them in a photo or message that other people can see.', 'آن‌ها را در عکس یا پیامی که دیگران می‌بینند نگه ندارید.') . '</p><form method="post" action="' . url('twostep') . '">' . csrf() . '<input type="hidden" name="do" value="seen"><button class="btn b1">' . t('I have saved them', 'نگه داشتم') . '</button></form></div>');
    }
    if ($on) {
        $left = (int)val('SELECT COUNT(*) FROM tfa_codes WHERE uid=?', [$uid]); $dev = (int)val('SELECT COUNT(*) FROM tfa_dev WHERE uid=? AND exp>?', [$uid, time()]);
        $f = fn(string $do, string $btn, string $cls = 'b2') => '<form method="post" class="pp-row" action="' . url('twostep') . '">' . csrf() . '<input type="hidden" name="do" value="' . $do . '">' . pw_field() . '<button class="btn ' . $cls . '">' . $btn . '</button></form>';
        page(t('Two-step login', 'ورود دو مرحله‌ای'), $H . '<div class="pp-card"><h2>' . t('Status', 'وضعیت') . ' <span class="pp-chip aP">' . t('On', 'فعال') . '</span></h2><div class="pp-facts"><div><small>' . t('Backup codes left', 'کدهای پشتیبان باقی‌مانده') . '</small><b>' . $left . ' / 8</b></div><div><small>' . t('Trusted devices', 'دستگاه‌های مورد اعتماد') . '</small><b>' . $dev . '</b></div></div>' . ($dev ? '<form method="post" action="' . url('twostep') . '">' . csrf() . '<input type="hidden" name="do" value="forget"><button class="pp-link bad">' . t('Forget all trusted devices', 'فراموش کردن همه دستگاه‌ها') . '</button></form>' : '') . '</div>'
            . '<div class="pp-card"><h2>' . t('New backup codes', 'کدهای پشتیبان نو') . '</h2><p class="pp-mut sm">' . t('Makes 8 new codes. The old ones stop working.', '۸ کد نو می‌سازد. کدهای قبلی از کار می‌افتند.') . '</p>' . $f('codes', t('Make new codes', 'ساختن کدهای نو')) . '</div>'
            . '<div class="pp-card"><h2>' . t('New phone?', 'مبایل نو؟') . '</h2><p class="pp-mut sm">' . t('Start again and scan the square code with the new phone. The old phone stops working.', 'از نو شروع کنید و کد مربع را با مبایل نو اسکن کنید. مبایل قبلی از کار می‌افتد.') . '</p>' . $f('again', t('Set up again', 'تنظیم دوباره')) . '</div>'
            . ($u['role'] !== 'admin' ? '<div class="pp-card"><h2>' . t('Turn off', 'غیرفعال کردن') . '</h2><p class="pp-mut sm">' . t('Your account will be protected by the password only.', 'حساب شما فقط با رمز محافظت می‌شود.') . '</p>' . $f('off', t('Turn off two-step login', 'غیرفعال کردن ورود دو مرحله‌ای'), 'b2 bad') . '</div>' : ''));
    }
    $sec = $_SESSION['ts_new'] ??= b32(random_bytes(20));
    $uri = 'otpauth://totp/' . rawurlencode('Maktab Alzahra:' . $u['login']) . '?secret=' . $sec . '&issuer=' . rawurlencode('Maktab Alzahra');
    page(t('Two-step login', 'ورود دو مرحله‌ای'), $H . ($u['role'] === 'admin' ? '<div class="pp-lock">' . ico('lock') . '<span>' . t('Admins must turn this on before using the portal. It takes about 2 minutes, one time only.', 'مدیران باید پیش از استفاده از پورتال این را فعال کنند. حدود ۲ دقیقه وقت می‌گیرد، فقط یک بار.') . '</span></div>' : '')
        . '<div class="pp-card pp-2s wide"><ol class="pp-2l"><li><b>' . t('Get the app', 'اپ را بگیرید') . '</b><p class="pp-mut">' . t('On your phone, install "Google Authenticator" or "Microsoft Authenticator" from the App Store or Play Store. It is free. If you already have one, use it.', 'در مبایل خود «Google Authenticator» یا «Microsoft Authenticator» را از App Store یا Play Store نصب کنید. رایگان است. اگر دارید، همان را استفاده کنید.') . '</p></li>'
        . '<li><b>' . t('Scan this square code', 'این کد مربع را اسکن کنید') . '</b><p class="pp-mut">' . t('In the app, tap + and choose "Scan a QR code". Point the camera at this square.', 'در اپ، + را بزنید و «Scan a QR code» را انتخاب کنید. کمره را به طرف این مربع بگیرید.') . '</p><div class="pp-qr" data-qr="' . h($uri) . '"></div><p class="pp-mut sm">' . t('Cannot scan? Choose "Enter a setup key" in the app and type this key:', 'اسکن نمی‌شود؟ در اپ «Enter a setup key» را انتخاب کنید و این کلید را بنویسید:') . '</p><code class="pp-key" dir="ltr">' . h(trim(chunk_split($sec, 4, ' '))) . '</code><p class="pp-mut sm"><a class="pp-link" href="' . h($uri) . '">' . t('Reading this on the same phone? Tap here to open the app.', 'همین صفحه را در همان مبایل می‌بینید؟ اینجا بزنید تا اپ باز شود.') . '</a></p></li>'
        . '<li><b>' . t('Type the 6-digit code the app shows', 'کد ۶ رقمی اپ را بنویسید') . '</b><form method="post" action="' . url('twostep') . '">' . csrf() . '<input type="hidden" name="do" value="verify"><label>' . t('6-digit code', 'کد ۶ رقمی') . '<input class="pp-otp" name="code" required dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="7" placeholder="000000"></label><button class="btn b1">' . t('Turn on two-step login', 'فعال کردن ورود دو مرحله‌ای') . '</button></form></li></ol></div>');
}
/* ---------- profile photos: only signed-in people; a student sees their own and staff photos ---------- */
if ($p === 'photo') {
    $t = (int)($_GET['u'] ?? 0); $tu = one('SELECT id, role FROM users WHERE id=?', [$t]);
    $ok = $tu && (in_array($u['role'], STAFF, true) || $t === (int)$u['id'] || in_array($tu['role'], STAFF, true));
    if ($t < 0) $ok = (bool)val('SELECT 1 FROM students WHERE id=? AND (? OR parent_id=?)', [-$t, in_array($u['role'], STAFF, true) ? 1 : 0, $u['id']]);
    $f = photo_path($t);
    if (!$ok || !is_file($f)) { http_response_code(404); exit; }
    header_remove('Content-Security-Policy'); header('Content-Type: image/jpeg'); header('Cache-Control: private, max-age=604800'); header('X-Content-Type-Options: nosniff'); header('Content-Length: ' . filesize($f));
    readfile($f); exit;
}
if ($p === 'profile') {
    $has = is_file(photo_path((int)$u['id']));
    $plock = $has ? locked_until($u['photo_at'] ?? null, PHOTO_LOCK_DAYS) : null;
    if ($u['role'] === 'family') { $pwl = locked_until($u['pw_at'] ?? null, PW_LOCK_DAYS); page(t('My profile', 'پروفایل من'), '<div class="pp-auth"><div class="pp-card pp-prof">' . avatar(0, $u['name'], 'xl') . '<h1>' . h($u['name']) . '</h1><p class="pp-mut">' . t('Family login', 'حساب خانواده') . '</p><div class="pp-facts"><div><small>' . t('Phone (you sign in with this)', 'تلفن (با این وارد می‌شوید)') . '</small><b dir="ltr">' . h($u['login']) . '</b></div>' . ($u['email'] !== '' ? '<div><small>' . t('Email (or with this)', 'ایمیل (یا با این)') . '</small><b dir="ltr">' . h($u['email']) . '</b></div>' : '') . '</div><p class="pp-mut sm">' . t('To change the phone, the email or a child\'s picture, please ask the Maktab.', 'برای تغییر تلفن، ایمیل یا عکس فرزند، لطفاً از مکتب بخواهید.') . '</p><p class="pp-new"><b>' . t('Password', 'رمز') . '</b>' . ($pwl ? '<span class="pp-mut sm">' . t('You can change it on', 'تاریخ تغییر بعدی:') . ' ' . h($pwl) . '</span>' : '<a class="btn b2" href="' . url('password') . '">' . t('Change my password', 'تغییر رمز من') . '</a>') . '</p></div></div>'); }
    if ($POST && post('do') === 'outall') { out_all((int)$u['id']); $_SESSION['sv'] = (int)val('SELECT sess_v FROM users WHERE id=?', [$u['id']]); keep_cookie('', 1); unset($_SESSION['kept']); logit('Signed out on all devices'); flash(t('Done. Every other device is signed out. This one stays in until you close it or sign out.', 'انجام شد. همه دستگاه‌های دیگر خارج شدند. این دستگاه تا وقتی ببندید یا خارج شوید وارد می‌ماند.')); go(url('profile')); }
    if ($POST) {
        if ($plock) flash(t('Your picture is set. You can change it on', 'عکس شما ثبت شده. تاریخ تغییر بعدی:') . ' ' . h($plock) . '.', 'bad');
        elseif (post('do') === 'del') { @unlink(photo_path((int)$u['id'])); flash(t('Your picture was removed.', 'عکس شما حذف شد.')); }
        else { $e = save_photo((int)$u['id'], $_FILES['photo'] ?? []); if ($e === '') q('UPDATE users SET photo_at=? WHERE id=?', [date('c'), $u['id']]); flash($e === '' ? t('Your picture was saved.', 'عکس شما ذخیره شد.') : $e, $e === '' ? 'ok' : 'bad'); }
        go(url('profile'));
    }
    $pwl = locked_until($u['pw_at'] ?? null, PW_LOCK_DAYS);
    page(t('My profile', 'پروفایل من'), '<div class="pp-auth"><div class="pp-card pp-prof">' . avatar((int)$u['id'], $u['name'], 'xl') . '<h1>' . h($u['name']) . '</h1><p class="pp-mut">' . h(role_name($u['role'])) . ' · <span dir="ltr">' . h($u['login']) . '</span></p>'
        . '<p class="pp-mut sm">' . t('Your username never changes. Keep it safe.', 'نام کاربری شما هیچ‌وقت تغییر نمی‌کند. آن را نگه دارید.') . '</p>'
        . ($plock ? '<div class="pp-lock">' . ico('lock') . '<span>' . t('Your picture is set. You can change it on', 'عکس شما ثبت شده. تاریخ تغییر بعدی:') . ' <b>' . h($plock) . '</b>. ' . t('If it is wrong, ask the admin.', 'اگر اشتباه است، از مدیر بخواهید.') . '</span></div>' : '<form method="post" enctype="multipart/form-data" action="' . url('profile') . '">' . csrf() . '<label>' . t('Profile picture', 'عکس پروفایل') . '<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required></label><p class="pp-mut sm">' . t('On a phone you can take a photo with the camera. Use a clear photo of your face. Staff at the Maktab can see it.', 'در مبایل می‌توانید با کمره عکس بگیرید. عکس واضح از چهره خود بگذارید. کارمندان مکتب آن را می‌بینند.') . ' <b>' . t('Choose carefully: after you save, you cannot change it for 6 months.', 'با دقت انتخاب کنید: بعد از ذخیره، تا ۶ ماه تغییر داده نمی‌توانید.') . '</b></p><button class="btn b1">' . ($has ? t('Change picture', 'تغییر عکس') : t('Save picture', 'ذخیره عکس')) . '</button></form>')
        . ($has && !$plock ? '<form method="post" action="' . url('profile') . '">' . csrf() . '<input type="hidden" name="do" value="del"><button class="pp-link bad">' . t('Remove my picture', 'حذف عکس من') . '</button></form>' : '')
        . '<p class="pp-new"><b>' . t('Password', 'رمز') . '</b>' . ($pwl ? '<span class="pp-mut sm">' . t('You can change it on', 'تاریخ تغییر بعدی:') . ' ' . h($pwl) . '</span>' : '<a class="btn b2" href="' . url('password') . '">' . t('Change my password', 'تغییر رمز من') . '</a>') . '</p>'
        . (in_array($u['role'], STAFF, true) ? '<p class="pp-new"><b>' . t('Two-step login', 'ورود دو مرحله‌ای') . ' <span class="pp-chip ' . ($u['totp_on'] ? 'aP">' . t('On', 'فعال') : 'aL">' . t('Off', 'غیرفعال')) . '</span></b><a class="btn b2" href="' . url('twostep') . '">' . ($u['totp_on'] ? t('Manage', 'مدیریت') : t('Turn on', 'فعال کردن')) . '</a></p><div class="pp-new"><b>' . t('Devices kept signed in', 'دستگاه‌های وارد نگه‌داشته') . ' <span class="pp-chip">' . (int)val('SELECT COUNT(*) FROM keep WHERE uid=? AND exp>?', [$u['id'], time()]) . '</span></b><form method="post" action="' . url('profile') . '">' . csrf() . '<input type="hidden" name="do" value="outall"><button class="btn b2">' . t('Sign out on all my devices', 'خروج از همه دستگاه‌های من') . '</button></form></div><p class="pp-mut sm">' . t('Lost a phone? Press this, then ask an admin for a new password.', 'مبایل گم شده؟ این را بزنید، بعد از مدیر رمز نو بخواهید.') . '</p>' : '') . '</div></div>');
}
if ($p === 'password') {
    $pwl = $u['must_change'] ? null : locked_until($u['pw_at'] ?? null, PW_LOCK_DAYS);
    if ($pwl) {
        if ($POST) go(url('password'));
        page(t('Password', 'رمز'), '<div class="pp-auth"><div class="pp-card"><h1>' . t('Password', 'رمز') . '</h1><div class="pp-lock">' . ico('lock') . '<span>' . t('You chose your password recently. You can change it again on', 'شما به تازگی رمز خود را انتخاب کرده‌اید. تاریخ تغییر بعدی:') . ' <b>' . h($pwl) . '</b>.</span></div><p class="pp-mut">' . t('Forgot it, or think someone else knows it? Ask the Maktab admin. They can give you a new temporary password straight away.', 'رمز را فراموش کرده‌اید یا فکر می‌کنید کسی دیگر آن را می‌داند؟ از مدیر مکتب بخواهید. او فوراً رمز موقت نو می‌دهد.') . '</p><p style="margin-top:16px"><a class="btn b2" href="' . url() . '">' . t('Back', 'بازگشت') . '</a></p></div></div>');
    }
    if ($POST) {
        $a = (string)($_POST['pw'] ?? ''); $b = (string)($_POST['pw2'] ?? '');
        if (!password_verify((string)($_POST['old'] ?? ''), $u['pass'])) flash(t('The current password is not right.', 'رمز فعلی درست نیست.'), 'bad');
        elseif (strtolower($a) === strtolower((string)$u['login'])) flash(t('The password cannot be the same as your username.', 'رمز نمی‌تواند همان نام کاربری باشد.'), 'bad');
        elseif ($a === (string)($_POST['old'] ?? '')) flash(t('Please choose a password that is different from the current one.', 'لطفاً رمزی انتخاب کنید که با رمز فعلی فرق داشته باشد.'), 'bad');
        elseif (strlen($a) < 8 || $a !== $b) flash(t('The new password needs at least 8 characters, typed the same twice.', 'رمز نو باید حداقل ۸ حرف باشد و دو بار یکسان نوشته شود.'), 'bad');
        else { q('UPDATE users SET pass=?, must_change=0, pw_at=? WHERE id=?', [password_hash($a, PASSWORD_DEFAULT), date('c'), $u['id']]); out_all((int)$u['id']); $_SESSION['sv'] = (int)val('SELECT sess_v FROM users WHERE id=?', [$u['id']]); $_SESSION['pw_t'] = time(); keep_cookie('', 1); session_regenerate_id(true); flash(t('Your password was changed.', 'رمز شما تغییر کرد.')); go(url()); }
        go(url('password'));
    }
    page(t('Password', 'رمز'), '<div class="pp-auth"><div class="pp-card"><h1>' . t('Choose a new password', 'رمز نو انتخاب کنید') . '</h1>' . ($u['must_change'] ? '<p class="pp-mut">' . t('Please choose your own password before you continue.', 'لطفاً پیش از ادامه، رمز خودتان را انتخاب کنید.') . '</p>' : '') . '<p class="pp-mut sm">' . t('Choose one you will remember. After you save, you cannot change it again for 30 days.', 'رمزی انتخاب کنید که یادتان بماند. بعد از ذخیره، تا ۳۰ روز تغییر داده نمی‌توانید.') . '</p>' . '<form method="post" action="' . url('password') . '">' . csrf() . '<label>' . t('Current password', 'رمز فعلی') . '<input name="old" type="password" required dir="ltr" autocomplete="current-password"></label><label>' . t('New password (8 or more characters)', 'رمز نو (حداقل ۸ حرف)') . '<input name="pw" type="password" required minlength="8" dir="ltr" autocomplete="new-password"></label><label>' . t('New password again', 'تکرار رمز نو') . '<input name="pw2" type="password" required minlength="8" dir="ltr" autocomplete="new-password"></label><button class="btn b1">' . t('Save password', 'ذخیره رمز') . '</button></form></div></div>');
}
need();
$role = $u['role'];
q("UPDATE students SET active=0 WHERE active=1 AND id IN (SELECT student_id FROM cancels WHERE status='ok' AND last_day<?)", [date('Y-m-d')]);   // an approved cancellation takes effect the day after the last day
if ($p === 'cancel' || $p === 'cancels') require __DIR__ . '/cancel.php';
if (isset($_GET['n'])) q("UPDATE notes SET seen=1 WHERE id=? AND uid=? AND k=''", [(int)$_GET['n'], $u['id']]);
$fam = $role === 'family'; $kid = 0; $famkids = [];
if ($fam) {
    $role = 'student';  // a family sees exactly what a student sees, one child at a time
    $famkids = all('SELECT s.*, c.name AS cname FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.parent_id=? AND s.active=1 ORDER BY s.name', [$u['id']]);
    $kids_ids = array_map(fn($x) => (int)$x['id'], $famkids);
    if ($p === 'kid') { $k = (int)($_GET['id'] ?? 0); if (in_array($k, $kids_ids, true)) $_SESSION['kid'] = $k; else unset($_SESSION['kid']); go(url()); }
    if (isset($_GET['kid']) && $p !== 'kid' && in_array((int)$_GET['kid'], $kids_ids, true)) $_SESSION['kid'] = (int)$_GET['kid'];
    $kid = (int)($_SESSION['kid'] ?? 0);
    if (!in_array($kid, $kids_ids, true)) $kid = count($kids_ids) === 1 ? $kids_ids[0] : 0;
    if (!$kid && count($kids_ids) > 1 && in_array($p, ['', 'sub'], true)) {
        $b = '<div class="pp-who2"><span class="pp-hpill">' . t('Family login', 'حساب خانواده') . '</span><h1>' . t('Who is this for?', 'برای کدام فرزند؟') . '</h1><p class="pp-mut">' . t('Salaam,', 'سلام،') . ' ' . h($u['name']) . '. ' . t('Choose a child to see their page.', 'یک فرزند را انتخاب کنید تا صفحه او را ببینید.') . '</p><div class="pp-kids">';
        foreach ($famkids as $x) $b .= '<a class="pp-card pp-tile pp-kidc" href="' . url('kid', ['id' => $x['id']]) . '">' . avatar(pid($x), $x['name'], 'xl') . '<h3>' . h($x['name']) . '</h3><span class="pp-chip">' . h($x['cname'] ?? t('No class yet', 'هنوز صنف ندارد')) . '</span>' . (($nt = count(kid_todo($x))) ? '<span class="pp-chip aA">' . $nt . ' ' . t('to do', 'کار باقی') . '</span>' : '<span class="pp-chip aP">' . t('Nothing to do', 'کاری باقی نیست') . '</span>') . '</a>';
        page(t('Who is this for?', 'برای کدام فرزند؟'), $b . '</div></div>');
    }
}

if ($p === 'unlock') {
    need('admin', 'teacher');
    if ($POST) {
        $tu = one('SELECT * FROM users WHERE id=?', [(int)post('id')]);
        $mine = $tu && ($role === 'admin' || (!in_array($tu['role'], STAFF, true) && val('SELECT 1 FROM students s JOIN classes c ON c.id=s.class_id WHERE s.parent_id=? AND c.teacher_id=?', [$tu['id'], $u['id']])));
        if ($mine) { unlock_user((int)$tu['id']); logit('Unlocked an account', $tu['login']); flash(h($tu['name']) . ': ' . t('unlocked. They can sign in again now.', 'باز شد. حالا می‌تواند دوباره وارد شود.')); }
    }
    go(url());
}
/* ---------- admin: login help (find a username, give a new temporary password, unlock a picture) ---------- */
if ($p === 'help') {
    need('admin');
    $find = trim(mb_substr((string)($_GET['q'] ?? post('q', 60)), 0, 60));
    if ($POST) { fresh();
        $tu = one('SELECT * FROM users WHERE id=?', [(int)post('id')]); $do = post('do');
        if (!$tu) flash(t('Account not found.', 'حساب پیدا نشد.'), 'bad');
        elseif ($do === 'reset') {
            if ((int)$tu['id'] === (int)$u['id']) flash(t('Use "Change my password" for your own account.', 'برای حساب خودتان از «تغییر رمز من» استفاده کنید.'), 'bad');
            else { $pw = new_password(); q('UPDATE users SET pass=?, must_change=1, pw_at=NULL WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $tu['id']]); logit('Gave a new password', 'to ' . $tu['login']); q('DELETE FROM attempts WHERE k LIKE ?', [strtolower($tu['login']) . '|%']); unlock_user((int)$tu['id']); forgot_done((int)$tu['id']); out_all((int)$tu['id']); flash(creds($tu['name'], $tu['login'], $pw)); }
        } elseif ($do === 'unlock') { unlock_user((int)$tu['id']); q('DELETE FROM attempts WHERE k LIKE ?', [strtolower($tu['login']) . '|%']); logit('Unlocked an account', $tu['login']); flash(h($tu['name']) . ': ' . t('unlocked. They can sign in again now.', 'باز شد. حالا می‌تواند دوباره وارد شود.')); }
        elseif ($do === 'photo') { @unlink(photo_path((int)$tu['id'])); q('UPDATE users SET photo_at=NULL WHERE id=?', [$tu['id']]); flash(t('Picture removed. They can choose a new one.', 'عکس حذف شد. می‌تواند عکس نو انتخاب کند.')); }
        go(url('help', $find !== '' ? ['q' => $find] : []));
    }
    $b = '<div class="pp-head"><h1>' . t('Login help', 'کمک ورود') . '</h1><p class="pp-mut">' . t('Someone forgot their username or password? Find them here. The username always stays the same. A new temporary password works once, then they choose their own.', 'کسی نام کاربری یا رمز خود را فراموش کرده؟ اینجا پیدایش کنید. نام کاربری همیشه همان می‌ماند. رمز موقت نو یک بار کار می‌کند، بعد خودش رمز انتخاب می‌کند.') . '</p></div>';
    $b .= '<form method="get" action="./" class="pp-find"><input type="hidden" name="p" value="help"><input name="q" type="search" maxlength="60" autofocus value="' . h($find) . '" placeholder="' . t('Type a name, username or phone', 'نام، نام کاربری یا تلفن بنویسید') . '"><button class="btn b1">' . t('Search', 'جستجو') . '</button></form>';
    if ($find !== '') {
        $like = '%' . $find . '%';
        $rows = all("SELECT u.*, s.guardian, s.phone AS sphone, c.name AS cname FROM users u LEFT JOIN students s ON s.parent_id=u.id LEFT JOIN classes c ON c.id=s.class_id WHERE u.name LIKE ? OR u.login LIKE ? OR u.phone LIKE ? OR s.phone LIKE ? OR s.guardian LIKE ? GROUP BY u.id ORDER BY u.name LIMIT 30", [$like, $like, $like, $like, $like]);
        if (!$rows) $b .= '<div class="pp-card"><p class="pp-mut">' . t('Nobody found. Try part of the name or the phone number.', 'کسی پیدا نشد. بخشی از نام یا شماره تلفن را امتحان کنید.') . '</p></div>';
        foreach ($rows as $r) {
            $hasp = is_file(photo_path((int)$r['id']));
            $b .= '<div class="pp-card pp-help"><div class="pp-pn">' . avatar((int)$r['id'], $r['name'], 'md') . '<div><h3>' . h($r['name']) . '</h3><p class="pp-mut sm">' . h(role_name($r['role'])) . ($r['cname'] ? ' · ' . h($r['cname']) : '') . ($r['guardian'] ? ' · ' . h($r['guardian']) : '') . ($r['active'] ? '' : ' · ' . t('switched off', 'غیرفعال')) . '</p></div>' . ($r['forgot_at'] ? '<span class="pp-chip aL">' . ico('lock') . ' ' . t('Asked for a new password', 'رمز نو خواسته') . ' · ' . h(nice_when((string)$r['forgot_at'])) . '</span>' : '') . (locked($r) ? '<span class="pp-chip aA">' . ico('lock') . ' ' . t('Locked until', 'قفل تا') . ' ' . date('g:i a', (int)$r['lock_until']) . '</span>' : '') . '</div>'
                . '<div class="pp-facts"><div><small>' . t('Username', 'نام کاربری') . '</small><b><code dir="ltr">' . h($r['login']) . '</code></b></div><div><small>' . t('Password', 'رمز') . '</small><b>' . ($r['must_change'] ? t('Temporary, not changed yet', 'موقت، هنوز تغییر نکرده') : t('Chosen by the person', 'خودش انتخاب کرده')) . '</b></div><div><small>' . t('Phone', 'تلفن') . '</small><b dir="ltr">' . h($r['phone'] ?: ($r['sphone'] ?? '')) . '</b></div></div>'
                . '<div class="pp-inl" style="justify-content:flex-start">' . (locked($r) ? '<form method="post" action="' . url('help') . '">' . csrf() . '<input type="hidden" name="q" value="' . h($find) . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn b1" name="do" value="unlock">' . t('Unlock now', 'همین حالا باز کن') . '</button></form>' : '') . ((int)$r['id'] === (int)$u['id'] ? '' : '<form method="post" action="' . url('help') . '">' . csrf() . '<input type="hidden" name="q" value="' . h($find) . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn b1" name="do" value="reset">' . t('Give a new temporary password', 'دادن رمز موقت نو') . '</button></form>')
                . ($hasp ? '<form method="post" action="' . url('help') . '">' . csrf() . '<input type="hidden" name="q" value="' . h($find) . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn b2" name="do" value="photo">' . t('Remove picture (lets them choose again)', 'حذف عکس (اجازه انتخاب دوباره)') . '</button></form>' : '') . '</div></div>';
        }
    }
    page(t('Login help', 'کمک ورود'), $b, 'help');
}

/* ---------- admin: records and backup ---------- */
if ($p === 'backup') {
    need('admin');
    if ($POST && post('do') === 'zip' && !pw_again($u)) { logit('Backup refused: wrong password'); flash(t('That password is not right. The backup was not downloaded.', 'رمز درست نیست. بک‌اپ دانلود نشد.'), 'bad'); go(url('backup')); }
    if ($POST && post('do') === 'zip' && class_exists('ZipArchive')) {
        logit('Downloaded a full backup');
        @set_time_limit(300);
        $tmp = tempnam(sys_get_temp_dir(), 'mkb'); $snap = $tmp . '.sqlite'; $zf = $tmp . '.zip';
        db()->exec('VACUUM INTO ' . db()->quote($snap));  // a clean copy of the whole database
        $z = new ZipArchive(); $z->open($zf, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $z->addFile($snap, 'database/portal.sqlite');
        $safe = fn($x) => preg_match('/^[=+\-@\t\r]/', (string)$x) ? "'" . $x : (string)$x;
        foreach (['students', 'classes', 'registrations', 'members', 'pays', 'invoices', 'payer_alias', 'member_notes', 'events', 'visit_day', 'attendance', 'work', 'work_done', 'exams', 'results', 'points', 'units', 'sessions', 'terms', 'notices', 'files', 'subs', 'sub_msgs', 'users'] as $tb) {
            $rows = all('SELECT * FROM ' . $tb); $mem = fopen('php://temp', 'w+'); fwrite($mem, "\xEF\xBB\xBF");
            $first = true;
            foreach ($rows as $r) { unset($r['pass']); if ($first) { fputcsv($mem, array_keys($r)); $first = false; } fputcsv($mem, array_map($safe, $r)); }
            rewind($mem); $z->addFromString('spreadsheets/' . $tb . '.csv', (string)stream_get_contents($mem)); fclose($mem);
        }
        foreach (['files', 'photos'] as $sub) { $d = data_dir() . '/' . $sub; if (is_dir($d)) foreach (scandir($d) as $f) if ($f[0] !== '.' && is_file($d . '/' . $f)) $z->addFile($d . '/' . $f, $sub . '/' . $f); }
        $z->addFromString('READ-ME.txt', "Maktab Alzahra SA portal backup, made " . date('j M Y, g:i a') . "\r\n\r\nspreadsheets/  One file per list. Open with Excel or Google Sheets.\r\n               students.csv, attendance.csv, results.csv, exams.csv, work.csv (homework), points.csv and more.\r\ndatabase/      portal.sqlite is the complete database. A developer can restore the whole portal from it.\r\nfiles/         Files that teachers uploaded. The real file names are listed in spreadsheets/files.csv, and for work sent by students in spreadsheets/sub_msgs.csv.\r\nphotos/        Profile pictures. The file name is the account id (see users.csv).\r\n\r\nThis backup holds private details of children and families. Keep it in a safe place, do not email it, and do not share it.\r\nPasswords are not included in the spreadsheets.\r\n");
        $z->close(); @unlink($snap); @unlink($tmp);
        q('INSERT OR REPLACE INTO meta VALUES(?,?)', ['backup_at', date('c')]);
        header_remove('Content-Security-Policy'); header('Content-Type: application/zip'); header('Content-Disposition: attachment; filename="maktab-portal-backup-' . date('Y-m-d') . '.zip"'); header('Content-Length: ' . filesize($zf));
        readfile($zf); @unlink($zf); exit;
    }
    $n = fn(string $sql) => (int)val($sql); $last = (string)val("SELECT v FROM meta WHERE k='backup_at'");
    $dbs = @filesize(data_dir() . '/portal.sqlite') ?: 0; $fsz = 0; foreach (['files', 'photos'] as $sub) { $d = data_dir() . '/' . $sub; if (is_dir($d)) foreach (scandir($d) as $f) if (is_file($d . '/' . $f)) $fsz += filesize($d . '/' . $f); }
    $b = '<div class="pp-head"><h1>' . t('Records and backup', 'سوابق و بک‌اپ') . '</h1><p class="pp-mut">' . t('Everything the portal knows is kept in one private place on the website server. Nothing is deleted when a term ends or a student leaves, so you can look it up years later.', 'همه معلومات پورتال در یک جای خصوصی در سرور وب‌سایت نگهداری می‌شود. با ختم ترم یا رفتن شاگرد چیزی حذف نمی‌شود، پس سال‌ها بعد هم پیدا می‌شود.') . '</p></div>';
    $b .= '<div class="pp-grid">';
    foreach ([['cap', 'green', t('Students on record', 'شاگردان ثبت‌شده'), $n('SELECT COUNT(*) FROM students')], ['check', 'turq', t('Attendance marks', 'ثبت حاضری'), $n('SELECT COUNT(*) FROM attendance')], ['badge', 'gold', t('Exam results', 'نتایج امتحان'), $n('SELECT COUNT(*) FROM results')], ['pen', 'ink', t('Homework items', 'کار خانگی'), $n('SELECT COUNT(*) FROM work')]] as [$ic, $col, $label, $num]) $b .= '<div class="pp-card pp-stat ' . $col . '"><i>' . ico($ic) . '</i><span class="pp-big">' . $num . '</span><h3>' . h($label) . '</h3></div>';
    $b .= '</div><div class="pp-cols"><div class="pp-card"><h3>' . ico('file') . ' ' . t('Download a full backup', 'دانلود بک‌اپ کامل') . '</h3><p>' . t('One zip file with every list as a spreadsheet (students, attendance, homework, exams, results, points), the uploaded files, the pictures and the complete database.', 'یک فایل zip با همه لست‌ها به شکل جدول (شاگردان، حاضری، کار خانگی، امتحانات، نتایج، امتیازها)، فایل‌ها، عکس‌ها و دیتابیس کامل.') . '</p><p class="pp-mut sm" style="margin:10px 0">' . t('Last backup:', 'آخرین بک‌اپ:') . ' <b>' . ($last ? h(nice_date($last)) : t('never', 'هیچ‌وقت')) . '</b> · ' . t('Size now:', 'حجم فعلی:') . ' ' . h(nice_size($dbs + $fsz)) . '</p>'
        . (class_exists('ZipArchive') ? '<form method="post" action="' . url('backup') . '">' . csrf() . '<input type="hidden" name="do" value="zip">' . pw_field() . '<button class="btn b1" style="margin-top:12px">' . t('Download backup now', 'دانلود بک‌اپ') . '</button></form>' : '<p class="pp-flash bad">' . t('Zip is not available on this server.', 'zip در این سرور فعال نیست.') . '</p>')
        . '<div class="pp-lock">' . ico('lock') . '<span>' . t('The backup holds private details of children and families. Save it somewhere safe (a USB stick kept at the Maktab, or a private cloud folder). Do not email or share it.', 'بک‌اپ معلومات خصوصی کودکان و خانواده‌ها را دارد. آن را در جای امن نگه دارید (یک USB در مکتب یا پوشه خصوصی). ایمیل یا شریک نکنید.') . '</span></div></div>';
    $b .= '<div class="pp-card"><h3>' . ico('book') . ' ' . t('How to keep good records', 'چطور سوابق را منظم نگه داریم') . '</h3><ol class="pp-steps"><li>' . t('Download a backup on the first day of every month, and at the end of every term.', 'روز اول هر ماه و در ختم هر ترم یک بک‌اپ دانلود کنید.') . '</li><li>' . t('When a student leaves, untick "Currently enrolled". Do not remove them, so their record stays.', 'وقتی شاگرد می‌رود، علامت «فعلاً شامل است» را بردارید. حذف نکنید تا سوابق بماند.') . '</li><li>' . t('Start a new term under Terms. Old terms stay in the archive.', 'ترم نو را در «ترم‌ها» شروع کنید. ترم‌های قدیم در آرشیف می‌مانند.') . '</li><li>' . t('To give a family a record, open the student and press "Full record", then print or save as PDF.', 'برای دادن سوابق به خانواده، شاگرد را باز کنید و «سوابق کامل» را بزنید، بعد چاپ یا PDF کنید.') . '</li></ol></div></div>';
    $b .= '<div class="pp-card"><h3>' . ico('lock') . ' ' . t('Activity log', 'گزارش فعالیت') . '</h3><p>' . t('See who signed in, failed sign-ins, password resets, backups and downloads.', 'ببینید چه کسی وارد شده، ورودهای ناموفق، تغییر رمزها، بک‌اپ‌ها و دانلودها.') . '</p><p style="margin-top:10px"><a class="btn b2" href="' . url('log') . '">' . t('Open the activity log', 'باز کردن گزارش فعالیت') . '</a></p></div>';
    $b .= '<div class="pp-card"><h3>' . ico('cap') . ' ' . t('Find a student record', 'پیدا کردن سوابق شاگرد') . '</h3><p class="pp-mut sm" style="margin-bottom:10px">' . t('Past students are included.', 'شاگردان قبلی هم شامل هستند.') . '</p><div class="pp-scroll"><table class="pp-t"><tbody>';
    foreach (all('SELECT s.*, c.name AS cname FROM students s LEFT JOIN classes c ON c.id=s.class_id ORDER BY s.active DESC, s.name LIMIT 500') as $r) $b .= '<tr' . ($r['active'] ? '' : ' class="off"') . '><td><span class="pp-pn">' . avatar(pid($r), $r['name'], 'sm') . '<b>' . h($r['name']) . '</b></span></td><td>' . h($r['cname'] ?? '-') . '</td><td>' . ($r['active'] ? '' : t('Left', 'رفته')) . '</td><td class="pp-act"><a class="pp-link" href="' . url('record', ['id' => $r['id']]) . '">' . t('Full record', 'سوابق کامل') . '</a></td></tr>';
    $b .= '</tbody></table></div></div>';
    page(t('Records and backup', 'سوابق و بک‌اپ'), $b, 'backup');
}

/* ---------- admin: activity log ---------- */
if ($p === 'log') {
    need('admin');
    $bad = isset($_GET['bad']);
    $rows = all('SELECT * FROM log' . ($bad ? " WHERE act LIKE 'Failed%' OR act LIKE '%refused%'" : '') . ' ORDER BY id DESC LIMIT 300');
    $b = '<div class="pp-head"><h1>' . t('Activity log', 'گزارش فعالیت') . '</h1><p class="pp-mut">' . t('The last 300 events. Kept for one year. If you see sign-ins you do not recognise, change that password straight away.', '۳۰۰ رویداد آخر. یک سال نگهداری می‌شود. اگر ورودی را نمی‌شناسید، فوراً آن رمز را تغییر دهید.') . '</p></div><div class="pp-tabs"><a' . ($bad ? '' : ' class="on"') . ' href="' . url('log') . '">' . t('Everything', 'همه') . '</a><a' . ($bad ? ' class="on"' : '') . ' href="' . url('log', ['bad' => 1]) . '">' . t('Failed tries only', 'فقط تلاش‌های ناموفق') . '</a></div><div class="pp-card"><div class="pp-scroll"><table class="pp-t"><thead><tr><th>' . t('When', 'زمان') . '</th><th>' . t('Who', 'چه کسی') . '</th><th>' . t('What', 'چه') . '</th><th>' . t('From (IP)', 'از (IP)') . '</th></tr></thead><tbody>';
    foreach ($rows as $r) $b .= '<tr><td>' . h(nice_when($r['at'])) . '</td><td>' . h($r['who'] !== '' ? $r['who'] : '-') . '</td><td><span class="pp-chip ' . (preg_match('/^Failed|refused/', $r['act']) ? 'aA' : (preg_match('/Downloaded|Gave|Removed|admin/', $r['act']) ? 'aL' : 'aP')) . '">' . h($r['act']) . '</span>' . ($r['detail'] !== '' ? ' <small class="pp-mut">' . h($r['detail']) . '</small>' : '') . '</td><td dir="ltr">' . h($r['ip']) . '</td></tr>';
    $b .= '</tbody></table></div>' . ($rows ? '' : '<p class="pp-mut">' . t('Nothing yet.', 'هنوز چیزی نیست.') . '</p>') . '</div>';
    page(t('Activity log', 'گزارش فعالیت'), $b, 'backup');
}

/* ---------- admin: one student's full record, every term, ready to print ---------- */
if ($p === 'record') {
    need('admin');
    $s = one('SELECT s.*, c.name AS cname, t.name AS teacher, u.login, u.created AS joined FROM students s LEFT JOIN classes c ON c.id=s.class_id LEFT JOIN users t ON t.id=c.teacher_id LEFT JOIN users u ON u.id=s.parent_id WHERE s.id=?', [(int)($_GET['id'] ?? 0)]);
    if (!$s) { http_response_code(404); page(t('Not found', 'پیدا نشد'), '<div class="pp-card"><p>' . t('This student was not found.', 'این شاگرد پیدا نشد.') . '</p></div>'); }
    $sid = (int)$s['id'];
    $row = fn(string $k, string $v) => trim(strip_tags($v)) === '' ? '' : '<div><small>' . h($k) . '</small><b>' . $v . '</b></div>';
    $b = '<div class="pp-rec"><div class="pp-rech"><img src="/assets/logo-160.webp" alt=""><div><h1>' . h($s['name']) . '</h1><p>' . t('Student record', 'سوابق شاگرد') . ' · Maktab Alzahra SA · ' . t('printed', 'چاپ') . ' ' . h(nice_date(date('Y-m-d'))) . '</p></div>' . avatar(pid($s), $s['name'], 'md') . '</div>';
    $b .= '<p class="pp-noprint"><a class="pp-link" href="' . url('students', ['edit' => $sid]) . '">' . t('Back to the student', 'بازگشت به شاگرد') . '</a> &nbsp; <span class="pp-mut sm">' . t('To save or print: press Ctrl+P (or Share → Print on a phone) and choose "Save as PDF".', 'برای ذخیره یا چاپ: Ctrl+P را بزنید (در مبایل Share ← Print) و «Save as PDF» را انتخاب کنید.') . '</span></p>';
    $b .= '<div class="pp-card"><h2>' . t('Details', 'مشخصات') . '</h2><div class="pp-facts">' . $row(t('Class', 'صنف'), h($s['cname'] ?? '-')) . $row(t('Teacher', 'استاد'), h($s['teacher'] ?? '')) . $row(t('Status', 'وضعیت'), $s['active'] ? t('Enrolled', 'شامل') : t('Left', 'رفته')) . $row(t('Username', 'نام کاربری'), '<span dir="ltr">' . h($s['login'] ?? '') . '</span>') . $row(t('Joined', 'تاریخ شمولیت'), $s['joined'] ? h(nice_date($s['joined'])) : '') . $row(t('Date of birth', 'تاریخ تولد'), $s['dob'] ? h(nice_date($s['dob'])) : '') . $row(t('Gender', 'جنسیت'), h(gender_name((string)$s['gender']))) . $row(t('Quran level', 'سطح قرآن'), h(level_name((string)$s['level']))) . $row(t('Parent or guardian', 'والدین یا سرپرست'), h($s['guardian'])) . $row(t('Phone', 'تلفن'), '<span dir="ltr">' . h($s['phone']) . '</span>') . $row(t('Email', 'ایمیل'), '<span dir="ltr">' . h($s['email']) . '</span>') . $row(t('Suburb', 'منطقه'), h($s['suburb'])) . $row(t('Emergency contact', 'تماس عاجل'), h(trim($s['ename'] . ' ' . $s['ephone']))) . $row(t('Health or allergy notes', 'یادداشت صحی'), nl2br(h($s['health']))) . '</div></div>';
    $sbs = all("SELECT b.*, COALESCE(w.title, un.title) AS title FROM subs b LEFT JOIN work w ON b.kind='work' AND w.id=b.ref_id LEFT JOIN units un ON b.kind='unit' AND un.id=b.ref_id WHERE b.student_id=? AND b.status<>'open' ORDER BY b.id", [$sid]);
    if ($sbs) {
        $b .= '<div class="pp-card"><h2>' . t('Submitted work and decisions', 'کارهای تحویل‌شده و تصمیم‌ها') . '</h2>';
        foreach ($sbs as $x) {
            $b .= '<div class="pp-line"><span><b>' . h((string)$x['title']) . '</b><small>' . ($x['kind'] === 'work' ? t('Homework', 'کار خانگی') : t('Unit', 'بخش درسی')) . ($x['sent'] ? ' · ' . t('Sent', 'ارسال') . ' ' . h(nice_when($x['sent'])) : '') . '</small>';
            foreach (all("SELECT m.*, x.name AS who FROM sub_msgs m LEFT JOIN users x ON x.id=m.by_id WHERE m.sub_id=? AND m.kind='decision' AND m.verdict<>'' ORDER BY m.id", [$x['id']]) as $m) $b .= '<small>' . t('Attempt', 'بار') . ' ' . (int)$m['attempt'] . ': ' . ($m['verdict'] === 'ok' ? t('Accepted', 'قبول شد') . ' (' . h(rating_name($m['rating'])) . ')' : t('Sent back', 'برگردانده شد') . ' (' . h(reason_name($m['reason'])) . ')') . ' · ' . h($m['who'] ?? '') . ' · ' . h(nice_date(substr((string)$m['created'], 0, 10))) . ($m['body'] !== '' ? ' · ' . h($m['body']) : '') . '</small>';
            $b .= '</span>' . sub_chip((string)$x['status']) . '</div>';
        }
        $b .= '</div>';
    }
    $periods = array_map(fn($t) => [$t['name'], $t['start'], $t['finish']], terms()); $periods[] = [t('All time', 'همه وقت'), '0000-00-00', '9999-12-31'];
    foreach ($periods as [$pn, $ps, $pf]) {
        $att = array_fill_keys(ATT, 0); foreach (all('SELECT status, COUNT(*) n FROM attendance WHERE student_id=? AND day BETWEEN ? AND ? GROUP BY status', [$sid, $ps, $pf]) as $r) $att[$r['status']] = (int)$r['n'];
        $ex = all('SELECT e.title, e.day, e.max, r.mark, r.feedback FROM results r JOIN exams e ON e.id=r.exam_id WHERE r.student_id=? AND e.day BETWEEN ? AND ? ORDER BY e.day', [$sid, $ps, $pf]);
        $pts = all('SELECT * FROM points WHERE student_id=? AND day BETWEEN ? AND ? ORDER BY day', [$sid, $ps, $pf]);
        $hw = all('SELECT w.title, w.due, w.created, (SELECT 1 FROM work_done d WHERE d.work_id=w.id AND d.student_id=?) AS done FROM work w WHERE w.class_id=? AND substr(w.created,1,10) BETWEEN ? AND ? ORDER BY w.id', [$sid, (int)$s['class_id'], $ps, $pf]);
        $tot = array_sum($att);
        if (!$tot && !$ex && !$pts && !$hw) continue;
        $all = $ps === '0000-00-00';
        $b .= '<div class="pp-card"><h2>' . h($pn) . ($all ? '' : ' <small class="pp-mut sm">' . h(nice_date($ps)) . ' - ' . h(nice_date($pf)) . '</small>') . '</h2><div class="pp-stats">';
        foreach (ATT as $a) $b .= '<div class="a' . $a . '"><b>' . $att[$a] . '</b><span>' . h(att_name($a)) . '</span></div>';
        $b .= '</div><p class="pp-mut sm">' . t('Attendance:', 'حاضری:') . ' ' . ($tot ? (int)round(100 * ($att['P'] + $att['L']) / $tot) . '%' : '-') . ' · ' . t('Points:', 'امتیاز:') . ' ' . array_sum(array_column($pts, 'amount')) . ' · ' . t('Homework done:', 'کار خانگی انجام‌شده:') . ' ' . count(array_filter($hw, fn($w) => $w['done'])) . ' / ' . count($hw) . '</p>';
        if ($all) { $b .= '</div>'; continue; }
        if ($ex) { $b .= '<h3 class="pp-h2">' . t('Exams and results', 'امتحانات و نتایج') . '</h3>'; foreach ($ex as $e) $b .= '<div class="pp-line"><span><b>' . h($e['title']) . '</b><small>' . h(nice_date($e['day'])) . ((string)$e['feedback'] !== '' ? ' · ' . h($e['feedback']) : '') . '</small></span><span class="pp-chip aP" dir="ltr">' . ($e['mark'] === null ? '-' : h(nice_mark($e['mark']))) . ' / ' . h(nice_mark($e['max'])) . '</span></div>'; }
        if ($hw) { $b .= '<h3 class="pp-h2">' . t('Homework', 'کار خانگی') . '</h3>'; foreach ($hw as $w) $b .= '<div class="pp-line"><span><b>' . h($w['title']) . '</b><small>' . h(nice_date(substr((string)$w['created'], 0, 10))) . '</small></span><span class="pp-chip ' . ($w['done'] ? 'aP' : 'aL') . '">' . ($w['done'] ? t('Done', 'انجام شد') : t('Not done', 'انجام نشده')) . '</span></div>'; }
        if ($pts) { $b .= '<h3 class="pp-h2">' . t('Points', 'امتیازها') . '</h3>'; foreach ($pts as $r) $b .= '<div class="pp-line"><span>' . h($r['reason']) . '<small>' . h(nice_date($r['day'])) . '</small></span><span class="pp-chip aP" dir="ltr">+' . (int)$r['amount'] . '</span></div>'; }
        $days = all('SELECT day, status, note, why, why_note FROM attendance WHERE student_id=? AND day BETWEEN ? AND ? ORDER BY day', [$sid, $ps, $pf]);
        $whys = ''; foreach ($days as $d) if (in_array($d['status'], ['A', 'L'], true) && $d['why'] !== 'old') $whys .= '<div class="pp-line"><span>' . h(nice_date($d['day'])) . ' · ' . h(att_name($d['status'])) . ($d['why_note'] !== '' ? '<small>' . h($d['why_note']) . '</small>' : '') . '</span><span class="pp-chip ' . ($d['why'] === '' ? 'aA' : 'aP') . '">' . ($d['why'] === '' ? t('No reason given', 'بدون دلیل') : h(why_name($d['why']))) . '</span></div>';
        if ($days) { $b .= '<h3 class="pp-h2">' . t('Attendance by day', 'حاضری روزانه') . '</h3><div class="pp-days">'; foreach ($days as $d) $b .= '<span class="pp-chip a' . h($d['status']) . '">' . h(date('j M', strtotime($d['day']))) . ' · ' . h(att_name($d['status'])) . '</span>'; $b .= '</div>'; }
        if ($whys !== '') $b .= '<h3 class="pp-h2">' . t('Reasons for absences and lates', 'دلایل غیرحاضری و ناوقتی') . '</h3>' . $whys;
        $b .= '</div>';
    }
    $b .= '</div>';
    page(t('Student record', 'سوابق شاگرد'), $b, 'backup');
}

/* ---------- admin: accounts ---------- */
if ($p === 'users') {
    need('admin');
    if ($POST) { fresh();
        $do = post('do'); $id = (int)post('id');
        $target = $id ? one('SELECT * FROM users WHERE id=?', [$id]) : null;
        $last_admin = fn() => $target && $target['role'] === 'admin' && $target['active'] && (int)val("SELECT COUNT(*) FROM users WHERE role='admin' AND active=1") < 2;
        if ($do === 'add' || ($do === 'edit' && $target)) {
            $name = post('name', 80); $login = post('login', 60); $r = post('role'); $phone = post('phone', 30);
            if ($do === 'edit') $login = $target['login'];  // a username never changes else $login = ltrim($login, '@ ');   // no @ in front of a new username
            $clash = val('SELECT COUNT(*) FROM users WHERE login=? AND id<>?', [$login, $id]);
            if ($target && !in_array($target['role'], STAFF, true)) $r = '';
            if ($name === '' || strlen($login) < 3 || !in_array($r, STAFF, true)) flash(t('Please fill in the name, a username of 3 or more characters, and the role.', 'لطفاً نام، نام کاربری (حداقل ۳ حرف) و نقش را پر کنید.'), 'bad');
            elseif ($clash) flash(t('That username is already taken.', 'این نام کاربری قبلاً گرفته شده.'), 'bad');
            elseif ($do === 'edit' && $r !== 'admin' && $last_admin()) flash(t('The portal needs at least one admin.', 'پورتال حداقل یک مدیر لازم دارد.'), 'bad');
            elseif ($do === 'add') {
                $pw = new_password();
                q('INSERT INTO users(name,login,phone,role,pass,must_change,created) VALUES(?,?,?,?,?,1,?)', [$name, $login, $phone, $r, password_hash($pw, PASSWORD_DEFAULT), date('c')]);
                flash(t('Account created. Give these details to', 'حساب ساخته شد. این مشخصات را بدهید به') . ' <b>' . h($name) . '</b>: ' . t('username', 'نام کاربری') . ' <code dir="ltr">' . h($login) . '</code>, ' . t('temporary password', 'رمز موقت') . ' <code dir="ltr">' . h($pw) . '</code>. ' . t('It is shown only once.', 'فقط یک بار نشان داده می‌شود.'));
            } else { q('UPDATE users SET name=?, login=?, phone=?, role=? WHERE id=?', [$name, $login, $phone, $r, $id]); flash(t('Saved.', 'ذخیره شد.')); }
        } elseif ($do === 'reset' && $target) {
            $pw = new_password();
            q('UPDATE users SET pass=?, must_change=1 WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $id]); unlock_user($id); out_all($id); logit('Gave a new password', 'to ' . $target['login']);
            flash(t('New temporary password for', 'رمز موقت نو برای') . ' <b>' . h($target['name']) . '</b>: <code dir="ltr">' . h($pw) . '</code>. ' . t('It is shown only once.', 'فقط یک بار نشان داده می‌شود.'));
        } elseif ($do === 'unlock' && $target) { unlock_user($id); logit('Unlocked an account', $target['login']); flash(h($target['name']) . ': ' . t('unlocked. They can sign in again now.', 'باز شد. حالا می‌تواند دوباره وارد شود.')); }
        elseif ($do === 'tfa' && $target) {
            if ($id === (int)$u['id']) flash(t('For your own account, use Two-step login in your account menu.', 'برای حساب خودتان از «ورود دو مرحله‌ای» در منوی حساب استفاده کنید.'), 'bad');
            elseif (!pw_again($u)) flash(t('Your password is not right.', 'رمز شما درست نیست.'), 'bad');
            else { tfa_clear($id); out_all($id); unlock_user($id); logit('Reset two-step login', 'for ' . $target['login']); notify($id, 'lock', $u['name'] . ' reset your two-step login.', $u['name'] . ' ورود دو مرحله‌ای شما را از نو تنظیم کرد.', './?p=twostep'); flash(t('Two-step login was reset for', 'ورود دو مرحله‌ای از نو تنظیم شد برای') . ' <b>' . h($target['name']) . '</b>. ' . ($target['role'] === 'admin' ? t('They set it up again at their next sign-in.', 'در ورود بعدی دوباره تنظیم می‌کند.') : '')); }
        } elseif ($do === 'toggle' && $target) {
            if ($id === (int)$u['id'] || $last_admin()) flash(t('You cannot switch off this account.', 'این حساب را نمی‌توانید غیرفعال کنید.'), 'bad');
            else { out_all($id); q('UPDATE users SET active=1-active WHERE id=?', [$id]); flash(t('Saved.', 'ذخیره شد.')); }
        }
        go(url('users'));
    }
    $edit = isset($_GET['edit']) ? one('SELECT * FROM users WHERE id=?', [(int)$_GET['edit']]) : null;
    if (isset($_GET['tfa']) && ($tr = one("SELECT * FROM users WHERE id=? AND totp_on=1 AND role IN ('admin','teacher','coordinator')", [(int)$_GET['tfa']]))) page(t('Reset two-step login', 'تنظیم دوباره ورود دو مرحله‌ای'), '<div class="pp-auth"><div class="pp-card"><h1>' . t('Reset two-step login', 'تنظیم دوباره ورود دو مرحله‌ای') . '</h1><p class="pp-mut">' . t('Do this only when', 'این کار را فقط وقتی انجام دهید که') . ' <b>' . h($tr['name']) . '</b> ' . t('has lost their phone and backup codes, and you are sure it is really them asking (call them or see them in person).', 'مبایل و کدهای پشتیبان خود را گم کرده و مطمئن هستید واقعاً خودش درخواست می‌کند (زنگ بزنید یا حضوری ببینید).') . '</p><form method="post" action="' . url('users') . '">' . csrf() . '<input type="hidden" name="do" value="tfa"><input type="hidden" name="id" value="' . (int)$tr['id'] . '">' . pw_field() . '<button class="btn b1">' . t('Reset two-step login', 'تنظیم دوباره') . '</button> <a class="btn b2" href="' . url('users') . '">' . t('Cancel', 'لغو') . '</a></form></div></div>', 'users');
    $roles = array_combine(STAFF, array_map('role_name', STAFF));
    if ($edit && !in_array($edit['role'], STAFF, true)) $edit = null;
    $b = '<div class="pp-head"><h1>' . t('Staff accounts', 'حساب‌های کارمندان') . '</h1><p class="pp-mut">' . t('Admins, coordinators and teachers. A coordinator sees every class and marks attendance, but cannot change marks, files or accounts. Each new person gets a temporary password and chooses their own the first time they sign in. Student logins are made on the Students page.', 'استادان و مدیران. هر نفر رمز موقت می‌گیرد و بار اول رمز خودش را انتخاب می‌کند. حساب شاگردان در صفحه شاگردان ساخته می‌شود.') . '</p></div>';
    $b .= '<div class="pp-card"><h2>' . ($edit ? t('Edit account', 'ویرایش حساب') : t('Add an account', 'افزودن حساب')) . '</h2><form method="post" class="pp-row" action="' . url('users') . '">' . csrf() . '<input type="hidden" name="do" value="' . ($edit ? 'edit' : 'add') . '"><input type="hidden" name="id" value="' . (int)($edit['id'] ?? 0) . '"><label>' . t('Full name', 'نام کامل') . '<input name="name" required maxlength="80" value="' . h($edit['name'] ?? '') . '"></label><label>' . t('Username', 'نام کاربری') . '<input name="login" required minlength="3" maxlength="60" dir="ltr" value="' . h($edit['login'] ?? '') . '"' . ($edit ? ' readonly title="' . t('A username never changes', 'نام کاربری تغییر نمی‌کند') . '"' : '') . '>' . ($edit ? '<small class="pp-mut">' . t('The username cannot be changed. Capital letters and an @ in front do not matter when signing in.', 'نام کاربری تغییر نمی‌کند. هنگام ورود، حروف بزرگ و کوچک و علامت @ در اول آن مهم نیست.') . '</small>' : '') . '</label><label>' . t('Phone', 'تلفن') . '<input name="phone" maxlength="30" dir="ltr" value="' . h($edit['phone'] ?? '') . '"></label><label>' . t('Role', 'نقش') . '<select name="role">' . opts($roles, $edit['role'] ?? 'teacher') . '</select></label><button class="btn b1">' . ($edit ? t('Save', 'ذخیره') : t('Add account', 'افزودن')) . '</button>' . ($edit ? '<a class="btn b2" href="' . url('users') . '">' . t('Cancel', 'لغو') . '</a>' : '') . '</form></div>';
    $b .= '<div class="pp-card"><div class="pp-scroll"><table class="pp-t"><thead><tr><th>' . t('Name', 'نام') . '</th><th>' . t('Username', 'نام کاربری') . '</th><th>' . t('Role', 'نقش') . '</th><th>' . t('Phone', 'تلفن') . '</th><th></th></tr></thead><tbody>';
    foreach (all("SELECT * FROM users WHERE role IN ('admin','teacher','coordinator') ORDER BY CASE role WHEN 'admin' THEN 0 WHEN 'coordinator' THEN 1 ELSE 2 END, name") as $r) {
        $f = fn(string $do, string $label, string $cls = '') => '<form method="post" action="' . url('users') . '">' . csrf() . '<input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="pp-link ' . $cls . '">' . $label . '</button></form>';
        $b .= '<tr' . ($r['active'] ? '' : ' class="off"') . '><td><span class="pp-pn">' . avatar((int)$r['id'], $r['name'], 'sm') . '<b>' . h($r['name']) . '</b></span></td><td dir="ltr">' . h($r['login']) . '</td><td><span class="pp-chip ' . h($r['role']) . '">' . h(role_name($r['role'])) . '</span> <span class="pp-chip ' . ($r['totp_on'] ? 'aP">' . t('2-step on', 'دو مرحله‌ای فعال') : 'aL">' . t('2-step off', 'دو مرحله‌ای غیرفعال')) . '</span>' . (locked($r) ? ' <span class="pp-chip aA">' . t('Locked', 'قفل') . '</span>' : '') . '</td><td dir="ltr">' . h($r['phone']) . '</td><td class="pp-act"><a class="pp-link" href="' . url('users', ['edit' => $r['id']]) . '">' . t('Edit', 'ویرایش') . '</a>' . (locked($r) ? $f('unlock', t('Unlock', 'باز کردن')) : '') . $f('reset', t('New password', 'رمز نو')) . ($r['totp_on'] && (int)$r['id'] !== (int)$u['id'] ? '<a class="pp-link" href="' . url('users', ['tfa' => $r['id']]) . '">' . t('Reset 2-step', 'تنظیم دوباره دو مرحله‌ای') . '</a>' : '') . $f('toggle', $r['active'] ? t('Switch off', 'غیرفعال') : t('Switch on', 'فعال'), $r['active'] ? 'bad' : '') . '</td></tr>';
    }
    page(t('Staff accounts', 'حساب‌های کارمندان'), $b . '</tbody></table></div></div>', 'users');
}

/* ---------- admin: family logins (one sign-in for all the children of a family) ---------- */
if ($p === 'families') {
    need('admin');
    // is this family a Maktab ONE member? matched by phone number or email against the members list
    $mem = ['ok' => [], 'new' => []];
    foreach (all("SELECT mobile, email, status FROM members WHERE kind<>'classes'") as $m) { $k = $m['status'] === 'ok' ? 'ok' : 'new'; $mem[$k][norm_phone((string)$m['mobile'])] = 1; if ((string)$m['email'] !== '') $mem[$k][strtolower((string)$m['email'])] = 1; }
    $memstate = function (array $f) use ($mem): string {
        $keys = array_filter([norm_phone((string)$f['login']), norm_phone((string)$f['phone']), strtolower((string)$f['email'])], fn($v) => $v !== '');
        foreach (['ok', 'new'] as $st) foreach ($keys as $k) if (isset($mem[$st][$k])) return $st;
        return 'no';
    };
    $invite = function (array $f): array {
        $txt = "Salaam " . $f['name'] . ",\n\nYour children are registered at Maktab Alzahra, but your family is not yet a Maktab ONE member.\n\nWith one membership, all classes and family benefits are included, from \$30 a week per family.\n\nYou can join here. It takes about 2 minutes:\nhttps://maktabalzahra.org.au/en/membership/\n\nMaktab Alzahra SA, Adelaide\n0414 012 964";
        return ['Become a Maktab ONE member', $txt];
    };
    if (isset($_GET['inv']) && hash_equals((string)$_SESSION['csrf'], (string)($_GET['t'] ?? ''))) {   // open WhatsApp with the invitation, and remember it was sent
        $f = one("SELECT * FROM users WHERE id=? AND role='family'", [(int)$_GET['inv']]);
        $n = $f ? preg_replace('/\D/', '', (string)$f['login']) : ''; if (str_starts_with((string)$n, '0')) $n = '61' . substr($n, 1);
        if (!$f || strlen($n) < 10 || $memstate($f) !== 'no') { flash(t('This family cannot be invited on WhatsApp.', 'این خانواده را نمی‌توان در واتساپ دعوت کرد.'), 'bad'); go(url('families')); }
        q('UPDATE users SET invited=? WHERE id=?', [date('c'), $f['id']]); logit('Invited a family to become a member (WhatsApp)', $f['name']);
        go('https://wa.me/' . $n . '?text=' . rawurlencode($invite($f)[1]));
    }
    $cb = []; foreach (all("SELECT * FROM members WHERE kind='classes'") as $m) $cb[(int)$m['user_id']] = $m;   // class billing accounts, by family login
    if ($POST && post('do') === 'cbill') {   // start monthly class billing for a classes-only family
        $f = one("SELECT * FROM users WHERE id=? AND role='family' AND active=1", [(int)post('id')]);
        $kids = $f ? (int)val('SELECT COUNT(*) FROM students WHERE parent_id=? AND active=1', [$f['id']]) : 0;
        if (!$f || $memstate($f) !== 'no') flash(t('Class billing is only for families that are not in Maktab ONE.', 'صورت‌حساب کلاس فقط برای خانواده‌هایی است که عضو مکتب وان نیستند.'), 'bad');
        elseif (!$kids) flash(t('Add the children to this family first.', 'اول فرزندان را به این خانواده اضافه کنید.'), 'bad');
        else {
            $from = date('Y-m-') . sprintf('%02d', min(28, (int)date('j')));
            if (isset($cb[(int)$f['id']])) q('UPDATE members SET bill_from=? WHERE id=?', [$from, $cb[(int)$f['id']]['id']]);
            else q("INSERT INTO members(name, mobile, email, kind, plang, via, seen, created, status, plan, freq, bill_from, welcomed, user_id) VALUES(?,?,?,'classes','en','wa',1,?,'ok',?,'m',?,?,?)", [$f['name'], $f['login'], (string)$f['email'], date('c'), $kids, $from, date('c'), $f['id']]);
            $m = one("SELECT * FROM members WHERE kind='classes' AND user_id=?", [$f['id']]); bill_tok(db(), $m); bill_sync(db(), $m);
            logit('Started class billing', $f['name'] . ' ' . $kids . ' students');
            flash(t('Class billing started for', 'صورت‌حساب کلاس شروع شد برای') . ' ' . h($f['name']) . ': <b dir="ltr">' . bill_money(bill_amount($kids, 'm')) . '</b> ' . t('a month. The first invoice is ready.', 'در ماه. اولین صورت‌حساب آماده است.') . ' <a class="pp-link" href="' . url('pays', ['q' => bill_ref((int)$m['id'])]) . '">' . t('Open in Payments', 'باز کردن در پرداخت‌ها') . '</a>');
        }
        go(url('families', ($_GET['f'] ?? '') === 'nomem' ? ['f' => 'nomem'] : []));
    }
    if ($POST && post('do') === 'invite') {
        $f = one("SELECT * FROM users WHERE id=? AND role='family'", [(int)post('id')]);
        if ($f && (string)$f['email'] !== '' && $memstate($f) === 'no') {
            [$sub, $txt] = $invite($f);
            if (bill_mail((string)$f['email'], $sub, $txt)) { q('UPDATE users SET invited=? WHERE id=?', [date('c'), $f['id']]); logit('Invited a family to become a member (email)', $f['name']); flash(t('The invitation email was sent to', 'ایمیل دعوت فرستاده شد به') . ' ' . h($f['name']) . '.'); }
            else flash(t('The email could not be sent. Please try again.', 'ایمیل فرستاده نشد. لطفاً دوباره کوشش کنید.'), 'bad');
        }
        go(url('families', ($_GET['f'] ?? '') === 'nomem' ? ['f' => 'nomem'] : []));
    }
    if ($POST) { fresh();
        $do = post('do'); $f = one("SELECT * FROM users WHERE id=? AND role='family'", [(int)post('id')]);
        $name = post('name', 80); $phone = post('phone', 30); $email = strtolower(post('email', 120));
        if ($do === 'add') {
            $e = $name === '' ? t('Please type the parent name.', 'لطفاً نام والدین را بنویسید.') : fam_clash($phone, $email);
            if ($e !== '') flash($e, 'bad');
            else { [$fid, $login, $pw] = make_family($name, $phone, $email); logit('Made a family login', $login); flash(t('Family login made.', 'حساب خانواده ساخته شد.') . ' ' . creds($name, $login, $pw) . ' ' . t('Now add their children below.', 'حالا فرزندان را در پایین اضافه کنید.')); go(url('families', ['open' => $fid])); }
        } elseif ($f && $do === 'edit') {
            $e = $name === '' ? t('Please type the parent name.', 'لطفاً نام والدین را بنویسید.') : fam_clash($phone, $email, (int)$f['id']);
            if ($e !== '') flash($e, 'bad');
            else { $n = norm_phone($phone); q('UPDATE users SET name=?, login=?, phone=?, email=?, active=? WHERE id=?', [$name, $n, $n, $email, isset($_POST['active']) ? 1 : 0, $f['id']]); if ($n !== $f['login'] || $email !== $f['email']) logit('Changed a family login', $f['login'] . ' -> ' . $n); flash(t('Saved.', 'ذخیره شد.')); }
        } elseif ($f && $do === 'link' && ($st = one('SELECT * FROM students WHERE id=?', [(int)post('student_id')]))) {
            if ((int)$st['parent_id'] !== (int)$f['id']) { join_family($st, (int)$f['id']); logit('Added a child to a family login', $st['name'] . ' -> ' . $f['login']); flash(h($st['name']) . ' ' . t('now signs in with this family login. Their old username no longer works.', 'حالا با این حساب خانواده وارد می‌شود. نام کاربری قبلی دیگر کار نمی‌کند.')); }
        } elseif ($f && $do === 'unlink' && ($st = one('SELECT * FROM students WHERE id=? AND parent_id=?', [(int)post('student_id'), $f['id']]))) {
            $pf = photo_path(-(int)$st['id']); q('UPDATE students SET parent_id=NULL WHERE id=?', [$st['id']]); logit('Took a child out of a family login', $st['name']);
            flash(h($st['name']) . ' ' . t('was taken out of this family and has no login now. To give them their own, open the student and press "Give a new temporary password".', 'از این خانواده بیرون شد و فعلاً حساب ندارد. برای دادن حساب خودش، شاگرد را باز کنید و «دادن رمز موقت نو» را بزنید.') . ' <a class="pp-link" href="' . url('students', ['edit' => $st['id']]) . '">' . t('Open the student', 'باز کردن شاگرد') . '</a>');
        } elseif ($f && $do === 'del') {
            if (val('SELECT COUNT(*) FROM students WHERE parent_id=?', [$f['id']])) flash(t('Take the children out of this family first.', 'اول فرزندان را از این خانواده بیرون کنید.'), 'bad');
            else { q("DELETE FROM users WHERE id=? AND role='family'", [$f['id']]); logit('Removed a family login', $f['login']); flash(t('Family login removed.', 'حساب خانواده حذف شد.')); go(url('families')); }
        }
        go(url('families', $f ? ['open' => $f['id']] : []));
    }
    $open = (int)($_GET['open'] ?? 0);
    $b = '<div class="pp-head"><h1>' . t('Families', 'خانواده‌ها') . '</h1><p class="pp-mut">' . t('One login for a whole family. The parent signs in with their phone number or email and a password, then chooses which child to look at. One phone and one email can be used for one login only.', 'یک حساب برای تمام خانواده. والدین با شماره تلفن یا ایمیل و رمز وارد می‌شوند و بعد فرزند را انتخاب می‌کنند. یک تلفن و یک ایمیل فقط برای یک حساب استفاده می‌شود.') . '</p></div>';
    $fl = all("SELECT * FROM users WHERE role='family' ORDER BY name");
    $nomem = 0; foreach ($fl as $k => $f) { $fl[$k]['ms'] = $memstate($f); if ($fl[$k]['ms'] === 'no' && $f['active']) $nomem++; }
    $onlyNM = ($_GET['f'] ?? '') === 'nomem';
    if ($nomem) $b .= '<div class="pp-card pp-nm"><a class="pp-chip ' . ($onlyNM ? 'aP' : 'aA') . '" style="text-decoration:none" href="' . url('families', $onlyNM ? [] : ['f' => 'nomem']) . '">' . $nomem . ' ' . ($nomem === 1 ? t('family is not a Maktab ONE member yet', 'خانواده هنوز عضو مکتب وان نیست') : t('families are not Maktab ONE members yet', 'خانواده هنوز عضو مکتب وان نیستند')) . ($onlyNM ? ' ×' : '') . '</a><p class="pp-mut sm">' . t('Tap to see only these families. Each one has buttons to invite them on WhatsApp or by email. The invitation is in English.', 'برای دیدن فقط این خانواده‌ها بزنید. هر کدام دکمه دعوت در واتساپ یا ایمیل دارد. دعوت‌نامه به انگلیسی است.') . '</p></div>';
    if ($onlyNM) $fl = array_values(array_filter($fl, fn($f) => $f['ms'] === 'no' && $f['active']));
    $b .= '<div class="pp-card"><h2>' . t('New family login', 'حساب نو خانواده') . '</h2><form method="post" class="pp-row" action="' . url('families') . '">' . csrf() . '<input type="hidden" name="do" value="add"><label>' . t('Parent or guardian name', 'نام والدین یا سرپرست') . '<input name="name" required maxlength="80"></label><label>' . t('Phone (they sign in with it)', 'تلفن (با آن وارد می‌شوند)') . '<input name="phone" required maxlength="30" inputmode="tel" dir="ltr"></label><label>' . t('Email (optional)', 'ایمیل (اختیاری)') . '<input type="email" name="email" maxlength="120" dir="ltr"></label><button class="btn b1">' . t('Make family login', 'ساختن حساب خانواده') . '</button></form></div>';
    $free = all("SELECT s.id, s.name, c.name AS cname, u.role AS urole FROM students s LEFT JOIN classes c ON c.id=s.class_id LEFT JOIN users u ON u.id=s.parent_id WHERE s.active=1 ORDER BY s.name");
    foreach ($fl as $f) {
        $ks = all('SELECT s.*, c.name AS cname FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.parent_id=? ORDER BY s.name', [$f['id']]);
        $isopen = $open === (int)$f['id']; $cba = $cb[(int)$f['id']] ?? null; $cbon = $cba && (string)$cba['bill_from'] !== '';
        $b .= '<div class="pp-card pp-fam' . ($f['active'] ? '' : ' off') . '"><div class="pp-wh"><span class="pp-pn">' . avatar(0, $f['name'], 'md') . '<span><b>' . h($f['name']) . '</b><small><span dir="ltr">' . h($f['login']) . '</span>' . ($f['email'] !== '' ? ' · <span dir="ltr">' . h($f['email']) . '</span>' : '') . ($f['active'] ? '' : ' · ' . t('switched off', 'خاموش')) . '</small></span></span><span class="pp-fmc">' . ($f['ms'] === 'ok' ? '<span class="pp-chip aP">' . t('Maktab ONE', 'مکتب وان') . '</span>' : ($f['ms'] === 'new' ? '<span class="pp-chip aL">' . t('Asked to join, waiting for approval', 'درخواست عضویت داده، منتظر تأیید') . '</span>' : '<span class="pp-chip aA">' . t('Classes only', 'فقط کلاس‌ها') . '</span>' . ($cbon ? '<span class="pp-chip aP" dir="ltr">' . bill_ref((int)$cba['id']) . ' · ' . bill_money(bill_amount(count(array_filter($ks, fn($x) => $x['active'])), 'm')) . '</span>' : ($f['active'] && $ks ? '<span class="pp-chip aE">' . t('Not billed yet', 'هنوز صورت‌حساب ندارد') . '</span>' : '')) . ((string)$f['invited'] !== '' ? '<span class="pp-chip aL">' . t('Invited', 'دعوت شد') . ' ' . h(nice_date($f['invited'])) . '</span>' : ''))) . '<span class="pp-chip">' . count($ks) . ' ' . t('children', 'فرزند') . '</span></span></div>';
        if ($f['ms'] === 'no' && $f['active']) $b .= '<div class="pp-inv"><a class="btn b1 sm" target="_blank" rel="noopener" href="' . url('families', ['inv' => $f['id'], 't' => $_SESSION['csrf']]) . '">' . ico('chat') . ' ' . ((string)$f['invited'] !== '' ? t('Invite again on WhatsApp', 'دعوت دوباره در واتساپ') : t('Invite on WhatsApp', 'دعوت در واتساپ')) . '</a>' . ((string)$f['email'] !== '' ? '<form method="post" action="' . url('families', $onlyNM ? ['f' => 'nomem'] : []) . '">' . csrf() . '<input type="hidden" name="do" value="invite"><input type="hidden" name="id" value="' . (int)$f['id'] . '"><button class="btn b2 sm">' . t('Email invite', 'دعوت با ایمیل') . '</button></form>' : '')
            . ($cbon ? '<a class="btn b2 sm" href="' . url('pays', ['q' => bill_ref((int)$cba['id'])]) . '">' . t('Class fees and payments', 'فیس کلاس و پرداخت‌ها') . '</a>' : ($ks ? '<form method="post" action="' . url('families', $onlyNM ? ['f' => 'nomem'] : []) . '">' . csrf() . '<input type="hidden" name="do" value="cbill"><input type="hidden" name="id" value="' . (int)$f['id'] . '"><button class="btn b2 sm" data-sure="' . t('Start class billing for this family? They get an invoice every month, $100 for each active student.', 'صورت‌حساب کلاس برای این خانواده شروع شود؟ هر ماه صورت‌حساب می‌گیرند، ۱۰۰ دالر برای هر شاگرد فعال.') . '">' . t('Start class billing', 'شروع صورت‌حساب کلاس') . '</button></form>' : '')) . '</div>';
        if ($f['ms'] !== 'no' && $cbon) $b .= '<p class="pp-mut sm"><span class="pp-chip aL">' . t('Class billing is still running', 'صورت‌حساب کلاس هنوز فعال است') . '</span> <a class="pp-link" href="' . url('pays', ['q' => bill_ref((int)$cba['id'])]) . '">' . t('Open in Payments to stop it', 'برای توقف، در پرداخت‌ها باز کنید') . '</a></p>';
        foreach ($ks as $s) $b .= '<div class="pp-line"><span class="pp-pn">' . avatar(pid($s), $s['name'], 'sm') . '<span><b>' . h($s['name']) . '</b><small>' . h($s['cname'] ?? t('No class yet', 'هنوز صنف ندارد')) . ($s['active'] ? '' : ' · ' . t('Left', 'رفته')) . '</small></span></span><form method="post" action="' . url('families') . '">' . csrf() . '<input type="hidden" name="do" value="unlink"><input type="hidden" name="id" value="' . (int)$f['id'] . '"><input type="hidden" name="student_id" value="' . (int)$s['id'] . '"><button class="pp-link bad">' . t('Take out', 'بیرون کردن') . '</button></form></div>';
        if (!$ks) $b .= '<p class="pp-mut">' . t('No children added yet.', 'هنوز فرزندی اضافه نشده.') . '</p>';
        $cand = []; foreach ($free as $s) if (!in_array((int)$s['id'], array_map(fn($x) => (int)$x['id'], $ks), true)) $cand[$s['id']] = $s['name'] . ($s['cname'] ? ' (' . $s['cname'] . ')' : '') . ($s['urole'] === 'family' ? ' - ' . t('in another family', 'در خانواده دیگر') : '');
        $b .= '<form method="post" class="pp-row pp-del" action="' . url('families') . '">' . csrf() . '<input type="hidden" name="do" value="link"><input type="hidden" name="id" value="' . (int)$f['id'] . '"><label>' . t('Add a child to this family', 'افزودن فرزند به این خانواده') . '<select name="student_id" required>' . opts($cand, '', t('Choose a student', 'یک شاگرد انتخاب کنید')) . '</select></label><button class="btn b2">' . t('Add child', 'افزودن فرزند') . '</button></form>';
        $b .= $isopen ? '<form method="post" class="pp-row pp-del" action="' . url('families') . '">' . csrf() . '<input type="hidden" name="do" value="edit"><input type="hidden" name="id" value="' . (int)$f['id'] . '"><label>' . t('Parent or guardian name', 'نام والدین یا سرپرست') . '<input name="name" required maxlength="80" value="' . h($f['name']) . '"></label><label>' . t('Phone', 'تلفن') . '<input name="phone" required maxlength="30" dir="ltr" value="' . h($f['login']) . '"></label><label>' . t('Email (optional)', 'ایمیل (اختیاری)') . '<input type="email" name="email" maxlength="120" dir="ltr" value="' . h($f['email']) . '"></label><label class="pp-check"><input type="checkbox" name="active"' . ($f['active'] ? ' checked' : '') . '> ' . t('This login is switched on', 'این حساب روشن است') . '</label><button class="btn b2">' . t('Save changes', 'ذخیره تغییرات') . '</button></form><div class="pp-del"><a class="pp-link" href="' . url('help', ['q' => $f['login']]) . '">' . t('Forgot password? Give a new one', 'رمز فراموش شده؟ رمز نو بدهید') . '</a>' . ($ks ? '' : '<form method="post" action="' . url('families') . '">' . csrf() . '<input type="hidden" name="do" value="del"><input type="hidden" name="id" value="' . (int)$f['id'] . '"><button class="pp-link bad">' . t('Remove this family login', 'حذف این حساب خانواده') . '</button></form>') . '</div>'
            : '<p style="margin-top:12px"><a class="pp-link" href="' . url('families', ['open' => $f['id']]) . '">' . t('Edit phone, email or password', 'ویرایش تلفن، ایمیل یا رمز') . '</a></p>';
        $b .= '</div>';
    }
    if (!$fl) $b .= '<div class="pp-card"><p class="pp-mut">' . t('No family logins yet. Make one above, then add the children to it.', 'هنوز حساب خانواده نیست. در بالا یکی بسازید و بعد فرزندان را اضافه کنید.') . '</p></div>';
    page(t('Families', 'خانواده‌ها'), $b, 'families');
}

/* ---------- admin: registrations waiting for a decision ---------- */
if ($p === 'regs') {
    need('admin');
    $classes = array_column(all('SELECT id,name FROM classes ORDER BY name'), 'name', 'id');
    if ($POST) {
        $do = post('do'); $r = one('SELECT * FROM registrations WHERE id=?', [(int)post('id')]);
        if ($do === 'reg_close') { $dc = post('close', 10); q('INSERT OR REPLACE INTO meta VALUES(?,?)', ['reg_close', preg_match('/^\d{4}-\d{2}-\d{2}$/', $dc) ? $dc : '']); logit('Changed the registration closing date', $dc); flash(t('Saved. The countdown on the registration page now uses this date.', 'ذخیره شد. شمارش معکوس صفحه ثبت نام حالا از این تاریخ استفاده می‌کند.')); go(url('regs')); }
        if (in_array($do, ['fam_ok', 'fam_no', 'fam_del'], true)) {
            $key = post('fam', 40); $rows = $key === '' ? [] : all("SELECT * FROM registrations WHERE fam=? AND status='new' ORDER BY id", [$key]);
            if ($rows && $do === 'fam_ok') {
                $r0 = $rows[0]; $pn = $r0['pname'] !== '' ? $r0['pname'] : $r0['guardian']; $np = norm_phone((string)$r0['phone']); $em = strtolower((string)$r0['email']);
                $fu = one("SELECT * FROM users WHERE role='family' AND (login=? OR (?<>'' AND lower(email)=?))", [$np, $em, $em]);
                if ($fu) { $fid = (int)$fu['id']; $msg = t('Approved and added to the family login that already exists for', 'تأیید شد و به حساب خانواده‌ای که قبلاً بود اضافه شد:') . ' <b>' . h($fu['name']) . '</b>.'; }
                else {
                    $e = fam_clash((string)$r0['phone'], $em); if ($e !== '') { flash($e, 'bad'); go(url('regs')); }
                    if ($r0['fpass'] !== '') {
                        q("INSERT INTO users(name,login,phone,email,role,pass,must_change,created) VALUES(?,?,?,?,'family',?,0,?)", [$pn, $np, $np, $em, $r0['fpass'], date('c')]); $fid = (int)db()->lastInsertId();
                        $msg = t('Approved. The family login is ready for', 'تأیید شد. حساب خانواده آماده است برای') . ' <b>' . h($pn) . '</b>: ' . t('they sign in with phone', 'با این تلفن وارد می‌شوند') . ' <code dir="ltr">' . h($np) . '</code>' . ($em !== '' ? ' ' . t('or their email', 'یا ایمیل خود') : '') . ' ' . t('and the password they chose when registering. Please call and tell them.', 'و رمزی که هنگام ثبت نام انتخاب کردند. لطفاً زنگ بزنید و بگویید.');
                    } else { [$fid, $flogin, $fpw] = make_family($pn, (string)$r0['phone'], $em); $msg = t('Approved. A family login was made.', 'تأیید شد. حساب خانواده ساخته شد.') . ' ' . creds($pn, $flogin, $fpw); }
                    logit('Made a family login', $np);
                }
                foreach ($rows as $x) {
                    $cid = (int)post('class_' . $x['id']) ?: null; if ($cid && !isset($classes[$cid])) $cid = null;
                    $x['family_id'] = $fid; [$sid] = make_student($x, $cid);
                    q("UPDATE registrations SET status='approved', student_id=?, fpass='' WHERE id=?", [$sid, $x['id']]);
                }
                logit('Approved a family registration', $pn . ' (' . count($rows) . ')');
                flash($msg . ' ' . count($rows) . ' ' . t('children added.', 'فرزند اضافه شد.'));
            } elseif ($rows && $do === 'fam_no') { q("UPDATE registrations SET status='declined', fpass='' WHERE fam=? AND status='new'", [$key]); flash(t('Marked as declined.', 'رد شد.')); }
            elseif ($rows && $do === 'fam_del') { q("DELETE FROM registrations WHERE fam=? AND status='new'", [$key]); flash(t('The form was deleted.', 'فورم حذف شد.')); }
            go(url('regs'));
        }
        if ($r && $do === 'approve' && $r['status'] === 'new') {
            $cid = (int)post('class_id') ?: null; if ($cid && !isset($classes[$cid])) $cid = null;
            $how = post('how', 12); $fl = '';
            if (preg_match('/^f(\d+)$/', $how, $mm) && ($fu = one("SELECT * FROM users WHERE id=? AND role='family'", [(int)$mm[1]]))) { $r['family_id'] = (int)$fu['id']; $fl = t('Approved and added to the family login of', 'تأیید شد و به حساب خانواده این شخص اضافه شد:') . ' <b>' . h($fu['name']) . '</b>. ' . t('They sign in as before and will now see this child too.', 'مثل قبل وارد می‌شوند و حالا این فرزند را هم می‌بینند.'); }
            elseif ($how === 'new') {
                $e = fam_clash($r['phone'], (string)$r['email']);
                if ($e !== '') { flash($e, 'bad'); go(url('regs')); }
                [$fid, $flogin, $fpw] = make_family($r['guardian'] !== '' ? $r['guardian'] : $r['name'], $r['phone'], (string)$r['email']); $r['family_id'] = $fid;
                $fl = t('Approved. A family login was made.', 'تأیید شد. حساب خانواده ساخته شد.') . ' ' . creds($r['guardian'] !== '' ? $r['guardian'] : $r['name'], $flogin, $fpw) . ' ' . t('They can also sign in with their email.', 'با ایمیل هم می‌توانند وارد شوند.');
                logit('Made a family login', $flogin);
            }
            [$sid, $login, $pw] = make_student($r, $cid, post('login', 60));
            q("UPDATE registrations SET status='approved', student_id=? WHERE id=?", [$sid, $r['id']]);
            flash($fl !== '' ? $fl : t('Approved.', 'تأیید شد.') . ' ' . creds($r['name'], $login, $pw));
        } elseif ($r && $do === 'decline' && $r['status'] === 'new') { q("UPDATE registrations SET status='declined' WHERE id=?", [$r['id']]); flash(t('Marked as declined.', 'رد شد.')); }
        elseif ($r && $do === 'del') { q('DELETE FROM registrations WHERE id=?', [$r['id']]); flash(t('The form was deleted.', 'فورم حذف شد.')); }
        go(url('regs'));
    }
    $b = '<div class="pp-head"><h1>' . t('Registrations', 'ثبت نام‌ها') . '</h1><p class="pp-mut">' . t('Forms sent from the website. Call the family, then approve to create the student and their login.', 'فورم‌هایی که از وب‌سایت آمده. با خانواده تماس بگیرید، بعد تأیید کنید تا شاگرد و حساب او ساخته شود.') . '</p></div>';
    $rcl = meta('reg_close'); $islate = fn(array $r) => $rcl !== '' && substr((string)$r['created'], 0, 10) > $rcl ? ' <span class="pp-chip aA">' . t('Late', 'ناوقت') . '</span>' : '';
    $b .= '<div class="pp-card pp-rset"><form method="post" class="pp-row" action="' . url('regs') . '">' . csrf() . '<input type="hidden" name="do" value="reg_close"><label>' . ico('clock') . ' ' . t('Registration closes on (shows a countdown to families)', 'ثبت نام بسته می‌شود در (شمارش معکوس به خانواده‌ها نشان داده می‌شود)') . '<input type="date" name="close" value="' . h($rcl) . '"></label><button class="btn b2">' . t('Save date', 'ذخیره تاریخ') . '</button></form><p class="pp-mut sm" style="margin-top:8px">' . t('Leave it empty to hide the countdown. Forms sent after this date are marked Late.', 'برای پنهان کردن شمارش معکوس، خالی بگذارید. فورم‌های بعد از این تاریخ با «ناوقت» نشان داده می‌شوند.') . '</p></div>';
    $fams = all("SELECT id, name, login, email FROM users WHERE role='family' ORDER BY name");
    $howsel = function (array $r) use ($fams): string {
        $np = norm_phone((string)$r['phone']); $match = 0; $o = [];
        foreach ($fams as $f) { if ($f['login'] === $np || ($r['email'] !== '' && strtolower((string)$r['email']) === $f['email'])) $match = (int)$f['id']; $o['f' . $f['id']] = t('Add to family:', 'افزودن به خانواده:') . ' ' . $f['name'] . ' (' . $f['login'] . ')'; }
        $child = (int)age_of((string)$r['dob']) < 18;
        $sel = $match ? 'f' . $match : ($child ? 'new' : 'own');
        return '<label class="wide">' . t('Login', 'حساب ورود') . ($match ? ' <span class="pp-chip aL">' . t('This phone or email already has a family login', 'این تلفن یا ایمیل قبلاً حساب خانواده دارد') . '</span>' : '') . '<select name="how">' . opts(['new' => t('New family login for the parent (phone and email from this form)', 'حساب نو خانواده برای والدین (تلفن و ایمیل همین فورم)'), 'own' => t('The student gets their own username (for adults and older students)', 'شاگرد نام کاربری خودش را می‌گیرد (برای بزرگسالان)')] + $o, $sel) . '</select></label>';
    };
    $new = all("SELECT * FROM registrations WHERE status='new' ORDER BY id");
    $row = fn(string $k, string $val, string $c = '') => $val === '' ? '' : '<div' . ($c !== '' ? ' class="' . $c . '"' : '') . '><small>' . h($k) . '</small><b>' . $val . '</b></div>';
    $groups = []; foreach ($new as $r) if ((string)$r['fam'] !== '') $groups[$r['fam']][] = $r;
    foreach ($groups as $key => $rows) {
        $r = $rows[0]; $pn = $r['pname'] !== '' ? $r['pname'] : $r['guardian'];
        $b .= '<div class="pp-card pp-rg"><div class="pp-wh pp-rgh"><div><h2 style="margin:0">' . ico('people') . ' ' . h($pn) . '</h2><p class="pp-mut sm">' . t('Family registration', 'ثبت نام خانواده') . ' · ' . t('Sent', 'فرستاده شده') . ' ' . h(nice_date($r['created'])) . '</p></div><span class="pp-rgc"><span class="pp-chip aL">' . count($rows) . ' ' . (count($rows) === 1 ? t('child', 'فرزند') : t('children', 'فرزند')) . '</span>' . $islate($r) . '</span></div><div class="pp-facts pp-rgf">'
            . $row(t('Phone', 'تلفن'), '<a dir="ltr" href="tel:' . h(preg_replace('/[^0-9+]/', '', $r['phone'])) . '">' . h($r['phone']) . '</a>') . $row(t('Suburb', 'منطقه'), h($r['suburb'])) . $row(t('Email', 'ایمیل'), (string)$r['email'] === '' ? '' : '<span dir="ltr">' . h($r['email']) . '</span>', 'w') . $row(t('Emergency contact', 'تماس عاجل'), h(trim($r['ename'] . ' ' . $r['ephone'])), 'w') . $row(t('Login', 'حساب ورود'), $r['fpass'] !== '' ? t('Phone or email, with the password the parent chose', 'تلفن یا ایمیل، با رمزی که والدین انتخاب کرد') : t('A temporary password will be made', 'رمز موقت ساخته می‌شود'), 'w')
            . '</div><form method="post" action="' . url('regs') . '">' . csrf() . '<input type="hidden" name="fam" value="' . h($key) . '"><div class="pp-kcs">';
        foreach ($rows as $x) {
            $kid = (int)age_of((string)$x['dob']) < 18; $gx = ['m' => $kid ? t('Boy', 'پسر') : t('Man', 'مرد'), 'f' => $kid ? t('Girl', 'دختر') : t('Woman', 'زن')][(string)$x['gender']] ?? '';
            $bits = array_filter([nice_date($x['dob']), $gx, level_name($x['level']), (string)$x['guardian'] !== '' && $x['guardian'] !== $pn ? t('Parent:', 'والدین:') . ' ' . $x['guardian'] : ''], fn($v) => trim((string)$v) !== '');
            $b .= '<div class="pp-kc pp-kc2 ' . h((string)$x['gender']) . '"><div class="pp-kch"><span class="pp-av">' . h(initials($x['name'])) . '</span><div class="pp-kcm"><b>' . h($x['name']) . '</b><small>' . h(implode(' · ', $bits)) . '</small></div>' . age_chip((string)$x['dob']) . '</div>' . ($x['health'] !== '' ? '<p class="pp-kcn"><b>' . t('Health note:', 'یادداشت صحی:') . '</b> ' . h($x['health']) . '</p>' : '') . '<label class="pp-kcl">' . t('Put in class', 'صنف') . '<select name="class_' . (int)$x['id'] . '">' . opts($classes, '', t('Choose later', 'بعداً')) . '</select></label></div>';
        }
        $b .= '</div><div class="pp-next pp-rga"><span><button class="pp-link bad" name="do" value="fam_no">' . t('Decline', 'رد کردن') . '</button> <button class="pp-link bad" name="do" value="fam_del">' . t('Delete form', 'حذف فورم') . '</button></span><button class="btn b1" name="do" value="fam_ok">' . t('Approve the family', 'تأیید خانواده') . '</button></div></form></div>';
    }
    foreach ($new as $r) {
        if ((string)$r['fam'] !== '') continue;
        $b .= '<div class="pp-card pp-rg"><div class="pp-wh pp-rgh"><div><h2 style="margin:0">' . h($r['name']) . '</h2><p class="pp-mut sm">' . t('Sent', 'فرستاده شده') . ' ' . h(nice_date($r['created'])) . '</p></div><span class="pp-rgc"><span class="pp-chip aL">' . t('New', 'نو') . '</span>' . $islate($r) . '</span></div><div class="pp-facts pp-rgf">'
            . $row(t('Date of birth', 'تاریخ تولد'), h(nice_date($r['dob'])) . ' (' . h(age_of($r['dob'])) . ' ' . t('years', 'ساله') . ')') . $row(t('Quran level', 'سطح قرآن'), h(level_name($r['level']))) . $row(t('Gender', 'جنسیت'), h(gender_name((string)$r['gender']))) . ((string)$r['pref'] !== '' ? $row(t('Preferred class', 'صنف دلخواه'), h((string)$r['pref'])) : '') . $row(t('Parent or guardian', 'والدین یا سرپرست'), h($r['guardian'])) . $row(t('Emergency contact', 'تماس عاجل'), h(trim($r['ename'] . ' ' . $r['ephone']))) . $row(t('Phone', 'تلفن'), '<a dir="ltr" href="tel:' . h(preg_replace('/[^0-9+]/', '', $r['phone'])) . '">' . h($r['phone']) . '</a>') . $row(t('Email', 'ایمیل'), (string)$r['email'] === '' ? '' : '<span dir="ltr">' . h($r['email']) . '</span>', 'w') . $row(t('Suburb', 'منطقه'), h($r['suburb'])) . $row(t('Health or allergy notes', 'یادداشت صحی'), nl2br(h($r['health'])), 'w')
            . '</div><form method="post" class="pp-row pp-rgs" action="' . url('regs') . '">' . csrf() . '<input type="hidden" name="do" value="approve"><input type="hidden" name="id" value="' . (int)$r['id'] . '">' . $howsel($r) . '<label>' . t('Put in class', 'صنف') . '<select name="class_id">' . opts($classes, '', t('Choose later', 'بعداً')) . '</select></label><label>' . t('Username (optional)', 'نام کاربری (اختیاری)') . '<input name="login" maxlength="40" dir="ltr"></label><button class="btn b1">' . t('Approve', 'تأیید') . '</button></form><form method="post" action="' . url('regs') . '" class="pp-del">' . csrf() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="pp-link bad" name="do" value="decline">' . t('Decline', 'رد کردن') . '</button><button class="pp-link bad" name="do" value="del">' . t('Delete form', 'حذف فورم') . '</button></form></div>';
    }
    if (!$new) $b .= '<div class="pp-card"><p class="pp-mut">' . t('No new registrations right now.', 'فعلاً ثبت نام نو نیست.') . '</p></div>';
    $old = all("SELECT * FROM registrations WHERE status<>'new' ORDER BY id DESC LIMIT 100");
    if ($old) {
        $b .= '<div class="pp-card"><h2>' . t('Earlier forms', 'فورم‌های قبلی') . '</h2><div class="pp-scroll"><table class="pp-t"><tbody>';
        foreach ($old as $r) $b .= '<tr><td><b>' . h($r['name']) . '</b></td><td>' . h(nice_date($r['created'])) . '</td><td><span class="pp-chip ' . ($r['status'] === 'approved' ? 'aP' : 'aA') . '">' . ($r['status'] === 'approved' ? t('Approved', 'تأیید شده') : t('Declined', 'رد شده')) . '</span></td><td class="pp-act"><form method="post" action="' . url('regs') . '">' . csrf() . '<input type="hidden" name="do" value="del"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="pp-link bad">' . t('Delete form', 'حذف فورم') . '</button></form></td></tr>';
        $b .= '</tbody></table></div></div>';
    }
    page(t('Registrations', 'ثبت نام‌ها'), $b, 'regs');
}

/* ---------- admin: students (each one has their own sign-in) ---------- */
if ($p === 'students') {
    need('admin');
    $classes = array_column(all('SELECT id,name FROM classes ORDER BY name'), 'name', 'id');
    $F = ['dob', 'level', 'guardian', 'phone', 'email', 'suburb', 'health'];
    if (isset($_GET['csv']) && (!$POST || !pw_again($u))) {
        if ($POST) { logit('Student list download refused: wrong password'); flash(t('That password is not right.', 'رمز درست نیست.'), 'bad'); go(url('students', ['csv' => 1])); }
        page(t('Download the student list', 'دانلود لست شاگردان'), '<div class="pp-auth"><div class="pp-card"><h1>' . t('Download the student list', 'دانلود لست شاگردان') . '</h1><p class="pp-mut">' . t('This file holds private details of children and families. Keep it safe and do not share it.', 'این فایل معلومات خصوصی کودکان و خانواده‌ها را دارد. آن را امن نگه دارید و شریک نکنید.') . '</p><form method="post" action="' . url('students', ['csv' => 1]) . '">' . csrf() . pw_field() . '<button class="btn b1">' . t('Download for Excel', 'دانلود برای Excel') . '</button></form><p><a class="pp-link" href="' . url('students') . '">' . t('Back', 'بازگشت') . '</a></p></div></div>', 'students');
    }
    if (isset($_GET['csv'])) {
        logit('Downloaded the student list');
        $safe = fn($x) => preg_match('/^[=+\-@\t\r]/', (string)$x) ? "'" . $x : (string)$x;  // stops spreadsheet formulas
        header('Content-Type: text/csv; charset=utf-8'); header('Content-Disposition: attachment; filename="maktab-students-' . date('Y-m-d') . '.csv"');
        $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF");
        fputcsv($o, ['Student', 'Class', 'Username', 'Date of birth', 'Gender', 'Quran level', 'Parent or guardian', 'Phone', 'Email', 'Suburb', 'Emergency contact', 'Emergency phone', 'Health notes', 'Enrolled']);
        foreach (all('SELECT s.*, c.name AS cname, u.login FROM students s LEFT JOIN classes c ON c.id=s.class_id LEFT JOIN users u ON u.id=s.parent_id ORDER BY c.name, s.name') as $r)
            fputcsv($o, array_map($safe, [$r['name'], $r['cname'] ?? '', $r['login'] ?? '', $r['dob'], ['m' => 'Male', 'f' => 'Female'][$r['gender']] ?? '', ['new' => 'Beginner', 'read' => 'Can read', 'memo' => 'Memorising'][$r['level']] ?? '', $r['guardian'], $r['phone'], $r['email'], $r['suburb'], $r['ename'], $r['ephone'], $r['health'], $r['active'] ? 'Yes' : 'No']));
        exit;
    }
    if ($POST) { fresh();
        $do = post('do'); $id = (int)post('id'); $name = post('name', 80);
        $cid = (int)post('class_id') ?: null; if ($cid && !isset($classes[$cid])) $cid = null;
        $st = $id ? one('SELECT * FROM students WHERE id=?', [$id]) : null;
        if ($do === 'del' && $st) {
            drop_files('student_id=?', [$id]); drop_subs('s.student_id=?', [$id]); logit('Removed a student', $st['name']);
            q('DELETE FROM students WHERE id=?', [$id]);
            if ($st['parent_id']) { @unlink(photo_path(pid($st))); q("DELETE FROM users WHERE id=? AND role='student'", [$st['parent_id']]); }
            q('UPDATE registrations SET student_id=NULL WHERE student_id=?', [$id]);
            flash(t('The student, their login and their records were removed.', 'شاگرد، حساب و سوابق او حذف شد.'));
        } elseif ($do === 'photo' && $st && $st['parent_id']) {
            if (post('act') === 'del') { @unlink(photo_path(pid($st))); q('UPDATE users SET photo_at=NULL WHERE id=?', [$st['parent_id']]); flash(t('Picture removed. The student can choose a new one.', 'عکس حذف شد. شاگرد می‌تواند عکس نو انتخاب کند.')); }
            else { $e = save_photo(pid($st), $_FILES['photo'] ?? []); if ($e === '') q('UPDATE users SET photo_at=? WHERE id=?', [date('c'), $st['parent_id']]); flash($e === '' ? t('Picture saved.', 'عکس ذخیره شد.') : $e, $e === '' ? 'ok' : 'bad'); }
            go(url('students', ['edit' => $id]));
        } elseif ($do === 'reset' && $st && in_array((int)$st['parent_id'], fam_ids(), true)) {
            flash(t('This student uses a family login. Give the family a new password from Login help, or take the student out of the family on the Families page first.', 'این شاگرد از حساب خانواده استفاده می‌کند. از «کمک ورود» به خانواده رمز نو بدهید، یا اول در صفحه خانواده‌ها شاگرد را از خانواده بیرون کنید.'), 'bad'); go(url('students', ['edit' => $id]));
        } elseif ($do === 'reset' && $st) {
            $pw = new_password(); $acc = $st['parent_id'] ? one("SELECT * FROM users WHERE id=? AND role='student'", [$st['parent_id']]) : null;
            if ($acc) q('UPDATE users SET pass=?, must_change=1, active=1 WHERE id=?', [password_hash($pw, PASSWORD_DEFAULT), $acc['id']]);
            else { $login = free_login('', $st['name']); q("INSERT INTO users(name,login,role,pass,must_change,created) VALUES(?,?,'student',?,1,?)", [$st['name'], $login, password_hash($pw, PASSWORD_DEFAULT), date('c')]); q('UPDATE students SET parent_id=? WHERE id=?', [(int)db()->lastInsertId(), $id]); $acc = ['login' => $login]; }
            flash(creds($st['name'], $acc['login'], $pw)); go(url('students', ['edit' => $id]));
        } elseif ($name === '') flash(t('Please type the student name.', 'لطفاً نام شاگرد را بنویسید.'), 'bad');
        elseif ($do === 'add') { [, $login, $pw] = make_student(['name' => $name, 'phone' => post('phone', 30)], $cid, post('login', 60)); flash(t('Student added.', 'شاگرد افزوده شد.') . ' ' . creds($name, $login, $pw)); }
        elseif ($do === 'edit' && $st) {
            $lv = post('level'); if (!in_array($lv, LEVELS, true)) $lv = '';
            $dob = post('dob', 10); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dob)) $dob = '';
            $on = isset($_POST['active']) ? 1 : 0;
            $gd = post('gender', 1); if (!in_array($gd, GENDERS, true)) $gd = '';
            q('UPDATE students SET name=?, class_id=?, active=?, dob=?, level=?, guardian=?, phone=?, email=?, suburb=?, health=?, gender=?, ename=?, ephone=? WHERE id=?', [$name, $cid, $on, $dob, $lv, post('guardian', 80), post('phone', 30), post('email', 120), post('suburb', 60), post('health', 500), $gd, post('ename', 80), post('ephone', 30), $id]);
            if ($st['parent_id']) q("UPDATE users SET name=?, active=? WHERE id=? AND role='student'", [$name, $on, $st['parent_id']]);
            flash(t('Saved.', 'ذخیره شد.'));
        }
        go(url('students'));
    }
    $edit = isset($_GET['edit']) ? one('SELECT s.*, u.login FROM students s LEFT JOIN users u ON u.id=s.parent_id WHERE s.id=?', [(int)$_GET['edit']]) : null;
    $b = '<div class="pp-head"><h1>' . t('Students', 'شاگردان') . '</h1><p class="pp-mut">' . t('Every student has their own username and password for the student login page.', 'هر شاگرد نام کاربری و رمز خودش را برای صفحه ورود شاگردان دارد.') . '</p><p><a class="btn b2" href="' . url('move') . '">' . ico('swap') . ' ' . t('Move students to another class', 'انتقال شاگردان به صنف دیگر') . '</a></p></div>';
    if ($edit) {
        $e = fn(string $k) => h($edit[$k] ?? ''); $lv = []; foreach (LEVELS as $l) $lv[$l] = level_name($l);
        $b .= '<div class="pp-card"><h2>' . t('Edit student', 'ویرایش شاگرد') . '<a class="btn b2 pp-csv" href="' . url('record', ['id' => $edit['id']]) . '">' . ico('file') . ' ' . t('Full record', 'سوابق کامل') . '</a></h2><p class="pp-mut sm" style="margin-bottom:14px">' . (in_array((int)$edit['parent_id'], fam_ids(), true) ? t('Signs in with the family login:', 'با حساب خانواده وارد می‌شود:') . ' <code dir="ltr">' . h($edit['login']) . '</code> <a class="pp-link" href="' . url('families') . '">' . t('Families', 'خانواده‌ها') . '</a>' : t('Username:', 'نام کاربری:') . ' <code dir="ltr">' . h($edit['login'] ?? '-') . '</code>') . '</p><form method="post" class="pp-row" action="' . url('students') . '">' . csrf() . '<input type="hidden" name="do" value="edit"><input type="hidden" name="id" value="' . (int)$edit['id'] . '"><label>' . t('Student name', 'نام شاگرد') . '<input name="name" required maxlength="80" value="' . $e('name') . '"></label><label>' . t('Class', 'صنف') . '<select name="class_id">' . opts($classes, $edit['class_id'] ?? '', t('No class yet', 'هنوز صنف ندارد')) . '</select></label><label>' . t('Date of birth', 'تاریخ تولد') . '<input type="date" name="dob" value="' . $e('dob') . '"></label><label>' . t('Quran level', 'سطح قرآن') . '<select name="level">' . opts($lv, $edit['level'] ?? '', '-') . '</select></label><label>' . t('Parent or guardian', 'والدین یا سرپرست') . '<input name="guardian" maxlength="80" value="' . $e('guardian') . '"></label><label>' . t('Phone', 'تلفن') . '<input name="phone" maxlength="30" dir="ltr" value="' . $e('phone') . '"></label><label>' . t('Email', 'ایمیل') . '<input name="email" maxlength="120" dir="ltr" value="' . $e('email') . '"></label><label>' . t('Gender', 'جنسیت') . '<select name="gender">' . opts(['m' => gender_name('m'), 'f' => gender_name('f')], $edit['gender'] ?? '', '-') . '</select></label><label>' . t('Suburb', 'منطقه') . '<input name="suburb" maxlength="60" value="' . $e('suburb') . '"></label><label>' . t('Emergency contact name', 'نام تماس عاجل') . '<input name="ename" maxlength="80" value="' . $e('ename') . '"></label><label>' . t('Emergency phone', 'تلفن عاجل') . '<input name="ephone" maxlength="30" dir="ltr" value="' . $e('ephone') . '"></label><label class="wide">' . t('Health or allergy notes (admins only)', 'یادداشت صحی (فقط مدیران)') . '<textarea name="health" rows="2" maxlength="500">' . $e('health') . '</textarea></label><label class="pp-check"><input type="checkbox" name="active"' . ($edit['active'] ? ' checked' : '') . '> ' . t('Currently enrolled (can sign in)', 'فعلاً شامل است (می‌تواند وارد شود)') . '</label><button class="btn b1">' . t('Save', 'ذخیره') . '</button><a class="btn b2" href="' . url('students') . '">' . t('Cancel', 'لغو') . '</a></form>'
            . ($edit['parent_id'] ? '<form method="post" enctype="multipart/form-data" action="' . url('students') . '" class="pp-del pp-ph">' . csrf() . '<input type="hidden" name="do" value="photo"><input type="hidden" name="id" value="' . (int)$edit['id'] . '">' . avatar(pid($edit), $edit['name'], 'md') . '<label>' . t('Student picture', 'عکس شاگرد') . '<input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label><button class="btn b2" name="act" value="save">' . t('Save picture', 'ذخیره عکس') . '</button><button class="pp-link bad" name="act" value="del">' . t('Remove picture', 'حذف عکس') . '</button></form>' : '')
            . '<form method="post" action="' . url('students') . '" class="pp-del">' . csrf() . '<input type="hidden" name="do" value="reset"><input type="hidden" name="id" value="' . (int)$edit['id'] . '"><button class="pp-link">' . t('Give a new temporary password', 'دادن رمز موقت نو') . '</button></form>'
            . '<form method="post" action="' . url('students') . '" class="pp-del">' . csrf() . '<input type="hidden" name="do" value="del"><input type="hidden" name="id" value="' . (int)$edit['id'] . '"><label class="pp-check"><input type="checkbox" required> ' . t('Yes, remove this student, their login and all their records', 'بله، این شاگرد، حساب و همه سوابق او حذف شود') . '</label><button class="pp-link bad">' . t('Remove student', 'حذف شاگرد') . '</button></form></div>';
    } else $b .= '<div class="pp-card"><h2>' . t('Add a student', 'افزودن شاگرد') . '</h2><form method="post" class="pp-row" action="' . url('students') . '">' . csrf() . '<input type="hidden" name="do" value="add"><label>' . t('Student name', 'نام شاگرد') . '<input name="name" required maxlength="80"></label><label>' . t('Class', 'صنف') . '<select name="class_id">' . opts($classes, '', t('No class yet', 'هنوز صنف ندارد')) . '</select></label><label>' . t('Phone', 'تلفن') . '<input name="phone" maxlength="30" dir="ltr"></label><label>' . t('Username (optional)', 'نام کاربری (اختیاری)') . '<input name="login" maxlength="40" dir="ltr"></label><button class="btn b1">' . t('Add student', 'افزودن') . '</button></form></div>';
    $b .= '<form method="get" action="./" class="pp-find"><input type="hidden" name="p" value="students"><input name="q" type="search" maxlength="60" value="' . h((string)($_GET['q'] ?? '')) . '" placeholder="' . t('Search by name, class, phone or username', 'جستجو با نام، صنف، تلفن یا نام کاربری') . '"><button class="btn b2">' . t('Search', 'جستجو') . '</button>' . (($_GET['q'] ?? '') !== '' ? '<a class="pp-link" href="' . url('students') . '">' . t('Show all', 'نمایش همه') . '</a>' : '') . '<a class="btn b2 pp-csv" href="' . url('students', ['csv' => 1]) . '">' . ico('file') . ' ' . t('Download list (Excel)', 'دانلود لست (اکسل)') . '</a></form>';
    $b .= '<div class="pp-card"><div class="pp-scroll"><table class="pp-t"><thead><tr><th>' . t('Student', 'شاگرد') . '</th><th>' . t('Class', 'صنف') . '</th><th>' . t('Username', 'نام کاربری') . '</th><th>' . t('Phone', 'تلفن') . '</th><th></th></tr></thead><tbody>';
    $find = trim(mb_substr((string)($_GET['q'] ?? ''), 0, 60)); $like = '%' . $find . '%';
    $rows = all('SELECT s.*, c.name AS cname, u.login FROM students s LEFT JOIN classes c ON c.id=s.class_id LEFT JOIN users u ON u.id=s.parent_id WHERE (?=\'\' OR s.name LIKE ? OR s.guardian LIKE ? OR s.phone LIKE ? OR u.login LIKE ? OR c.name LIKE ?) ORDER BY s.active DESC, c.name, s.name', [$find, $like, $like, $like, $like, $like]);
    foreach ($rows as $r) $b .= '<tr' . ($r['active'] ? '' : ' class="off"') . '><td><span class="pp-pn">' . avatar(pid($r), $r['name'], 'sm') . '<b>' . h($r['name']) . '</b></span></td><td>' . h($r['cname'] ?? '-') . '</td><td dir="ltr">' . h($r['login'] ?? '-') . '</td><td dir="ltr">' . h($r['phone']) . '</td><td class="pp-act"><a class="pp-link" href="' . url('students', ['edit' => $r['id']]) . '">' . t('Open', 'باز کردن') . '</a></td></tr>';
    if (!$rows) $b .= '<tr><td colspan="5" class="pp-mut">' . (trim((string)($_GET['q'] ?? '')) !== '' ? t('No student matches your search.', 'هیچ شاگردی با جستجوی شما پیدا نشد.') . ' <a class="pp-link" href="' . url('students') . '">' . t('Clear search', 'پاک کردن جستجو') . '</a>' : t('No students yet.', 'هنوز شاگردی نیست.')) . '</td></tr>';
    page(t('Students', 'شاگردان'), $b . '</tbody></table></div></div>', 'students');
}

/* ---------- admin: move many students to another class in one go (start of a term) ---------- */
if ($p === 'move') {
    need('admin');
    $cls = array_column(all('SELECT id,name FROM classes ORDER BY name'), 'name', 'id');
    $from = (string)($_GET['from'] ?? post('from', 12));  // a class id, or "0" for students with no class yet
    $fid = $from === '0' ? 0 : (isset($cls[(int)$from]) ? (int)$from : -1);
    if ($POST) { fresh();
        $to = (int)post('to'); $ids = array_map('intval', array_keys((array)($_POST['w'] ?? [])));
        if ($fid < 0) flash(t('Please choose the class to move from.', 'لطفاً صنف مبدأ را انتخاب کنید.'), 'bad');
        elseif (!isset($cls[$to])) flash(t('Please choose the class to move to.', 'لطفاً صنف مقصد را انتخاب کنید.'), 'bad');
        elseif ($to === $fid) flash(t('That is the same class. Choose a different one.', 'این همان صنف است. صنف دیگری انتخاب کنید.'), 'bad');
        elseif (!$ids) flash(t('Tick at least one student.', 'حداقل یک شاگرد را علامت بزنید.'), 'bad');
        else {
            $n = 0;
            foreach ($ids as $sid) {
                $st = $fid ? one('SELECT * FROM students WHERE id=? AND active=1 AND class_id=?', [$sid, $fid]) : one('SELECT * FROM students WHERE id=? AND active=1 AND class_id IS NULL', [$sid]);
                if (!$st) continue;
                q('UPDATE students SET class_id=? WHERE id=?', [$to, $sid]); $n++;
                notify_student($st, 'book', 'You are now in the class ' . $cls[$to] . '.', 'شما حالا در صنف ' . $cls[$to] . ' هستید.');
            }
            logit('Moved students to another class', $n . ' from ' . ($fid ? $cls[$fid] : 'no class') . ' to ' . $cls[$to]);
            flash($n . ' ' . ($n === 1 ? t('student moved to', 'شاگرد منتقل شد به') : t('students moved to', 'شاگرد منتقل شدند به')) . ' ' . h($cls[$to]) . '. ' . t('Their old attendance and results are kept.', 'حاضری و نتایج قبلی آن‌ها نگه داشته می‌شود.'));
            go(url('move', ['from' => $to]));
        }
        go(url('move', $fid >= 0 ? ['from' => $fid] : []));
    }
    $b = '<p><a class="pp-link" href="' . url('students') . '">' . t('Back to students', 'بازگشت به شاگردان') . '</a></p><div class="pp-head"><h1>' . t('Move students', 'انتقال شاگردان') . '</h1><p class="pp-mut">' . t('For the start of a term: move a whole class, or some of its students, to another class in one go. Old attendance, results and points stay in their record.', 'برای شروع ترم: یک صنف کامل یا چند شاگرد آن را یکجا به صنف دیگر ببرید. حاضری، نتایج و امتیازهای قبلی در سوابق می‌ماند.') . '</p></div>';
    $b .= '<div class="pp-card"><h2>' . t('1. From which class?', '۱. از کدام صنف؟') . '</h2><form method="get" action="./" class="pp-row"><input type="hidden" name="p" value="move"><label>' . t('Class', 'صنف') . '<select name="from">' . opts(['0' => t('Students with no class yet', 'شاگردان بدون صنف')] + $cls, $fid >= 0 ? (string)$fid : '', t('Choose a class', 'صنف را انتخاب کنید')) . '</select></label><button class="btn b2">' . t('Show students', 'نمایش شاگردان') . '</button></form></div>';
    if ($fid >= 0) {
        $studs = $fid ? all('SELECT * FROM students WHERE active=1 AND class_id=? ORDER BY name', [$fid]) : all('SELECT * FROM students WHERE active=1 AND class_id IS NULL ORDER BY name');
        $fname = $fid ? $cls[$fid] : t('Students with no class yet', 'شاگردان بدون صنف');
        if (!$studs) $b .= '<div class="pp-card"><p class="pp-mut">' . t('There are no active students here.', 'اینجا شاگرد فعالی نیست.') . '</p></div>';
        else {
            $b .= '<div class="pp-card"><h2>' . t('2. Who moves?', '۲. چه کسانی منتقل می‌شوند؟') . ' <span class="pp-chip">' . h($fname) . ' · ' . count($studs) . '</span></h2><form method="post" action="' . url('move') . '">' . csrf() . '<input type="hidden" name="from" value="' . $fid . '"><p class="pp-allp"><button type="button" class="btn b2" data-allc>' . ico('check') . ' ' . t('Tick everyone', 'علامت زدن همه') . '</button><button type="button" class="btn b2" data-allc="0">' . t('Untick everyone', 'برداشتن همه') . '</button></p><div class="pp-ticks">';
            foreach ($studs as $st) $b .= '<label class="pp-check"><input type="checkbox" name="w[' . (int)$st['id'] . ']"> ' . h($st['name']) . '</label>';
            $to = $cls; unset($to[$fid]);
            $b .= '</div><h2 class="pp-h2">' . t('3. To which class?', '۳. به کدام صنف؟') . '</h2><div class="pp-row"><label>' . t('New class', 'صنف نو') . '<select name="to" required>' . opts($to, '', t('Choose a class', 'صنف را انتخاب کنید')) . '</select></label><button class="btn b1" data-sure="' . t('Move the ticked students to the new class?', 'شاگردان علامت‌زده به صنف نو منتقل شوند؟') . '">' . t('Move students', 'انتقال شاگردان') . '</button></div></form>' . ($to ? '' : '<p class="pp-mut sm">' . t('There is no other class yet. Add one under Classes first.', 'هنوز صنف دیگری نیست. اول در «صنف‌ها» اضافه کنید.') . '</p>') . '</div>';
        }
    }
    page(t('Move students', 'انتقال شاگردان'), $b, 'students');
}

/* ---------- admin: terms ---------- */
if ($p === 'terms') {
    need('admin');
    if ($POST) {
        $do = post('do'); $id = (int)post('id');
        if ($do === 'add') {
            $name = post('name', 60); $a = post('start', 10); $z = post('finish', 10); $ok = fn($d) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) && strtotime($d);
            if ($name === '' || !$ok($a) || !$ok($z) || $z <= $a) flash(t('Please type a name, a start date and a later finish date.', 'لطفاً نام، تاریخ شروع و تاریخ ختم را درست بنویسید.'), 'bad');
            elseif ($a > date('Y-m-d')) { q("INSERT INTO terms(name,start,finish,status) VALUES(?,?,?,'planned')", [$name, $a, $z]); flash(t('Saved. This term has not started yet, so nothing changes today. It becomes the current term by itself on', 'ذخیره شد. این ترم هنوز شروع نشده، پس امروز چیزی تغییر نمی‌کند. این ترم خودش جاری می‌شود در') . ' ' . h(nice_date($a)) . '.'); }
            else { q("UPDATE terms SET status='archived' WHERE status='active'"); q("INSERT INTO terms(name,start,finish,status) VALUES(?,?,?,'active')", [$name, $a, $z]); flash(t('The new term is now the current term. Earlier terms were archived, nothing was deleted.', 'ترم نو حالا ترم جاری است. ترم‌های قبلی بایگانی شد و چیزی حذف نشد.')); }
        } elseif ($do === 'active' && $id) { q("UPDATE terms SET status='archived' WHERE status='active'"); q("UPDATE terms SET status='active' WHERE id=?", [$id]); flash(t('Saved.', 'ذخیره شد.')); }
        elseif ($do === 'archive' && $id) { q("UPDATE terms SET status='archived' WHERE id=?", [$id]); flash(t('Archived. Its records are kept.', 'بایگانی شد. سوابق آن نگه داشته می‌شود.')); }
        elseif ($do === 'del' && $id) { q('DELETE FROM terms WHERE id=?', [$id]); flash(t('The term name was removed. Attendance, results and points were not deleted.', 'نام ترم حذف شد. حاضری، نتایج و امتیازها حذف نشد.')); }
        go(url('terms'));
    }
    $b = '<div class="pp-head"><h1>' . t('Terms', 'ترم‌ها') . '</h1><p class="pp-mut">' . t('Attendance, homework, results and points are grouped by term using their dates. Starting a new term archives the old one; nothing is deleted. A term with a first day in the future waits, and starts by itself on that day. Students stay in their class from term to term; to move a group up, use "Move students" on the Students page.', 'حاضری، کار خانگی، نتایج و امتیازها بر اساس تاریخ در ترم‌ها دسته‌بندی می‌شود. شروع ترم نو، ترم قبلی را بایگانی می‌کند و چیزی حذف نمی‌شود. ترمی که روز اولش در آینده است منتظر می‌ماند و همان روز خودش شروع می‌شود. شاگردان از ترمی به ترم دیگر در صنف خود می‌مانند؛ برای بالا بردن یک گروه، از «انتقال شاگردان» در صفحه شاگردان استفاده کنید.') . '</p></div><div class="pp-card"><h2>' . t('Start a new term', 'شروع ترم نو') . '</h2><form method="post" class="pp-row" action="' . url('terms') . '">' . csrf() . '<input type="hidden" name="do" value="add"><label>' . t('Name', 'نام') . '<input name="name" required maxlength="60" placeholder="' . t('Term 1, 2027', 'ترم ۱، ۲۰۲۷') . '"></label><label>' . t('First day', 'روز اول') . '<input type="date" name="start" required></label><label>' . t('Last day', 'روز آخر') . '<input type="date" name="finish" required></label><button class="btn b1">' . t('Start term', 'شروع ترم') . '</button></form></div><div class="pp-card">';
    foreach (terms() as $t) {
        $f = fn(string $do, string $label, string $cls = '', string $sure = '') => '<form method="post" action="' . url('terms') . '">' . csrf() . '<input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . (int)$t['id'] . '"><button class="pp-link ' . $cls . '"' . ($sure !== '' ? ' data-sure="' . h($sure) . '"' : '') . '>' . $label . '</button></form>';
        $mk = $f('active', $t['status'] === 'planned' ? t('Start it now', 'همین حالا شروع شود') : t('Make current', 'جاری کردن'), '', t('Make this the current term? The term that is current now will be archived. Nothing is deleted.', 'این ترم جاری شود؟ ترم جاری فعلی بایگانی می‌شود. چیزی حذف نمی‌شود.'));
        $b .= '<div class="pp-urow"><b>' . h($t['name']) . '</b><span>' . h(nice_date($t['start'])) . ' - ' . h(nice_date($t['finish'])) . '</span><span class="pp-chip ' . ($t['status'] === 'active' ? 'aP' : ($t['status'] === 'planned' ? 'aL' : 'aE')) . '">' . ($t['status'] === 'active' ? t('Current', 'جاری') : ($t['status'] === 'planned' ? t('Not started yet', 'هنوز شروع نشده') : t('Archived', 'بایگانی'))) . '</span>' . ($t['status'] === 'active' ? $f('archive', t('Archive', 'بایگانی'), '', t('Archive this term? Its records are kept, but no term will be current.', 'این ترم بایگانی شود؟ سوابق آن می‌ماند، اما هیچ ترمی جاری نخواهد بود.')) : $mk . $f('del', t('Remove name', 'حذف نام'), 'bad')) . '</div>';
    }
    page(t('Terms', 'ترم‌ها'), $b . (terms() ? '' : '<p class="pp-mut">' . t('No terms yet. Until you add one, everything is shown together.', 'هنوز ترمی نیست. تا وقتی اضافه نکنید، همه چیز با هم نشان داده می‌شود.') . '</p>') . '</div>', 'terms');
}

/* ---------- admin: "live now" banner on the public website ---------- */
if ($p === 'onair') {
    need('admin');
    $file = data_dir() . '/onair.json';
    $IGU = 'https://www.instagram.com/maktab.alzahra.sa/live/'; $YTU = 'https://www.youtube.com/@MaktabAlzahraSA/live';
    if ($POST) {
        if (post('do') === 'stop') { @unlink($file); logit('live banner off'); flash(t('The live banner is off.', 'بنر پخش زنده خاموش شد.')); go(url('onair')); }
        $plat = post('plat') === 'yt' ? 'yt' : 'ig'; $en = post('en', 90); $fa = post('fa', 90); $link = post('link', 300); $hrs = max(1, min(6, (int)post('hrs')));
        $yt = '';
        if ($link !== '') {
            $pu = parse_url($link); $host = strtolower((string)($pu['host'] ?? '')); $host = preg_replace('/^(www\.|m\.)/', '', $host) ?? '';
            $okh = $plat === 'yt' ? ['youtube.com', 'youtu.be'] : ['instagram.com'];
            if (($pu['scheme'] ?? '') !== 'https' || !in_array($host, $okh, true)) { flash($plat === 'yt' ? t('The link must be a YouTube link starting with https://', 'لینک باید از یوتیوب باشد و با https:// شروع شود.') : t('The link must be an Instagram link starting with https://', 'لینک باید از اینستاگرام باشد و با https:// شروع شود.'), 'bad'); go(url('onair')); }
            if ($plat === 'yt' && preg_match('~(?:youtu\.be/|[?&]v=|/live/|/embed/|/shorts/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~', $link, $m)) $yt = $m[1];
        } else $link = $plat === 'yt' ? $YTU : $IGU;
        if ($en === '' && $fa === '') { flash(t('Please type a short title, for example: Muharram program, night 3.', 'لطفاً یک عنوان کوتاه بنویسید، مثلاً: برنامه محرم، شب سوم.'), 'bad'); go(url('onair')); }
        file_put_contents($file, json_encode(['plat' => $plat, 'en' => $en !== '' ? $en : $fa, 'fa' => $fa !== '' ? $fa : $en, 'url' => $link, 'yt' => $yt, 'until' => time() + $hrs * 3600], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        logit('live banner on', ($plat === 'yt' ? 'YouTube' : 'Instagram') . ', ' . $hrs . 'h: ' . ($en !== '' ? $en : $fa));
        flash(t('The website now shows the live banner. It turns off by itself.', 'وب‌سایت حالا بنر پخش زنده را نشان می‌دهد. خودش خاموش می‌شود.')); go(url('onair'));
    }
    $j = @json_decode((string)@file_get_contents($file), true); $on = is_array($j) && (int)($j['until'] ?? 0) > time();
    $b = '<div class="pp-head"><h1>' . t('Live on the website', 'پخش زنده در وب‌سایت') . '</h1><p class="pp-mut">' . t('When the Maktab goes live on Instagram or YouTube, switch this on. Every page of the website then shows a red "Live now" banner with your title and a button to watch. It turns off by itself after the time you choose.', 'وقتی مکتب در اینستاگرام یا یوتیوب پخش زنده دارد، این را روشن کنید. همه صفحه‌های وب‌سایت یک بنر سرخ «پخش زنده» با عنوان شما و دکمه تماشا نشان می‌دهد. بعد از زمانی که انتخاب می‌کنید خودش خاموش می‌شود.') . '</p></div>';
    if ($on) $b .= '<div class="pp-card"><h2><span class="pp-chip aA">' . t('LIVE NOW', 'پخش زنده') . '</span> ' . h(lang() === 'fa' ? $j['fa'] : $j['en']) . '</h2><p class="pp-mut">' . ($j['plat'] === 'yt' ? 'YouTube' : 'Instagram') . ' · ' . t('turns off by itself at', 'خودش خاموش می‌شود در ساعت') . ' ' . h(date('g:i a', (int)$j['until'])) . '</p>'
        . '<form method="post" action="' . url('onair') . '">' . csrf() . '<input type="hidden" name="do" value="stop"><button class="btn b2">' . t('Stop now', 'همین حالا خاموش شود') . '</button></form></div>';
    $b .= '<div class="pp-card"><h2>' . ($on ? t('Change it', 'تغییر دادن') : t('Go live on the website', 'روشن کردن بنر پخش زنده')) . '</h2><form method="post" class="pp-row" action="' . url('onair') . '">' . csrf() . '<input type="hidden" name="do" value="start">'
        . '<label>' . t('Where is the live?', 'پخش زنده کجاست؟') . '<select name="plat"><option value="ig">Instagram</option><option value="yt"' . ($on && $j['plat'] === 'yt' ? ' selected' : '') . '>YouTube</option></select></label>'
        . '<label>' . t('Show it for', 'نمایش برای') . '<select name="hrs">' . implode('', array_map(fn($n) => '<option value="' . $n . '"' . ($n === 2 ? ' selected' : '') . '>' . $n . ' ' . ($n === 1 ? t('hour', 'ساعت') : t('hours', 'ساعت')) . '</option>', [1, 2, 3, 4, 6])) . '</select></label>'
        . '<label class="wide">' . t('Title in English', 'عنوان به انگلیسی') . '<input name="en" maxlength="90" placeholder="Muharram program, night 3" value="' . h($on ? $j['en'] : '') . '"></label>'
        . '<label class="wide">' . t('Title in Dari', 'عنوان به دری') . '<input name="fa" maxlength="90" dir="rtl" placeholder="برنامه محرم، شب سوم" value="' . h($on ? $j['fa'] : '') . '"></label>'
        . '<label class="wide">' . t('Link to the live (optional)', 'لینک پخش زنده (اختیاری)') . '<input name="link" maxlength="300" dir="ltr" inputmode="url" placeholder="https://"><small class="pp-mut">' . t('Leave empty to send people to the Maktab’s Instagram or YouTube. If you paste a YouTube video link, the video also plays on the home page.', 'اگر خالی بماند، مردم به اینستاگرام یا یوتیوب مکتب فرستاده می‌شوند. اگر لینک ویدیوی یوتیوب بگذارید، ویدیو در صفحه اول هم پخش می‌شود.') . '</small></label>'
        . '<button class="btn b1">' . ($on ? t('Save', 'ذخیره') : t('Show the live banner', 'نمایش بنر پخش زنده')) . '</button></form></div>';
    page(t('Live on the website', 'پخش زنده در وب‌سایت'), $b, 'onair');
}

/* ---------- admin: Maktab ONE payments (ticked off by hand after checking the bank) and receipts ---------- */
if ($p === 'pays' || $p === 'receipt') require __DIR__ . '/paysview.php';

/* ---------- admin: membership requests and members ---------- */
if ($p === 'members') {
    $u = need('admin');
    $pdo = db();
    if (isset($_GET['wa']) && hash_equals((string)$_SESSION['csrf'], (string)($_GET['t'] ?? ''))) {   // open WhatsApp with the welcome message, and remember it was sent
        $m = one("SELECT * FROM members WHERE id=? AND status='ok' AND kind<>'classes'", [(int)$_GET['wa']]);
        $n = $m ? preg_replace('/\D/', '', (string)$m['mobile']) : ''; if (str_starts_with((string)$n, '0')) $n = '61' . substr($n, 1);
        if (!$m || strlen($n) < 10) { flash(t('This member has no mobile number that works on WhatsApp.', 'این عضو شماره‌ای ندارد که در واتساپ کار کند.'), 'bad'); go(url('members')); }
        if (!preg_match('/^[a-f0-9]{24}$/', (string)$m['tok'])) $m['tok'] = bill_tok($pdo, $m);
        q('UPDATE members SET welcomed=? WHERE id=?', [date('c'), $m['id']]); logit('Sent a welcome on WhatsApp', $m['name']);
        go('https://wa.me/' . $n . '?text=' . rawurlencode(bill_welcome($pdo, $m, false)[1]));
    }
    if ($POST && post('do') === 'welall') {   // email the welcome to every approved member who has an email and has not had a welcome yet
        $n = 0; $fail = 0;
        foreach (all("SELECT * FROM members WHERE kind<>'classes' AND status='ok' AND welcomed='' AND email<>'' ORDER BY id LIMIT 60") as $m) {
            if (!preg_match('/^[a-f0-9]{24}$/', (string)$m['tok'])) $m['tok'] = bill_tok($pdo, $m);
            [$sub, $txt, $html] = bill_welcome($pdo, $m, false);
            if (bill_mail((string)$m['email'], $sub, $txt, $html)) { q('UPDATE members SET welcomed=? WHERE id=?', [date('c'), $m['id']]); $n++; } else $fail++;
        }
        $left = (int)val("SELECT COUNT(*) FROM members WHERE kind<>'classes' AND status='ok' AND welcomed=''");
        logit('Emailed the welcome to all waiting members', (string)$n);
        flash($n . ' ' . t('welcome emails were sent.', 'ایمیل خوش‌آمدید فرستاده شد.') . ($fail ? ' ' . $fail . ' ' . t('could not be sent. Please try those again.', 'فرستاده نشد. لطفاً دوباره کوشش کنید.') : '') . ($left ? ' ' . $left . ' ' . t('members are still waiting. Those with no email need “Send welcome on WhatsApp” on their card.', 'عضو هنوز منتظر است. کسانی که ایمیل ندارند باید از «فرستادن خوش‌آمدید در واتساپ» روی کارت شان استفاده شود.') : ''), $fail ? 'bad' : 'ok');
        go(url('members', $left ? ['f' => 'nowel'] : []));
    }
    if ($POST && in_array(post('do'), ['ok', 'del', 'wel'], true)) {
        $m = one("SELECT * FROM members WHERE id=? AND kind<>'classes'", [(int)post('id')]);
        if ($m && ((post('do') === 'ok' && $m['status'] !== 'ok') || (post('do') === 'wel' && $m['status'] === 'ok'))) {
            if (!preg_match('/^[a-f0-9]{24}$/', (string)$m['tok'])) $m['tok'] = bill_tok($pdo, $m);
            if ($m['status'] !== 'ok') { q("UPDATE members SET status='ok', seen=1 WHERE id=?", [$m['id']]); logit('Approved a member', $m['name']); }
            [$sub, $txt, $html] = bill_welcome($pdo, $m, false);   // the welcome is always in English (the Maktab asked for this)
            $sent = bill_mail((string)$m['email'], $sub, $txt, $html);
            if ($sent) { q('UPDATE members SET welcomed=? WHERE id=?', [date('c'), $m['id']]); logit('Emailed a welcome', $m['name']); }
            flash($sent ? (post('do') === 'ok' ? t('Approved. The welcome email was sent to the member.', 'تأیید شد. ایمیل خوش‌آمدید به عضو فرستاده شد.') : t('The welcome email was sent.', 'ایمیل خوش‌آمدید فرستاده شد.')) : t('Approved. This member gave no email, so please tap “Send welcome on WhatsApp” on their card.', 'تأیید شد. این عضو ایمیل نداده است، لطفاً روی کارت او «فرستادن خوش‌آمدید در واتساپ» را بزنید.'), 'ok');
        } elseif ($m && post('do') === 'del') {
            q('DELETE FROM pays WHERE member_id=?', [$m['id']]); q('DELETE FROM invoices WHERE member_id=?', [$m['id']]); q('DELETE FROM payer_alias WHERE member_id=?', [$m['id']]); q('DELETE FROM member_notes WHERE member_id=?', [$m['id']]); q('DELETE FROM members WHERE id=?', [$m['id']]); logit($m['status'] === 'ok' ? 'Removed a member' : 'Declined a membership request', $m['name']);
            flash($m['status'] === 'ok' ? t('The member was removed.', 'عضو حذف شد.') : t('The request was declined and its details were deleted.', 'درخواست رد شد و معلومات آن حذف گردید.'));
        }
        go(url('members'));
    }
    $find = mb_substr(trim((string)($_GET['q'] ?? '')), 0, 60);
    $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $find) . '%';
    $nowel = (int)val("SELECT COUNT(*) FROM members WHERE kind<>'classes' AND status='ok' AND welcomed=''"); $onlyNW = ($_GET['f'] ?? '') === 'nowel'; $nowelE = (int)val("SELECT COUNT(*) FROM members WHERE kind<>'classes' AND status='ok' AND welcomed='' AND email<>''");
    $rows = $onlyNW ? all("SELECT * FROM members WHERE kind<>'classes' AND status='ok' AND welcomed='' ORDER BY id DESC") : ($find !== '' ? all("SELECT * FROM members WHERE kind<>'classes' AND (name LIKE ? ESCAPE '\\' OR mobile LIKE ? ESCAPE '\\' OR suburb LIKE ? ESCAPE '\\' OR email LIKE ? ESCAPE '\\') ORDER BY id DESC", [$like, $like, $like, $like]) : all("SELECT * FROM members WHERE kind<>'classes' ORDER BY id DESC"));
    $tot = (int)val("SELECT COUNT(*) FROM members WHERE kind<>'classes' AND status='ok'"); $fam = (int)val("SELECT COUNT(*) FROM members WHERE status='ok' AND kind='family'"); $vols = (int)val("SELECT COUNT(*) FROM members WHERE kind<>'classes' AND status='ok' AND vol=1"); $wait = (int)val("SELECT COUNT(*) FROM members WHERE kind<>'classes' AND status='new'");
    $VIA = ['wa' => 'WhatsApp', 'sms' => t('SMS', 'پیامک'), 'email' => t('Email', 'ایمیل')];
    $card = function (array $r) use ($VIA): string {
        $kids = array_filter((array)json_decode((string)$r['kids'], true), 'is_array');
        $kl = implode(lang() === 'fa' ? '، ' : ', ', array_map(fn($k) => h((string)($k[0] ?? '')) . ((int)($k[1] ?? 0) ? ' (' . (int)$k[1] . ')' : ''), $kids));
        $tel = preg_replace('/[^0-9+]/', '', (string)$r['mobile']); $new = $r['status'] !== 'ok';
        $form = fn(string $do, string $btn, string $cls) => '<form method="post" action="' . url('members') . '" style="display:inline-block;margin:0 8px 0 0">' . csrf() . '<input type="hidden" name="do" value="' . $do . '"><input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn ' . $cls . '">' . $btn . '</button></form>';
        return '<div class="pp-card"><h2 class="pp-mbh"><span>' . h($r['name']) . '</span> <span class="pp-chip aL" dir="ltr">' . mref((int)$r['id']) . '</span> ' . ($new ? '<span class="pp-chip aA">' . t('Waiting for approval', 'در انتظار تأیید') . '</span> ' : '<span class="pp-chip aP">' . t('Member', 'عضو') . '</span> ' . ((string)$r['welcomed'] !== '' ? '<span class="pp-chip aP">' . t('Welcome sent', 'خوش‌آمدید فرستاده شد') . '</span> ' : '<span class="pp-chip aA">' . t('Welcome not sent', 'خوش‌آمدید فرستاده نشده') . '</span> ')) . '<span class="pp-chip aP">' . ($r['kind'] === 'family' ? t('Family', 'خانواده') : t('Single', 'انفرادی')) . '</span>' . ($r['vol'] ? ' <span class="pp-chip aL">' . t('Volunteer', 'داوطلب') . '</span>' : '') . '</h2>'
            . '<p><a class="pp-link" dir="ltr" href="tel:' . h($tel) . '">' . h($r['mobile']) . '</a>' . ($r['email'] !== '' ? ' · <a class="pp-link" dir="ltr" href="mailto:' . h($r['email']) . '">' . h($r['email']) . '</a>' : '') . ' · ' . h(trim(($r['address'] ?? '') . ', ' . $r['suburb'], ', ')) . '</p>'
            . ($kl !== '' ? '<p>' . t('Children:', 'فرزندان:') . ' ' . $kl . '</p>' : '')
            . '<p class="pp-mut sm">' . t('Prefers', 'ترجیح می‌دهد') . ' ' . ($VIA[$r['via']] ?? 'WhatsApp') . ' · ' . ($r['plang'] === 'fa' ? t('Dari', 'دری') : t('English', 'انگلیسی')) . ' · ' . ($new ? t('Sent', 'فرستاده شد') : t('Joined', 'تاریخ عضویت')) . ' ' . h(nice_date((string)$r['created'])) . '</p>'
            . ($new ? '<div style="margin-top:12px">' . $form('ok', t('Approve', 'تأیید'), 'b1') . '<details class="pp-more" style="display:inline-block;vertical-align:middle"><summary class="pp-link">' . t('Decline', 'رد کردن') . '</summary><div style="margin-top:10px"><p class="pp-mut sm">' . t('This deletes the request. It cannot be undone.', 'این کار درخواست را حذف می‌کند و برگشت ندارد.') . '</p>' . $form('del', t('Yes, decline', 'بله، رد شود'), 'b2') . '</div></details></div>'
                    : '<div class="pp-payb"><a class="btn ' . ((string)$r['welcomed'] === '' ? 'b1' : 'b2') . '" target="_blank" rel="noopener" href="' . url('members', ['wa' => (int)$r['id'], 't' => $_SESSION['csrf']]) . '">' . t('Send welcome on WhatsApp', 'فرستادن خوش‌آمدید در واتساپ') . '</a>' . ((string)$r['email'] !== '' ? $form('wel', (string)$r['welcomed'] === '' ? t('Email welcome', 'ایمیل خوش‌آمدید') : t('Email welcome again', 'ایمیل دوباره خوش‌آمدید'), 'b2') : '') . '</div><details class="pp-more"><summary class="pp-link">' . t('Remove this member', 'حذف این عضو') . '</summary><div style="margin-top:10px"><p class="pp-mut sm">' . t('This cannot be undone.', 'این کار برگشت ندارد.') . '</p>' . $form('del', t('Yes, remove', 'بله، حذف شود'), 'b2') . '</div></details>') . '</div>';
    };
    $b = '<div class="pp-head"><h1>' . t('Members', 'اعضا') . '</h1><p class="pp-mut">' . t('People who filled in the "Become a member" form on the website. Each request waits here until an admin approves it. Only admins can see this list.', 'کسانی که فورم «عضو مکتب شوید» را در وب‌سایت پر کرده‌اند. هر درخواست تا تأیید مدیر اینجا منتظر می‌ماند. تنها مدیران این لست را می‌بینند.') . '</p></div>';
    $b .= '<div class="pp-card"><p><b>' . $wait . '</b> ' . t('waiting for approval', 'در انتظار تأیید') . ' · <b>' . $tot . '</b> ' . t('members', 'عضو') . ' · <b>' . $fam . '</b> ' . t('families', 'خانواده') . ' · <b>' . $vols . '</b> ' . t('want to volunteer', 'داوطلب') . '</p>' . ($nowel ? '<p><a class="pp-chip ' . ($onlyNW ? 'aP' : 'aA') . '" style="text-decoration:none" href="' . url('members', $onlyNW ? [] : ['f' => 'nowel']) . '">' . $nowel . ' ' . t('approved members have not had a welcome yet', 'عضو تأیید شده هنوز خوش‌آمدید نگرفته‌اند') . ($onlyNW ? ' ×' : '') . '</a></p>' . ($nowelE ? '<form method="post" action="' . url('members') . '" class="pp-welall">' . csrf() . '<input type="hidden" name="do" value="welall"><button class="btn b1" data-sure="' . t('Send the welcome email to', 'ایمیل خوش‌آمدید فرستاده شود به') . ' ' . $nowelE . ' ' . t('members now?', 'عضو؟') . '">' . ico('check') . ' ' . t('Email the welcome to all', 'فرستادن ایمیل خوش‌آمدید به همه') . ' (' . $nowelE . ')</button><span class="pp-mut sm">' . ($nowel - $nowelE ? ($nowel - $nowelE) . ' ' . t('have no email. Send theirs on WhatsApp from their card.', 'ایمیل ندارند. از کارت شان در واتساپ بفرستید.') : t('In English. Each member gets their own number, plan and invoice link.', 'به انگلیسی. هر عضو شماره، پلان و لینک بل خودش را می‌گیرد.')) . '</span></form>' : '') : '')
        . '<form method="get" action="./" class="pp-find"><input type="hidden" name="p" value="members"><input name="q" type="search" maxlength="60" value="' . h($find) . '" placeholder="' . t('Search by name, mobile, suburb or email', 'جستجو با نام، موبایل، منطقه یا ایمیل') . '"><button class="btn b2">' . t('Search', 'جستجو') . '</button></form></div>';
    if (!$rows) $b .= '<div class="pp-card"><p class="pp-mut">' . ($find !== '' ? t('Nobody matches that search.', 'کسی با این جستجو پیدا نشد.') : t('No requests yet. New ones appear here as soon as someone sends the form.', 'هنوز درخواستی نیست. درخواست‌های نو به محض فرستادن فورم اینجا دیده می‌شوند.')) . '</p></div>';
    $nw = array_filter($rows, fn($r) => $r['status'] !== 'ok'); $okr = array_filter($rows, fn($r) => $r['status'] === 'ok');
    if ($nw) $b .= '<h2 class="pp-sub" style="margin:22px 0 10px">' . t('Waiting for approval', 'در انتظار تأیید') . '</h2>' . implode('', array_map($card, $nw));
    if ($okr) $b .= '<h2 class="pp-sub" style="margin:22px 0 10px">' . t('Approved members', 'اعضای تأیید شده') . '</h2>' . implode('', array_map($card, $okr));
    page(t('Members', 'اعضا'), $b, 'members');
}

/* ---------- admin: how many people visit the website ---------- */
if ($p === 'visitors') {
    need('admin');
    $today = date('Y-m-d'); $d7 = date('Y-m-d', strtotime('-6 days')); $d30 = date('Y-m-d', strtotime('-29 days'));
    $num = fn($v) => lang() === 'fa' ? fa_num(number_format((int)$v)) : number_format((int)$v);
    $sum = fn(string $from) => one('SELECT COALESCE(SUM(visitors),0) v, COALESCE(SUM(views),0) w, COALESCE(SUM(phone),0) ph, COALESCE(SUM(desk),0) dk, COALESCE(SUM(en),0) en, COALESCE(SUM(fa),0) fa FROM visit_day WHERE day>=?', [$from]);
    $T = $sum($today); $W = $sum($d7); $M = $sum($d30);
    $first = (string)val('SELECT MIN(day) FROM visit_day');
    $b = '<div class="pp-head"><h1>' . t('Website visitors', 'بازدیدکنندگان وب‌سایت') . '</h1><p class="pp-mut">' . t('How many people open the public website. Counted without cookies, and no names or addresses are kept. The same person on a phone and on a computer counts as two.', 'چند نفر وب‌سایت عمومی را باز می‌کنند. بدون کوکی شمارش می‌شود و هیچ نام یا آدرسی نگهداری نمی‌شود. یک نفر با مبایل و کمپیوتر دو بار حساب می‌شود.') . '</p></div>';
    if (!$first) { page(t('Website visitors', 'بازدیدکنندگان وب‌سایت'), $b . '<div class="pp-card"><p class="pp-mut">' . t('No visits counted yet. The numbers appear here as soon as people open the website.', 'هنوز بازدیدی شمارش نشده است. به محض باز شدن وب‌سایت، شماره‌ها اینجا دیده می‌شوند.') . '</p></div>', 'visitors'); }
    $b .= '<div class="pp-vk">';
    foreach ([[t('Today', 'امروز'), $T], [t('Last 7 days', '۷ روز گذشته'), $W], [t('Last 30 days', '۳۰ روز گذشته'), $M]] as [$lab, $x])
        $b .= '<div class="pp-card"><h3>' . $lab . '</h3><b class="pp-big">' . $num($x['v']) . '</b><p class="pp-mut sm">' . t('visitors', 'بازدیدکننده') . ' · ' . $num($x['w']) . ' ' . t('pages opened', 'صفحه باز شده') . '</p></div>';
    $b .= '</div>';
    // one bar for each of the last 30 days
    $by = []; foreach (all('SELECT day, visitors, views FROM visit_day WHERE day>=?', [$d30]) as $r) $by[$r['day']] = $r;
    $max = max(1, ...array_values(array_map(fn($r) => (int)$r['visitors'], $by ?: [['visitors' => 1]])));
    $bars = ''; $rows = '';
    for ($i = 29; $i >= 0; $i--) {
        $d = date('Y-m-d', strtotime("-$i days")); $v = (int)($by[$d]['visitors'] ?? 0); $w = (int)($by[$d]['views'] ?? 0);
        $tip = nice_date($d) . ': ' . $num($v) . ' ' . t('visitors', 'بازدیدکننده') . ', ' . $num($w) . ' ' . t('pages opened', 'صفحه باز شده');
        $bars .= '<div class="pp-vc" title="' . h($tip) . '"><i style="height:' . ($v ? max(2, round($v / $max * 100, 1)) : 0) . '%"></i></div>';
        $rows = '<tr><td>' . h(nice_date($d)) . '</td><td>' . $num($v) . '</td><td>' . $num($w) . '</td></tr>' . $rows;
    }
    $b .= '<div class="pp-card"><h2>' . t('Visitors each day, last 30 days', 'بازدیدکنندگان هر روز، ۳۰ روز گذشته') . '</h2><div class="pp-vch"><div class="pp-vy"><span>' . $num($max) . '</span><span>' . $num(0) . '</span></div><div class="pp-vb">' . $bars . '</div></div>'
        . '<div class="pp-vx"><span>' . h(nice_date($d30)) . '</span><span>' . t('Today', 'امروز') . '</span></div>'
        . '<details class="pp-more"><summary class="pp-link">' . t('Show the numbers as a table', 'نمایش شماره‌ها در جدول') . '</summary><div class="pp-tw"><table class="pp-table"><tr><th>' . t('Day', 'روز') . '</th><th>' . t('Visitors', 'بازدیدکننده') . '</th><th>' . t('Pages opened', 'صفحه باز شده') . '</th></tr>' . $rows . '</table></div></details></div>';
    $list = function (array $items) use ($num): string {  // name, number: a bar for each, longest first
        $mx = max(1, ...array_values(array_map(fn($x) => (int)$x[1], $items ?: [['', 1]]))); $tot = max(1, array_sum(array_map(fn($x) => (int)$x[1], $items))); $o = '';
        foreach ($items as [$name, $n]) $o .= '<div class="pp-vr"><span>' . h($name) . '</span><b>' . $num($n) . ' <small>' . $num(round($n / $tot * 100)) . '%</small></b><i><em style="width:' . round($n / $mx * 100, 1) . '%"></em></i></div>';
        return $o ?: '<p class="pp-mut">-</p>';
    };
    $PN = ['' => t('Home', 'خانه'), 'about' => t('About', 'درباره ما'), 'registration' => t('Quran classes', 'کلاس‌های قرآن'), 'prayer-times' => t('Prayer times', 'اوقات نماز'), 'calendar' => t('Calendar', 'تقویم'), 'donations' => t('Donations', 'کمک مالی'), 'volunteer' => t('Volunteer', 'داوطلبی'), 'questions' => t('Questions', 'پرسش‌ها'), 'contact' => t('Contact', 'تماس'), 'masoomeen' => t('14 Masoomeen', 'چهارده معصوم'), 'membership' => t('Become a member', 'عضویت')];
    $pg = [];
    foreach (all('SELECT path, SUM(n) n FROM visit_page WHERE day>=? GROUP BY path', [$d30]) as $r) { $slug = trim((string)substr((string)$r['path'], 4), '/'); $pg[$slug] = ($pg[$slug] ?? 0) + (int)$r['n']; }
    arsort($pg); $pg = array_slice($pg, 0, 10, true);
    $SN = ['direct' => t('Typed the address or a saved link', 'نوشتن آدرس یا لینک ذخیره‌شده'), 'google' => 'Google', 'instagram' => 'Instagram', 'facebook' => 'Facebook', 'youtube' => 'YouTube', 'whatsapp' => 'WhatsApp', 'bing' => 'Bing', 'other' => t('Other websites', 'وب‌سایت‌های دیگر')];
    $sr = array_map(fn($r) => [$SN[$r['src']] ?? $r['src'], (int)$r['n']], all('SELECT src, SUM(n) n FROM visit_src WHERE day>=? GROUP BY src ORDER BY n DESC', [$d30]));
    $b .= '<div class="pp-cols"><div class="pp-card"><h3>' . t('Most opened pages', 'پربازدیدترین صفحه‌ها') . '</h3>' . $list(array_map(fn($k, $v) => [$PN[$k] ?? $k, $v], array_keys($pg), $pg)) . '</div>'
        . '<div class="pp-card"><h3>' . t('Where visitors come from', 'بازدیدکنندگان از کجا می‌آیند') . '</h3>' . $list($sr) . '<p class="pp-mut sm" style="margin-top:10px">' . t('Links opened inside the WhatsApp or Instagram app often show as a typed address.', 'لینک‌هایی که در اپ واتساپ یا اینستاگرام باز می‌شوند اغلب به شکل آدرس نوشته‌شده دیده می‌شوند.') . '</p></div>'
        . '<div class="pp-card"><h3>' . t('Phone or computer', 'مبایل یا کمپیوتر') . '</h3>' . $list([[t('Phone or tablet', 'مبایل یا تبلت'), (int)$M['ph']], [t('Computer', 'کمپیوتر'), (int)$M['dk']]]) . '</div>'
        . '<div class="pp-card"><h3>' . t('Language', 'زبان') . '</h3>' . $list([[t('English', 'انگلیسی'), (int)$M['en']], [t('Dari', 'دری'), (int)$M['fa']]]) . '</div></div>'
        . '<p class="pp-mut sm" style="margin-top:14px">' . t('The four boxes above cover the last 30 days. Counting started on', 'چهار خانه بالا ۳۰ روز گذشته را نشان می‌دهند. شمارش آغاز شد در') . ' ' . h(nice_date($first)) . '. ' . t('Search robots are left out as far as possible. Your own visits are counted too.', 'ربات‌های جستجو تا حد ممکن حساب نمی‌شوند. بازدیدهای خود شما هم شمارش می‌شود.') . '</p>';
    page(t('Website visitors', 'بازدیدکنندگان وب‌سایت'), $b, 'visitors');
}

/* ---------- admin: programs and events shown on the website ---------- */
if ($p === 'events') {
    need('admin');
    $PLACE = '20 Kylie Crescent, Ingle Farm';
    if ($POST) {
        $id = (int)post('id');
        if (post('do') === 'del') { $e = one('SELECT id, t_en FROM events WHERE id=?', [$id]); if ($e) { q('DELETE FROM events WHERE id=?', [$id]); logit('Removed a program', $e['t_en']); flash(t('The program was removed from the website.', 'برنامه از وب‌سایت حذف شد.')); } go(url('events')); }
        $en = post('t_en', 90); $fa = post('t_fa', 90); $day = post('day', 10); $st = post('start', 5); $fi = post('finish', 5);
        $ben = mb_substr(trim(str_replace("\r", '', (string)($_POST['b_en'] ?? ''))), 0, 600); $bfa = mb_substr(trim(str_replace("\r", '', (string)($_POST['b_fa'] ?? ''))), 0, 600); $place = post('place', 100);
        $back = url('events', $id ? ['id' => $id] : []);
        $tm = fn(string $x) => $x === '' || preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $x);
        if ($en === '' && $fa === '') { flash(t('Please type a title for the program.', 'لطفاً عنوان برنامه را بنویسید.'), 'bad'); go($back); }
        $dt = DateTime::createFromFormat('!Y-m-d', $day);
        if (!$dt || $dt->format('Y-m-d') !== $day) { flash(t('Please choose the date.', 'لطفاً تاریخ را انتخاب کنید.'), 'bad'); go($back); }
        if (!$id && $day < date('Y-m-d')) { flash(t('That date has already passed.', 'این تاریخ گذشته است.'), 'bad'); go($back); }
        if (!$tm($st) || !$tm($fi)) { flash(t('Please check the times.', 'لطفاً ساعت‌ها را بررسی کنید.'), 'bad'); go($back); }
        if ($st === '') $fi = '';
        $v = [$en !== '' ? $en : $fa, $fa !== '' ? $fa : $en, $ben !== '' ? $ben : $bfa, $bfa !== '' ? $bfa : $ben, $day, $st, $fi, $place];
        if ($id && one('SELECT id FROM events WHERE id=?', [$id])) { q('UPDATE events SET t_en=?, t_fa=?, b_en=?, b_fa=?, day=?, start=?, finish=?, place=? WHERE id=?', [...$v, $id]); logit('Changed a program', $v[0]); flash(t('Saved.', 'ذخیره شد.')); }
        else { q('INSERT INTO events(t_en, t_fa, b_en, b_fa, day, start, finish, place, by_id, created) VALUES(?,?,?,?,?,?,?,?,?,?)', [...$v, (int)($_SESSION['uid'] ?? 0), date('c')]); logit('Added a program', $v[0] . ', ' . $day); flash(t('The program is now on the website.', 'برنامه حالا در وب‌سایت است.')); }
        go(url('events'));
    }
    $ed = isset($_GET['id']) ? one('SELECT * FROM events WHERE id=?', [(int)$_GET['id']]) : null;
    $g = fn(string $k, string $def = '') => h($ed[$k] ?? $def);
    $b = '<div class="pp-head"><h1>' . t('Programs on the website', 'برنامه‌ها در وب‌سایت') . '</h1><p class="pp-mut">' . t('Add the Maktab’s programs here. They show on the home page and on the Programs page of the website, and disappear from the home page by themselves after the day has passed.', 'برنامه‌های مکتب را اینجا اضافه کنید. آن‌ها در صفحه اول و صفحه برنامه‌های وب‌سایت دیده می‌شوند و بعد از گذشتن روز، خودشان از صفحه اول برداشته می‌شوند.') . '</p></div>';
    $b .= '<div class="pp-card"><h2>' . ($ed ? t('Change the program', 'تغییر برنامه') : t('Add a program', 'افزودن برنامه')) . '</h2><form method="post" class="pp-row" action="' . url('events') . '">' . csrf() . '<input type="hidden" name="id" value="' . (int)($ed['id'] ?? 0) . '">'
        . '<label class="wide">' . t('Title in English', 'عنوان به انگلیسی') . '<input name="t_en" maxlength="90" placeholder="Birth of Imam Ali (AS) celebration" value="' . $g('t_en') . '"></label>'
        . '<label class="wide">' . t('Title in Dari', 'عنوان به دری') . '<input name="t_fa" maxlength="90" dir="rtl" placeholder="جشن میلاد امام علی (ع)" value="' . $g('t_fa') . '"></label>'
        . '<label>' . t('Date', 'تاریخ') . '<input type="date" name="day" required value="' . $g('day') . '"></label>'
        . '<label>' . t('Starts at', 'ساعت شروع') . '<input type="time" name="start" value="' . $g('start') . '"></label>'
        . '<label>' . t('Ends at (optional)', 'ساعت ختم (اختیاری)') . '<input type="time" name="finish" value="' . $g('finish') . '"></label>'
        . '<label class="wide">' . t('Place', 'مکان') . '<input name="place" maxlength="100" value="' . ($ed ? $g('place') : h($PLACE)) . '"></label>'
        . '<label class="wide">' . t('Details in English (optional)', 'جزئیات به انگلیسی (اختیاری)') . '<textarea name="b_en" maxlength="600" rows="3" placeholder="Recitation, a short talk and dinner. Everyone is welcome.">' . $g('b_en') . '</textarea></label>'
        . '<label class="wide">' . t('Details in Dari (optional)', 'جزئیات به دری (اختیاری)') . '<textarea name="b_fa" maxlength="600" rows="3" dir="rtl">' . $g('b_fa') . '</textarea><small class="pp-mut">' . t('If you fill in only one language, the same text is shown in both.', 'اگر تنها یک زبان را پر کنید، همان متن در هر دو زبان نشان داده می‌شود.') . '</small></label>'
        . '<button class="btn b1">' . ($ed ? t('Save', 'ذخیره') : t('Put it on the website', 'گذاشتن در وب‌سایت')) . '</button>' . ($ed ? ' <a class="btn b2" href="' . url('events') . '">' . t('Cancel', 'لغو') . '</a>' : '') . '</form></div>';
    $row = function (array $e): string {
        $tt = $e['start'] !== '' ? ' · ' . h(date('g:i a', strtotime($e['start']))) . ($e['finish'] !== '' ? ' - ' . h(date('g:i a', strtotime($e['finish']))) : '') : '';
        return '<div class="pp-card"><h2>' . h(lang() === 'fa' ? $e['t_fa'] : $e['t_en']) . '</h2><p>' . h(nice_date($e['day'])) . $tt . ($e['place'] !== '' ? ' · ' . h($e['place']) : '') . '</p>'
            . '<p style="margin-top:10px"><a class="btn b2" href="' . url('events', ['id' => $e['id']]) . '">' . t('Change', 'تغییر') . '</a> <details class="pp-more" style="display:inline-block;vertical-align:middle;margin-inline-start:10px"><summary class="pp-link">' . t('Remove', 'حذف') . '</summary><form method="post" action="' . url('events') . '" style="margin-top:10px">' . csrf() . '<input type="hidden" name="do" value="del"><input type="hidden" name="id" value="' . (int)$e['id'] . '"><button class="btn b2">' . t('Yes, remove', 'بله، حذف شود') . '</button></form></details></p></div>';
    };
    $nx = all('SELECT * FROM events WHERE day>=? ORDER BY day, start', [date('Y-m-d')]); $ps = all('SELECT * FROM events WHERE day<? ORDER BY day DESC LIMIT 20', [date('Y-m-d')]);
    $b .= '<h2 class="pp-sub" style="margin:22px 0 10px">' . t('Coming up', 'برنامه‌های پیش رو') . '</h2>' . ($nx ? implode('', array_map($row, $nx)) : '<div class="pp-card"><p class="pp-mut">' . t('No programs yet. The website hides the section until you add one.', 'هنوز برنامه‌ای نیست. تا وقتی برنامه‌ای اضافه نکنید، وب‌سایت این بخش را نشان نمی‌دهد.') . '</p></div>');
    if ($ps) $b .= '<details class="pp-more" style="margin-top:18px"><summary class="pp-link">' . t('Past programs', 'برنامه‌های گذشته') . ' (' . count($ps) . ')</summary>' . implode('', array_map($row, $ps)) . '</details>';
    page(t('Programs on the website', 'برنامه‌ها در وب‌سایت'), $b, 'events');
}

/* ---------- staff: notices for students ---------- */
if ($p === 'notices') {
    need('admin', 'teacher', 'coordinator');
    $wide = $role !== 'teacher'; $canpost = $role !== 'coordinator';  // coordinators look after attendance; they read notices but do not post them
    $cls = array_column($wide ? all('SELECT id,name FROM classes ORDER BY name') : all('SELECT id,name FROM classes WHERE teacher_id=? ORDER BY name', [$u['id']]), 'name', 'id');
    if ($POST) {
        $do = post('do');
        if (!$canpost) { flash(t('Coordinators can read notices. Posting is for teachers and the admin.', 'هماهنگ‌کننده می‌تواند اعلان‌ها را بخواند. گذاشتن اعلان برای استادان و مدیر است.'), 'bad'); go(url('notices')); }
        if ($do === 'add') {
            $title = post('title', 120); $tfa = post('title_fa', 120); $cid = (int)post('class_id') ?: null;
            if ($cid && !isset($cls[$cid])) $cid = null;
            if ($title === '') flash(t('Please type a title.', 'لطفاً عنوان بنویسید.'), 'bad');
            elseif (!$cid && !$wide) flash(t('Please choose one of your classes.', 'لطفاً یکی از صنف‌های خود را انتخاب کنید.'), 'bad');
            else { q('INSERT INTO notices(class_id,title,body,title_fa,body_fa,by_id,created) VALUES(?,?,?,?,?,?,?)', [$cid, $title, post('body', 1000), $tfa, post('body_fa', 1000), $u['id'], date('c')]); $to = array_column($cid ? all('SELECT DISTINCT parent_id FROM students WHERE class_id=? AND active=1 AND parent_id IS NOT NULL', [$cid]) : all("SELECT id AS parent_id FROM users WHERE active=1 AND role IN ('student','family')"), 'parent_id'); notify($to, 'bell', 'Notice: ' . $title, 'اعلان: ' . ($tfa !== '' ? $tfa : $title), './'); notify(array_merge(admin_ids(), $cid ? [] : array_column(all("SELECT id FROM users WHERE active=1 AND role IN ('teacher','coordinator')"), 'id')), 'bell', $u['name'] . ' posted a notice: ' . $title, $u['name'] . ' اعلان گذاشت: ' . $title, url('notices')); flash(t('The notice is now on the students\' home page.', 'اعلان حالا در صفحه شاگردان است.')); }
        } elseif ($do === 'del') { $role === 'admin' ? q('DELETE FROM notices WHERE id=?', [(int)post('id')]) : q('DELETE FROM notices WHERE id=? AND by_id=?', [(int)post('id'), $u['id']]); flash(t('Removed.', 'حذف شد.')); }
        go(url('notices'));
    }
    $b = '<div class="pp-head"><h1>' . t('Notices', 'اعلان‌ها') . '</h1><p class="pp-mut">' . t('A notice appears at the top of the home page for the students you choose.', 'اعلان در بالای صفحه شاگردانی که انتخاب می‌کنید نشان داده می‌شود.') . '</p></div>' . ($canpost ? '<div class="pp-card"><h2>' . t('Post a notice', 'گذاشتن اعلان') . '</h2><form method="post" class="pp-row" action="' . url('notices') . '">' . csrf() . '<input type="hidden" name="do" value="add"><label>' . t('Title', 'عنوان') . '<input name="title" required maxlength="120"></label><label>' . t('For', 'برای') . '<select name="class_id"' . ($wide ? '' : ' required') . '>' . opts($cls, '', $wide ? t('Everyone', 'همه') : t('Choose a class', 'صنف را انتخاب کنید')) . '</select></label><label class="wide">' . t('Message', 'پیام') . '<textarea name="body" rows="3" maxlength="1000"></textarea></label><p class="pp-mut sm wide">' . t('If you can, also write it in Dari. Families who read the portal in Dari will see that version. If you leave it empty, everyone sees the text above.', 'اگر می‌توانید، آن را به دری هم بنویسید. خانواده‌هایی که پورتال را به دری می‌خوانند همان را می‌بینند. اگر خالی بگذارید، همه متن بالا را می‌بینند.') . '</p><label class="wide">' . t('Title in Dari (optional)', 'عنوان به دری (اختیاری)') . '<input name="title_fa" maxlength="120" dir="rtl" lang="fa"></label><label class="wide">' . t('Message in Dari (optional)', 'پیام به دری (اختیاری)') . '<textarea name="body_fa" rows="3" maxlength="1000" dir="rtl" lang="fa"></textarea></label><button class="btn b1">' . t('Post notice', 'گذاشتن اعلان') . '</button></form></div>' : '<div class="pp-flash">' . t('You can read the notices here. Notices are posted by teachers and the admin.', 'شما اعلان‌ها را اینجا خوانده می‌توانید. اعلان‌ها را استادان و مدیر می‌گذارند.') . '</div>');
    $rows = $wide ? all('SELECT n.*, c.name AS cname, w.name AS who FROM notices n LEFT JOIN classes c ON c.id=n.class_id LEFT JOIN users w ON w.id=n.by_id ORDER BY n.id DESC LIMIT 60') : all('SELECT n.*, c.name AS cname, w.name AS who FROM notices n LEFT JOIN classes c ON c.id=n.class_id LEFT JOIN users w ON w.id=n.by_id WHERE n.class_id IS NULL OR c.teacher_id=? ORDER BY n.id DESC LIMIT 60', [$u['id']]);
    foreach ($rows as $n) $b .= '<div class="pp-card"><div class="pp-wh"><div><h3>' . h(ntx($n, 'title')) . '</h3><p class="pp-mut sm">' . h($n['cname'] ?? t('Everyone', 'همه')) . ' · ' . h(nice_date($n['created'])) . ' · ' . h($n['who'] ?? '') . ((string)$n['title_fa'] !== '' || (string)$n['body_fa'] !== '' ? ' · ' . t('English and Dari', 'انگلیسی و دری') : '') . '</p></div>' . ($role === 'admin' || (int)$n['by_id'] === (int)$u['id'] ? '<form method="post" action="' . url('notices') . '">' . csrf() . '<input type="hidden" name="do" value="del"><input type="hidden" name="id" value="' . (int)$n['id'] . '"><button class="pp-link bad">' . t('Remove', 'حذف') . '</button></form>' : '') . '</div>' . (ntx($n, 'body') !== '' ? '<p>' . nl2br(h(ntx($n, 'body'))) . '</p>' : '') . '</div>';
    page(t('Notices', 'اعلان‌ها'), $b . ($rows ? '' : '<div class="pp-card"><p class="pp-mut">' . t('No notices yet.', 'هنوز اعلانی نیست.') . '</p></div>'), 'notices');
}

if ($p === 'chatfile') {  // a photo or voice message in a chat: only for people who may read that chat
    need();
    $m = one("SELECT * FROM chat_msgs WHERE id=? AND del=0 AND file<>''", [(int)($_GET['id'] ?? 0)]); $path = $m ? files_dir() . '/' . basename($m['file']) : '';
    if (!$m || !isset(chat_rooms($u, chat_sid($u))[$m['room']]) || !is_file($path)) { http_response_code(404); exit; }
    $size = filesize($path); $from = 0; $to = $size - 1;
    header_remove('Content-Security-Policy'); header("Content-Security-Policy: default-src 'none'"); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=86400'); header('Accept-Ranges: bytes');
    header('Content-Type: ' . ($m['ftype'] === 'img' ? 'image/jpeg' : (preg_match('~^audio/[a-z0-9]+$~', $m['ftype']) ? $m['ftype'] : 'application/octet-stream')));
    if (preg_match('/^bytes=(\d*)-(\d*)$/', (string)($_SERVER['HTTP_RANGE'] ?? ''), $r) && ($r[1] !== '' || $r[2] !== '')) {  // phones need this to play sound
        if ($r[1] === '') { $from = max(0, $size - (int)$r[2]); } else { $from = (int)$r[1]; if ($r[2] !== '') $to = min($to, (int)$r[2]); }
        if ($from > $to) { http_response_code(416); header('Content-Range: bytes */' . $size); exit; }
        http_response_code(206); header('Content-Range: bytes ' . $from . '-' . $to . '/' . $size);
    }
    header('Content-Length: ' . ($to - $from + 1));
    $fh = fopen($path, 'rb'); fseek($fh, $from); $left = $to - $from + 1;
    while ($left > 0 && !feof($fh)) { $chunk = fread($fh, min(65536, $left)); echo $chunk; $left -= strlen($chunk); }
    exit;
}

/* ---------- chat: staff room, private staff messages, class chats, and student-to-teacher messages ---------- */
if ($p === 'chat') {
    need();
    $E = chat_emb();
    if ($E) { header('X-Frame-Options: SAMEORIGIN'); header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'self'; form-action 'self'; base-uri 'none'"); }  // only our own pages may show the chat in the small window
    $uid = (int)$u['id']; $sid = chat_sid($u); $staffer = in_array($u['role'], STAFF, true);
    $rooms = chat_rooms($u, $sid);
    if (!$rooms) page(t('Chat', 'گفتگو'), '<div class="pp-card"><h2>' . t('Chat', 'گفتگو') . '</h2><p class="pp-mut">' . ($u['role'] === 'family' && !$sid ? t('Choose a child first, then open the chat.', 'اول یک فرزند را انتخاب کنید، بعد گفتگو را باز کنید.') : t('The chat is not open for your class yet.', 'گفتگو هنوز برای صنف شما باز نشده است.')) . '</p><a class="btn b2" href="' . url() . '">' . t('Back to home', 'بازگشت به خانه') . '</a></div>', 'chat');
    $rp = (string)($_GET['r'] ?? post('r', 30)); $with = (int)($_GET['u'] ?? post('u', 12));
    $room = $rp === 'staff' ? 'staff' : (preg_match('/^c(\d+)$/', $rp, $mm) ? 'class:' . $mm[1] : (preg_match('/^p(\d+)-(\d+)$/', $rp, $mm) ? 'pm:' . $mm[1] . '-' . $mm[2] : ($with ? chat_dm($uid, $with) : '')));
    if (!isset($rooms[$room])) $room = '';
    $R = $room !== '' ? $rooms[$room] : null;
    $to = fn(string $k) => url('chat', (isset($rooms[$k]) ? $rooms[$k]['q'] : []) + $E);
    $rows = function (int $after = 0, int $lim = 80) use (&$room, $uid, $sid): array {
        $ms = array_reverse(all('SELECT m.*, w.name AS who, st.name AS sname, st.parent_id AS sparent, rm.body AS rbody, rm.del AS rdel, COALESCE(rs.name, ru.name) AS rname FROM chat_msgs m LEFT JOIN users w ON w.id=m.uid LEFT JOIN students st ON st.id=m.sid LEFT JOIN chat_msgs rm ON rm.id=m.re AND rm.room=m.room LEFT JOIN students rs ON rs.id=rm.sid AND rm.sid>0 LEFT JOIN users ru ON ru.id=rm.uid WHERE m.room=? AND m.id>? ORDER BY m.id DESC LIMIT ' . $lim, [$room, $after]));
        $rx = chat_rx(array_column($ms, 'id'), $uid, $sid);
        foreach ($ms as &$m) $m['rx'] = $rx[(int)$m['id']] ?? [];
        return $ms;
    };
    $seen = function () use ($uid, &$room) { $mx = (int)val('SELECT MAX(id) FROM chat_msgs WHERE room=?', [$room]); q('INSERT INTO chat_seen(uid,room,last_id) VALUES(?,?,?) ON CONFLICT(uid,room) DO UPDATE SET last_id=excluded.last_id', [$uid, $room, $mx]); q('DELETE FROM notes WHERE uid=? AND k=?', [$uid, 'chat:' . $room]); };
    if ($POST) {
        $do = post('do'); $ajax = isset($_POST['ajax']);
        if (in_array($do, ['del', 'fine', 'rep', 'mute', 'react', 'pin'], true)) {
            $m = one('SELECT * FROM chat_msgs WHERE id=?', [(int)post('id')]); $mk = $m ? $m['room'] : ''; $MR = $rooms[$mk] ?? null;
            if ($m && $MR && !$m['del']) {
                $ms = (int)$m['sid']; $mine = $sid ? $ms === $sid : ((int)$m['uid'] === $uid && !$ms);
                if ($do === 'react' && $MR['w']) {
                    $e = (int)post('emo'); $old = val('SELECT emo FROM chat_react WHERE msg_id=? AND uid=? AND sid=?', [$m['id'], $uid, $sid]);
                    q('DELETE FROM chat_react WHERE msg_id=? AND uid=? AND sid=?', [$m['id'], $uid, $sid]);
                    if (isset(CHAT_EMO[$e]) && ($old === null || $old === false || (int)$old !== $e)) q('INSERT INTO chat_react(msg_id,uid,sid,emo) VALUES(?,?,?,?)', [$m['id'], $uid, $sid, $e]);
                    if ($ajax) { header('Content-Type: application/json'); echo '{"ok":true}'; exit; }
                }
                elseif ($do === 'pin' && $MR['mod'] && in_array($MR['kind'], ['staff', 'class'], true)) { q('INSERT OR IGNORE INTO chat_rooms(room) VALUES(?)', [$mk]); q('UPDATE chat_rooms SET pin=? WHERE room=?', [$m['id'], $mk]); flash(t('Pinned at the top of this chat.', 'در بالای این گفتگو سنجاق شد.')); }
                elseif ($do === 'del' && ($mine || $MR['mod'])) { q('UPDATE chat_msgs SET del=1, rep=0 WHERE id=?', [$m['id']]); if ($m['file'] !== '') @unlink(files_dir() . '/' . basename($m['file'])); q('DELETE FROM chat_react WHERE msg_id=?', [$m['id']]); q('UPDATE chat_rooms SET pin=0 WHERE room=? AND pin=?', [$mk, $m['id']]); if (!$mine) logit('Removed a chat message', $MR['t']); flash(t('Message removed.', 'پیام حذف شد.')); }
                elseif ($do === 'fine' && $MR['mod']) { q('UPDATE chat_msgs SET rep=0 WHERE id=?', [$m['id']]); flash(t('Marked as fine.', 'بدون مشکل علامت شد.')); }
                elseif ($do === 'mute' && $MR['mod'] && $MR['kind'] === 'class' && $ms) { q('INSERT OR IGNORE INTO chat_mute(room,sid) VALUES(?,?)', [$mk, $ms]); logit('Paused a student in a class chat', $MR['t'] . ': ' . val('SELECT name FROM students WHERE id=?', [$ms])); flash(t('This student can read but not write in this chat now.', 'این شاگرد حالا می‌تواند بخواند ولی نمی‌تواند در این گفتگو بنویسد.')); }
                elseif ($do === 'rep' && $sid && !$mine && !$m['rep']) {
                    q('UPDATE chat_msgs SET rep=? WHERE id=?', [$uid, $m['id']]);
                    $tell = admin_ids(); if ($MR['kind'] === 'class' && ($tid = (int)val('SELECT teacher_id FROM classes WHERE id=?', [$MR['cid']]))) $tell[] = $tid;
                    $cn = $MR['kind'] === 'class' ? $MR['t'] : (string)val('SELECT name FROM students WHERE id=?', [$MR['sid']]);
                    notify($tell, 'chat', 'A chat message was reported: ' . $cn, 'یک پیام گفتگو گزارش شد: ' . $cn, './?p=chat&r=' . $MR['q']['r'], 'chatrep:' . $mk);
                    flash(t('Thank you. The teacher and the Maktab office will look at it.', 'تشکر. استاد و دفتر مکتب آن را بررسی می‌کنند.'));
                }
            }
            go($to($mk));
        }
        if ($do === 'unpin') { if ($R && $R['mod']) q('UPDATE chat_rooms SET pin=0 WHERE room=?', [$room]); go($to($room)); }
        if (in_array($do, ['on', 'off', 'lock', 'unlock', 'unmute'], true)) {
            if ($R && $R['mod'] && $R['kind'] === 'class') {
                if ($do === 'unmute') q('DELETE FROM chat_mute WHERE room=? AND sid=?', [$room, (int)post('sid')]);
                else {
                    q('INSERT OR IGNORE INTO chat_rooms(room) VALUES(?)', [$room]);
                    q('UPDATE chat_rooms SET ' . ($do === 'on' || $do === 'off' ? 'live' : 'locked') . '=? WHERE room=?', [$do === 'on' || $do === 'lock' ? 1 : 0, $room]);
                    logit(['on' => 'Turned a class chat on', 'off' => 'Turned a class chat off', 'lock' => 'Class chat: only teachers write', 'unlock' => 'Class chat: students may write'][$do], $R['t']);
                }
                flash(t('Saved.', 'ذخیره شد.'));
            }
            go($to($room));
        }
        $body = trim(mb_substr((string)($_POST['body'] ?? ''), 0, $staffer ? 2000 : 1000)); $err = '';
        $hasf = $staffer && ($_FILES['file']['error'] ?? 4) !== 4; $fst = ''; $fty = '';
        $re = (int)post('re'); if ($re && !val('SELECT 1 FROM chat_msgs WHERE id=? AND room=? AND del=0', [$re, $room])) $re = 0;
        if (!$R) $err = t('Choose a chat first.', 'اول یک گفتگو را انتخاب کنید.');
        elseif (!$R['w']) $err = $R['why'] !== '' ? $R['why'] : t('You can read this chat but not write in it.', 'شما می‌توانید این گفتگو را بخوانید ولی نمی‌توانید بنویسید.');
        elseif ($body === '' && !$hasf) $err = t('Type a message first.', 'اول پیام بنویسید.');
        elseif ((int)val('SELECT COUNT(*) FROM chat_msgs WHERE uid=? AND at>?', [$uid, date('c', time() - 60)]) >= ($staffer ? 20 : 10)) $err = $staffer ? t('Slow down a little: 20 messages a minute is the limit.', 'کمی آهسته‌تر: حد آن ۲۰ پیام در دقیقه است.') : t('Slow down a little: 10 messages a minute is the limit.', 'کمی آهسته‌تر: حد آن ۱۰ پیام در دقیقه است.');
        elseif ($hasf && ([$fst, $fty, $err] = chat_save_file($_FILES['file'])) && $err !== '') { }
        else {
            q('INSERT INTO chat_msgs(room,uid,sid,body,at,re,file,ftype) VALUES(?,?,?,?,?,?,?,?)', [$room, $uid, $staffer ? 0 : $sid, $body, date('c'), $re, $fst, $fty]);
            q('DELETE FROM chat_typing WHERE room=? AND uid=? AND sid=?', [$room, $uid, $sid]);
            $short = $body !== '' ? mb_substr(preg_replace('/\s+/u', ' ', $body), 0, 80) : ($fty === 'img' ? '📷 Photo' : '🎤 Voice message'); $link = './?p=chat&' . http_build_query($R['q']);
            if ($R['kind'] === 'staff') notify(array_column(array_column(array_filter($rooms, fn($x) => $x['kind'] === 'dm'), 'q'), 'u'), 'chat', 'Staff room: ' . $u['name'] . ': ' . $short, 'اتاق کارمندان: ' . $u['name'] . ': ' . $short, $link, 'chat:staff');
            elseif ($R['kind'] === 'dm') notify($R['q']['u'], 'chat', $u['name'] . ': ' . $short, $u['name'] . ': ' . $short, './?p=chat&u=' . $uid, 'chat:' . $room);
            elseif ($R['kind'] === 'pm') {
                $st = one('SELECT * FROM students WHERE id=?', [$R['sid']]);
                if ($staffer) { if ($st) notify_student($st, 'chat', $u['name'] . ': ' . $short, $u['name'] . ': ' . $short, $link, 'chat:' . $room); }
                else notify($R['tid'], 'chat', ($st['name'] ?? '') . ': ' . $short, ($st['name'] ?? '') . ': ' . $short, $link, 'chat:' . $room);
            }
            $seen();
        }
        if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ok' => $err === '', 'err' => $err]); exit; }
        if ($err !== '') flash($err, 'bad');
        go($to($room));
    }
    if (isset($_GET['typing']) && $R) {  // "is typing" lasts a few seconds
        if ($R['w']) q('INSERT OR REPLACE INTO chat_typing(room,uid,sid,at) VALUES(?,?,?,?)', [$room, $uid, $sid, time()]);
        header('Content-Type: application/json'); echo '{}'; exit;
    }
    if (isset($_GET['after']) && $R) {  // the open chat asks quietly for anything new
        $h = ''; $last = (int)$_GET['after'];
        foreach ($rows($last) as $m) { $h .= chat_bubble($m, $u, $R, $sid); $last = (int)$m['id']; }
        if ($h !== '') $seen();
        $ids = array_column(all('SELECT id FROM chat_msgs WHERE room=? AND del=0 ORDER BY id DESC LIMIT 80', [$room]), 'id'); $rxm = chat_rx($ids, $uid, $sid); $rxh = [];
        foreach ($ids as $i) $rxh[(int)$i] = chat_rxbar((int)$i, $rxm[(int)$i] ?? [], (bool)$R['w']);
        header('Content-Type: application/json'); echo json_encode(['h' => $h, 'last' => $last, 'st' => chat_status($room, $R, $u, $sid), 'rx' => $rxh]); exit;
    }
    // the list of chats
    $in = implode(',', array_map(fn($r) => db()->quote($r), array_keys($rooms)));
    $lastm = []; foreach (all("SELECT m.* FROM chat_msgs m JOIN (SELECT room, MAX(id) mid FROM chat_msgs WHERE room IN ($in) GROUP BY room) x ON x.mid=m.id") as $m) $lastm[$m['room']] = $m;
    $order = array_keys($rooms);
    usort($order, fn($a, $b) => (array_search($rooms[$a]['kind'], ['staff', 'dm', 'class', 'pm']) <=> array_search($rooms[$b]['kind'], ['staff', 'dm', 'class', 'pm'])) ?: (in_array($rooms[$a]['kind'], ['dm', 'pm'], true) ? (($lastm[$b]['id'] ?? 0) <=> ($lastm[$a]['id'] ?? 0)) : 0) ?: strcmp($rooms[$a]['t'], $rooms[$b]['t']));
    $heads = ['dm' => '', 'class' => $staffer ? t('Class chats', 'گفتگوهای صنف') : '', 'pm' => $staffer ? t('Messages from students', 'پیام‌های شاگردان') : ''];
    $list = '<div class="pp-clist"><h2>' . t('Chats', 'گفتگوها') . '</h2>'; $pk = '';
    foreach ($order as $rk) {
        $x = $rooms[$rk]; $lm = $lastm[$rk] ?? null; $n = $x['cnt'] ? chat_unread($u, $sid, $rk) : 0;
        if ($x['kind'] !== $pk && ($heads[$x['kind']] ?? '') !== '') $list .= '<h3 class="pp-clh">' . $heads[$x['kind']] . '</h3>';
        $pk = $x['kind'];
        $list .= '<a class="pp-cl' . ($room === $rk ? ' on' : '') . '" href="' . $to($rk) . '">' . $x['av'] . '<span><b>' . h($x['t']) . '</b><small>' . ($lm && ($x['kind'] !== 'class' || $x['live']) ? h($lm['del'] ? t('Message removed', 'پیام حذف شد') : mb_substr(preg_replace('/\s+/u', ' ', $lm['body']), 0, 46)) : h($x['s'])) . '</small></span>' . ($n ? '<i class="pp-dot">' . $n . '</i>' : '') . '</a>';
    }
    $list .= '</div>';
    $btn = fn(string $do, string $label, string $cls = 'b2', string $more = '') => '<form method="post" action="' . $to($room) . '">' . csrf() . '<input type="hidden" name="do" value="' . $do . '">' . $more . '<button class="btn sm ' . $cls . '">' . $label . '</button></form>';
    if (!$R) $main = '<div class="pp-cmain pp-cnone"><i>' . ico('chat') . '</i><p>' . t('Choose a chat to start.', 'برای شروع، یک گفتگو را انتخاب کنید.') . '</p></div>';
    else {
        $ms = $rows(); $seen(); $lastid = $ms ? (int)end($ms)['id'] : 0; $cls = $R['kind'] === 'class';
        $main = '<div class="pp-cmain"><div class="pp-chd"><a class="pp-cbk" href="' . url('chat', $E) . '" aria-label="' . t('Back to all chats', 'بازگشت به همه گفتگوها') . '">‹</a>' . $R['av'] . '<span><b>' . h($R['t']) . '</b><small>' . h($R['hd']) . '</small></span></div>';
        if ($cls && $R['mod']) {
            $main .= '<div class="pp-ctl">' . ($R['live'] ? ($R['locked'] ? $btn('unlock', t('Let students write again', 'اجازه نوشتن دوباره به شاگردان')) : $btn('lock', t('Only teachers write', 'فقط استادان بنویسند'))) . $btn('off', t('Turn chat off', 'خاموش کردن گفتگو')) : '');
            foreach (all('SELECT s.id, s.name FROM chat_mute m JOIN students s ON s.id=m.sid WHERE m.room=?', [$room]) as $mu) $main .= $btn('unmute', t('Allow again', 'اجازه دوباره') . ': ' . h($mu['name']), 'b2', '<input type="hidden" name="sid" value="' . (int)$mu['id'] . '">');
            $main .= '</div>';
        }
        if ($cls && !$R['live']) $main .= '<div class="pp-cmsgs pp-coff"><p><b>' . t('This class chat is off.', 'گفتگوی این صنف خاموش است.') . '</b><br>' . t('Students cannot see it or write to their teacher yet. When you turn it on, the students of this class can chat here, and each one can also write privately to the teacher.', 'شاگردان هنوز آن را نمی‌بینند و نمی‌توانند به استاد بنویسند. وقتی روشن کنید، شاگردان این صنف می‌توانند اینجا گفتگو کنند و هر کدام می‌تواند خصوصی به استاد هم بنویسد.') . '</p>' . $btn('on', t('Turn on the chat for this class', 'روشن کردن گفتگو برای این صنف'), 'b1') . '</div></div>';
        else {
            if ($cls) $main .= '<p class="pp-crule">' . ico('lock') . '<span>' . t('Be kind and respectful, and keep it about the class. The teacher and the Maktab office can read everything.', 'مهربان و با ادب باشید و درباره صنف بنویسید. استاد و دفتر مکتب همه چیز را می‌خوانند.') . ($sid ? ' ' . t('If something is wrong, tap Report.', 'اگر چیزی نادرست است، «گزارش» را بزنید.') : '') . '</span></p>';
            $pin = (int)val('SELECT pin FROM chat_rooms WHERE room=?', [$room]); $pm = $pin ? one('SELECT * FROM chat_msgs WHERE id=? AND room=? AND del=0', [$pin, $room]) : null;
            if ($pm) $main .= '<div class="pp-cpin">' . ico('star') . '<span><b>' . t('Pinned', 'سنجاق شده') . '</b> ' . h($pm['body'] !== '' ? mb_substr(preg_replace('/\s+/u', ' ', $pm['body']), 0, 160) : t('Photo or voice message', 'عکس یا پیام صوتی')) . '</span>' . ($R['mod'] ? '<form method="post" action="' . $to($room) . '">' . csrf() . '<input type="hidden" name="do" value="unpin"><button class="pp-link sm">' . t('Unpin', 'برداشتن') . '</button></form>' : '') . '</div>';
            $main .= '<div class="pp-cmsgs" data-chat="' . h($to($room)) . '" data-last="' . $lastid . '">';
            foreach ($ms as $m) $main .= chat_bubble($m, $u, $R, $sid);
            $main .= ($ms ? '' : '<p class="pp-mut pp-cempty">' . t('No messages yet. Say salaam.', 'هنوز پیامی نیست. سلام بگویید.') . '</p>') . '</div><p class="pp-cst" aria-live="polite">' . h(chat_status($room, $R, $u, $sid)) . '</p>';
            if ($R['w']) { $hid = ''; foreach ($R['q'] as $k => $v) $hid .= '<input type="hidden" name="' . $k . '" value="' . h($v) . '">';
                $rq = (int)($_GET['re'] ?? 0); $rqm = $rq ? one('SELECT m.body, COALESCE(s.name, w.name) AS nm FROM chat_msgs m LEFT JOIN students s ON s.id=m.sid AND m.sid>0 LEFT JOIN users w ON w.id=m.uid WHERE m.id=? AND m.room=? AND m.del=0', [$rq, $room]) : null;
                $main .= '<form method="post" enctype="multipart/form-data" class="pp-csend" action="' . url('chat', $E) . '" data-rec="' . t('Recording…', 'در حال ضبط…') . '" data-stop="' . t('Stop and send', 'توقف و ارسال') . '" data-cancel="' . t('Cancel', 'لغو') . '" data-nomic="' . t('The microphone could not be used. Allow it in your browser, or attach a sound file instead.', 'میکروفون قابل استفاده نیست. در مرورگر اجازه دهید یا یک فایل صوتی پیوست کنید.') . '">' . csrf() . $hid . '<input type="hidden" name="re" value="' . ($rqm ? $rq : 0) . '"><div class="pp-crp"' . ($rqm ? '' : ' hidden') . '><span>' . ($rqm ? '<b>' . h($rqm['nm']) . '</b> ' . h(mb_substr(preg_replace('/\s+/u', ' ', $rqm['body']), 0, 90)) : '') . '</span><a href="' . h($to($room)) . '" class="pp-crx" aria-label="' . t('Cancel reply', 'لغو پاسخ') . '">×</a></div>'
                    . ($staffer ? '<div class="pp-cfn" hidden></div><label class="pp-catt" title="' . t('Send a photo or a sound file', 'فرستادن عکس یا فایل صوتی') . '">' . ico('clip') . '<input type="file" name="file" accept="image/jpeg,image/png,image/webp,audio/*"></label><button type="button" class="pp-cmic" hidden title="' . t('Record a voice message', 'ضبط پیام صوتی') . '" aria-label="' . t('Record a voice message', 'ضبط پیام صوتی') . '">🎤</button>' : '') . '<textarea name="body" rows="1" maxlength="' . ($staffer ? 2000 : 1000) . '"' . ($staffer ? '' : ' required') . ($rqm ? ' autofocus' : '') . ' placeholder="' . t('Write a message', 'پیام بنویسید') . '" aria-label="' . t('Message', 'پیام') . '"></textarea><button class="btn b1">' . t('Send', 'ارسال') . '</button></form>'; }
            else $main .= '<p class="pp-cro">' . h($R['why'] !== '' ? $R['why'] : t('You can read this chat but not write in it.', 'شما می‌توانید این گفتگو را بخوانید ولی نمی‌توانید بنویسید.')) . '</p>';
            $main .= '</div>';
        }
    }
    page(t('Chat', 'گفتگو'), '<div class="pp-chat' . ($room === '' ? '' : ' open') . '">' . $list . $main . '</div>', 'chat');
}

/* ---------- progress page with badges, the term report, and a class list of reports ---------- */
if ($p === 'progress' || $p === 'report') {
    need();
    $staffer = in_array($u['role'], STAFF, true);
    $id = $staffer ? (int)($_GET['id'] ?? post('id', 12)) : chat_sid($u);
    $s = $id ? stu_access($u, $id) : null;
    if (!$s) page(t('Progress', 'پیشرفت'), '<div class="pp-card"><p class="pp-mut">' . ($u['role'] === 'family' ? t('Choose a child first.', 'اول یک فرزند را انتخاب کنید.') : t('This student was not found.', 'این شاگرد پیدا نشد.')) . '</p><a class="btn b2" href="' . url() . '">' . t('Back to home', 'بازگشت به خانه') . '</a></div>', 'progress');
    $tm = term(); $from = $tm['start'] ?? '0000-00-00'; $to = $tm['finish'] ?? '9999-12-31'; $X = stu_stats($s, $from, $to); $B = stu_badges($X);
    $q = ($staffer ? ['id' => $id] : []) + ($tm && isset($_GET['term']) ? ['term' => $tm['id']] : []);
    $back = $staffer ? ($s['class_id'] ? url('reports', ['id' => $s['class_id']]) : url('students')) : url();
    if ($p === 'report') {
        $can = in_array($u['role'], ['admin', 'teacher'], true) && $tm;
        if ($POST && $can) { fresh(); q('INSERT INTO report_notes(student_id,term_id,body,by_id,at) VALUES(?,?,?,?,?) ON CONFLICT(student_id,term_id) DO UPDATE SET body=excluded.body, by_id=excluded.by_id, at=excluded.at', [$id, $tm['id'], post('body', 1200), $u['id'], date('c')]); logit('Wrote a report comment', $s['name']); flash(t('Comment saved.', 'نظر ذخیره شد.')); go(url('report', $q)); }
        $note = $tm ? one('SELECT n.*, w.name AS who FROM report_notes n LEFT JOIN users w ON w.id=n.by_id WHERE n.student_id=? AND n.term_id=?', [$id, $tm['id']]) : null;
        $b = '<p class="pp-noprint pp-rtools"><a class="pp-link" href="' . url('progress', $q) . '">' . t('Back to progress', 'بازگشت به پیشرفت') . '</a><button type="button" class="btn b1" data-print>' . ico('file') . ' ' . t('Print or save as PDF', 'چاپ یا ذخیره PDF') . '</button></p>' . ($staffer ? '<div class="pp-noprint">' . term_bar('report', ['id' => $id]) . '</div>' : '');
        $b .= '<div class="pp-rec pp-rep"><div class="pp-rech"><img src="/assets/logo-160.webp" alt=""><div><h1>' . t('Term report', 'گزارش ترم') . '</h1><p>Maktab Alzahra SA · ' . h($tm['name'] ?? t('All time', 'همه وقت')) . ($tm ? ' · ' . h(nice_date($tm['start'])) . ' - ' . h(nice_date($tm['finish'])) : '') . '</p></div></div>';
        $row = fn(string $k, string $v) => '<div><small>' . h($k) . '</small><b>' . $v . '</b></div>';
        $b .= '<div class="pp-card"><div class="pp-facts">' . $row(t('Student', 'شاگرد'), h($s['name'])) . $row(t('Class', 'صنف'), h($s['cname'] ?? '-')) . $row(t('Teacher', 'استاد'), h($s['teacher'] ?? '-')) . $row(t('Date', 'تاریخ'), h(nice_date(date('Y-m-d')))) . '</div></div>';
        $b .= '<div class="pp-card"><h2>' . t('Summary', 'خلاصه') . '</h2><div class="pp-rsum">' . $row(t('Attendance', 'حاضری'), $X['pct'] === null ? '-' : $X['pct'] . '%') . $row(t('Homework done', 'کار خانگی انجام‌شده'), $X['hwd'] . ' / ' . count($X['hw'])) . $row(t('Points', 'امتیاز'), (string)$X['ptot']) . $row(t('Place in class', 'مقام در صنف'), $X['rank'] ? (string)$X['rank'] : '-') . '</div><div class="pp-stats">';
        foreach (ATT as $a) $b .= '<div class="a' . $a . '"><b>' . $X['att'][$a] . '</b><span>' . h(att_name($a)) . '</span></div>';
        $b .= '</div></div>';
        if ($X['ex']) { $b .= '<div class="pp-card"><h2>' . t('Exams and results', 'امتحانات و نتایج') . '</h2><table class="pp-rtab"><tr><th>' . t('Exam', 'امتحان') . '</th><th>' . t('Date', 'تاریخ') . '</th><th>' . t('Mark', 'نمره') . '</th><th>' . t('Teacher’s note', 'یادداشت استاد') . '</th></tr>';
            foreach ($X['ex'] as $e) $b .= '<tr><td>' . h($e['title']) . '</td><td>' . h(nice_date($e['day'])) . '</td><td dir="ltr"><b>' . ($e['mark'] === null ? '-' : h(nice_mark($e['mark']))) . '</b> / ' . h(nice_mark($e['max'])) . '</td><td>' . h((string)$e['feedback']) . '</td></tr>';
            $b .= '</table></div>'; }
        $got = array_filter($B, fn($x) => $x[3]);
        if ($got) { $b .= '<div class="pp-card"><h2>' . t('Badges earned', 'نشان‌های گرفته‌شده') . '</h2><div class="pp-bdg sm">'; foreach ($got as $x) $b .= '<div class="on"><i>' . $x[0] . '</i><b>' . h($x[1]) . '</b></div>'; $b .= '</div></div>'; }
        $b .= '<div class="pp-card"><h2>' . t('Teacher’s comment', 'نظر استاد') . '</h2>' . ($note && $note['body'] !== '' ? '<p class="pp-rnote">' . nl2br(h($note['body'])) . '</p><p class="pp-mut sm">' . h($note['who'] ?? '') . ' · ' . h(nice_date(substr((string)$note['at'], 0, 10))) . '</p>' : '<p class="pp-mut pp-noprint">' . t('No comment yet.', 'هنوز نظری نیست.') . '</p><div class="pp-rlines"></div>')
            . ($can ? '<form method="post" class="pp-noprint" action="' . url('report', $q) . '">' . csrf() . '<input type="hidden" name="id" value="' . $id . '"><label>' . t('Write or change the comment (the family will see it)', 'نظر را بنویسید یا تغییر دهید (خانواده آن را می‌بیند)') . '<textarea name="body" rows="3" maxlength="1200">' . h($note['body'] ?? '') . '</textarea></label><button class="btn b2">' . t('Save comment', 'ذخیره نظر') . '</button></form>' : '') . '</div>';
        $b .= '<div class="pp-rsign"><div><span></span>' . t('Teacher', 'استاد') . '</div><div><span></span>' . t('Maktab office', 'دفتر مکتب') . '</div></div></div>';
        page(t('Term report', 'گزارش ترم'), $b, $staffer ? 'classes' : 'progress');
    }
    $b = '<div class="pp-head"><p class="pp-noprint"><a class="pp-link" href="' . $back . '">' . ($staffer ? t('Back to the class reports', 'بازگشت به گزارش‌های صنف') : t('Back to my page', 'بازگشت به صفحه من')) . '</a></p><h1>' . ($staffer || $u['role'] === 'family' ? h($s['name']) : t('My progress', 'پیشرفت من')) . '</h1><p class="pp-mut">' . h($s['cname'] ?? '') . ($tm ? ' · ' . h($tm['name']) : '') . '</p></div>' . term_bar('progress', $staffer ? ['id' => $id] : []);
    $b .= '<div class="pp-pgrid"><div class="pp-card pp-pring"><div class="pp-ring big" style="--p:' . (int)$X['pct'] . '"><b>' . ($X['pct'] === null ? '-' : $X['pct'] . '%') . '</b></div><div><h3>' . t('Attendance', 'حاضری') . '</h3><p class="pp-mut sm">' . ($X['tot'] ? ($X['att']['P'] + $X['att']['L']) . ' ' . t('of', 'از') . ' ' . $X['tot'] . ' ' . t('classes', 'درس') : t('Not marked yet', 'هنوز ثبت نشده')) . '</p>' . ($X['streak'] >= 2 ? '<span class="pp-chip aP">🔥 ' . $X['streak'] . ' ' . t('in a row', 'پشت سر هم') . '</span>' : '') . '</div></div>';
    foreach ([['star', $X['ptot'], t('Points', 'امتیاز')], ['cap', $X['rank'] ?: '-', t('Place in class', 'مقام در صنف')], ['pen', $X['hwd'] . ' / ' . count($X['hw']), t('Homework done', 'کار خانگی انجام‌شده')], ['badge', count(array_filter($B, fn($x) => $x[3])) . ' / ' . count($B), t('Badges', 'نشان‌ها')]] as [$ic, $v, $lb]) $b .= '<div class="pp-card pp-pst"><i>' . ico($ic) . '</i><b data-count>' . h((string)$v) . '</b><span>' . h($lb) . '</span></div>';
    $b .= '</div><div class="pp-card"><h2>' . ico('badge') . ' ' . t('Badges', 'نشان‌ها') . '</h2><div class="pp-bdg">';
    foreach ($B as $x) $b .= '<div class="' . ($x[3] ? 'on' : 'off') . '"><i>' . $x[0] . '</i><b>' . h($x[1]) . '</b><small>' . h($x[3] ? t('Earned', 'گرفته شد') : $x[2]) . '</small></div>';
    $b .= '</div></div><div class="pp-cols"><div class="pp-card"><h2>' . ico('star') . ' ' . t('Points each week', 'امتیاز هر هفته') . '</h2>';
    $wk = []; foreach (array_slice($X['weeks'], -10, null, true) as $d => $v) $wk[] = [lang() === 'fa' ? nice_date($d) : date('j M', strtotime($d)), $v];
    $b .= ($wk ? bars_svg($wk) : '<p class="pp-mut">' . t('No points yet this term.', 'در این ترم هنوز امتیازی نیست.') . '</p>') . '</div><div class="pp-card"><h2>' . ico('badge') . ' ' . t('Exam results', 'نتایج امتحانات') . '</h2>';
    foreach ($X['ex'] as $e) { $pc = $e['mark'] !== null && $e['max'] > 0 ? (int)round(100 * $e['mark'] / $e['max']) : null;
        $b .= '<div class="pp-exb"><span><b>' . h($e['title']) . '</b><small>' . h(nice_date($e['day'])) . '</small></span><span dir="ltr">' . ($e['mark'] === null ? '-' : h(nice_mark($e['mark']))) . ' / ' . h(nice_mark($e['max'])) . '</span><i><u style="width:' . (int)$pc . '%" class="' . ($pc === null ? '' : ($pc >= 80 ? 'g' : ($pc >= 50 ? 'm' : 'l'))) . '"></u></i></div>'; }
    $b .= ($X['ex'] ? '' : '<p class="pp-mut">' . t('No exam results yet this term.', 'در این ترم هنوز نتیجه امتحانی نیست.') . '</p>') . '</div></div>';
    $b .= '<p class="pp-noprint pp-pgo"><a class="btn b1" href="' . url('report', $q) . '">' . ico('file') . ' ' . t('Open the term report', 'باز کردن گزارش ترم') . '</a></p>';
    page(t('Progress', 'پیشرفت'), $b, $staffer ? 'classes' : 'progress');
}
if ($p === 'reports') {
    $c = own_class((int)($_GET['id'] ?? 0)); $cid = (int)$c['id']; $tm = term(); $from = $tm['start'] ?? '0000-00-00'; $to = $tm['finish'] ?? '9999-12-31';
    $b = '<div class="pp-head"><p><a class="pp-link" href="' . url('class', ['id' => $cid]) . '">' . t('Back to the class', 'بازگشت به صنف') . '</a></p><h1>' . t('Progress and reports', 'پیشرفت و گزارش‌ها') . '</h1><p class="pp-mut">' . h($c['name']) . ($tm ? ' · ' . h($tm['name']) : '') . '</p></div>' . term_bar('reports', ['id' => $cid]) . '<div class="pp-card"><div class="pp-tw"><table class="pp-table"><tr><th>' . t('Student', 'شاگرد') . '</th><th>' . t('Attendance', 'حاضری') . '</th><th>' . t('Homework', 'کار خانگی') . '</th><th>' . t('Points', 'امتیاز') . '</th><th></th></tr>';
    $sts = all('SELECT s.*, c.name AS cname FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.class_id=? AND s.active=1 ORDER BY s.name', [$cid]);
    foreach ($sts as $s) { $X = stu_stats($s, $from, $to);
        $b .= '<tr><td data-l="' . t('Student', 'شاگرد') . '"><span class="pp-pn">' . avatar(pid($s), $s['name'], 'sm') . '<b>' . h($s['name']) . '</b></span></td><td data-l="' . t('Attendance', 'حاضری') . '"><span class="pp-chip ' . ($X['pct'] === null ? 'aE' : ($X['pct'] >= 75 ? 'aP' : 'aA')) . '">' . ($X['pct'] === null ? '-' : $X['pct'] . '%') . '</span></td><td data-l="' . t('Homework', 'کار خانگی') . '" dir="ltr">' . $X['hwd'] . ' / ' . count($X['hw']) . '</td><td data-l="' . t('Points', 'امتیاز') . '">' . $X['ptot'] . '</td><td class="pp-act"><a class="pp-link" href="' . url('progress', ['id' => $s['id']]) . '">' . t('Progress', 'پیشرفت') . '</a> <a class="pp-link" href="' . url('report', ['id' => $s['id']]) . '">' . t('Term report', 'گزارش ترم') . '</a></td></tr>'; }
    $b .= '</table></div>' . ($sts ? '' : '<p class="pp-mut">' . t('There are no active students in this class.', 'در این صنف شاگرد فعالی نیست.') . '</p>') . '</div>';
    page(t('Progress and reports', 'پیشرفت و گزارش‌ها'), $b, 'classes');
}

/* ---------- notifications ---------- */
/* ---------- the reason for an absence or a late arrival ---------- */
if ($p === 'why' || $p === 'whyfile') {
    $a = one('SELECT a.*, s.name AS sname, s.parent_id, c.name AS cname, c.teacher_id FROM attendance a JOIN students s ON s.id=a.student_id JOIN classes c ON c.id=a.class_id WHERE a.id=?', [(int)($_GET['id'] ?? 0)]);
    $staff = in_array($role, STAFF, true);
    $ok = $a && ($role === 'admin' || $role === 'coordinator' || ($role === 'teacher' && (int)$a['teacher_id'] === (int)$u['id']) || (!$staff && (int)$a['parent_id'] === (int)$u['id']));
    if (!$ok) { http_response_code(404); page(t('Not found', 'پیدا نشد'), '<div class="pp-card"><p>' . t('This page was not found.', 'این صفحه پیدا نشد.') . '</p></div>'); }
    if ($p === 'whyfile') {
        $path = $a['why_file'] !== '' ? files_dir() . '/' . basename($a['why_file']) : '';
        if ($path === '' || !is_file($path)) { http_response_code(404); page(t('Not found', 'پیدا نشد'), '<div class="pp-card"><p>' . t('This file was not found.', 'این فایل پیدا نشد.') . '</p></div>'); }
        $mime = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'][strtolower(pathinfo((string)$a['why_name'], PATHINFO_EXTENSION))] ?? '';
        header_remove('Content-Security-Policy'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, no-store');
        header('Content-Type: ' . ($mime ?: 'application/octet-stream')); header('Content-Length: ' . filesize($path));
        header('Content-Disposition: ' . ($mime ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $a['why_name']) . '"');
        readfile($path); exit;
    }
    $aid = (int)$a['id']; $self = url('why', ['id' => $aid]); $late = $a['status'] === 'L';
    $needs = in_array($a['status'], ['A', 'L'], true); $open = $needs && $a['why'] === '';
    if ($POST) {
        if (!$needs || (!$staff && !$open)) { flash(t('A reason is already recorded for this day.', 'برای این روز قبلاً دلیل ثبت شده است.')); go($self); }
        $w = post('why', 12); $note = post('note', 500); $f = $_FILES['file'] ?? null; $hasf = $f && ($f['error'] ?? 4) !== UPLOAD_ERR_NO_FILE; $e = '';
        $ext = $hasf ? strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION)) : '';
        if (!in_array($w, WHY, true)) $e = t('Please choose a reason.', 'لطفاً یک دلیل انتخاب کنید.');
        elseif ($w === 'other' && $note === '') $e = t('Please write a few words about the reason.', 'لطفاً چند کلمه درباره دلیل بنویسید.');
        elseif (!$staff && empty($_POST['sure'])) $e = t('Please tick the box to confirm.', 'لطفاً خانه تأیید را علامت بزنید.');
        elseif ($hasf && (($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > FILE_MAX || $f['size'] < 1)) $e = t('Please choose a file of up to 10 MB.', 'لطفاً فایلی تا ۱۰ مگابایت انتخاب کنید.');
        elseif ($hasf && !in_array($ext, WHY_OK, true)) $e = t('Please send a photo or a PDF of the certificate.', 'لطفاً عکس یا PDF تصدیق را بفرستید.');
        if ($e !== '') { flash($e, 'bad'); go($self); }
        $stored = (string)$a['why_file']; $fname = (string)$a['why_name'];
        if ($hasf) { $new = bin2hex(random_bytes(16)); if (move_uploaded_file($f['tmp_name'], files_dir() . '/' . $new)) { if ($stored !== '') @unlink(files_dir() . '/' . basename($stored)); $stored = $new; $fname = mb_substr(basename((string)$f['name']), -120); } }
        q('UPDATE attendance SET why=?, why_note=?, why_by=?, why_at=?, why_file=?, why_name=? WHERE id=?', [$w, $note, $u['id'], date('c'), $stored, $fname, $aid]);
        q('DELETE FROM notes WHERE k=?', ['att:' . $aid]);
        $what = ($late ? 'late on ' : 'absent on ') . nice_date($a['day'], 'en'); $whatf = ($late ? 'ناوقت در ' : 'غیرحاضر در ') . nice_date($a['day'], 'fa');
        if ($staff) { logit('Wrote a reason for an absence', $a['sname'] . ', ' . $a['day']); notify_student(['id' => $a['student_id'], 'name' => $a['sname'], 'parent_id' => $a['parent_id']], 'check', 'The Maktab recorded the reason for ' . nice_date($a['day'], 'en') . '. Nothing more to do.', 'مکتب دلیل ' . nice_date($a['day'], 'fa') . ' را ثبت کرد. کار دیگری لازم نیست.', './?p=why&id=' . $aid); }
        else notify(array_merge([(int)$a['teacher_id']], admin_ids()), 'check', 'Reason given: ' . $a['sname'] . ', ' . $what . ' (' . ['sick' => 'Sick', 'doctor' => 'Doctor', 'family' => 'Family reason', 'travel' => 'Travel', 'transport' => 'Transport', 'other' => 'Other'][$w] . ')' . ($stored !== '' ? ', with a certificate' : ''), 'دلیل داده شد: ' . $a['sname'] . '، ' . $whatf, './?p=why&id=' . $aid);
        flash($staff ? t('The reason was saved. The reminder for the family is cleared.', 'دلیل ذخیره شد. یادآوری خانواده پاک شد.') : t('Thank you. The reason was sent to the teacher and the reminder is cleared.', 'تشکر. دلیل به استاد فرستاده شد و یادآوری پاک شد.'));
        go($staff ? $self : url());
    }
    $by = $a['why_by'] ? one('SELECT name, role FROM users WHERE id=?', [$a['why_by']]) : null;
    $b = '<p><a class="pp-link" href="' . url() . '">' . t('Back', 'بازگشت') . '</a></p><div class="pp-reg"><div class="pp-card pp-why ' . ($open ? 'open' : '') . '"><div class="pp-wh"><div><span class="pp-chip a' . h($a['status']) . '">' . h(att_name($a['status'])) . '</span><h1 style="margin:10px 0 4px">' . h($a['sname']) . '</h1><p class="pp-mut">' . h(date('l', strtotime($a['day']))) . ', ' . h(nice_date($a['day'])) . ' · ' . h($a['cname']) . '</p></div>' . ($needs ? ($open ? '<span class="pp-chip aA">' . t('Reason needed', 'دلیل لازم است') . '</span>' : '<span class="pp-chip aP">' . t('Reason recorded', 'دلیل ثبت شده') . '</span>') : '') . '</div>';
    if ($needs && !$open && $a['why'] !== 'old') $b .= '<div class="pp-facts"><div><small>' . t('Reason', 'دلیل') . '</small><b>' . h(why_name($a['why'])) . '</b></div>' . ($a['why_note'] !== '' ? '<div><small>' . t('Message', 'پیام') . '</small><b>' . nl2br(h($a['why_note'])) . '</b></div>' : '') . ($by ? '<div><small>' . t('Written by', 'نوشته شده توسط') . '</small><b>' . h($by['name']) . ' (' . h(role_name($by['role'])) . ')</b></div>' : '') . ($a['why_at'] !== '' ? '<div><small>' . t('When', 'زمان') . '</small><b>' . h(nice_when($a['why_at'])) . '</b></div>' : '') . ($a['why_file'] !== '' ? '<div><small>' . t('Certificate', 'تصدیق') . '</small><b><a href="' . url('whyfile', ['id' => $aid]) . '">' . ico('clip') . ' ' . h($a['why_name']) . '</a></b></div>' : '') . '</div>';
    if (!$needs) $b .= '<p class="pp-mut">' . t('No reason is needed for this day.', 'برای این روز دلیل لازم نیست.') . '</p>';
    elseif ($open || $staff) {
        $wn = []; foreach (WHY as $x) $wn[$x] = why_name($x);
        $b .= '<h2 class="pp-h2">' . ($staff ? t('Write the reason', 'نوشتن دلیل') : ($late ? t('Why was the student late?', 'چرا شاگرد ناوقت آمد؟') : t('Why was the student absent?', 'چرا شاگرد غیرحاضر بود؟'))) . '</h2>' . ($staff ? '<p class="pp-mut sm" style="margin:-6px 0 12px">' . t('For example when the parent phoned you. Saving clears the reminder for the family.', 'مثلاً وقتی والدین زنگ زدند. با ذخیره، یادآوری خانواده پاک می‌شود.') . '</p>' : '')
            . '<form method="post" enctype="multipart/form-data" action="' . $self . '">' . csrf() . '<div class="pp-row"><label>' . t('Reason', 'دلیل') . ' *<select name="why" required>' . opts($wn, in_array($a['why'], WHY, true) ? $a['why'] : '', t('Choose', 'انتخاب کنید')) . '</select></label><label class="wide2">' . t('Doctor certificate or note (optional photo or PDF)', 'تصدیق داکتر یا یادداشت (عکس یا PDF، اختیاری)') . '<input type="file" name="file" accept=".pdf,image/*"></label><label class="wide">' . t('Message', 'پیام') . '<textarea name="note" rows="3" maxlength="500" placeholder="' . t('A few words for the teacher', 'چند کلمه برای استاد') . '">' . h(in_array($a['why'], WHY, true) ? $a['why_note'] : '') . '</textarea></label></div>'
            . ($staff ? '' : '<label class="pp-check pp-agree"><input type="checkbox" name="sure" required> <span>' . ($fam ? t('I am the parent or guardian and I confirm this reason is true.', 'من والدین یا سرپرست هستم و تأیید می‌کنم که این دلیل درست است.') : t('I confirm this reason is true.', 'تأیید می‌کنم که این دلیل درست است.')) . '</span></label>') . '<button class="btn b1">' . ($staff ? t('Save the reason', 'ذخیره دلیل') : t('Send the reason', 'فرستادن دلیل')) . '</button></form>';
    }
    page(t('Reason for absence', 'دلیل غیرحاضری'), $b . '</div></div>');
}
if ($p === 'inbox') {
    if ($POST) { q('UPDATE notes SET seen=1 WHERE uid=?', [$u['id']]); go(url('inbox')); }
    $rows = all('SELECT * FROM notes WHERE uid=? ORDER BY seen, id DESC LIMIT 150', [$u['id']]); $nn = unseen((int)$u['id']);
    $b = '<div class="pp-head pp-wh"><div><h1>' . t('Notifications', 'اطلاعیه‌ها') . '</h1><p class="pp-mut">' . ($nn ? $nn . ' ' . t('new', 'نو') : t('You are up to date.', 'همه را دیده‌اید.')) . '</p></div>' . ($nn ? '<form method="post" action="' . url('inbox') . '">' . csrf() . '<button class="btn b2">' . t('Mark all as read', 'همه را خوانده‌شده کن') . '</button></form>' : '') . '</div><div class="pp-card pp-notel">';
    foreach ($rows as $n) $b .= note_row($n);
    $b .= ($rows ? '' : '<p class="pp-mut">' . t('Nothing yet. News about homework, results and notices will appear here.', 'هنوز چیزی نیست. خبرهای کار خانگی، نتایج و اعلان‌ها اینجا می‌آید.') . '</p>') . '</div>';
    page(t('Notifications', 'اطلاعیه‌ها'), $b);
}

/* ---------- homework and unit submissions: a supervised thread between one student and the teacher ---------- */
if ($p === 'sub') {
    $k = ($_GET['k'] ?? '') === 'unit' ? 'unit' : 'work'; $rid = (int)($_GET['r'] ?? 0);
    $it = $k === 'work' ? one('SELECT w.*, un.title AS unit FROM work w LEFT JOIN units un ON un.id=w.unit_id WHERE w.id=?', [$rid]) : one('SELECT * FROM units WHERE id=?', [$rid]);
    $nf = function () { http_response_code(404); page(t('Not found', 'پیدا نشد'), '<div class="pp-card"><p>' . t('This was not found.', 'پیدا نشد.') . '</p></div>'); };
    if (!$it) $nf();
    $cid = (int)$it['class_id']; $staff = $role !== 'student';
    $kname = $k === 'work' ? t('Homework', 'کار خانگی') : t('Unit', 'بخش درسی');
    $head = '<div class="pp-card pp-subh"><span class="pp-hpill">' . h($kname) . '</span><h1>' . h($it['title']) . '</h1><p class="pp-mut">' . ($k === 'work' ? ($it['due'] ? t('Due', 'تحویل') . ' ' . h(nice_date($it['due'])) : t('No due date', 'بدون تاریخ')) . ($it['unit'] ? ' · ' . h($it['unit']) : '') : h(unit_name($it['status']))) . '</p>' . ($k === 'work' && $it['details'] !== '' ? '<p>' . nl2br(h($it['details'])) . '</p>' : '') . '</div>';
    if ($staff) {
        $c = own_class($cid);
        $st = one('SELECT * FROM students WHERE id=? AND class_id=?', [(int)($_GET['s'] ?? 0), $cid]);
        if (!$st) {  // the list: who has submitted, who has not
            $rows = all('SELECT s.*, b.status AS sst, b.sent, b.updated, (SELECT COUNT(*) FROM sub_msgs m WHERE m.sub_id=b.id) AS nm FROM students s LEFT JOIN subs b ON b.student_id=s.id AND b.kind=? AND b.ref_id=? WHERE s.class_id=? AND s.active=1 ORDER BY CASE b.status WHEN \'sent\' THEN 0 WHEN \'redo\' THEN 1 WHEN \'ok\' THEN 3 ELSE 2 END, s.name', [$k, $rid, $cid]);
            $b = '<p><a class="pp-link" href="' . url('class', ['id' => $cid, 'tab' => $k === 'work' ? 'work' : 'units']) . '">' . t('Back to', 'بازگشت به') . ' ' . h($c['name']) . '</a></p>' . $head . '<div class="pp-card"><h2>' . ico('inbox') . ' ' . t('Submissions', 'تحویل‌ها') . '</h2>';
            foreach ($rows as $r) {
                $late = $k === 'work' && $it['due'] && $r['sent'] && substr((string)$r['sent'], 0, 10) > $it['due'];
                $b .= '<a class="pp-line pp-sl" href="' . url('sub', ['k' => $k, 'r' => $rid, 's' => $r['id']]) . '"><span class="pp-pn">' . avatar(pid($r), $r['name'], 'sm') . '<span><b>' . h($r['name']) . '</b><small>' . ($r['sent'] ? t('Sent', 'ارسال') . ' ' . h(nice_when($r['sent'])) . ($late ? ' · ' . t('late', 'ناوقت') : '') : t('Nothing sent yet', 'هنوز چیزی نفرستاده')) . ((int)$r['nm'] ? ' · ' . (int)$r['nm'] . ' ' . t('messages', 'پیام') : '') . '</small></span></span>' . sub_chip((string)$r['sst']) . '</a>';
            }
            $b .= ($rows ? '' : '<p class="pp-mut">' . t('No students in this class yet.', 'هنوز شاگردی در این صنف نیست.') . '</p>') . '</div>';
            page($it['title'], $b);
        }
    } else {
        $st = one('SELECT * FROM students WHERE parent_id=? AND active=1 AND class_id=?' . ($kid ? ' AND id=' . $kid : ''), [$u['id'], $cid]);
        if (!$st) $nf();
    }
    $sid = (int)$st['id']; $self = url('sub', ['k' => $k, 'r' => $rid] + ($staff ? ['s' => $sid] : []));
    $sub = one('SELECT * FROM subs WHERE kind=? AND ref_id=? AND student_id=?', [$k, $rid, $sid]);
    $status = (string)($sub['status'] ?? ''); $att = (int)($sub['attempt'] ?? 1); $edits = (int)($sub['edits'] ?? 0);
    $work = $sub ? one("SELECT * FROM sub_msgs WHERE sub_id=? AND kind='work' AND attempt=? ORDER BY id DESC LIMIT 1", [$sub['id'], $att]) : null;
    $judge = $staff && in_array($role, ['admin', 'teacher'], true);
    $can_send = !$staff && !$work && $status !== 'ok';
    $can_edit = !$staff && $work && $status === 'sent' && $edits < SUB_EDITS;
    if ($POST) {
        $do = post('do'); $now = date('c');
        if ($do === 'msg_del' && $role === 'admin' && $sub) {
            $m = one('SELECT * FROM sub_msgs WHERE id=? AND sub_id=?', [(int)post('mid'), $sub['id']]);
            if ($m) { if ($m['stored'] !== '') @unlink(files_dir() . '/' . basename($m['stored'])); q('DELETE FROM sub_msgs WHERE id=?', [$m['id']]); logit('Removed a submission entry', $st['name'] . ': ' . $it['title']); flash(t('Removed.', 'حذف شد.')); }
            go($self);
        }
        $body = post('body', 1500); $f = $_FILES['file'] ?? null; $hasf = $f && ($f['error'] ?? 4) !== UPLOAD_ERR_NO_FILE; $err = '';
        if ($hasf) {
            $ext = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
            if (($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > FILE_MAX || $f['size'] < 1) $err = t('Please choose a file of up to 10 MB.', 'لطفاً فایلی تا ۱۰ مگابایت انتخاب کنید.');
            elseif (!in_array($ext, SUB_OK, true)) $err = t('This kind of file is not allowed. You can send a photo, a PDF, a Word file or a voice recording.', 'این نوع فایل اجازه نیست. می‌توانید عکس، PDF، فایل Word یا صدای ضبط‌شده بفرستید.');
            elseif ((int)val('SELECT COALESCE(SUM(m.size),0) FROM sub_msgs m JOIN subs s ON s.id=m.sub_id WHERE s.class_id=?', [$cid]) + $f['size'] > 1024 * 1048576) $err = t('This class has no room left for files. Please tell the Maktab.', 'این صنف جای خالی برای فایل ندارد. لطفاً به مکتب بگویید.');
        }
        $save = function () use ($f, $hasf, $self): array {  // [stored, name, size]
            if (!$hasf) return ['', '', 0];
            $stored = bin2hex(random_bytes(16));
            if (!move_uploaded_file($f['tmp_name'], files_dir() . '/' . $stored)) { flash(t('The file could not be saved. Please try again.', 'فایل ذخیره نشد. لطفاً دوباره تلاش کنید.'), 'bad'); go($self); }
            return [$stored, mb_substr(basename((string)$f['name']), -120), (int)$f['size']];
        };
        $mksub = function () use (&$sub, $k, $rid, $sid, $cid, $now) { if (!$sub) { q('INSERT INTO subs(kind,ref_id,student_id,class_id,status,updated) VALUES(?,?,?,?,?,?)', [$k, $rid, $sid, $cid, 'open', $now]); $sub = one('SELECT * FROM subs WHERE kind=? AND ref_id=? AND student_id=?', [$k, $rid, $sid]); } };
        $staff_ids = array_merge(admin_ids(), [(int)val('SELECT teacher_id FROM classes WHERE id=?', [$cid])]);
        $surl = url('sub', ['k' => $k, 'r' => $rid, 's' => $sid]);
        if (!$staff && $do === 'send' && $can_send) {
            if ($err === '' && $body === '' && !$hasf) $err = t('Please write a message or choose a file.', 'لطفاً پیامی بنویسید یا فایلی انتخاب کنید.');
            if ($err !== '') { flash($err, 'bad'); go($self); }
            $mksub(); [$stored, $nm, $size] = $save();
            q("INSERT INTO sub_msgs(sub_id,by_id,staff,body,name,stored,size,created,attempt,kind) VALUES(?,?,0,?,?,?,?,?,?,'work')", [$sub['id'], $u['id'], $body, $nm, $stored, $size, $now, (int)$sub['attempt']]);
            q("UPDATE subs SET status='sent', sent=?, updated=?, edits=0 WHERE id=?", [$now, $now, $sub['id']]);
            notify($staff_ids, 'inbox', $st['name'] . ' submitted "' . $it['title'] . '"' . ((int)$sub['attempt'] > 1 ? ' (attempt ' . (int)$sub['attempt'] . ')' : ''), $st['name'] . ' «' . $it['title'] . '» را تحویل داد' . ((int)$sub['attempt'] > 1 ? ' (بار ' . (int)$sub['attempt'] . ')' : ''), $surl, 'sub:' . $sub['id']);
            flash(t('Sent to your teacher. Well done! You can still edit it', 'به استاد فرستاده شد. آفرین! هنوز می‌توانید') . ' ' . SUB_EDITS . ' ' . t('times.', 'بار ویرایش کنید.'));
        } elseif (!$staff && $do === 'edit' && $can_edit) {
            if ($err === '' && $body === '' && !$hasf && $work['stored'] === '') $err = t('Please write a message or choose a file.', 'لطفاً پیامی بنویسید یا فایلی انتخاب کنید.');
            if ($err !== '') { flash($err, 'bad'); go($self); }
            [$stored, $nm, $size] = $save();
            if ($stored !== '') { if ($work['stored'] !== '') @unlink(files_dir() . '/' . basename($work['stored'])); q('UPDATE sub_msgs SET name=?, stored=?, size=? WHERE id=?', [$nm, $stored, $size, $work['id']]); }
            q('UPDATE sub_msgs SET body=?, edited=edited+1, edited_at=? WHERE id=?', [$body, $now, $work['id']]);
            q('UPDATE subs SET edits=edits+1, updated=? WHERE id=?', [$now, $sub['id']]);
            notify($staff_ids, 'pen', $st['name'] . ' edited "' . $it['title'] . '"', $st['name'] . ' «' . $it['title'] . '» را ویرایش کرد', $surl, 'sub:' . $sub['id']);
            $left = SUB_EDITS - $edits - 1;
            flash($left > 0 ? t('Your edit was saved. Edits left:', 'ویرایش ذخیره شد. ویرایش باقی‌مانده:') . ' ' . $left : t('Your edit was saved. This was your last edit. Your work is now locked for the teacher to check.', 'ویرایش ذخیره شد. این آخرین ویرایش بود. کار شما حالا برای بررسی استاد قفل شد.'));
        } elseif ($judge && $do === 'decide') {
            $v = post('act'); $rt = post('rating', 8); $rs = post('reason', 12); $pts = max(0, min(20, (int)post('pts')));
            if ($err === '' && !in_array($v, ['ok', 'redo'], true)) $err = t('Please choose Accepted or Sent back.', 'لطفاً «قبول شد» یا «برگردانده شد» را انتخاب کنید.');
            elseif ($err === '' && $v === 'ok' && !in_array($rt, RATINGS, true)) $err = t('Please choose a rating for accepted work.', 'لطفاً برای کار قبول‌شده یک ارزیابی انتخاب کنید.');
            elseif ($err === '' && $v === 'redo' && !in_array($rs, REASONS, true)) $err = t('Please choose the reason for sending it back, so the student knows what to fix.', 'لطفاً دلیل برگرداندن را انتخاب کنید تا شاگرد بداند چه چیزی را اصلاح کند.');
            elseif ($err === '' && $v === 'redo' && $rs === 'other' && $body === '') $err = t('For "Other", please write the reason in the note.', 'برای «دیگر»، لطفاً دلیل را در یادداشت بنویسید.');
            if ($err !== '') { flash($err, 'bad'); go($self); }
            $mksub(); [$stored, $nm, $size] = $save(); $a0 = (int)$sub['attempt'];
            if ($v === 'ok') $rs = ''; else $rt = '';
            q("INSERT INTO sub_msgs(sub_id,by_id,staff,body,name,stored,size,created,attempt,kind,verdict,rating,reason) VALUES(?,?,1,?,?,?,?,?,?,'decision',?,?,?)", [$sub['id'], $u['id'], $body, $nm, $stored, $size, $now, $a0, $v, $rt, $rs]);
            $had = (bool)val("SELECT 1 FROM sub_msgs WHERE sub_id=? AND kind='work' AND attempt=?", [$sub['id'], $a0]);
            q('UPDATE subs SET status=?, rating=?, updated=?, edits=0, attempt=? WHERE id=?', [$v, $rt, $now, $v === 'redo' && $had ? $a0 + 1 : $a0, $sub['id']]);
            if ($k === 'work') { if ($v === 'ok') q('INSERT OR IGNORE INTO work_done VALUES(?,?)', [$rid, $sid]); else q('DELETE FROM work_done WHERE work_id=? AND student_id=?', [$rid, $sid]); }
            if ($pts) q('INSERT INTO points(student_id,class_id,amount,reason,by_id,day) VALUES(?,?,?,?,?,?)', [$sid, $cid, $pts, mb_substr($it['title'], 0, 110), $u['id'], date('Y-m-d')]);
            q('UPDATE notes SET seen=1 WHERE k=?', ['sub:' . $sub['id']]);
            $en = fn(string $l) => (function () use ($l, $v, $rt, $rs) { $o = $_SESSION['lang'] ?? 'en'; $_SESSION['lang'] = $l; $x = $v === 'ok' ? rating_name($rt) : reason_name($rs); $_SESSION['lang'] = $o; return $x; })();
            notify_student($st, $v === 'ok' ? 'check' : 'pen', ($v === 'ok' ? 'Accepted: "' : 'Sent back: "') . $it['title'] . '" - ' . $en('en') . ($pts ? ' (+' . $pts . ' points)' : ''), ($v === 'ok' ? 'قبول شد: «' : 'برگردانده شد: «') . $it['title'] . '» - ' . $en('fa') . ($pts ? ' (+' . $pts . ' امتیاز)' : ''), url('sub', ['k' => $k, 'r' => $rid]));
            notify(admin_ids(), $v === 'ok' ? 'check' : 'pen', $u['name'] . ($v === 'ok' ? ' accepted ' : ' sent back ') . $st['name'] . '\'s "' . $it['title'] . '" - ' . $en('en'), $u['name'] . ' کار «' . $it['title'] . '» از ' . $st['name'] . ($v === 'ok' ? ' را قبول کرد - ' : ' را برگرداند - ') . $en('fa'), $surl);
            flash($v === 'ok' ? t('Accepted. The student has been told.', 'قبول شد. به شاگرد خبر داده شد.') : t('Sent back. The student has been told the reason and can send it again.', 'برگردانده شد. دلیل به شاگرد گفته شد و می‌تواند دوباره بفرستد.'));
        } else flash(t('This cannot be changed now.', 'فعلاً قابل تغییر نیست.'), 'bad');
        go($self);
    }
    $late = $k === 'work' && $it['due'] && $sub && $sub['sent'] && substr((string)$sub['sent'], 0, 10) > $it['due'];
    $b = '<p><a class="pp-link" href="' . ($staff ? url('sub', ['k' => $k, 'r' => $rid]) : url('')) . '">' . ($staff ? t('Back to all submissions', 'بازگشت به همه تحویل‌ها') : t('Back to my page', 'بازگشت به صفحه من')) . '</a></p>' . $head;
    $b .= '<div class="pp-card"><div class="pp-wh"><span class="pp-pn">' . avatar(pid($st), $st['name'], 'md') . '<span><b>' . h($st['name']) . '</b><small class="pp-mut sm" style="display:block">' . ($sub && $sub['sent'] ? t('Sent', 'ارسال') . ' ' . h(nice_when($sub['sent'])) : t('Nothing sent yet', 'هنوز چیزی نفرستاده')) . '</small></span></span><span class="pp-hwr">' . sub_chip($status) . ($status === 'ok' && ($sub['rating'] ?? '') !== '' ? '<span class="pp-chip r' . h($sub['rating']) . '">' . ico('star') . ' ' . h(rating_name($sub['rating'])) . '</span>' : '') . ($late ? '<span class="pp-chip aL">' . t('Late', 'ناوقت') . '</span>' : '') . ($att > 1 ? '<span class="pp-chip aE">' . t('Attempt', 'بار') . ' ' . $att . '</span>' : '') . '</span></div>';
    $msgs = $sub ? all('SELECT m.*, x.name AS who, x.role AS wrole FROM sub_msgs m LEFT JOIN users x ON x.id=m.by_id WHERE m.sub_id=? ORDER BY m.id', [$sub['id']]) : [];
    $last = null; foreach ($msgs as $m) if ($m['kind'] === 'decision' && $m['verdict'] !== '') $last = $m;
    if ($last && $status === 'redo') $b .= '<div class="pp-verdict bad">' . ico('pen') . '<div><b>' . t('Sent back by', 'برگردانده شد توسط') . ' ' . h($last['who'] ?? '') . ' · ' . h(nice_when($last['created'])) . '</b><p>' . t('Reason:', 'دلیل:') . ' <b>' . h(reason_name($last['reason'])) . '</b></p>' . ($last['body'] !== '' ? '<p>' . nl2br(h($last['body'])) . '</p>' : '') . '</div></div>';
    if ($last && $status === 'ok') $b .= '<div class="pp-verdict ok">' . ico('check') . '<div><b>' . t('Accepted by', 'قبول شد توسط') . ' ' . h($last['who'] ?? '') . ' · ' . h(nice_when($last['created'])) . '</b><p>' . t('Rating:', 'ارزیابی:') . ' <b>' . h(rating_name($last['rating'])) . '</b></p>' . ($last['body'] !== '' ? '<p>' . nl2br(h($last['body'])) . '</p>' : '') . '</div></div>';
    $b .= '<div class="pp-hist">'; $cur = 0;
    foreach ($msgs as $m) {
        if ((int)$m['attempt'] !== $cur) { $cur = (int)$m['attempt']; $b .= '<h3 class="pp-att-h">' . t('Attempt', 'بار') . ' ' . $cur . '</h3>'; }
        $ext = strtolower(pathinfo((string)$m['name'], PATHINFO_EXTENSION)); $mime = SUB_MIME[$ext] ?? ''; $fu = url('subfile', ['id' => $m['id']]); $at = '';
        if ($m['stored'] !== '') {
            if (str_starts_with($mime, 'audio/')) $at .= '<audio controls preload="none" src="' . $fu . '"></audio>';
            elseif (str_starts_with($mime, 'image/')) $at .= '<a href="' . $fu . '"><img class="pp-mimg" src="' . $fu . '" alt="" loading="lazy"></a>';
            $at .= '<a class="pp-mfile" href="' . $fu . '&dl=1">' . ico('clip') . '<span>' . h($m['name']) . '</span><small>' . h(nice_size((int)$m['size'])) . '</small></a>';
        }
        $dec = $m['kind'] === 'decision';
        $tag = $dec ? ($m['verdict'] === 'ok' ? '<span class="pp-chip aP">' . t('Accepted', 'قبول شد') . ($m['rating'] !== '' ? ' · ' . h(rating_name($m['rating'])) : '') . '</span>' : ($m['verdict'] === 'redo' ? '<span class="pp-chip aA">' . t('Sent back', 'برگردانده شد') . ' · ' . h(reason_name($m['reason'])) . '</span>' : '<span class="pp-chip aE">' . t('Note', 'یادداشت') . '</span>')) : '<span class="pp-chip sSent">' . t('Work sent', 'کار ارسال‌شده') . '</span>' . ((int)$m['edited'] ? '<span class="pp-chip aE">' . t('edited', 'ویرایش‌شده') . ' ' . (int)$m['edited'] . '×</span>' : '');
        $b .= '<div class="pp-ent' . ($dec ? ' dec' : '') . ((int)$m['attempt'] < $att ? ' old' : '') . '"><div class="pp-enth">' . avatar($dec ? (int)$m['by_id'] : pid($st), (string)($dec ? ($m['who'] ?? '?') : $st['name']), 'sm') . '<span><b>' . h($dec ? ($m['who'] ?? t('Removed account', 'حساب حذف‌شده')) : ($m['who'] ?? $st['name'])) . '</b><small>' . ($dec ? h(role_name((string)$m['wrole'])) . ' · ' : '') . h(nice_when($m['created'])) . ($m['edited_at'] !== '' && $m['edited_at'] !== null ? ' · ' . t('last edit', 'آخرین ویرایش') . ' ' . h(nice_when((string)$m['edited_at'])) : '') . '</small></span><span class="pp-hwr">' . $tag . '</span></div>' . ($m['body'] !== '' ? '<p>' . nl2br(h($m['body'])) . '</p>' : '') . $at
            . ($role === 'admin' ? '<form method="post" action="' . $self . '">' . csrf() . '<input type="hidden" name="do" value="msg_del"><input type="hidden" name="mid" value="' . (int)$m['id'] . '"><button class="pp-link bad sm">' . t('Remove', 'حذف') . '</button></form>' : '') . '</div>';
    }
    if (!$msgs) $b .= '<p class="pp-mut">' . ($staff ? t('This student has not sent anything yet.', 'این شاگرد هنوز چیزی نفرستاده.') : t('You have not sent anything yet. Use the box below.', 'هنوز چیزی نفرستاده‌اید. از بخش پایین استفاده کنید.')) . '</p>';
    $b .= '</div>';
    $hint = '<p class="pp-mut sm">' . t('A photo of your page, a PDF, or a voice recording of your recitation. Up to 10 MB.', 'عکس صفحه، PDF، یا صدای ضبط‌شده تلاوت شما. تا ۱۰ مگابایت.') . '</p>';
    if ($can_send) $b .= '<form method="post" enctype="multipart/form-data" action="' . $self . '" class="pp-send">' . csrf() . '<input type="hidden" name="do" value="send"><h3>' . ($status === 'redo' ? t('Send my work again', 'ارسال دوباره کار من') : t('Submit my work', 'تحویل کار من')) . '</h3><label>' . t('Message to your teacher', 'پیام به استاد') . '<textarea name="body" rows="3" maxlength="1500" placeholder="' . t('For example: I finished it, here is my work.', 'مثلاً: تمام کردم، این کار من است.') . '"></textarea></label><label><span>' . ico('clip') . ' ' . t('Add a file (optional)', 'افزودن فایل (اختیاری)') . '</span><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.heic,.docx,.txt,audio/*,image/*"></label>' . $hint . '<p class="pp-rule">' . ico('lock') . '<span>' . t('Check your work before you send it. After sending you can change it', 'قبل از ارسال کار خود را ببینید. بعد از ارسال') . ' <b>' . SUB_EDITS . '</b> ' . t('times. After that it is locked.', 'بار می‌توانید تغییر دهید. بعد از آن قفل می‌شود.') . '</span></p><button class="btn b1">' . t('Send to teacher', 'ارسال به استاد') . '</button></form>';
    elseif ($can_edit) $b .= '<form method="post" enctype="multipart/form-data" action="' . $self . '" class="pp-send">' . csrf() . '<input type="hidden" name="do" value="edit"><h3>' . t('Edit my work', 'ویرایش کار من') . ' <span class="pp-chip aL">' . t('Edits left:', 'ویرایش باقی‌مانده:') . ' ' . (SUB_EDITS - $edits) . '</span></h3><label>' . t('Message to your teacher', 'پیام به استاد') . '<textarea name="body" rows="3" maxlength="1500">' . h($work['body']) . '</textarea></label><label><span>' . ico('clip') . ' ' . ($work['stored'] !== '' ? t('Replace the file (optional)', 'تبدیل فایل (اختیاری)') : t('Add a file (optional)', 'افزودن فایل (اختیاری)')) . '</span><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png,.webp,.heic,.docx,.txt,audio/*,image/*"></label>' . $hint . '<button class="btn b1">' . t('Save my edit', 'ذخیره ویرایش') . '</button></form>';
    elseif (!$staff && $status === 'sent') $b .= '<div class="pp-lock">' . ico('lock') . '<span>' . t('Your work is locked. You have used both edits. Please wait for your teacher to check it.', 'کار شما قفل شد. هر دو ویرایش را استفاده کردید. لطفاً منتظر بررسی استاد باشید.') . '</span></div>';
    if ($judge) {
        $rts = []; foreach (RATINGS as $x) $rts[$x] = rating_name($x); $rss = []; foreach (REASONS as $x) $rss[$x] = reason_name($x);
        $b .= '<form method="post" enctype="multipart/form-data" action="' . $self . '" class="pp-send pp-judge">' . csrf() . '<input type="hidden" name="do" value="decide"><h3>' . ($status === 'ok' || $status === 'redo' ? t('Change the decision', 'تغییر تصمیم') : t('Check this work', 'بررسی این کار')) . '</h3><div class="pp-seg pp-seg3"><label class="aP"><input type="radio" name="act" value="ok" required><span>' . t('Accepted', 'قبول شد') . '</span></label><label class="aA"><input type="radio" name="act" value="redo" required><span>' . t('Send back', 'برگرداندن') . '</span></label></div><div class="pp-row"><label class="if-ok">' . t('Rating (if accepted)', 'ارزیابی (اگر قبول شد)') . '<select name="rating">' . opts($rts, '', t('Choose', 'انتخاب کنید')) . '</select></label><label class="if-redo">' . t('Reason (if sent back)', 'دلیل (اگر برگردانده شد)') . '<select name="reason">' . opts($rss, '', t('Choose', 'انتخاب کنید')) . '</select></label><label class="if-ok">' . t('Points (optional)', 'امتیاز (اختیاری)') . '<select name="pts">' . opts([0 => t('None', 'هیچ'), 1 => '+1', 2 => '+2', 5 => '+5', 10 => '+10'], 0) . '</select></label></div><label>' . t('Note to the student (they will see it)', 'یادداشت به شاگرد (او می‌بیند)') . '<textarea name="body" rows="3" maxlength="1500"></textarea></label><label><span>' . ico('clip') . ' ' . t('Add a file (optional)', 'افزودن فایل (اختیاری)') . '</span><input type="file" name="file"></label><button class="btn b1">' . t('Save decision', 'ذخیره تصمیم') . '</button></form>';
    }
    $b .= '<p class="pp-mut sm pp-safe">' . ico('lock') . ' ' . t('Everything here is kept in the student record. The Maktab admin can see it.', 'همه چیز اینجا در سوابق شاگرد نگهداری می‌شود. مدیر مکتب می‌تواند آن را ببیند.') . '</p></div>';
    page($it['title'], $b);
}
if ($p === 'subfile') {
    $m = one('SELECT m.*, s.student_id, c.teacher_id FROM sub_msgs m JOIN subs s ON s.id=m.sub_id JOIN classes c ON c.id=s.class_id WHERE m.id=? AND m.stored<>\'\'', [(int)($_GET['id'] ?? 0)]);
    $ok = false;
    if ($m) {
        if ($role === 'admin' || $role === 'coordinator') $ok = true;
        elseif ($role === 'teacher') $ok = (int)$m['teacher_id'] === (int)$u['id'];
        else $ok = (bool)val('SELECT 1 FROM students WHERE id=? AND parent_id=? AND active=1', [$m['student_id'], $u['id']]);
    }
    $path = $m ? files_dir() . '/' . basename($m['stored']) : '';
    if (!$ok || !is_file($path)) { http_response_code(404); page(t('Not found', 'پیدا نشد'), '<div class="pp-card"><p>' . t('This file was not found.', 'این فایل پیدا نشد.') . '</p></div>'); }
    $mime = SUB_MIME[strtolower(pathinfo((string)$m['name'], PATHINFO_EXTENSION))] ?? ''; $inline = $mime !== '' && empty($_GET['dl']);
    $size = filesize($path); $from = 0; $to = $size - 1;
    header_remove('Content-Security-Policy'); header('X-Content-Type-Options: nosniff'); header('Cache-Control: private, max-age=3600'); header('Accept-Ranges: bytes');
    header('Content-Type: ' . ($inline ? $mime : 'application/octet-stream'));
    header('Content-Disposition: ' . ($inline ? 'inline' : 'attachment') . '; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $m['name']) . '"; filename*=UTF-8\'\'' . rawurlencode($m['name']));
    if (preg_match('/^bytes=(\d*)-(\d*)$/', (string)($_SERVER['HTTP_RANGE'] ?? ''), $r) && ($r[1] !== '' || $r[2] !== '')) {  // phones need this to play sound
        if ($r[1] === '') { $from = max(0, $size - (int)$r[2]); } else { $from = (int)$r[1]; if ($r[2] !== '') $to = min($to, (int)$r[2]); }
        if ($from > $to) { http_response_code(416); header('Content-Range: bytes */' . $size); exit; }
        http_response_code(206); header('Content-Range: bytes ' . $from . '-' . $to . '/' . $size);
    }
    header('Content-Length: ' . ($to - $from + 1));
    $fh = fopen($path, 'rb'); fseek($fh, $from); $left = $to - $from + 1;
    while ($left > 0 && !feof($fh)) { $chunk = fread($fh, min(65536, $left)); echo $chunk; $left -= strlen($chunk); }
    exit;
}

/* ---------- file download: checked against who is asking, every time ---------- */
if ($p === 'file') {
    $f = one('SELECT f.*, c.teacher_id FROM files f JOIN classes c ON c.id=f.class_id WHERE f.id=?', [(int)($_GET['id'] ?? 0)]);
    $ok = false;
    if ($f) {
        if ($role === 'admin' || $role === 'coordinator') $ok = true;
        elseif ($role === 'teacher') $ok = (int)$f['teacher_id'] === (int)$u['id'];
        else $ok = (bool)val('SELECT 1 FROM students WHERE parent_id=? AND active=1 AND class_id=? AND (? IS NULL OR id=?)', [$u['id'], $f['class_id'], $f['student_id'], $f['student_id']]);
    }
    $path = $f ? files_dir() . '/' . basename($f['stored']) : '';
    if (!$ok || !is_file($path)) { http_response_code(404); page(t('Not found', 'پیدا نشد'), '<div class="pp-card"><p>' . t('This file was not found.', 'این فایل پیدا نشد.') . '</p></div>'); }
    header_remove('Content-Security-Policy');
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $f['name']) . '"; filename*=UTF-8\'\'' . rawurlencode($f['name']));
    header('Content-Length: ' . filesize($path));
    readfile($path); exit;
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
        $b .= '<a class="pp-card pp-tile" href="' . url('class', ['id' => $c['id']]) . '"><i class="pp-ti">' . ico('book') . '</i><h3>' . h($c['name']) . '</h3><p>' . h($c['teacher'] ?? t('No teacher yet', 'هنوز استاد ندارد')) . '</p><span class="pp-chip">' . (int)$c['n'] . ' ' . ((int)$c['n'] === 1 ? t('student', 'شاگرد') : t('students', 'شاگرد')) . '</span></a>';
    page(t('Classes', 'صنف‌ها'), $b . '</div>', 'classes');
}

/* ---------- staff: one class (attendance, work, units, timetable) ---------- */
if ($p === 'class') {
    $c = own_class((int)($_GET['id'] ?? 0)); $cid = (int)$c['id'];
    $tab = in_array($_GET['tab'] ?? '', ['att', 'work', 'units', 'exams', 'points', 'files', 'time'], true) ? $_GET['tab'] : 'att';
    $studs = all('SELECT * FROM students WHERE class_id=? AND active=1 ORDER BY name', [$cid]);
    $sids = array_map('intval', array_column($studs, 'id'));
    $day = (string)($_GET['day'] ?? date('Y-m-d'));
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) || !strtotime($day)) $day = date('Y-m-d');
    $back = fn(array $x = []) => url('class', ['id' => $cid, 'tab' => $tab] + $x);
    if ($POST) {
        $do = post('do');
        if ($role === 'coordinator' && $do !== 'att') { flash(t('Coordinators can mark attendance. Other changes are for the teacher or admin.', 'هماهنگ‌کننده می‌تواند حاضری بگیرد. تغییرات دیگر برای استاد یا مدیر است.'), 'bad'); go($back()); }
        if ($do === 'att') {
            $d = post('day'); if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || $d > date('Y-m-d')) $d = date('Y-m-d'); $marked = 0;
            foreach ($sids as $sid) {
                $st = (string)($_POST['s'][$sid] ?? '');
                if (!in_array($st, ATT, true)) continue;
                $marked++;
                $old = one('SELECT id, status, why FROM attendance WHERE student_id=? AND class_id=? AND day=?', [$sid, $cid, $d]); $an = mb_substr(trim((string)($_POST['n'][$sid] ?? '')), 0, 120);
                q('INSERT INTO attendance(student_id,class_id,day,status,note,by_id) VALUES(?,?,?,?,?,?) ON CONFLICT(student_id,class_id,day) DO UPDATE SET status=excluded.status, note=excluded.note, by_id=excluded.by_id', [$sid, $cid, $d, $st, $an, $u['id']]);
                $aid = (int)val('SELECT id FROM attendance WHERE student_id=? AND class_id=? AND day=?', [$sid, $cid, $d]); $setwhy = false;
                if (in_array($st, ['A', 'L'], true) && $an !== '' && (!$old || $old['why'] === '')) { q("UPDATE attendance SET why='teacher', why_note=?, why_by=?, why_at=? WHERE id=?", [$an, $u['id'], date('c'), $aid]); $setwhy = true; }  // the teacher wrote the reason while marking
                if (!$old || $old['status'] !== $st || $setwhy) att_alarm($aid);
            }
            if (!$marked) flash(t('Nothing was marked, so nothing was saved. Choose Present, Late, Absent or Excused for each student first.', 'چیزی علامت زده نشد، پس چیزی ذخیره نشد. اول برای هر شاگرد حاضر، ناوقت، غیرحاضر یا معذور را انتخاب کنید.'), 'bad');
            else flash(t('Attendance saved for', 'حاضری ذخیره شد برای') . ' ' . h(nice_date($d)) . ($marked < count($sids) ? '. ' . ($marked . ' ' . t('of', 'از') . ' ' . count($sids) . ' ' . t('students marked', 'شاگرد علامت زده شد')) : '') . '.'); go($back(['day' => $d]));
        }
        if ($do === 'work_add') {
            $title = post('title', 120); $due = post('due'); $uid = (int)post('unit_id') ?: null;
            if ($uid && !val('SELECT 1 FROM units WHERE id=? AND class_id=?', [$uid, $cid])) $uid = null;
            if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $due)) $due = '';
            if ($title === '') flash(t('Please type a title.', 'لطفاً عنوان بنویسید.'), 'bad');
            else { q('INSERT INTO work(class_id,unit_id,title,details,due,created) VALUES(?,?,?,?,?,?)', [$cid, $uid, $title, post('details', 1000), $due, date('c')]); $wid = (int)db()->lastInsertId();
                foreach ($studs as $s) notify_student($s, 'pen', 'New homework: "' . $title . '"' . ($due ? ' - due ' . nice_date($due, 'en') : ''), 'کار خانگی نو: «' . $title . '»' . ($due ? ' - تحویل ' . nice_date($due, 'fa') : ''), url('sub', ['k' => 'work', 'r' => $wid]));
                notify(admin_ids(), 'pen', $u['name'] . ' set homework "' . $title . '" for ' . $c['name'], $u['name'] . ' کار خانگی «' . $title . '» را به ' . $c['name'] . ' داد', url('class', ['id' => $cid, 'tab' => 'work']));
                flash(t('Homework added.', 'کار خانگی افزوده شد.')); }
        }
        if ($do === 'work_done' && ($w = one('SELECT id FROM work WHERE id=? AND class_id=?', [(int)post('work_id'), $cid]))) {
            q('DELETE FROM work_done WHERE work_id=?', [$w['id']]);
            foreach ($sids as $sid) if (isset($_POST['d'][$sid])) q('INSERT INTO work_done VALUES(?,?)', [$w['id'], $sid]);
            flash(t('Saved.', 'ذخیره شد.'));
        }
        if ($do === 'work_del') { drop_subs("s.kind='work' AND s.ref_id=? AND s.class_id=?", [(int)post('work_id'), $cid]); q('DELETE FROM work WHERE id=? AND class_id=?', [(int)post('work_id'), $cid]); flash(t('Removed.', 'حذف شد.')); }
        if ($do === 'unit_add') {
            $title = post('title', 120);
            if ($title === '') flash(t('Please type a title.', 'لطفاً عنوان بنویسید.'), 'bad');
            else q('INSERT INTO units(class_id,title,pos) VALUES(?,?,?)', [$cid, $title, (int)val('SELECT COALESCE(MAX(pos),0)+1 FROM units WHERE class_id=?', [$cid])]);
        }
        if ($do === 'unit_set' && in_array(post('status'), ['todo', 'now', 'done'], true) && ($un0 = one('SELECT * FROM units WHERE id=? AND class_id=?', [(int)post('unit_id'), $cid]))) {
            q('UPDATE units SET status=? WHERE id=?', [post('status'), $un0['id']]);
            if (post('status') === 'now' && $un0['status'] !== 'now') { foreach ($studs as $s) notify_student($s, 'book', 'New unit started: "' . $un0['title'] . '"', 'بخش نو شروع شد: «' . $un0['title'] . '»', url('sub', ['k' => 'unit', 'r' => $un0['id']])); notify(admin_ids(), 'book', $u['name'] . ' started the unit "' . $un0['title'] . '" in ' . $c['name'], $u['name'] . ' بخش «' . $un0['title'] . '» را در ' . $c['name'] . ' شروع کرد', url('class', ['id' => $cid, 'tab' => 'units'])); }
        }
        if ($do === 'unit_del') drop_subs("s.kind='unit' AND s.ref_id=? AND s.class_id=?", [(int)post('unit_id'), $cid]);
        if ($do === 'unit_del') q('DELETE FROM units WHERE id=? AND class_id=?', [(int)post('unit_id'), $cid]);
        if ($do === 'exam_add') {
            $title = post('title', 120); $d = post('day', 10); $max = (float)post('max');
            if ($title === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $d) || !strtotime($d) || $max <= 0 || $max > 1000) flash(t('Please type a title, a date and what the exam is marked out of.', 'لطفاً عنوان، تاریخ و نمره کامل امتحان را بنویسید.'), 'bad');
            else { q('INSERT INTO exams(class_id,title,day,max) VALUES(?,?,?,?)', [$cid, $title, $d, $max]); flash(t('Exam added. Enter the marks below.', 'امتحان افزوده شد. نمره‌ها را پایین وارد کنید.')); }
        }
        if ($do === 'exam_save' && ($ex = one('SELECT * FROM exams WHERE id=? AND class_id=?', [(int)post('exam_id'), $cid]))) {
            foreach ($sids as $sid) {  // one row per student, never shared
                $raw = trim((string)($_POST['m'][$sid] ?? '')); $fb = mb_substr(trim((string)($_POST['f'][$sid] ?? '')), 0, 300);
                $mark = $raw === '' || !is_numeric($raw) ? null : max(0, min((float)$ex['max'], (float)$raw));
                if ($mark === null && $fb === '') q('DELETE FROM results WHERE exam_id=? AND student_id=?', [$ex['id'], $sid]);
                else { $oldm = one('SELECT mark FROM results WHERE exam_id=? AND student_id=?', [$ex['id'], $sid]);
                    q('INSERT INTO results(exam_id,student_id,mark,feedback) VALUES(?,?,?,?) ON CONFLICT(exam_id,student_id) DO UPDATE SET mark=excluded.mark, feedback=excluded.feedback', [$ex['id'], $sid, $mark, $fb]);
                    if ($mark !== null && (!$oldm || $oldm['mark'] === null || (float)$oldm['mark'] !== $mark)) foreach ($studs as $s) if ((int)$s['id'] === $sid) notify_student($s, 'badge', 'Result for "' . $ex['title'] . '": ' . nice_mark($mark) . ' / ' . nice_mark($ex['max']), 'نتیجه «' . $ex['title'] . '»: ' . nice_mark($mark) . ' / ' . nice_mark($ex['max']), './'); }
            }
            notify(admin_ids(), 'badge', $u['name'] . ' saved results for "' . $ex['title'] . '" in ' . $c['name'], $u['name'] . ' نتایج «' . $ex['title'] . '» را در ' . $c['name'] . ' ذخیره کرد', url('class', ['id' => $cid, 'tab' => 'exams']));
            flash(t('Results saved.', 'نتایج ذخیره شد.'));
        }
        if ($do === 'exam_del') { q('DELETE FROM exams WHERE id=? AND class_id=?', [(int)post('exam_id'), $cid]); flash(t('The exam and its results were removed.', 'امتحان و نتایج آن حذف شد.')); }
        if ($do === 'pts_add') {
            $amt = (int)post('amount'); $why = post('reason', 120); $who = array_values(array_filter($sids, fn($sid) => isset($_POST['w'][$sid])));
            if ($amt < 1 || $amt > 100 || $why === '' || !$who) flash(t('Please tick at least one student, choose the points and type the reason.', 'لطفاً حداقل یک شاگرد را علامت بزنید، امتیاز را انتخاب و دلیل را بنویسید.'), 'bad');
            else { foreach ($who as $sid) q('INSERT INTO points(student_id,class_id,amount,reason,by_id,day) VALUES(?,?,?,?,?,?)', [$sid, $cid, $amt, $why, $u['id'], date('Y-m-d')]); foreach ($studs as $s) if (in_array((int)$s['id'], $who, true)) notify_student($s, 'star', '+' . $amt . ' points: ' . $why, '+' . $amt . ' امتیاز: ' . $why, './'); flash(t('Points given.', 'امتیاز داده شد.')); }
        }
        if ($do === 'pts_del') { q('DELETE FROM points WHERE id=? AND class_id=?', [(int)post('pid'), $cid]); flash(t('Removed.', 'حذف شد.')); }
        if ($do === 'file_add') {
            $f = $_FILES['file'] ?? null; $sid = (int)post('student_id') ?: null; if ($sid && !in_array($sid, $sids, true)) $sid = null;
            $ext = strtolower(pathinfo((string)($f['name'] ?? ''), PATHINFO_EXTENSION));
            if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name']) || $f['size'] > FILE_MAX || $f['size'] < 1) flash(t('Please choose a file of up to 10 MB.', 'لطفاً فایلی تا ۱۰ مگابایت انتخاب کنید.'), 'bad');
            elseif (!in_array($ext, FILE_OK, true)) flash(t('This kind of file is not allowed. Allowed:', 'این نوع فایل اجازه نیست. اجازه:') . ' ' . h(implode(', ', FILE_OK)), 'bad');
            elseif ((int)val('SELECT COALESCE(SUM(size),0) FROM files WHERE class_id=?', [$cid]) + $f['size'] > 300 * 1048576) flash(t('This class has reached its 300 MB of files. Please remove old files first.', 'این صنف به ۳۰۰ مگابایت رسیده. لطفاً اول فایل‌های قدیمی را حذف کنید.'), 'bad');
            else {
                $stored = bin2hex(random_bytes(16));
                if (move_uploaded_file($f['tmp_name'], files_dir() . '/' . $stored)) { $nm = mb_substr(basename((string)$f['name']), -120); q('INSERT INTO files(class_id,student_id,title,name,stored,size,by_id,created) VALUES(?,?,?,?,?,?,?,?)', [$cid, $sid, post('title', 120) ?: $nm, $nm, $stored, (int)$f['size'], $u['id'], date('c')]); foreach ($studs as $s) if (!$sid || (int)$s['id'] === $sid) notify_student($s, 'file', 'New file from your teacher: ' . (post('title', 120) ?: $nm), 'فایل نو از استاد: ' . (post('title', 120) ?: $nm), './'); flash(t('File added.', 'فایل افزوده شد.')); }
                else flash(t('The file could not be saved. Please try again.', 'فایل ذخیره نشد. لطفاً دوباره تلاش کنید.'), 'bad');
            }
        }
        if ($do === 'file_del') { $role === 'admin' ? drop_files('id=? AND class_id=?', [(int)post('fid'), $cid]) : drop_files('id=? AND class_id=? AND by_id=?', [(int)post('fid'), $cid, $u['id']]); flash(t('Removed.', 'حذف شد.')); }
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
                else { drop_files('class_id=?', [$cid]); drop_subs('s.class_id=?', [$cid]); q('DELETE FROM classes WHERE id=?', [$cid]); flash(t('Class removed.', 'صنف حذف شد.')); go(url('classes')); }
            }
        }
        go($back());
    }
    $tabs = ['att' => t('Attendance', 'حاضری'), 'work' => t('Homework', 'کار خانگی'), 'units' => t('Units', 'بخش‌های درسی'), 'exams' => t('Exams', 'امتحانات'), 'points' => t('Points', 'امتیازها'), 'files' => t('Files', 'فایل‌ها'), 'time' => t('Timetable', 'تقسیم اوقات')];
    $b = '<div class="pp-head"><span class="pill">' . h($c['teacher'] ?? t('No teacher yet', 'هنوز استاد ندارد')) . '</span><h1>' . h($c['name']) . '</h1><p class="pp-mut">' . count($studs) . ' ' . (count($studs) === 1 ? t('student', 'شاگرد') : t('students', 'شاگرد')) . '</p></div><div class="pp-tabs">';
    foreach ($tabs as $k => $n) $b .= '<a href="' . url('class', ['id' => $cid, 'tab' => $k]) . '"' . ($tab === $k ? ' class="on"' : '') . '>' . h($n) . '</a>';
    $b .= '<a href="' . url('reports', ['id' => $cid]) . '">' . t('Progress and reports', 'پیشرفت و گزارش‌ها') . '</a>';
    $b .= '</div>';
    if (in_array($tab, ['att', 'work', 'exams', 'points'], true)) $b .= term_bar('class', ['id' => $cid, 'tab' => $tab]);
    $none = '<p class="pp-mut">' . t('This class has no students yet. An admin can add them under Students.', 'این صنف هنوز شاگرد ندارد. مدیر می‌تواند از بخش شاگردان اضافه کند.') . '</p>';
    if ($tab === 'att') {
        $got = []; foreach (all('SELECT * FROM attendance WHERE class_id=? AND day=?', [$cid, $day]) as $r) $got[(int)$r['student_id']] = $r;
        $tot = []; foreach (all('SELECT student_id, status, COUNT(*) n FROM attendance WHERE class_id=?' . tw('day') . ' GROUP BY student_id, status', [$cid]) as $r) $tot[(int)$r['student_id']][$r['status']] = (int)$r['n'];
        $b .= '<div class="pp-card"><form method="get" class="pp-row" action="./"><input type="hidden" name="p" value="class"><input type="hidden" name="id" value="' . $cid . '"><label>' . t('Class date', 'تاریخ درس') . '<input type="date" name="day" value="' . h($day) . '" max="' . date('Y-m-d') . '"></label><button class="btn b2">' . t('Show', 'نمایش') . '</button></form>';
        if (!$studs) $b .= $none;
        else {
            $b .= '<form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="att"><input type="hidden" name="day" value="' . h($day) . '"><p class="pp-allp"><button type="button" class="btn b2" data-allp>' . ico('check') . ' ' . t('Mark everyone present', 'همه حاضر') . '</button><span class="pp-mut sm">' . t('Then change only the students who are absent, late or excused, and press Save.', 'بعد فقط شاگردان غیرحاضر، ناوقت یا معذور را تغییر دهید و ذخیره را بزنید.') . '</span></p><div class="pp-att">';
            foreach ($studs as $s) {
                $sid = (int)$s['id']; $cur = $got[$sid]['status'] ?? '';
                $b .= '<div class="pp-arow"><span class="pp-pn">' . avatar(pid($s), $s['name'], 'sm') . '<b>' . h($s['name']) . '</b></span><div class="pp-seg">';
                foreach (ATT as $a) $b .= '<label class="a' . $a . '"><input type="radio" name="s[' . $sid . ']" value="' . $a . '"' . ($cur === $a ? ' checked' : '') . '><span>' . h(att_name($a)) . '</span></label>';
                $b .= '</div><input class="pp-note" name="n[' . $sid . ']" maxlength="120" placeholder="' . t('Note (optional)', 'یادداشت (اختیاری)') . '" value="' . h($got[$sid]['note'] ?? '') . '"></div>';
            }
            $b .= '</div><button class="btn b1">' . t('Save attendance', 'ذخیره حاضری') . '</button></form></div><div class="pp-card"><h2>' . t('Totals so far', 'مجموع تا حالا') . '</h2><div class="pp-scroll"><table class="pp-t"><thead><tr><th>' . t('Student', 'شاگرد') . '</th>';
            foreach (ATT as $a) $b .= '<th>' . h(att_name($a)) . '</th>';
            $b .= '</tr></thead><tbody>';
            foreach ($studs as $s) { $b .= '<tr><td><b>' . h($s['name']) . '</b></td>'; foreach (ATT as $a) $b .= '<td data-l="' . h(att_name($a)) . '">' . (int)($tot[(int)$s['id']][$a] ?? 0) . '</td>'; $b .= '</tr>'; }
            $b .= '</tbody></table></div>';
        }
        $b .= '</div>';
    }
    if ($tab === 'work') {
        $units = array_column(all('SELECT id,title FROM units WHERE class_id=? ORDER BY pos', [$cid]), 'title', 'id');
        $b .= '<div class="pp-card"><h2>' . t('Set homework', 'دادن کار خانگی') . '</h2><form method="post" class="pp-row" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="work_add"><label>' . t('Title', 'عنوان') . '<input name="title" required maxlength="120"></label><label>' . t('Due date', 'تاریخ تحویل') . '<input type="date" name="due"></label><label>' . t('Unit', 'بخش') . '<select name="unit_id">' . opts($units, '', t('None', 'هیچ')) . '</select></label><label class="wide">' . t('Details', 'جزئیات') . '<textarea name="details" maxlength="1000" rows="2"></textarea></label><button class="btn b1">' . t('Add homework', 'افزودن') . '</button></form></div>';
        $works = all('SELECT w.*, un.title AS unit FROM work w LEFT JOIN units un ON un.id=w.unit_id WHERE w.class_id=?' . tw('substr(w.created,1,10)') . ' ORDER BY w.id DESC', [$cid]);
        foreach ($works as $w) {
            $done = array_map('intval', array_column(all('SELECT student_id FROM work_done WHERE work_id=?', [$w['id']]), 'student_id'));
            $b .= '<div class="pp-card"><div class="pp-wh"><div><h3>' . h($w['title']) . '</h3><p class="pp-mut">' . ($w['due'] ? t('Due', 'تحویل') . ' ' . h(nice_date($w['due'])) : t('No due date', 'بدون تاریخ')) . ($w['unit'] ? ' · ' . h($w['unit']) : '') . '</p></div><form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="work_del"><input type="hidden" name="work_id" value="' . (int)$w['id'] . '"><button class="pp-link bad">' . t('Remove', 'حذف') . '</button></form></div>' . ($w['details'] !== '' ? '<p>' . nl2br(h($w['details'])) . '</p>' : '');
            $ns = (int)val("SELECT COUNT(*) FROM subs WHERE kind='work' AND ref_id=? AND status='sent'", [$w['id']]); $na = (int)val("SELECT COUNT(*) FROM subs WHERE kind='work' AND ref_id=? AND status<>'open'", [$w['id']]);
            $b .= '<p class="pp-subb"><a class="btn b2" href="' . url('sub', ['k' => 'work', 'r' => $w['id']]) . '">' . ico('inbox') . ' ' . t('Submissions', 'تحویل‌ها') . ' (' . $na . ')</a>' . ($ns ? ' <span class="pp-chip sSent">' . $ns . ' ' . t('to check', 'برای بررسی') . '</span>' : '') . '</p>';
            if ($studs) {
                $b .= '<form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="work_done"><input type="hidden" name="work_id" value="' . (int)$w['id'] . '"><p class="pp-mut sm">' . t('Or tick the students who finished it on paper:', 'یا شاگردانی که روی کاغذ تمام کرده‌اند را علامت بزنید:') . '</p><div class="pp-ticks">';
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
        foreach ($us as $i => $un) $b .= '<div class="pp-urow"><span class="pp-n">' . ($i + 1) . '</span><b>' . h($un['title']) . '</b><a class="pp-link" href="' . url('sub', ['k' => 'unit', 'r' => $un['id']]) . '">' . t('Submissions', 'تحویل‌ها') . (($nu = (int)val("SELECT COUNT(*) FROM subs WHERE kind='unit' AND ref_id=? AND status='sent'", [$un['id']])) ? ' (' . $nu . ' ' . t('to check', 'برای بررسی') . ')' : '') . '</a><form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="unit_set"><input type="hidden" name="unit_id" value="' . (int)$un['id'] . '"><select name="status">' . opts(['todo' => unit_name('todo'), 'now' => unit_name('now'), 'done' => unit_name('done')], $un['status']) . '</select><button class="btn b2">' . t('Save', 'ذخیره') . '</button></form><form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="unit_del"><input type="hidden" name="unit_id" value="' . (int)$un['id'] . '"><button class="pp-link bad">' . t('Remove', 'حذف') . '</button></form></div>';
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
    if ($tab === 'exams') {
        $b .= '<div class="pp-card"><h2>' . t('Add an exam', 'افزودن امتحان') . '</h2><form method="post" class="pp-row" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="exam_add"><label>' . t('Title', 'عنوان') . '<input name="title" required maxlength="120"></label><label>' . t('Date', 'تاریخ') . '<input type="date" name="day" required value="' . date('Y-m-d') . '"></label><label>' . t('Marked out of', 'نمره کامل') . '<input type="number" name="max" required min="1" max="1000" step="1" value="20" dir="ltr"></label><button class="btn b1">' . t('Add exam', 'افزودن') . '</button></form></div>';
        $exs = all('SELECT * FROM exams WHERE class_id=?' . tw('day') . ' ORDER BY day DESC, id DESC', [$cid]);
        foreach ($exs as $ex) {
            $res = []; foreach (all('SELECT * FROM results WHERE exam_id=?', [$ex['id']]) as $r) $res[(int)$r['student_id']] = $r;
            $b .= '<div class="pp-card"><div class="pp-wh"><div><h3>' . h($ex['title']) . '</h3><p class="pp-mut">' . h(nice_date($ex['day'])) . ' · ' . t('out of', 'از') . ' ' . h(nice_mark($ex['max'])) . '</p></div><form method="post" action="' . $back() . '" class="pp-inl">' . csrf() . '<input type="hidden" name="do" value="exam_del"><input type="hidden" name="exam_id" value="' . (int)$ex['id'] . '"><label class="pp-check"><input type="checkbox" required> ' . t('Remove for all students', 'حذف برای همه شاگردان') . '</label><button class="pp-link bad">' . t('Remove', 'حذف') . '</button></form></div>';
            if ($studs) {
                $b .= '<form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="exam_save"><input type="hidden" name="exam_id" value="' . (int)$ex['id'] . '"><div class="pp-att">';
                foreach ($studs as $st) { $sid = (int)$st['id']; $b .= '<div class="pp-arow ex"><b>' . h($st['name']) . '</b><input type="number" name="m[' . $sid . ']" min="0" max="' . h(nice_mark($ex['max'])) . '" step="0.5" dir="ltr" placeholder="' . t('Mark', 'نمره') . '" value="' . h(nice_mark($res[$sid]['mark'] ?? null)) . '"><input class="pp-note" name="f[' . $sid . ']" maxlength="300" placeholder="' . t('Feedback for this student', 'نظر برای این شاگرد') . '" value="' . h($res[$sid]['feedback'] ?? '') . '"></div>'; }
                $b .= '</div><button class="btn b1">' . t('Save results', 'ذخیره نتایج') . '</button></form>';
            } else $b .= $none;
            $b .= '</div>';
        }
        if (!$exs) $b .= '<div class="pp-card"><p class="pp-mut">' . t('No exams in this term yet.', 'در این ترم هنوز امتحانی نیست.') . '</p></div>';
    }
    if ($tab === 'points') {
        $b .= '<div class="pp-card"><h2>' . t('Give points', 'دادن امتیاز') . '</h2>';
        if ($studs) {
            $b .= '<form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="pts_add"><div class="pp-ticks">';
            foreach ($studs as $st) $b .= '<label class="pp-check"><input type="checkbox" name="w[' . (int)$st['id'] . ']"> ' . h($st['name']) . '</label>';
            $b .= '</div><div class="pp-row"><label>' . t('Points', 'امتیاز') . '<select name="amount">' . opts([1 => 1, 2 => 2, 5 => 5, 10 => 10, 20 => 20], 5) . '</select></label><label class="wide2">' . t('Reason', 'دلیل') . '<input name="reason" required maxlength="120" placeholder="' . t('For example: memorised Surah al-Ikhlas', 'مثلاً: حفظ سوره اخلاص') . '"></label><button class="btn b1">' . t('Give points', 'دادن امتیاز') . '</button></div></form>';
        } else $b .= $none;
        $b .= '</div><div class="pp-card"><h2>' . t('Leaderboard', 'جدول امتیازها') . '</h2>';
        foreach (leaderboard($cid) as $i => $r) $b .= '<div class="pp-urow"><span class="pp-n' . ($i < 3 && $r['pts'] > 0 ? ' top' : '') . '">' . ($i + 1) . '</span><b>' . h($r['name']) . '</b><span class="pp-pts">' . (int)$r['pts'] . '</span></div>';
        $b .= '</div><div class="pp-card"><h2>' . t('Points given', 'امتیازهای داده شده') . '</h2>';
        $ps = all('SELECT p.*, s.name FROM points p JOIN students s ON s.id=p.student_id WHERE p.class_id=?' . tw('p.day') . ' ORDER BY p.id DESC LIMIT 40', [$cid]);
        foreach ($ps as $r) $b .= '<div class="pp-urow"><b>' . h($r['name']) . '</b><span>' . h($r['reason']) . '</span><span class="pp-mut sm">' . h(nice_date($r['day'])) . '</span><span class="pp-chip aP" dir="ltr">+' . (int)$r['amount'] . '</span><form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="pts_del"><input type="hidden" name="pid" value="' . (int)$r['id'] . '"><button class="pp-link bad">' . t('Remove', 'حذف') . '</button></form></div>';
        $b .= ($ps ? '' : '<p class="pp-mut">' . t('No points given in this term yet.', 'در این ترم هنوز امتیازی داده نشده.') . '</p>') . '</div>';
    }
    if ($tab === 'files') {
        $so = array_column($studs, 'name', 'id');
        $b .= '<div class="pp-card"><h2>' . t('Add a file', 'افزودن فایل') . '</h2><form method="post" enctype="multipart/form-data" class="pp-row" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="file_add"><label>' . t('Title', 'عنوان') . '<input name="title" maxlength="120"></label><label>' . t('For', 'برای') . '<select name="student_id">' . opts($so, '', t('The whole class', 'همه صنف')) . '</select></label><label>' . t('File (up to 10 MB)', 'فایل (تا ۱۰ مگابایت)') . '<input type="file" name="file" required accept=".' . implode(',.', FILE_OK) . '"></label><button class="btn b1">' . t('Add file', 'افزودن') . '</button></form><p class="pp-mut sm" style="margin-top:12px">' . t('A file for one student is seen only by that student. Allowed:', 'فایلِ یک شاگرد را فقط همان شاگرد می‌بیند. اجازه:') . ' ' . h(implode(', ', FILE_OK)) . '</p></div><div class="pp-card">';
        $fs = all('SELECT f.*, s.name AS sname FROM files f LEFT JOIN students s ON s.id=f.student_id WHERE f.class_id=? ORDER BY f.id DESC', [$cid]);
        foreach ($fs as $f) $b .= '<div class="pp-urow"><b><a class="pp-link" href="' . url('file', ['id' => $f['id']]) . '">' . h($f['title']) . '</a></b><span class="pp-chip' . ($f['sname'] ? ' aL' : '') . '">' . h($f['sname'] ?? t('Whole class', 'همه صنف')) . '</span><span class="pp-mut sm">' . h(nice_size((int)$f['size'])) . ' · ' . h(nice_date($f['created'])) . '</span>' . ($role === 'admin' || (int)$f['by_id'] === (int)$u['id'] ? '<form method="post" action="' . $back() . '">' . csrf() . '<input type="hidden" name="do" value="file_del"><input type="hidden" name="fid" value="' . (int)$f['id'] . '"><button class="pp-link bad">' . t('Delete', 'حذف') . '</button></form>' : '') . '</div>';
        $b .= ($fs ? '' : '<p class="pp-mut">' . t('No files yet.', 'هنوز فایلی نیست.') . '</p>') . '</div>';
    }
    if ($role === 'coordinator' && $tab !== 'att') $b = '<div class="pp-ro"><div class="pp-flash">' . t('You can look at this page. Changes here are made by the teacher or admin.', 'شما این صفحه را دیده می‌توانید. تغییرات را استاد یا مدیر انجام می‌دهد.') . '</div>' . $b . '</div>';
    page($c['name'], $b, $role === 'admin' ? 'classes' : '');
}

/* ---------- home ---------- */
$tm = term();
$b = '<div class="pp-hero"><div><span class="pp-hpill">' . h(role_name($u['role'])) . '</span><h1>' . t('Salaam,', 'سلام،') . ' ' . h($u['name']) . '</h1><p>' . h(nice_date(date('Y-m-d'))) . ($tm ? ' · ' . h($tm['name']) : '') . '</p></div><a href="' . url('profile') . '">' . avatar((int)$u['id'], $u['name'], 'big') . '</a></div>';
$b .= '<!--alarm--><!--todo-->';
$newn = all('SELECT * FROM notes WHERE uid=? AND seen=0 ORDER BY id DESC LIMIT 5', [$u['id']]);
if ($newn) {
    $nall = unseen((int)$u['id']);
    $b .= '<div class="pp-card pp-notel pp-newn"><h2>' . ico('bell') . ' ' . t('New for you', 'تازه برای شما') . ' <span class="pp-chip aA">' . $nall . '</span></h2>';
    foreach ($newn as $x) $b .= note_row($x);
    $b .= '<p style="margin-top:12px"><a class="pp-link" href="' . url('inbox') . '">' . t('See all notifications', 'دیدن همه اطلاعیه‌ها') . '</a></p></div>';
}
if ($role === 'admin') {
    $n = fn(string $sql) => (int)val($sql);
    $nwl = $n("SELECT COUNT(*) FROM members WHERE kind<>'classes' AND status='ok' AND welcomed=''");   // reminder: approved members who have not had their welcome yet; it goes away once they are all sent
    $ncx = $n("SELECT COUNT(*) FROM cancels WHERE status='open'");
    if ($ncx) $b .= '<a class="pp-remind" href="' . url('cancels') . '"><i>' . ico('swap') . '</i><span><b>' . $ncx . ' ' . ($ncx === 1 ? t('cancellation request is waiting for your decision', 'درخواست لغو کلاس منتظر تصمیم شماست') : t('cancellation requests are waiting for your decision', 'درخواست لغو کلاس منتظر تصمیم شماست')) . '</b><small>' . t('Tap to open. Nothing changes for the family until you approve.', 'برای باز کردن بزنید. تا تأیید نکنید برای خانواده چیزی تغییر نمی‌کند.') . '</small></span></a>';
    if ($nwl) $b .= '<a class="pp-remind" href="' . url('members', ['f' => 'nowel']) . '"><i>' . ico('bell') . '</i><span><b>' . $nwl . ' ' . ($nwl === 1 ? t('approved member has not had the welcome message yet', 'عضو تأیید شده هنوز پیام خوش‌آمدید نگرفته است') : t('approved members have not had the welcome message yet', 'عضو تأیید شده هنوز پیام خوش‌آمدید نگرفته‌اند')) . '</b><small>' . t('Tap here to send it. This reminder goes away when all are sent.', 'برای فرستادن اینجا را بزنید. وقتی همه فرستاده شد، این یادآوری برداشته می‌شود.') . '</small></span><em>' . t('Send now', 'فرستادن') . '</em></a>';
    $b .= '<div class="pp-grid">';
    $nst = $n('SELECT COUNT(*) FROM students WHERE active=1'); $ncl = $n('SELECT COUNT(*) FROM classes');
    foreach ([['regs', 'inbox', 'gold', t('New registrations', 'ثبت نام‌های نو'), $n("SELECT COUNT(*) FROM registrations WHERE status='new'")], ['students', 'cap', 'green', t('Students', 'شاگردان'), $nst], ['classes', 'book', 'turq', t('Classes', 'صنف‌ها'), $ncl], ['users', 'badge', 'ink', t('Staff accounts', 'حساب‌های کارمندان'), $n("SELECT COUNT(*) FROM users WHERE active=1 AND role IN ('admin','teacher','coordinator')")]] as [$pg, $ic, $col, $label, $num])
        $b .= '<a class="pp-card pp-tile pp-stat ' . $col . '" href="' . url($pg) . '"><i>' . ico($ic) . '</i><span class="pp-big">' . $num . '</span><h3>' . h($label) . '</h3></a>';
    $lb = (string)val("SELECT v FROM meta WHERE k='backup_at'");
    if ($nst && (!$lb || strtotime($lb) < time() - 30 * 86400)) $b .= '</div><div class="pp-lock">' . ico('file') . '<span>' . ($lb ? t('The last backup was on', 'آخرین بک‌اپ:') . ' ' . h(nice_date($lb)) . '. ' : t('No backup has been downloaded yet.', 'هنوز بک‌اپ دانلود نشده.') . ' ') . '<a class="pp-link" href="' . url('backup') . '">' . t('Download a backup now', 'همین حالا بک‌اپ بگیرید') . '</a></span></div><div>';
    $b .= '</div><div class="pp-quick">';
    foreach ([['students', 'cap', t('Add a student', 'افزودن شاگرد')], ['classes', 'book', t('Add a class', 'افزودن صنف')], ['notices', 'bell', t('Post a notice', 'نوشتن اعلان')], ['users', 'badge', t('Add a teacher', 'افزودن استاد')], ['help', 'lock', t('Forgot password?', 'رمز فراموش شده؟')], ['terms', 'cal', t('Terms', 'ترم‌ها')]] as [$pg, $ic, $label]) $b .= '<a href="' . url($pg) . '">' . ico($ic) . '<span>' . h($label) . '</span></a>';
    $b .= '</div><div class="pp-cols">';
    $b .= '<div class="pp-card"><h3>' . ico('inbox') . ' ' . t('Latest registrations', 'تازه‌ترین ثبت نام‌ها') . '</h3>';
    $lr = all('SELECT * FROM registrations ORDER BY id DESC LIMIT 5');
    foreach ($lr as $r) $b .= '<div class="pp-line"><span><b>' . h($r['name']) . '</b><small>' . h(nice_date($r['created'])) . '</small></span><span class="pp-chip ' . ($r['status'] === 'new' ? 'aL' : ($r['status'] === 'approved' ? 'aP' : 'aE')) . '">' . ($r['status'] === 'new' ? t('New', 'نو') : ($r['status'] === 'approved' ? t('Approved', 'تأیید شده') : t('Closed', 'بسته'))) . '</span></div>';
    $b .= ($lr ? '<p style="margin-top:12px"><a class="pp-link" href="' . url('regs') . '">' . t('See all', 'دیدن همه') . '</a></p>' : '<p class="pp-mut">' . t('No registrations yet. Families register from the website.', 'هنوز ثبت نامی نیست. خانواده‌ها از وب‌سایت ثبت نام می‌کنند.') . '</p>') . '</div>';
    $b .= '<div class="pp-card"><h3>' . ico('bell') . ' ' . t('Latest notices', 'تازه‌ترین اعلان‌ها') . '</h3>';
    $ln = all('SELECT n.*, c.name AS cname FROM notices n LEFT JOIN classes c ON c.id=n.class_id ORDER BY n.id DESC LIMIT 4');
    foreach ($ln as $r) $b .= '<div class="pp-line"><span><b>' . h(ntx($r, 'title')) . '</b><small>' . h(nice_date($r['created'])) . ' · ' . h($r['cname'] ?? t('Everyone', 'همه')) . '</small></span></div>';
    $b .= ($ln ? '' : '<p class="pp-mut">' . t('No notices yet.', 'هنوز اعلانی نیست.') . '</p>') . '</div></div>';
    if ($nst) {  // three small pictures of how the Maktab is going
        $wk0 = date('Y-m-d', time() - 6 * 86400); $rows = [];
        foreach (all("SELECT c.name, SUM(a.status IN ('P','L')) ok, COUNT(*) n FROM attendance a JOIN classes c ON c.id=a.class_id WHERE a.day>=? GROUP BY a.class_id ORDER BY c.name", [$wk0]) as $r) $rows[] = [$r['name'], (int)round(100 * $r['ok'] / max(1, $r['n']))];
        $b .= '<div class="pp-cols pp-charts"><div class="pp-card"><h2>' . ico('check') . ' ' . t('Attendance in the last 7 days', 'حاضری در ۷ روز گذشته') . '</h2>';
        foreach ($rows as [$nm, $pc]) $b .= '<div class="pp-exb"><span><b>' . h($nm) . '</b></span><span dir="ltr">' . $pc . '%</span><i><u style="width:' . $pc . '%" class="' . ($pc >= 80 ? 'g' : ($pc >= 60 ? 'm' : 'l')) . '"></u></i></div>';
        $b .= ($rows ? '' : '<p class="pp-mut">' . t('No attendance was marked in the last 7 days.', 'در ۷ روز گذشته حاضری ثبت نشده.') . '</p>') . '</div><div class="pp-card"><h2>' . ico('inbox') . ' ' . t('New registrations each week', 'ثبت نام‌های نو در هر هفته') . '</h2>';
        $rg = []; for ($i = 7; $i >= 0; $i--) { $ws = date('Y-m-d', strtotime('monday this week') - $i * 7 * 86400); $we = date('Y-m-d', strtotime($ws) + 6 * 86400); $rg[] = [lang() === 'fa' ? nice_date($ws) : date('j M', strtotime($ws)), (int)val('SELECT COUNT(*) FROM registrations WHERE substr(created,1,10) BETWEEN ? AND ?', [$ws, $we])]; }
        $b .= bars_svg($rg) . '</div></div>';
        $tm2 = term(); $f2 = $tm2['start'] ?? '0000-00-00'; $t2 = $tm2['finish'] ?? '9999-12-31'; $low = [];
        foreach (all("SELECT s.id, s.name, c.name AS cname, s.parent_id, (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id AND a.day BETWEEN ? AND ?) n, (SELECT COUNT(*) FROM attendance a WHERE a.student_id=s.id AND a.day BETWEEN ? AND ? AND a.status IN ('P','L')) ok, (SELECT COUNT(*) FROM work w WHERE w.class_id=s.class_id AND substr(w.created,1,10) BETWEEN ? AND ? AND NOT EXISTS (SELECT 1 FROM work_done d WHERE d.work_id=w.id AND d.student_id=s.id)) undone FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.active=1", [$f2, $t2, $f2, $t2, $f2, $t2]) as $r) {
            $pc = $r['n'] >= 3 ? (int)round(100 * $r['ok'] / $r['n']) : null;
            if (($pc !== null && $pc < 75) || $r['undone'] >= 3) $low[] = $r + ['pc' => $pc];
        }
        usort($low, fn($x, $y) => ($x['pc'] ?? 100) <=> ($y['pc'] ?? 100));
        $b .= '<div class="pp-card"><h2>' . ico('bell') . ' ' . t('Students who may need help', 'شاگردانی که شاید کمک لازم دارند') . ' <span class="pp-chip ' . ($low ? 'aA' : 'aP') . '">' . count($low) . '</span></h2><p class="pp-mut sm">' . t('This term: attendance under 75%, or 3 or more homework tasks not done.', 'این ترم: حاضری کمتر از ۷۵٪، یا ۳ کار خانگی یا بیشتر انجام نشده.') . '</p>';
        foreach (array_slice($low, 0, 8) as $r) $b .= '<a class="pp-line pp-sl" href="' . url('progress', ['id' => $r['id']]) . '"><span class="pp-pn">' . avatar(pid($r), $r['name'], 'sm') . '<span><b>' . h($r['name']) . '</b><small>' . h($r['cname'] ?? '') . '</small></span></span><span>' . ($r['pc'] !== null && $r['pc'] < 75 ? '<span class="pp-chip aA">' . t('Attendance', 'حاضری') . ' ' . $r['pc'] . '%</span> ' : '') . ($r['undone'] >= 3 ? '<span class="pp-chip aL">' . (int)$r['undone'] . ' ' . t('homework not done', 'کار خانگی انجام نشده') . '</span>' : '') . '</span></a>';
        $b .= ($low ? (count($low) > 8 ? '<p class="pp-mut sm">' . t('Showing the first 8.', '۸ نفر اول نشان داده شده.') . '</p>' : '') : '<p class="pp-mut">' . t('Nobody right now. Well done!', 'فعلاً هیچ‌کس. آفرین!') . '</p>') . '</div>';
    }
    if (!$ncl || !$nst) $b .= '<div class="pp-card"><h2>' . t('Getting started', 'شروع کار') . '</h2><ol class="pp-steps"><li>' . t('Add teacher accounts under Staff accounts.', 'در بخش حساب‌های کارمندان، حساب استادان را بسازید.') . '</li><li>' . t('Add each class, choose its teacher and set its times.', 'هر صنف را اضافه کنید، استاد و اوقات آن را تعیین کنید.') . '</li><li>' . t('Approve new registrations, or add students yourself. Each student gets their own login.', 'ثبت نام‌های نو را تأیید کنید یا خودتان شاگرد اضافه کنید. هر شاگرد حساب خودش را می‌گیرد.') . '</li></ol></div>';
}
if ($role === 'teacher' || $role === 'admin') {
    $mine = all('SELECT c.*, (SELECT COUNT(*) FROM students s WHERE s.class_id=c.id AND s.active=1) AS n FROM classes c WHERE c.teacher_id=? ORDER BY c.name', [$u['id']]);
    if ($mine || $role === 'teacher') {
        $b .= '<h2 class="pp-h2">' . t('My classes', 'صنف‌های من') . '</h2><div class="pp-grid">';
        foreach ($mine as $c) $b .= '<a class="pp-card pp-tile" href="' . url('class', ['id' => $c['id']]) . '"><i class="pp-ti">' . ico('book') . '</i><h3>' . h($c['name']) . '</h3><span class="pp-chip">' . (int)$c['n'] . ' ' . ((int)$c['n'] === 1 ? t('student', 'شاگرد') : t('students', 'شاگرد')) . '</span><p>' . t('Mark attendance, set homework, update units', 'حاضری، کار خانگی و بخش‌های درسی') . '</p></a>';
        $b .= ($mine ? '' : '<div class="pp-card"><p class="pp-mut">' . t('No class has been given to you yet. Please ask the admin.', 'هنوز صنفی به شما داده نشده. لطفاً از مدیر بپرسید.') . '</p></div>') . '</div>';
    }
}
if ($role === 'teacher' || $role === 'admin') {
    $lk = all('SELECT u.* FROM users u WHERE u.lock_until>?' . ($role === 'teacher' ? " AND u.role IN ('student','family') AND EXISTS(SELECT 1 FROM students s JOIN classes c ON c.id=s.class_id WHERE s.parent_id=u.id AND c.teacher_id=" . (int)$u['id'] . ')' : '') . ' ORDER BY u.lock_until DESC LIMIT 20', [time()]);
    if ($lk) {
        $b .= '<div class="pp-card pp-miss"><h2>' . ico('lock') . ' ' . t('Locked accounts', 'حساب‌های قفل‌شده') . ' <span class="pp-chip aA">' . count($lk) . '</span></h2><p class="pp-mut sm">' . t('5 wrong tries lock an account for 30 minutes. If the person contacts you and you are sure it is them, unlock it here. Forgotten password? An admin gives a new one under Login help.', '۵ تلاش اشتباه حساب را ۳۰ دقیقه قفل می‌کند. اگر شخص با شما تماس گرفت و مطمئن هستید خودش است، اینجا باز کنید. رمز فراموش شده؟ مدیر در «کمک ورود» رمز نو می‌دهد.') . '</p>';
        foreach ($lk as $r) $b .= '<div class="pp-line pp-sl"><span class="pp-pn">' . avatar((int)$r['id'], $r['name'], 'sm') . '<span><b>' . h($r['name']) . '</b><small>' . h(role_name($r['role'])) . ' · ' . t('locked until', 'قفل تا') . ' ' . date('g:i a', (int)$r['lock_until']) . '</small></span></span><form method="post" action="' . url('unlock') . '">' . csrf() . '<input type="hidden" name="id" value="' . (int)$r['id'] . '"><button class="btn b2">' . t('Unlock', 'باز کردن') . '</button></form></div>';
        $b .= '</div>';
    }
}
if ($role === 'admin') {
    $fg = all('SELECT * FROM users WHERE forgot_at IS NOT NULL AND active=1 AND id<>? ORDER BY forgot_at DESC LIMIT 20', [$u['id']]);
    if ($fg) {
        $b .= '<div class="pp-card pp-miss"><h2>' . ico('lock') . ' ' . t('Asked for a new password', 'درخواست رمز نو') . ' <span class="pp-chip aA">' . count($fg) . '</span></h2><p class="pp-mut sm">' . t('First make sure it is really the person: call the phone number we have on file. Then open the line and give a temporary password.', 'اول مطمئن شوید خود شخص است: به شماره‌ای که داریم زنگ بزنید. بعد خط را باز کنید و رمز موقت بدهید.') . '</p>';
        foreach ($fg as $r) $b .= '<a class="pp-line pp-sl" href="' . url('help', ['q' => $r['login']]) . '"><span class="pp-pn">' . avatar((int)$r['id'], $r['name'], 'sm') . '<span><b>' . h($r['name']) . '</b><small>' . h(role_name($r['role'])) . ' · ' . h(nice_when((string)$r['forgot_at'])) . '</small></span></span><span class="btn b2 pp-sbtn">' . t('Open', 'باز کردن') . '</span></a>';
        $b .= '</div>';
    }
}
if ($role === 'teacher' || $role === 'admin' || $role === 'coordinator') {
    $miss = all("SELECT a.*, s.name AS sname, s.parent_id, c.name AS cname FROM attendance a JOIN students s ON s.id=a.student_id JOIN classes c ON c.id=a.class_id WHERE a.status IN ('A','L') AND a.why=''" . ($role === 'teacher' ? ' AND c.teacher_id=' . (int)$u['id'] : '') . ' ORDER BY a.day DESC, a.id DESC LIMIT 12');
    if ($miss) {
        $b .= '<div class="pp-card pp-miss"><h2>' . ico('clock') . ' ' . t('Absent or late, no reason yet', 'غیرحاضر یا ناوقت، هنوز بدون دلیل') . ' <span class="pp-chip aA">' . count($miss) . '</span></h2><p class="pp-mut sm">' . t('The family has a reminder that stays until they answer. If they told you the reason, open the line and write it.', 'خانواده یک یادآوری دارد که تا جواب ندهند می‌ماند. اگر دلیل را به شما گفتند، خط را باز کنید و بنویسید.') . '</p>';
        foreach ($miss as $r) $b .= '<a class="pp-line pp-sl" href="' . url('why', ['id' => $r['id']]) . '"><span class="pp-pn">' . avatar(pid($r), $r['sname'], 'sm') . '<span><b>' . h($r['sname']) . '</b><small>' . h($r['cname']) . ' · ' . h(nice_date($r['day'])) . '</small></span></span><span class="pp-chip a' . h($r['status']) . '">' . h(att_name($r['status'])) . '</span></a>';
        $b .= '</div>';
    }
}
if ($role === 'teacher' || $role === 'admin') {
    $wait = all("SELECT b.*, s.name AS sname, s.parent_id, c.name AS cname, COALESCE(w.title, un.title) AS title FROM subs b JOIN students s ON s.id=b.student_id JOIN classes c ON c.id=b.class_id LEFT JOIN work w ON b.kind='work' AND w.id=b.ref_id LEFT JOIN units un ON b.kind='unit' AND un.id=b.ref_id WHERE b.status='sent'" . ($role === 'teacher' ? ' AND c.teacher_id=' . (int)$u['id'] : '') . ' ORDER BY b.sent LIMIT 10');
    if ($wait) {
        $b .= '<div class="pp-card pp-notes"><h2>' . ico('inbox') . ' ' . t('Work waiting to be checked', 'کارهای منتظر بررسی') . '</h2>';
        foreach ($wait as $r) $b .= '<a class="pp-line pp-sl" href="' . url('sub', ['k' => $r['kind'], 'r' => $r['ref_id'], 's' => $r['student_id']]) . '"><span class="pp-pn">' . avatar(pid($r), $r['sname'], 'sm') . '<span><b>' . h($r['sname']) . '</b><small>' . h((string)$r['title']) . ' · ' . h($r['cname']) . ' · ' . h(nice_when((string)$r['sent'])) . '</small></span></span>' . sub_chip('sent') . '</a>';
        $b .= '</div>';
    }
}
if ($role === 'coordinator') {
    $b .= '<h2 class="pp-h2">' . t('All classes', 'همه صنف‌ها') . '</h2><div class="pp-grid">';
    foreach (all('SELECT c.*, t.name AS teacher, (SELECT COUNT(*) FROM students s WHERE s.class_id=c.id AND s.active=1) AS n FROM classes c LEFT JOIN users t ON t.id=c.teacher_id ORDER BY c.name') as $c) $b .= '<a class="pp-card pp-tile" href="' . url('class', ['id' => $c['id']]) . '"><i class="pp-ti">' . ico('book') . '</i><h3>' . h($c['name']) . '</h3><p>' . h($c['teacher'] ?? t('No teacher yet', 'هنوز استاد ندارد')) . '</p><span class="pp-chip">' . (int)$c['n'] . ' ' . ((int)$c['n'] === 1 ? t('student', 'شاگرد') : t('students', 'شاگرد')) . '</span></a>';
    $b .= '</div>';
}
if ($role === 'student') {
    foreach (all("SELECT c.*, s.name AS sname FROM cancels c JOIN students s ON s.id=c.student_id WHERE c.user_id=? AND (c.status='open' OR (c.status='ok' AND c.last_day>=?)) ORDER BY c.id", [$u['id'], date('Y-m-d')]) as $cx)
        $b .= '<a class="pp-remind pp-cxhome" href="' . url('cancel') . '"><i>' . ico('swap') . '</i><span><b>' . h($cx['sname']) . ': ' . ($cx['status'] === 'open' ? t('cancellation request is with the Maktab', 'درخواست لغو کلاس نزد مکتب است') : t('cancellation approved, last day', 'لغو تأیید شد، آخرین روز') . ' ' . h(nice_date((string)$cx['last_day']))) . '</b><small>' . ($cx['status'] === 'open' ? t('Classes continue as normal until it is approved. Tap to see it or withdraw it.', 'تا تأیید نشده، کلاس‌ها مثل همیشه ادامه دارد. برای دیدن یا پس گرفتن بزنید.') : t('Tap to see the details.', 'برای دیدن جزئیات بزنید.')) . '</small></span></a>';
    $b .= term_bar('');
    $ns = all('SELECT n.*, c.name AS cname FROM notices n LEFT JOIN classes c ON c.id=n.class_id WHERE n.class_id IS NULL OR n.class_id IN (SELECT class_id FROM students WHERE parent_id=? AND active=1) ORDER BY n.id DESC LIMIT 5', [$u['id']]);
    if ($ns) {
        $b .= '<div class="pp-card pp-notes"><h2>' . ico('bell') . ' ' . t('Notices', 'اعلان‌ها') . '</h2>';
        foreach ($ns as $n) $b .= '<div class="pp-note1"><b>' . h(ntx($n, 'title')) . '</b><small>' . h(nice_date($n['created'])) . ($n['cname'] ? ' · ' . h($n['cname']) : '') . '</small>' . (ntx($n, 'body') !== '' ? '<p>' . nl2br(h(ntx($n, 'body'))) . '</p>' : '') . '</div>';
        $b .= '</div>';
    }
    $kids = all('SELECT s.*, c.name AS cname, t.name AS teacher, t.id AS tid FROM students s LEFT JOIN classes c ON c.id=s.class_id LEFT JOIN users t ON t.id=c.teacher_id WHERE s.parent_id=? AND s.active=1' . ($kid ? ' AND s.id=' . $kid : '') . ' ORDER BY s.name', [$u['id']]);
    if ($fam && $kids) $b .= '<div class="pp-view"><span class="pp-pn">' . avatar(pid($kids[0]), $kids[0]['name'], 'md') . '<span><small>' . t('You are looking at', 'شما صفحه این فرزند را می‌بینید') . '</small><b>' . h($kids[0]['name']) . '</b></span></span>' . (count($famkids) > 1 ? '<a class="btn b2" href="' . url('kid') . '">' . ico('swap') . ' ' . t('Switch child', 'تغییر فرزند') . (($oth = array_sum(array_map(fn($x) => (int)$x['id'] === (int)$kids[0]['id'] ? 0 : count(kid_todo($x)), $famkids))) ? ' <b class="pp-dot" title="' . t('Another child has something to do', 'فرزند دیگر کاری برای انجام دارد') . '">' . $oth . '</b>' : '') . '</a>' : '') . '</div>';
    $td = []; foreach ($kids as $k0) foreach (kid_todo($k0) as $x) if ($x[0] !== 'clock') $td[] = $x;
    if ($td) {
        $tc = '<div class="pp-card pp-todo"><h2>' . ico('pen') . ' ' . t('To do now', 'کارهای حالا') . ' <span class="pp-chip aA">' . count($td) . '</span></h2>';
        foreach (array_slice($td, 0, 6) as $x) $tc .= '<a class="pp-line pp-sl" href="' . $x[3] . '"><span><b>' . h($x[1]) . '</b><small><span class="pp-chip ' . $x[4] . '">' . h($x[2]) . '</span></small></span><span class="btn b1 pp-sbtn">' . t('Open', 'باز کردن') . '</span></a>';
        $b = str_replace('<!--todo-->', $tc . (count($td) > 6 ? '<p class="pp-mut sm" style="margin-top:10px">' . t('More is listed under Homework below.', 'بقیه در بخش کار خانگی پایین است.') . '</p>' : '') . '</div>', $b);
    } elseif ($kids && array_filter($kids, fn($x) => $x['class_id'])) $b = str_replace('<!--todo-->', '<p class="pp-alldone">' . ico('check') . '<span>' . t('Nothing to do right now. Well done!', 'فعلاً کاری باقی نیست. آفرین!') . '</span></p>', $b);
    foreach ($kids as $k0) foreach (all("SELECT * FROM attendance WHERE student_id=? AND status IN ('A','L') AND why='' ORDER BY day DESC LIMIT 5", [$k0['id']]) as $a0) $b = str_replace('<!--alarm-->', '<!--alarm--><a class="pp-alarm" href="' . url('why', ['id' => $a0['id']]) . '"><i>' . ico('bell') . '</i><span><b>' . h($k0['name']) . ' ' . ($a0['status'] === 'L' ? t('was late on', 'ناوقت آمد در') : t('was absent on', 'غیرحاضر بود در')) . ' ' . h(nice_date($a0['day'])) . '</b><small>' . t('Please tell us why. This reminder stays until a reason is given.', 'لطفاً دلیل را بنویسید. این یادآوری تا وقتی دلیل داده نشود می‌ماند.') . '</small></span><span class="btn b1">' . t('Give the reason', 'نوشتن دلیل') . '</span></a>', $b);
    if (!$kids) $b .= '<div class="pp-card"><p class="pp-mut">' . t('Your record is not set up yet. Please ask the Maktab.', 'سوابق شما هنوز آماده نشده. لطفاً از مکتب بپرسید.') . '</p></div>';
    foreach ($kids as $k) {
        $sid = (int)$k['id']; $cid = (int)$k['class_id'];
        $b .= '<section class="pp-kid"><div class="pp-kh">' . ($k['teacher'] ? avatar((int)$k['tid'], $k['teacher'], 'md') : '') . '<div><h2>' . h($k['cname'] ?? $k['name']) . '</h2><p>' . ($k['cname'] ? '' : t('No class yet', 'هنوز صنف ندارد')) . ($k['teacher'] ? t('Teacher:', 'استاد:') . ' ' . h($k['teacher']) : '') . '</p></div></div><div class="pp-cols">';
        $tot = array_fill_keys(ATT, 0); foreach (all('SELECT status, COUNT(*) n FROM attendance WHERE student_id=?' . tw('day') . ' GROUP BY status', [$sid]) as $r) $tot[$r['status']] = (int)$r['n'];
        $all_att = array_sum($tot); $pct = $all_att ? (int)round(100 * ($tot['P'] + $tot['L']) / $all_att) : 0;
        $lb0 = $cid ? leaderboard($cid) : []; $my0 = 0; $rk0 = 0; foreach ($lb0 as $i0 => $r0) if ((int)$r0['id'] === $sid) { $my0 = (int)$r0['pts']; $rk0 = $i0 + 1; }
        $todo = $cid ? (int)val('SELECT COUNT(*) FROM work w WHERE w.class_id=?' . tw('substr(w.created,1,10)') . ' AND NOT EXISTS (SELECT 1 FROM work_done d WHERE d.work_id=w.id AND d.student_id=?)', [$cid, $sid]) : 0;
        $b = substr($b, 0, -strlen('<div class="pp-cols">')) . '<div class="pp-sum"><div class="pp-ring" style="--p:' . $pct . '"><b>' . ($all_att ? $pct . '%' : '-') . '</b></div><div class="pp-sumt"><b>' . t('Attendance', 'حاضری') . '</b><small>' . ($all_att ? ($tot['P'] + $tot['L']) . ' ' . t('of', 'از') . ' ' . $all_att . ' ' . t('classes', 'صنف') : t('Not marked yet', 'هنوز ثبت نشده')) . '</small></div><div class="pp-sumi">' . ico('star') . '<b>' . $my0 . '</b><small>' . t('Points', 'امتیاز') . '</small></div><div class="pp-sumi">' . ico('cap') . '<b>' . ($rk0 && $my0 > 0 ? $rk0 : '-') . '</b><small>' . t('Place in class', 'مقام در صنف') . '</small></div><div class="pp-sumi">' . ico('pen') . '<b>' . $todo . '</b><small>' . t('Homework to do', 'کار خانگی باقی') . '</small></div></div><!--jump--><div class="pp-cols">';
        $none = []; $jump = [['at', t('Attendance', 'حاضری')], ['hw', t('Homework', 'کار خانگی')]];
        $b .= '<div class="pp-card" id="at"><h3>' . ico('check') . ' ' . t('Attendance', 'حاضری') . '</h3><div class="pp-stats">';
        foreach (ATT as $a) $b .= '<div class="a' . $a . '"><b>' . $tot[$a] . '</b><span>' . h(att_name($a)) . '</span></div>';
        $b .= '</div>';
        $rec = all('SELECT * FROM attendance WHERE student_id=?' . tw('day') . ' ORDER BY day DESC LIMIT 8', [$sid]);
        foreach ($rec as $r) $b .= '<div class="pp-line"><span>' . h(nice_date($r['day'])) . ($r['note'] !== '' ? '<small>' . h($r['note']) . '</small>' : '') . '</span><span class="pp-chip a' . h($r['status']) . '">' . h(att_name($r['status'])) . '</span></div>';
        $b .= ($rec ? '' : '<p class="pp-mut">' . t('No attendance has been marked yet.', 'هنوز حاضری ثبت نشده.') . '</p>') . '</div>';
        $b .= '<div class="pp-card" id="hw"><h3>' . ico('pen') . ' ' . t('Homework', 'کار خانگی') . '</h3>';
        $ws = $cid ? all('SELECT w.*, (SELECT 1 FROM work_done d WHERE d.work_id=w.id AND d.student_id=?) AS done FROM work w WHERE w.class_id=?' . tw('substr(w.created,1,10)') . ' ORDER BY w.id DESC LIMIT 12', [$sid, $cid]) : [];
        $ss = []; foreach (all('SELECT * FROM subs WHERE student_id=?', [$sid]) as $x) $ss[$x['kind'] . $x['ref_id']] = $x['status'];
        $sbtn = fn(string $k, int $r, string $s) => '<a class="btn ' . ($s === '' || $s === 'open' || $s === 'redo' ? 'b1' : 'b2') . ' pp-sbtn" href="' . url('sub', ['k' => $k, 'r' => $r]) . '">' . ($s === '' || $s === 'open' ? t('Submit', 'تحویل') : ($s === 'redo' ? t('Send again', 'ارسال دوباره') : t('Open', 'باز کردن'))) . '</a>';
        foreach ($ws as $w) { $s = (string)($ss['work' . $w['id']] ?? ''); if ($w['done'] && $s !== 'redo') $s = $s === '' ? 'done' : 'ok';
            $b .= '<div class="pp-line pp-hw"><span><b>' . h($w['title']) . '</b><small>' . ($w['due'] ? t('Due', 'تحویل') . ' ' . h(nice_date($w['due'])) : '') . ($w['details'] !== '' ? ($w['due'] ? ' · ' : '') . h($w['details']) : '') . '</small></span><span class="pp-hwr">' . ($s === 'done' ? '<span class="pp-chip aP">' . t('Done', 'انجام شد') . '</span>' : sub_chip($s) . $sbtn('work', (int)$w['id'], $s)) . '</span></div>'; }
        $b .= ($ws ? '' : '<p class="pp-mut">' . t('No homework right now.', 'فعلاً کار خانگی نیست.') . '</p>') . '</div>';
        $mk = strlen($b); $b .= '<div class="pp-card" id="un"><h3>' . ico('book') . ' ' . t('Units', 'بخش‌های درسی') . '</h3>';
        $us = $cid ? all('SELECT * FROM units WHERE class_id=? ORDER BY pos', [$cid]) : [];
        foreach ($us as $un) { $s = (string)($ss['unit' . $un['id']] ?? '');
            $b .= '<div class="pp-line pp-hw"><span><b>' . h($un['title']) . '</b>' . ($s === '' || $s === 'open' ? '' : '<small>' . h(unit_name($un['status'])) . '</small>') . '</span><span class="pp-hwr">' . ($s === '' || $s === 'open' ? '<span class="pp-chip u' . h($un['status']) . '">' . h(unit_name($un['status'])) . '</span>' : sub_chip($s)) . ($un['status'] === 'todo' && $s === '' ? '' : $sbtn('unit', (int)$un['id'], $s)) . '</span></div>'; }
        $b .= ($us ? '' : '<p class="pp-mut">' . t('The teacher has not listed the units yet.', 'استاد هنوز بخش‌ها را ننوشته.') . '</p>') . '</div>';
        if (!$us) { $b = substr($b, 0, $mk); $none[] = t('Units', 'بخش‌های درسی'); } else $jump[] = ['un', t('Units', 'بخش‌های درسی')];
        $mk = strlen($b); $b .= '<div class="pp-card" id="tt"><h3>' . ico('clock') . ' ' . t('Class timetable', 'تقسیم اوقات') . '</h3>';
        $ss = $cid ? all('SELECT * FROM sessions WHERE class_id=? ORDER BY (day+1)%7, start', [$cid]) : [];
        foreach ($ss as $s) $b .= '<div class="pp-line"><span><b>' . h(day_name((int)$s['day'])) . '</b>' . ($s['room'] !== '' ? '<small>' . h($s['room']) . '</small>' : '') . '</span><span dir="ltr">' . h(nice_time($s['start'])) . ' - ' . h(nice_time($s['finish'])) . '</span></div>';
        $b .= ($ss ? '' : '<p class="pp-mut">' . t('Class times will appear here.', 'اوقات صنف اینجا نشان داده می‌شود.') . '</p>') . '</div>';
        if (!$ss) { $b = substr($b, 0, $mk); $none[] = t('Class timetable', 'تقسیم اوقات'); } else $jump[] = ['tt', t('Class timetable', 'تقسیم اوقات')];
        $mk = strlen($b); $b .= '<div class="pp-card" id="ex"><h3>' . ico('badge') . ' ' . t('Exams and results', 'امتحانات و نتایج') . '</h3>';
        $exs = $cid ? all('SELECT e.*, r.mark, r.feedback FROM exams e LEFT JOIN results r ON r.exam_id=e.id AND r.student_id=? WHERE e.class_id=?' . tw('e.day') . ' ORDER BY e.day DESC, e.id DESC LIMIT 12', [$sid, $cid]) : [];
        foreach ($exs as $e) $b .= '<div class="pp-line"><span><b>' . h($e['title']) . '</b><small>' . h(nice_date($e['day'])) . ((string)$e['feedback'] !== '' ? ' · ' . h($e['feedback']) : '') . '</small></span><span class="pp-chip ' . ($e['mark'] === null ? 'aE' : 'aP') . '" dir="ltr">' . ($e['mark'] === null ? t('Not marked yet', 'هنوز نمره ندارد') : h(nice_mark($e['mark'])) . ' / ' . h(nice_mark($e['max']))) . '</span></div>';
        $b .= ($exs ? '' : '<p class="pp-mut">' . t('No exams yet.', 'هنوز امتحانی نیست.') . '</p>') . '</div>';
        if (!$exs) { $b = substr($b, 0, $mk); $none[] = t('Exams and results', 'امتحانات و نتایج'); } else $jump[] = ['ex', t('Exams and results', 'امتحانات و نتایج')];
        $lb = $cid ? leaderboard($cid) : []; $mine = 0; $rank = 0;
        foreach ($lb as $i => $r) if ((int)$r['id'] === $sid) { $mine = (int)$r['pts']; $rank = $i + 1; }
        $jump[] = ['pt', t('Points', 'امتیازها')];
        $b .= '<div class="pp-card" id="pt"><h3>' . ico('star') . ' ' . t('Points', 'امتیازها') . '</h3>' . ($mine > 0 ? '' : '<p class="pp-mut">' . t('No points yet this term. Points are given for good work and good manners.', 'در این ترم هنوز امتیازی نیست. امتیاز برای کار خوب و اخلاق خوب داده می‌شود.') . '</p>');
        foreach (array_slice($lb, 0, 5) as $i => $r) if ($r['pts'] > 0) $b .= '<div class="pp-line' . ((int)$r['id'] === $sid ? ' me' : '') . '"><span><i class="pp-n' . ($i < 3 ? ' top' : '') . '">' . ($i + 1) . '</i> ' . h(strtok($r['name'], ' ')) . '</span><span class="pp-pts">' . (int)$r['pts'] . '</span></div>';
        foreach (all('SELECT * FROM points WHERE student_id=? AND class_id=?' . tw('day') . ' ORDER BY id DESC LIMIT 5', [$sid, $cid]) as $r) $b .= '<div class="pp-line"><span>' . h($r['reason']) . '<small>' . h(nice_date($r['day'])) . '</small></span><span class="pp-chip aP" dir="ltr">+' . (int)$r['amount'] . '</span></div>';
        $b .= '</div>';
        $fs = $cid ? all('SELECT * FROM files WHERE class_id=? AND (student_id IS NULL OR student_id=?) ORDER BY id DESC LIMIT 20', [$cid, $sid]) : [];
        if ($fs) {
            $jump[] = ['fl', t('Files', 'فایل‌ها')];
            $b .= '<div class="pp-card" id="fl"><h3>' . ico('file') . ' ' . t('Files from my teacher', 'فایل‌های استاد') . '</h3>';
            foreach ($fs as $f) $b .= '<div class="pp-line"><span><a class="pp-link" href="' . url('file', ['id' => $f['id']]) . '">' . h($f['title']) . '</a><small>' . h(nice_size((int)$f['size'])) . ' · ' . h(nice_date($f['created'])) . '</small></span>' . ($f['student_id'] ? '<span class="pp-chip aL">' . t('Only for me', 'فقط برای من') . '</span>' : '') . '</div>';
            $b .= '</div>';
        }
        $b .= '</div>' . ($none ? '<p class="pp-mut sm pp-nonel"' . (in_array(t('Exams and results', 'امتحانات و نتایج'), $none, true) ? ' id="ex"' : '') . '>' . t('Nothing here yet for:', 'هنوز چیزی نیست برای:') . ' ' . h(implode(t(', ', '، '), $none)) . '.</p>' : '') . '</section>';
        $jh = ''; foreach ($jump as [$ji, $jn]) $jh .= '<a href="#' . $ji . '">' . h($jn) . '</a>';
        $b = str_replace('<!--jump-->', '<nav class="pp-jump" aria-label="' . t('Jump to', 'رفتن به') . '">' . $jh . '</nav>', $b);

    }
}
$b .= '<p class="pp-mut sm"><a class="pp-link" href="' . url('profile') . '">' . t('My profile and picture', 'پروفایل و عکس من') . '</a> &nbsp; <a class="pp-link" href="' . url('password') . '">' . t('Change my password', 'تغییر رمز من') . '</a></p>';
if (in_array($u['role'], ['student', 'family'], true)) $b .= '<p class="pp-mut sm pp-cxl">' . t('Need to stop classes?', 'می‌خواهید کلاس‌ها را متوقف کنید؟') . ' <a class="pp-link" href="' . url('cancel') . '">' . t('Ask to cancel', 'درخواست لغو') . '</a></p>';
page(t('Home', 'خانه'), $b, '');
