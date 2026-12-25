<?php
// Cancelling classes. A family or student asks in three short steps (?p=cancel); nothing changes until an admin
// approves it (?p=cancels). An approved student stays in class until their last day, then is marked as left.
// Included by index.php after the sign-in check.
declare(strict_types=1);
if (!function_exists('need')) { http_response_code(404); exit; }
const CX_WHY = ['move', 'time', 'cost', 'other_school', 'family', 'other'];
function cx_why(string $k): string {
    return ['move' => t('We are moving away', 'از این منطقه کوچ می‌کنیم'), 'time' => t('The class times do not suit us', 'وقت کلاس‌ها برای ما مناسب نیست'), 'cost' => t('The cost', 'هزینه'),
        'other_school' => t('Going to another class or school', 'رفتن به کلاس یا مکتب دیگر'), 'family' => t('Health or family reason', 'دلیل صحی یا خانوادگی'), 'other' => t('Another reason', 'دلیل دیگر')][$k] ?? '';
}
function cx_why_en(string $k): string { return ['move' => 'Moving away', 'time' => 'Class times do not suit', 'cost' => 'The cost', 'other_school' => 'Going to another class or school', 'family' => 'Health or family reason', 'other' => 'Another reason'][$k] ?? ''; }
function cx_no(int $id): string { return 'C-' . (100 + $id); }
// the progress line: request sent, Maktab checks, decision
function cx_track(string $st): string {
    $steps = [[t('Request sent', 'درخواست فرستاده شد'), true], [t('The Maktab checks it', 'مکتب آن را بررسی می‌کند'), $st !== 'open'], [$st === 'no' ? t('Not approved', 'تأیید نشد') : ($st === 'back' ? t('Withdrawn', 'پس گرفته شد') : t('Approved', 'تأیید شد')), $st !== 'open']];
    $o = '<ol class="pp-cxt' . ($st === 'no' || $st === 'back' ? ' no' : '') . '">';
    foreach ($steps as $i => [$lab, $done]) $o .= '<li class="' . ($done ? 'done' : ($i === 1 ? 'on' : '')) . '"><i>' . ($done ? '✓' : $i + 1) . '</i><span>' . $lab . '</span></li>';
    return $o . '</ol>';
}

