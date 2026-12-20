<?php // made-up data for the how-to video (test copy only)
$pdo = new PDO('sqlite:' . $argv[1] . '/portal.sqlite'); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$h = password_hash('FamilyPass123', PASSWORD_DEFAULT); $now = date('c'); $d = fn($n) => date('Y-m-d', strtotime("$n day"));
$pdo->prepare("INSERT INTO users(name,login,phone,email,role,pass,must_change,created) VALUES('کریم احمدی','0400111001','0400111001','family@example.com','family',?,0,?)")->execute([$h, $now]); $f = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO students(name, class_id, parent_id, active) VALUES('حسن احمدی', 1, $f, 1)"); $k1 = (int)$pdo->lastInsertId();
$pdo->exec("INSERT INTO students(name, class_id, parent_id, active) VALUES('فاطمه احمدی', 2, $f, 1)"); $k2 = (int)$pdo->lastInsertId();
$pdo->exec("UPDATE classes SET name='قرآن سطح ۱' WHERE id=1"); $pdo->exec("UPDATE classes SET name='قرآن سطح ۲' WHERE id=2"); $pdo->exec("UPDATE users SET name='استاد علی' WHERE id=2"); $pdo->exec("DELETE FROM sessions"); $pdo->exec("INSERT INTO sessions(class_id,day,start,finish,room) VALUES(1,6,'10:00','12:00','Room 1'),(2,6,'10:00','12:00','Room 2'),(1,0,'10:00','11:30','Room 1')");
foreach ([$k1, $k2] as $i => $k) { $c = $i + 1;
  foreach ([[-15,'P'],[-14,'P'],[-8,'L'],[-7,'P'],[-1,'P'],[0,'A']] as [$n, $st]) $pdo->exec("INSERT OR IGNORE INTO attendance(student_id,class_id,day,status,by_id) VALUES($k,$c,'" . $d($n) . "','$st',2)");
  $pdo->exec("INSERT INTO points(student_id,class_id,amount,reason,by_id,day) VALUES($k,$c,5,'تلاوت زیبا',2,'" . $d(-7) . "'),($k,$c,3,'کار خانگی به موقع',2,'" . $d(-1) . "'),($k,$c,2,'کمک به هم‌صنفی',2,'" . $d(-14) . "')");
}
foreach ([1, 2] as $c) {
  $pdo->exec("INSERT INTO work(class_id,title,details,due,created) VALUES($c,'حفظ سوره اخلاص','هر روز سه بار بخوانید.','" . $d(3) . "','$now'),($c,'تمرین حروف، صفحه ۱۲','هر حرف را پنج بار بنویسید.','" . $d(6) . "','$now'),($c,'یادگیری معنای بسم الله','','" . $d(-3) . "','$now')");
  $w = (int)$pdo->lastInsertId(); $pdo->exec("INSERT INTO work_done(work_id,student_id) VALUES($w," . ($c == 1 ? $k1 : $k2) . ")");
  $pdo->exec("INSERT INTO exams(class_id,title,day,max) VALUES($c,'امتحان تلاوت','" . $d(-9) . "',20)"); $e = (int)$pdo->lastInsertId();
  $pdo->exec("INSERT INTO results(exam_id,student_id,mark,feedback) VALUES($e," . ($c == 1 ? $k1 : $k2) . ",18,'بسیار خوب. تمرین را ادامه بده.')");
}
$pdo->exec("DELETE FROM notices"); $pdo->exec("INSERT INTO notices(class_id,title,body,by_id,created,title_fa,body_fa) VALUES(NULL,'No class next Saturday','The Maktab is closed for the program. Classes start again the week after.',1,'$now','شنبه آینده کلاس نیست','مکتب به خاطر برنامه بسته است. کلاس‌ها هفته بعد دوباره شروع می‌شود.')");
echo "ok $f $k1 $k2\n";
