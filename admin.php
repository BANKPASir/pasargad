<?php
/**
 * پنل مدیریت کاربران — admin.php
 * کنار فایل‌های سایتت بذارش و بازش کن: yoursite.com/admin.php
 *
 * این فایل اطلاعات کاربران رو از users.json (کنار همین فایل) می‌خونه.
 * فرمت قابل قبول: لیستی از آبجکت‌ها، مثلا
 * [ {"email":"a@b.com","display_name":"علی"}, ... ]
 * یا آبجکتی که کلیدش ایمیل/نام کاربری است.
 */

// ===================== تنظیمات =====================
const ADMIN_PASSWORD = '40304030';   // حتما عوضش کن!
const USERS_FILE     = __DIR__ . '/users.json'; // مسیر فایل کاربران
// اسم فیلدهایی که ممکنه فایل تو داشته باشه (به ترتیب اولویت)
const USERNAME_KEYS  = ['username', 'user', 'email', 'mail', 'نام_کاربری', 'ایمیل'];
const DISPLAY_KEYS   = ['display_name', 'displayName', 'displayname', 'name', 'nickname', 'نام_نمایشی'];
const DATE_KEYS      = ['created_at', 'date', 'time', 'registered', 'createdAt'];
// ====================================================

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict']);
session_start();
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function pick(array $row, array $keys) {
    foreach ($keys as $k) {
        if (isset($row[$k]) && $row[$k] !== '') return is_scalar($row[$k]) ? (string)$row[$k] : json_encode($row[$k], JSON_UNESCAPED_UNICODE);
    }
    return '';
}
function load_users(&$isList = true) {
    if (!is_file(USERS_FILE)) return [];
    $data = json_decode((string)file_get_contents(USERS_FILE), true);
    if (!is_array($data)) return [];
    $isList = array_is_list($data);
    $out = [];
    foreach ($data as $key => $row) {
        if (!is_array($row)) $row = ['value' => $row];
        if (!$isList && !isset($row['username']) && !isset($row['email'])) $row['username'] = (string)$key;
        $out[$key] = $row;
    }
    return $out;
}
function save_users(array $users, bool $isList) {
    $data = $isList ? array_values($users) : $users;
    return file_put_contents(USERS_FILE, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX) !== false;
}

// ---------- خروج ----------
if (isset($_GET['logout'])) {
    $_SESSION = [];
    session_destroy();
    header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
    exit;
}