/* ---------- the family or student asks ---------- */
if ($p === 'cancel') {
    if (!in_array($u['role'], ['student', 'family'], true)) go(url());
    $mine = []; foreach (all('SELECT s.*, c.name AS cname FROM students s LEFT JOIN classes c ON c.id=s.class_id WHERE s.parent_id=? AND s.active=1 ORDER BY s.name', [$u['id']]) as $s) $mine[(int)$s['id']] = $s;
    $busy = []; foreach (all("SELECT * FROM cancels WHERE user_id=? AND (status='open' OR (status='ok' AND last_day>=?))", [$u['id'], date('Y-m-d')]) as $c) $busy[(int)$c['student_id']] = $c;
    $free = array_diff_key($mine, $busy);
    $today = date('Y-m-d'); $maxd = date('Y-m-d', time() + 120 * 86400);
    if ($POST && post('do') === 'back') {   // take an open request back
        $c = one("SELECT c.*, s.name AS sname FROM cancels c JOIN students s ON s.id=c.student_id WHERE c.id=? AND c.user_id=? AND c.status='open'", [(int)post('id'), $u['id']]);
        if ($c) { q("UPDATE cancels SET status='back', done_at=? WHERE id=?", [date('c'), $c['id']]); logit('Withdrew a cancellation request', $c['sname']); notify(admin_ids(), 'swap', 'Cancellation request withdrawn: ' . $c['sname'], 'درخواست لغو پس گرفته شد: ' . $c['sname'], './?p=cancels'); flash(t('Your request was withdrawn. Nothing changes, and classes continue as normal.', 'درخواست شما پس گرفته شد. چیزی تغییر نمی‌کند و کلاس‌ها مثل همیشه ادامه دارد.')); }
        go(url('cancel'));
    }
    // what was chosen so far (carried from step to step)
    $step = max(1, min(3, (int)($_POST['step'] ?? 1)));
    $who = array_values(array_filter(array_map('intval', (array)($_POST['who'] ?? [])), fn($id) => isset($free[$id])));
    if (count($free) === 1 && !$who) $who = [array_key_first($free)];
    $why = in_array(post('why'), CX_WHY, true) ? post('why') : ''; $day = post('day', 10); $note = post('note', 600); $one = isset($_POST['one']) ? 1 : 0;
    $okday = (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $day) && strtotime($day) && $day >= $today && $day <= $maxd;
    $err = '';
    if ($POST && $step >= 2 && !$who) { $err = t('Please choose at least one student.', 'لطفاً دست‌کم یک شاگرد را انتخاب کنید.'); $step = 1; }
    elseif ($POST && $step === 3 && ($why === '' || !$okday)) { $err = $why === '' ? t('Please choose the reason.', 'لطفاً دلیل را انتخاب کنید.') : t('Please choose the last day. It can be today or a later day.', 'لطفاً آخرین روز را انتخاب کنید. می‌تواند امروز یا روز بعدتر باشد.'); $step = 2; }
    elseif ($POST && $step === 3 && $why === 'other' && mb_strlen($note) < 3) { $err = t('Please write the reason in a few words.', 'لطفاً دلیل را در چند کلمه بنویسید.'); $step = 2; }
    if ($POST && post('do') === 'send' && $err === '') {
        if (!isset($_POST['sure'])) { $err = t('Please tick the box to confirm.', 'لطفاً برای تأیید، خانه را علامت بزنید.'); $step = 3; }
        else {
            $names = [];
            foreach ($who as $sid) { q('INSERT INTO cancels(student_id, user_id, why, note, last_day, one, status, created) VALUES(?,?,?,?,?,?,?,?)', [$sid, $u['id'], $why, $note, $day, $one, 'open', date('c')]); $names[] = $free[$sid]['name']; }
            logit('Asked to cancel classes', implode(', ', $names));
            notify(admin_ids(), 'swap', 'Cancellation request: ' . implode(', ', $names) . ' (' . cx_why_en($why) . ')', 'درخواست لغو کلاس: ' . implode('، ', $names), './?p=cancels', 'cx:' . $u['id']);
            flash(t('Your request was sent to the Maktab. Classes continue as normal until the Maktab approves it.', 'درخواست شما به مکتب فرستاده شد. تا وقتی مکتب تأیید نکند، کلاس‌ها مثل همیشه ادامه دارد.'));
            go(url('cancel'));
        }
    }
    $b = '<div class="pp-head"><h1>' . t('Cancel classes', 'لغو کلاس‌ها') . '</h1><p class="pp-mut">' . t('Ask the Maktab to stop classes for a student. It takes a minute, and nothing changes until the Maktab approves it.', 'از مکتب بخواهید کلاس‌های یک شاگرد را متوقف کند. یک دقیقه وقت می‌گیرد و تا مکتب تأیید نکند چیزی تغییر نمی‌کند.') . '</p></div>';
    // requests already made
    $hist = all("SELECT c.*, s.name AS sname FROM cancels c JOIN students s ON s.id=c.student_id WHERE c.user_id=? AND (c.status IN ('open','ok') OR c.done_at>=?) ORDER BY c.id DESC LIMIT 12", [$u['id'], date('c', time() - 60 * 86400)]);
    foreach ($hist as $c) {
        $st = (string)$c['status'];
        $head = ['open' => ['aL', t('Waiting for the Maktab', 'در انتظار مکتب')], 'ok' => ['aP', t('Approved', 'تأیید شد')], 'no' => ['aA', t('Not approved', 'تأیید نشد')], 'back' => ['aE', t('Withdrawn', 'پس گرفته شد')]][$st];
        $b .= '<div class="pp-card pp-cxs"><h2>' . h($c['sname']) . ' <span class="pp-chip aE" dir="ltr">' . cx_no((int)$c['id']) . '</span> <span class="pp-chip ' . $head[0] . '">' . $head[1] . '</span></h2>' . cx_track($st)
            . '<p class="pp-mut sm">' . t('Asked on', 'تاریخ درخواست:') . ' ' . h(nice_date(substr((string)$c['created'], 0, 10))) . ' · ' . t('Last day asked for:', 'آخرین روز درخواستی:') . ' <b>' . h(nice_date((string)$c['last_day'])) . '</b> · ' . h(cx_why((string)$c['why'])) . '</p>'
            . ($st === 'open' ? '<p>' . t('The Maktab will check your request and may call you. Until then, classes continue as normal.', 'مکتب درخواست شما را بررسی می‌کند و شاید با شما تماس بگیرد. تا آن وقت کلاس‌ها مثل همیشه ادامه دارد.') . '</p><form method="post" action="' . url('cancel') . '">' . csrf() . '<input type="hidden" name="do" value="back"><input type="hidden" name="id" value="' . (int)$c['id'] . '"><button class="pp-link" data-sure="' . t('Withdraw this request and keep the classes?', 'این درخواست پس گرفته شود و کلاس‌ها ادامه یابد؟') . '">' . t('I changed my mind, withdraw this request', 'نظرم تغییر کرد، درخواست را پس می‌گیرم') . '</button></form>' : '')
            . ($st === 'ok' ? '<p>' . ((string)$c['last_day'] >= $today ? t('The last day of class is', 'آخرین روز کلاس:') . ' <b>' . h(nice_date((string)$c['last_day'])) . '</b>. ' : '') . t('Fees stop after the last day. Invoices made before that still need to be paid.', 'فیس بعد از آخرین روز متوقف می‌شود. صورت‌حساب‌های قبل از آن هنوز باید پرداخت شود.') . '</p>' : '')
            . ((string)$c['reply'] !== '' ? '<p class="pp-cxr"><b>' . t('Message from the Maktab', 'پیام مکتب') . '</b>' . nl2br(h($c['reply'])) . '</p>' : '') . '</div>';
    }
    if (!$free) {
        $b .= '<div class="pp-card"><p class="pp-mut">' . ($mine ? t('There is already a request for every student on this account.', 'برای هر شاگرد این حساب قبلاً درخواست داده شده.') : t('There are no active students on this account.', 'در این حساب شاگرد فعالی نیست.')) . '</p><p><a class="pp-link" href="' . url() . '">' . t('Back to home', 'بازگشت به خانه') . '</a></p></div>';
        page(t('Cancel classes', 'لغو کلاس‌ها'), $b);
    }
    $SL = [t('Who', 'چه کسی'), t('Why and when', 'چرا و چه وقت'), t('Check and send', 'بررسی و فرستادن')];
    $bar = '<ol class="pp-cxb">'; foreach ($SL as $i => $l) $bar .= '<li class="' . ($i + 1 < $step ? 'done' : ($i + 1 === $step ? 'on' : '')) . '"><i>' . ($i + 1 < $step ? '✓' : $i + 1) . '</i><span>' . $l . '</span></li>'; $bar .= '</ol>';
    $keep = function (array $skip = []) use ($who, $why, $day, $note, $one): string {
        $o = '';
        if (!in_array('who', $skip, true)) foreach ($who as $id) $o .= '<input type="hidden" name="who[]" value="' . $id . '">';
        if (!in_array('why', $skip, true)) $o .= '<input type="hidden" name="why" value="' . h($why) . '"><input type="hidden" name="day" value="' . h($day) . '"><input type="hidden" name="note" value="' . h($note) . '">' . ($one ? '<input type="hidden" name="one" value="1">' : '');
        return $o;
    };
    $b .= '<div class="pp-card pp-cx">' . $bar . ($err !== '' ? '<p class="pp-cxe">' . $err . '</p>' : '');
    if ($step === 1) {
        $b .= '<h2>' . t('Which student should stop classes?', 'کدام شاگرد کلاس را ترک می‌کند؟') . '</h2><form method="post" action="' . url('cancel') . '">' . csrf() . '<input type="hidden" name="step" value="2">' . $keep(['who']) . '<div class="pp-cxw">';
        foreach ($free as $id => $s) $b .= '<label class="pp-cxk"><input type="checkbox" name="who[]" value="' . $id . '"' . (in_array($id, $who, true) ? ' checked' : '') . '>' . avatar(pid($s), $s['name'], 'md') . '<span><b>' . h($s['name']) . '</b><small>' . h($s['cname'] ?? t('No class yet', 'هنوز صنف ندارد')) . '</small></span></label>';
        $b .= '</div><div class="pp-cxn"><a class="pp-link" href="' . url() . '">' . t('Keep the classes, go back', 'کلاس‌ها بماند، بازگشت') . '</a><button class="btn b1">' . t('Next', 'بعدی') . '</button></div></form>';
    } elseif ($step === 2) {
        $b .= '<h2>' . t('Why, and when is the last day?', 'چرا، و آخرین روز چه وقت است؟') . '</h2><form method="post" action="' . url('cancel') . '">' . csrf() . '<input type="hidden" name="step" value="3">' . $keep(['why'])
            . '<label>' . t('Reason', 'دلیل') . '<select name="why" required><option value="">' . t('Choose one', 'یکی را انتخاب کنید') . '</option>';
        foreach (CX_WHY as $k) $b .= '<option value="' . $k . '"' . ($why === $k ? ' selected' : '') . '>' . h(cx_why($k)) . '</option>';
        $b .= '</select></label><label>' . t('Last day of class', 'آخرین روز کلاس') . '<input type="date" name="day" required min="' . $today . '" max="' . $maxd . '" value="' . h($okday ? $day : $today) . '"><small class="pp-mut">' . t('Today, or a later day if the student will finish the week or the term.', 'امروز، یا روز بعدتر اگر شاگرد هفته یا ترم را تمام می‌کند.') . '</small></label>'
            . '<label>' . t('Anything you want to tell the Maktab (optional)', 'هر چیزی که می‌خواهید به مکتب بگویید (اختیاری)') . '<textarea name="note" rows="3" maxlength="600">' . h($note) . '</textarea></label>'
            . '<label class="pp-check"><input type="checkbox" name="one"' . ($one ? ' checked' : '') . '> ' . t('We are Maktab ONE members and want to cancel the membership too', 'ما عضو مکتب وان هستیم و می‌خواهیم عضویت را هم لغو کنیم') . '</label>'
            . '<div class="pp-cxn"><button class="pp-link" name="step" value="1" formnovalidate>' . t('Back', 'قبلی') . '</button><button class="btn b1">' . t('Next', 'بعدی') . '</button></div></form>';
    } else {
        $names = implode(lang() === 'fa' ? '، ' : ', ', array_map(fn($id) => $free[$id]['name'], $who));
        $row = fn(string $k, string $v) => '<div><small>' . $k . '</small><b>' . $v . '</b></div>';
        $b .= '<h2>' . t('Check and send', 'بررسی و فرستادن') . '</h2><div class="pp-facts pp-cxf">' . $row(count($who) === 1 ? t('Student', 'شاگرد') : t('Students', 'شاگردان'), h($names)) . $row(t('Reason', 'دلیل'), h(cx_why($why))) . $row(t('Last day of class', 'آخرین روز کلاس'), h(nice_date($day))) . ($note !== '' ? $row(t('Your note', 'یادداشت شما'), nl2br(h($note))) : '') . ($one ? $row(t('Maktab ONE', 'مکتب وان'), t('Cancel the membership too', 'عضویت هم لغو شود')) : '') . '</div>'
            . '<div class="pp-cxh"><b>' . t('What happens next', 'بعد چه می‌شود') . '</b><ul><li>' . t('Your request goes to the Maktab. An admin checks it and may call you.', 'درخواست شما به مکتب می‌رود. یک مدیر آن را بررسی می‌کند و شاید با شما تماس بگیرد.') . '</li><li>' . t('Classes continue as normal until it is approved, and until the last day.', 'تا وقتی تأیید نشده و تا آخرین روز، کلاس‌ها مثل همیشه ادامه دارد.') . '</li><li>' . t('Fees stop after the last day. Invoices made before that still need to be paid.', 'فیس بعد از آخرین روز متوقف می‌شود. صورت‌حساب‌های قبل از آن هنوز باید پرداخت شود.') . '</li><li>' . t('You can withdraw the request any time before it is approved.', 'تا پیش از تأیید، هر وقت می‌توانید درخواست را پس بگیرید.') . '</li></ul></div>'
            . '<form method="post" action="' . url('cancel') . '">' . csrf() . '<input type="hidden" name="step" value="3">' . $keep()
            . '<label class="pp-check"><input type="checkbox" name="sure" required> ' . t('Yes, I want to ask the Maktab to cancel these classes', 'بله، می‌خواهم از مکتب بخواهم این کلاس‌ها را لغو کند') . '</label>'
            . '<div class="pp-cxn"><button class="pp-link" name="step" value="2" formnovalidate>' . t('Back', 'قبلی') . '</button><button class="btn pp-cxgo" name="do" value="send">' . t('Send cancellation request', 'فرستادن درخواست لغو') . '</button></div></form>';
    }
    page(t('Cancel classes', 'لغو کلاس‌ها'), $b . '</div>');
}

