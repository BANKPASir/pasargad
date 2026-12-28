<?php
/**
 * register.php - ذخیره نام کاربری (یا ایمیل) و نام نمایشی در users.json
 * صفحه HTML ورود، اطلاعات رو با POST به این فایل می‌فرسته.
 */
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');

const USERS_FILE = __DIR__ . '/users.json'; // باید با admin.php یکی باشه

function out(bool $ok, string $msg, int $code = 200) {
    http_response_code($code);
    echo json_encode(['ok' => $ok, 'message' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') out(false, 'متد نامعتبر.', 405);

// هم username و هم email (برای سازگاری با کد قبلی) قبول می‌شه
$username = trim((string)($_POST['username'] ?? $_POST['email'] ?? ''));
$name     = trim((string)($_POST['display_name'] ?? ''));

if ($username === '' || mb_strlen($username) > 120) out(false, 'نام کاربری خالی یا خیلی طولانی است.', 400);
if ($name === '' || mb_strlen($name) > 50) out(false, 'نام نمایشی باید بین ۱ تا ۵۰ کاراکتر باشد.', 400);

$fp = @fopen(USERS_FILE, 'c+');
if (!$fp) out(false, 'نمی‌تونم فایل users.json رو باز یا بسازم (دسترسی نوشتن؟).', 500);
flock($fp, LOCK_EX);

$data = json_decode(stream_get_contents($fp), true);
if (!is_array($data) || !array_is_list($data)) $data = [];

foreach ($data as $u) {
    $existing = $u['username'] ?? $u['email'] ?? '';
    if (strcasecmp((string)$existing, $username) === 0) {
        flock($fp, LOCK_UN); fclose($fp);
        out(true, 'قبلا ثبت شده بود.');
    }
}

$data[] = ['username' => $username, 'display_name' => $name, 'created_at' => date('Y-m-d H:i:s')];

ftruncate($fp, 0);
rewind($fp);
fwrite($fp, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
fflush($fp);
flock($fp, LOCK_UN);
fclose($fp);

out(true, 'ثبت شد.');