// ---------- ورود ----------
$loginError = '';
if (empty($_SESSION['admin']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['password'])) {
    usleep(500000); // کند کردن حدس زدن رمز
    if (hash_equals(ADMIN_PASSWORD, (string)$_POST['password'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = true;
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
        header('Location: ' . strtok($_SERVER['REQUEST_URI'], '?'));
        exit;
    }
    $loginError = 'رمز عبور اشتباه است.';
}

$loggedIn = !empty($_SESSION['admin']);

// ---------- حذف کاربر ----------
$msg = '';
if ($loggedIn && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    if (hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
        $users = load_users($isList);
        $key = $_POST['key'] ?? '';
        if (array_key_exists($key, $users)) {
            unset($users[$key]);
            $msg = save_users($users, $isList) ? 'کاربر حذف شد.' : 'خطا در ذخیره فایل.';
        }
    } else {
        $msg = 'درخواست نامعتبر.';
    }
}

// ---------- خروجی CSV ----------
if ($loggedIn && isset($_GET['export'])) {
    $users = load_users();
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="users.csv"');
    echo "\xEF\xBB\xBF"; // BOM برای اکسل
    $f = fopen('php://output', 'w');
    fputcsv($f, ['username/email', 'display_name', 'date']);
    foreach ($users as $u) fputcsv($f, [pick($u, USERNAME_KEYS), pick($u, DISPLAY_KEYS), pick($u, DATE_KEYS)]);
    exit;
}

$users = $loggedIn ? load_users() : [];
$q = trim((string)($_GET['q'] ?? ''));
if ($q !== '') {
    $users = array_filter($users, function ($u) use ($q) {
        return mb_stripos(pick($u, USERNAME_KEYS) . ' ' . pick($u, DISPLAY_KEYS), $q) !== false;
    });
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>پنل مدیریت</title>
<style>
  :root { --bg:#f4f5f7; --card:#fff; --text:#1c1e21; --muted:#6b7280; --line:#e5e7eb; --accent:#4f46e5; --danger:#dc2626; }
  @media (prefers-color-scheme: dark) {
    :root { --bg:#14151a; --card:#1e2028; --text:#e8e9ed; --muted:#9ca3af; --line:#2c2f3a; --accent:#818cf8; --danger:#f87171; }
  }
  * { box-sizing: border-box; }
  body { margin:0; background:var(--bg); color:var(--text); font-family: Tahoma, "Vazirmatn", system-ui, sans-serif; }
  .wrap { max-width: 900px; margin: 0 auto; padding: 24px 16px; }
  .card { background:var(--card); border:1px solid var(--line); border-radius:12px; padding:20px; }
  h1 { font-size:20px; margin:0 0 16px; }
  .top { display:flex; justify-content:space-between; align-items:center; gap:12px; flex-wrap:wrap; margin-bottom:16px; }
  .stats { color:var(--muted); font-size:14px; }
  input[type=text], input[type=password] { padding:10px 12px; border:1px solid var(--line); border-radius:8px; background:var(--bg); color:var(--text); font-size:14px; font-family:inherit; }
  button, .btn { padding:9px 14px; border:0; border-radius:8px; background:var(--accent); color:#fff; font-size:14px; cursor:pointer; text-decoration:none; font-family:inherit; display:inline-block; }
  .btn.ghost { background:transparent; color:var(--text); border:1px solid var(--line); }
  button.del { background:transparent; color:var(--danger); border:1px solid var(--danger); padding:5px 10px; }
  .tools { display:flex; gap:8px; flex-wrap:wrap; }
  .tablewrap { overflow-x:auto; }
  table { width:100%; border-collapse:collapse; font-size:14px; }
  th, td { text-align:right; padding:10px 8px; border-bottom:1px solid var(--line); }
  th { color:var(--muted); font-weight:600; }
  td.ltr { direction:ltr; text-align:right; }
  .msg { padding:10px 12px; border-radius:8px; background:var(--bg); border:1px solid var(--line); margin-bottom:12px; font-size:14px; }
  .err { color:var(--danger); font-size:14px; margin:8px 0 0; }
  .login { max-width:340px; margin:80px auto; }
  .login input { width:100%; margin-bottom:12px; }
  .empty { text-align:center; color:var(--muted); padding:30px 0; }
</style>
</head>
<body>
<div class="wrap">
<?php if (!$loggedIn): ?>
  <div class="card login">
    <h1>ورود مدیر</h1>
    <form method="post" autocomplete="off">
      <input type="password" name="password" placeholder="رمز عبور" required autofocus>
      <button type="submit" style="width:100%">ورود</button>
      <?php if ($loginError): ?><p class="err"><?= h($loginError) ?></p><?php endif; ?>
    </form>
  </div>
<?php else: ?>
  <div class="card">
    <div class="top">
      <div>
        <h1 style="margin:0">پنل مدیریت کاربران</h1>
        <div class="stats">تعداد نمایش‌داده‌شده: <?= count($users) ?></div>
      </div>
      <div class="tools">
        <a class="btn ghost" href="?export=1">خروجی CSV</a>
        <a class="btn ghost" href="?logout=1">خروج</a>
      </div>
    </div>

    <?php if ($msg): ?><div class="msg"><?= h($msg) ?></div><?php endif; ?>

    <form method="get" class="top" style="margin-bottom:12px">
      <input type="text" name="q" value="<?= h($q) ?>" placeholder="جستجوی نام یا ایمیل…" style="flex:1; min-width:200px">
      <button type="submit">جستجو</button>
    </form>

    <?php if (!is_file(USERS_FILE)): ?>
      <div class="empty">فایل users.json پیدا نشد. مسیر USERS_FILE را در بالای این فایل تنظیم کن.</div>
    <?php elseif (!$users): ?>
      <div class="empty">کاربری پیدا نشد.</div>
    <?php else: ?>
      <div class="tablewrap">
        <table>
          <thead><tr><th>#</th><th>نام کاربری / ایمیل</th><th>رمز عبور</th><th>تاریخ</th><th></th></tr></thead>
          <tbody>
          <?php $i = 0; foreach ($users as $key => $u): $i++; ?>
            <tr>
              <td><?= $i ?></td>
              <td class="ltr"><?= h(pick($u, USERNAME_KEYS)) ?></td>
              <td><?= h(pick($u, DISPLAY_KEYS)) ?></td>
              <td class="ltr"><?= h(pick($u, DATE_KEYS)) ?></td>
              <td>
                <form method="post" onsubmit="return confirm('این کاربر حذف شود؟');" style="margin:0">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="csrf" value="<?= h($_SESSION['csrf']) ?>">
                  <input type="hidden" name="key" value="<?= h($key) ?>">
                  <button type="submit" class="del">حذف</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </div>
<?php endif; ?>
</div>
</body>
</html>