/* ---------- the admin decides ---------- */
if ($p === 'cancels') {
    need('admin');
    if ($POST && in_array(post('do'), ['ok', 'no'], true)) {
        fresh();
        $c = one("SELECT c.*, s.name AS sname, s.parent_id, s.email AS semail, u.name AS uname, u.email AS uemail FROM cancels c JOIN students s ON s.id=c.student_id LEFT JOIN users u ON u.id=c.user_id WHERE c.id=? AND c.status='open'", [(int)post('id')]);
        if ($c) {
            $ok = post('do') === 'ok'; $reply = post('reply', 500);
            q('UPDATE cancels SET status=?, reply=?, by_id=?, done_at=? WHERE id=?', [$ok ? 'ok' : 'no', $reply, $u['id'], date('c'), $c['id']]);
            if ($ok && (string)$c['last_day'] <= date('Y-m-d')) q('UPDATE students SET active=0 WHERE id=?', [$c['student_id']]);
            logit($ok ? 'Approved a cancellation' : 'Declined a cancellation', $c['sname'] . ' ' . cx_no((int)$c['id']));
            $nice = nice_date((string)$c['last_day'], 'en'); $niceF = nice_date((string)$c['last_day'], 'fa');
            notify((int)$c['user_id'], 'swap', $ok ? $c['sname'] . ': the cancellation was approved. Last day of class: ' . $nice . '.' : $c['sname'] . ': the cancellation request was not approved. Please see the message from the Maktab.', $ok ? $c['sname'] . ': لغو کلاس تأیید شد. آخرین روز کلاس: ' . $niceF . '.' : $c['sname'] . ': درخواست لغو تأیید نشد. لطفاً پیام مکتب را ببینید.', './?p=cancel');
            $to = (string)($c['uemail'] ?: $c['semail']);
            $txt = "Salaam " . ($c['uname'] ?: $c['sname']) . ",\n\n" . ($ok
                ? "Your request to cancel classes for " . $c['sname'] . " was approved (" . cx_no((int)$c['id']) . ").\n\nLast day of class: $nice\n\nFees stop after the last day. Invoices made before that still need to be paid."
                : "Your request to cancel classes for " . $c['sname'] . " was not approved (" . cx_no((int)$c['id']) . "). Classes continue as normal.")
                . ($reply !== '' ? "\n\nMessage from the Maktab:\n$reply" : '') . "\n\nIf you have any question, call us on 0494 942 280.\n\nMaktab Alzahra SA, Adelaide";
            $sent = $to !== '' && bill_mail($to, $ok ? 'Your cancellation was approved (' . cx_no((int)$c['id']) . ')' : 'About your cancellation request (' . cx_no((int)$c['id']) . ')', $txt);
            flash(($ok ? t('Approved.', 'تأیید شد.') . ' ' . ((string)$c['last_day'] <= date('Y-m-d') ? t('The student is now marked as left.', 'شاگرد حالا به عنوان «رفته» ثبت شد.') : t('The student stays in class until', 'شاگرد تا این روز در کلاس می‌ماند:') . ' ' . h(nice_date((string)$c['last_day'])) . '.') : t('Declined. Classes continue as normal.', 'رد شد. کلاس‌ها مثل همیشه ادامه دارد.'))
                . ' ' . ($sent ? t('The family got a notification and an email.', 'خانواده اطلاعیه و ایمیل گرفت.') : t('The family got a notification in the app. They have no email on file, so please also tell them by phone.', 'خانواده در برنامه اطلاعیه گرفت. ایمیلی ثبت نیست، لطفاً تلفنی هم خبر بدهید.')));
        }
        go(url('cancels'));
    }
    $all = all("SELECT c.*, s.name AS sname, s.parent_id, s.phone AS sphone, cl.name AS cname, u.name AS uname, u.login, u.role AS urole, u.email AS uemail, a.name AS aname FROM cancels c JOIN students s ON s.id=c.student_id LEFT JOIN classes cl ON cl.id=s.class_id LEFT JOIN users u ON u.id=c.user_id LEFT JOIN users a ON a.id=c.by_id WHERE c.status='open' OR c.created>=? ORDER BY (c.status='open') DESC, c.id DESC LIMIT 80", [date('c', time() - 120 * 86400)]);
    $open = array_values(array_filter($all, fn($c) => $c['status'] === 'open')); $done = array_values(array_filter($all, fn($c) => $c['status'] !== 'open'));
    $b = '<div class="pp-head"><h1>' . t('Cancellations', 'لغو کلاس‌ها') . '</h1><p class="pp-mut">' . t('Families ask here to stop classes for a student. Nothing changes until you approve. An approved student stays in class until their last day, then is marked as left, and their class fees stop from the next invoice.', 'خانواده‌ها اینجا درخواست توقف کلاس یک شاگرد را می‌دهند. تا شما تأیید نکنید چیزی تغییر نمی‌کند. شاگرد تأیید شده تا آخرین روز در کلاس می‌ماند، بعد به عنوان «رفته» ثبت می‌شود و فیس کلاس او از صورت‌حساب بعدی متوقف می‌شود.') . '</p></div>';
    $b .= '<h2 class="pp-sub" style="margin:0 0 10px">' . t('Waiting for your decision', 'در انتظار تصمیم شما') . ' <span class="pp-chip ' . ($open ? 'aA' : 'aP') . '">' . count($open) . '</span></h2>';
    if (!$open) $b .= '<div class="pp-card"><p class="pp-mut">' . t('No requests are waiting.', 'درخواستی در انتظار نیست.') . '</p></div>';
    foreach ($open as $c) {
        $fam = $c['urole'] === 'family'; $tel = $fam ? (string)$c['login'] : (string)$c['sphone'];
        $cb = $fam ? one("SELECT * FROM members WHERE kind='classes' AND user_id=? AND bill_from<>''", [$c['user_id']]) : null;
        $kids = (int)val('SELECT COUNT(*) FROM students WHERE parent_id=? AND active=1', [$c['user_id']]);
        $row = fn(string $k, string $v) => '<div><small>' . $k . '</small><b>' . $v . '</b></div>';
        $b .= '<div class="pp-card pp-cxa"><h2>' . h($c['sname']) . ' <span class="pp-chip aE" dir="ltr">' . cx_no((int)$c['id']) . '</span> <span class="pp-chip aL">' . t('Waiting', 'در انتظار') . '</span></h2>'
            . '<div class="pp-facts pp-cxf">' . $row(t('Class', 'صنف'), h($c['cname'] ?? '-')) . $row(t('Asked by', 'درخواست از'), h((string)$c['uname']) . ' <span class="pp-mut">(' . h(role_name((string)$c['urole'])) . ')</span>') . $row(t('Phone', 'تلفن'), $tel !== '' ? '<a class="pp-link" dir="ltr" href="tel:' . h(preg_replace('/[^0-9+]/', '', $tel)) . '">' . h($tel) . '</a>' : t('No phone on file', 'تلفن ثبت نیست'))
            . $row(t('Reason', 'دلیل'), h(cx_why((string)$c['why']))) . $row(t('Last day asked for', 'آخرین روز درخواستی'), h(nice_date((string)$c['last_day']))) . $row(t('Asked on', 'تاریخ درخواست'), h(nice_date(substr((string)$c['created'], 0, 10)))) . '</div>'
            . ((string)$c['note'] !== '' ? '<p class="pp-cxr"><b>' . t('Note from the family', 'یادداشت خانواده') . '</b>' . nl2br(h($c['note'])) . '</p>' : '')
            . ($c['one'] ? '<p class="pp-cxm"><span class="pp-chip aA">' . t('Maktab ONE', 'مکتب وان') . '</span> ' . t('They also want to cancel the Maktab ONE membership. After you approve, stop their plan on the Payments page.', 'آنها می‌خواهند عضویت مکتب وان را هم لغو کنند. بعد از تأیید، پلان آنها را در صفحه پرداخت‌ها متوقف کنید.') . ' <a class="pp-link" href="' . url('pays', ['q' => (string)$c['uname']]) . '">' . t('Open Payments', 'باز کردن پرداخت‌ها') . '</a></p>' : '')
            . ($cb ? '<p class="pp-cxm"><span class="pp-chip aA">' . t('Classes only', 'فقط کلاس‌ها') . '</span> ' . t('Class fees now:', 'فیس کلاس فعلی:') . ' <b dir="ltr">' . bill_money(bill_amount($kids, 'm')) . '</b> ' . t('a month. After the last day:', 'در ماه. بعد از آخرین روز:') . ' <b dir="ltr">' . bill_money(bill_amount(max(0, $kids - 1), 'm')) . '</b>. ' . t('This changes by itself.', 'این خودش تغییر می‌کند.') . '</p>' : '')
            . '<p class="pp-cxc">' . ico('chat') . ' <span>' . ($fam ? t('Before you approve, call the family to make sure the request really came from them.', 'پیش از تأیید، با خانواده تماس بگیرید تا مطمئن شوید درخواست واقعاً از آنهاست.') : t('This came from the student’s own login. Before you approve, call the parent or guardian to make sure they agree.', 'این از حساب خود شاگرد آمده. پیش از تأیید، با والدین یا سرپرست تماس بگیرید تا مطمئن شوید موافق‌اند.')) . '</span></p>'
            . '<form method="post" action="' . url('cancels') . '" class="pp-cxd">' . csrf() . '<input type="hidden" name="id" value="' . (int)$c['id'] . '"><label>' . t('Message to the family (optional, in English for the email)', 'پیام به خانواده (اختیاری، برای ایمیل به انگلیسی)') . '<textarea name="reply" rows="2" maxlength="500"></textarea></label>'
            . '<div class="pp-cxn"><button class="btn b2" name="do" value="no" data-sure="' . t('Decline this request? Classes continue as normal.', 'این درخواست رد شود؟ کلاس‌ها مثل همیشه ادامه دارد.') . '">' . t('Decline', 'رد کردن') . '</button><button class="btn b1" name="do" value="ok" data-sure="' . t('Approve this cancellation? The student will be marked as left after the last day.', 'این لغو تأیید شود؟ شاگرد بعد از آخرین روز به عنوان «رفته» ثبت می‌شود.') . '">' . t('Approve cancellation', 'تأیید لغو') . '</button></div></form></div>';
    }
    if ($done) {
        $b .= '<h2 class="pp-sub" style="margin:22px 0 10px">' . t('Decided in the last 4 months', 'تصمیم گرفته شده در ۴ ماه گذشته') . '</h2><div class="pp-card">';
        $ST = ['ok' => ['aP', t('Approved', 'تأیید شد')], 'no' => ['aA', t('Declined', 'رد شد')], 'back' => ['aE', t('Withdrawn by the family', 'خانواده پس گرفت')]];
        foreach ($done as $c) $b .= '<div class="pp-line"><span><b>' . h($c['sname']) . ' <span class="pp-mut" dir="ltr">' . cx_no((int)$c['id']) . '</span></b><small>' . h(cx_why((string)$c['why'])) . ' · ' . t('last day', 'آخرین روز') . ' ' . h(nice_date((string)$c['last_day'])) . ((string)$c['aname'] !== '' ? ' · ' . h((string)$c['aname']) : '') . ((string)$c['reply'] !== '' ? ' · “' . h(mb_substr((string)$c['reply'], 0, 80)) . '”' : '') . '</small></span><span class="pp-chip ' . $ST[$c['status']][0] . '">' . $ST[$c['status']][1] . '</span></div>';
        $b .= '</div>';
    }
    page(t('Cancellations', 'لغو کلاس‌ها'), $b, 'cancels');
}
