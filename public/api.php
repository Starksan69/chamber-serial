<?php
require __DIR__ . '/../src/bootstrap.php';
$action = $_GET['action'] ?? '';
$in = json_decode(file_get_contents('php://input'), true) ?: [];
$str = fn($k) => trim((string)($in[$k] ?? $_GET[$k] ?? ''));
$int = fn($k) => (int)($in[$k] ?? $_GET[$k] ?? 0);
$writes = ['register','login','logout','book','next','add_doctor'];
if (in_array($action, $writes, true) &&
    ($_SERVER['REQUEST_METHOD'] !== 'POST' ||
     !hash_equals($_SESSION['csrf'], $_SERVER['HTTP_X_CSRF'] ?? ''))) {
    fail('Session expired. Refresh the page.', 403);
}
$today = date('Y-m-d');

try {
switch ($action) {
case 'me':
    out(['user' => user(), 'csrf' => $_SESSION['csrf'], 'today' => $today,
         'doctors' => q('SELECT * FROM doctors ORDER BY name')->fetchAll()]);

case 'register':
    if ($str('name') === '' || !filter_var($str('email'), FILTER_VALIDATE_EMAIL) || strlen($str('password')) < 8)
        fail('Enter a name, a valid email and a password of 8+ characters.');
    q('INSERT INTO users (name,email,password_hash) VALUES (?,?,?)',
      [$str('name'), $str('email'), password_hash($str('password'), PASSWORD_DEFAULT)]);
    session_regenerate_id(true);
    $_SESSION['uid'] = db()->lastInsertId();
    out(['ok' => true]);

case 'login':
    $u = q('SELECT * FROM users WHERE email=?', [$str('email')])->fetch();
    if (!$u || !password_verify($str('password'), $u['password_hash'])) fail('Wrong email or password.', 401);
    session_regenerate_id(true);
    $_SESSION['uid'] = $u['id'];
    out(['ok' => true]);

case 'logout':
    $_SESSION = [];
    session_destroy();
    out(['ok' => true]);

case 'book':
    $u = need();
    $staff = $u['role'] !== 'patient';
    $date = $str('date');
    $name = $staff ? $str('name') : $u['name'];
    if ($date < $today || $date > date('Y-m-d', strtotime('+7 days'))) fail('Choose a date within the next 7 days.');
    if ($name === '') fail('Enter the patient name.');
    db()->beginTransaction();
    // Lock the doctor row so two bookings cannot take the same serial
    $doc = q('SELECT * FROM doctors WHERE id=? FOR UPDATE', [$int('doctor')])->fetch() ?: fail('Doctor not found.', 404);
    $last = (int)q('SELECT COALESCE(MAX(serial),0) FROM tokens WHERE doctor_id=? AND visit_date=?',
                   [$doc['id'], $date])->fetchColumn();
    if ($last >= $doc['daily_limit']) fail('No serials left for that day.');
    q('INSERT INTO tokens (doctor_id,patient_id,patient_name,visit_date,serial) VALUES (?,?,?,?,?)',
      [$doc['id'], $staff ? null : $u['id'], $name, $date, $last + 1]);
    db()->commit();
    out(['serial' => $last + 1]);

case 'status':
    $u = user();
    $key = [$int('doctor'), $str('date') ?: $today];
    $rows = q('SELECT serial,patient_id,patient_name,status FROM tokens
               WHERE doctor_id=? AND visit_date=? ORDER BY serial', $key)->fetchAll();
    $avg = q("SELECT AVG(TIMESTAMPDIFF(SECOND,called_at,done_at))/60 FROM tokens
              WHERE doctor_id=? AND visit_date=? AND status='done'", $key)->fetchColumn();
    if (!$avg) $avg = q('SELECT avg_minutes FROM doctors WHERE id=?', [$key[0]])->fetchColumn();
    $serving = null; $ahead = 0; $mine = null;
    foreach ($rows as $r) {
        if ($r['status'] === 'serving') $serving = $r['serial'];
        if ($u && $r['patient_id'] == $u['id']) {
            $mine = ['serial' => $r['serial'], 'status' => $r['status'], 'ahead' => $ahead,
                     'wait' => (int)ceil($ahead * $avg)];
        }
        if (in_array($r['status'], ['waiting','serving'], true)) $ahead++;
    }
    $staff = $u && $u['role'] !== 'patient';
    out(['serving' => $serving, 'mine' => $mine,
         'queue' => $staff ? array_map(fn($r) => ['serial' => $r['serial'], 'name' => $r['patient_name'], 'status' => $r['status']], $rows) : []]);

case 'next':
    need('reception','admin');
    $finish = $str('result') === 'absent' ? 'absent' : 'done';
    $now = date('Y-m-d H:i:s');
    db()->beginTransaction();
    q('SELECT id FROM doctors WHERE id=? FOR UPDATE', [$int('doctor')]);
    q("UPDATE tokens SET status=?, done_at=? WHERE doctor_id=? AND visit_date=? AND status='serving'",
      [$finish, $now, $int('doctor'), $today]);
    q("UPDATE tokens SET status='serving', called_at=? WHERE doctor_id=? AND visit_date=? AND status='waiting'
       ORDER BY serial LIMIT 1", [$now, $int('doctor'), $today]);
    db()->commit();
    out(['ok' => true]);

case 'add_doctor':
    need('admin');
    if ($str('name') === '' || $str('specialty') === '' || $int('limit') < 1) fail('Fill in every field.');
    q('INSERT INTO doctors (name,specialty,daily_limit) VALUES (?,?,?)', [$str('name'), $str('specialty'), $int('limit')]);
    out(['ok' => true]);

default: fail('Unknown action.', 404);
}
} catch (PDOException $e) {
    if ($e->getCode() === '23000') fail('Already booked or already registered.', 409);
    error_log($e->getMessage());
    fail('Something went wrong on the server.', 500);
}
