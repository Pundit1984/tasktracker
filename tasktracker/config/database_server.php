<?php
// config/database.php - Database Connection Configuration

// ── Encoding Setup ──────────────────────────────────────────
if (PHP_SAPI !== 'cli') {
    header('Content-Type: text/html; charset=UTF-8');
}
date_default_timezone_set('Asia/Bangkok');
ini_set('default_charset', 'UTF-8');
mb_internal_encoding('UTF-8');
mb_regex_encoding('UTF-8');

define('DB_HOST', 'localhost');
define('DB_USER', 'naihua60_task_tracker');
define('DB_PASS', 'SWFmCPSfpyLSu5UTvkuj');
define('DB_NAME', 'naihua60_task_tracker');
define('DB_CHARSET', 'utf8mb4');

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            $pdo->exec("SET NAMES 'utf8mb4' COLLATE 'utf8mb4_unicode_ci'");
            $pdo->exec("SET CHARACTER SET utf8mb4");
        } catch (PDOException $e) {
            die('<meta charset="UTF-8"><p style="color:red;font-family:sans-serif">เชื่อมต่อฐานข้อมูลไม่สำเร็จ: ' . htmlspecialchars($e->getMessage()) . '</p>');
        }
    }
    return $pdo;
}

// Get settings from DB
function getSetting($key, $default = '') {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
        $stmt->execute([$key]);
        $row = $stmt->fetch();
        return $row ? $row['setting_value'] : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * คำนวณปีงบประมาณไทยปัจจุบัน
 * ปีงบประมาณไทยเริ่ม 1 ต.ค. → ต.ค.-ธ.ค. ใช้ปี ค.ศ.+544, ม.ค.-ก.ย. ใช้ปี ค.ศ.+543
 *
 * ตัวอย่าง:
 *   ต.ค. 2568 (ค.ศ. 2025) → ปีงบ 2569  (2025+544)
 *   เม.ย. 2569 (ค.ศ. 2026) → ปีงบ 2569  (2026+543)
 *   ต.ค. 2569 (ค.ศ. 2026) → ปีงบ 2570  (2026+544)
 */
function currentFiscalYear() {
    $month = (int)date('n');
    $year  = (int)date('Y');
    return $month >= 10 ? $year + 544 : $year + 543;
}

// ── Thai Date Helpers ────────────────────────────────────────

/**
 * แปลงวันที่เป็นรูปแบบไทย (พ.ศ.)
 * @param string|int $date  วันที่ (string date หรือ timestamp)
 * @param string $format    'short' = 1 ม.ค. 2568 | 'full' = 1 มกราคม 2568 | 'datetime' = พร้อมเวลา
 * @return string
 */
function thaiDate($date, $format = 'short') {
    if (!$date || $date === '0000-00-00' || $date === '0000-00-00 00:00:00') return '-';
    $ts = is_numeric($date) ? (int)$date : strtotime($date);
    if ($ts === false || $ts <= 0) return '-';

    $thaiShort = ['','ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    $thaiFull  = ['','มกราคม','กุมภาพันธ์','มีนาคม','เมษายน','พฤษภาคม','มิถุนายน','กรกฎาคม','สิงหาคม','กันยายน','ตุลาคม','พฤศจิกายน','ธันวาคม'];

    $d   = (int)date('j', $ts);
    $m   = (int)date('n', $ts);
    $y   = (int)date('Y', $ts) + 543;
    $hm  = date('H:i', $ts);

    switch ($format) {
        case 'full':
            return $d . ' ' . $thaiFull[$m] . ' ' . $y;
        case 'datetime':
            return $d . ' ' . $thaiShort[$m] . ' ' . $y . ' เวลา ' . $hm . ' น.';
        case 'dmY':   // dd/mm/พ.ศ.
            return sprintf('%02d/%02d/%d', $d, $m, $y);
        case 'month': // เดือน ปี
            return $thaiFull[$m] . ' ' . $y;
        default:      // short: 1 ม.ค. 2568
            return $d . ' ' . $thaiShort[$m] . ' ' . $y;
    }
}

/**
 * แปลงปี ค.ศ. เป็น พ.ศ.
 */
function toBE($year) {
    return (int)$year + 543;
}

/**
 * ฟังก์ชันแปลงตัวเลขเป็นรูปแบบไทย (ใส่ comma)
 */
function thaiNumber($number, $decimals = 0) {
    return number_format((float)$number, $decimals, '.', ',');
}

/**
 * แปลงสถานะโครงการเป็นภาษาไทย
 */
function thaiStatus($status) {
    $map = [
        'pending'          => 'ยังไม่ดำเนินการ',
        'in_progress'      => 'กำลังดำเนินการ',
        'division_done'    => 'เสร็จในส่วนที่รับผิดชอบ',
        'forwarded'        => 'ส่งต่อหน่วยงานอื่น',
        'completed'        => 'ดำเนินการแล้วเสร็จ',
        'closed'           => 'ปิดเรื่อง',
    ];
    return $map[$status] ?? $status;
}

/**
 * Badge HTML สำหรับสถานะโครงการ
 */
function statusBadgeHtml($status) {
    $classMap = [
        'pending'       => 'badge-pending',
        'in_progress'   => 'badge-in_progress',
        'division_done' => 'badge-division_done',
        'forwarded'     => 'badge-forwarded',
        'completed'     => 'badge-completed',
        'closed'        => 'badge-closed',
    ];
    $cls = $classMap[$status] ?? 'badge-pending';
    return '<span class="badge ' . $cls . '">' . thaiStatus($status) . '</span>';
}

/**
 * คำนวณจำนวนวันคงเหลือ (ส่งคืนเป็น array ['days'=>int, 'overdue'=>bool])
 */
function daysRemaining($endDate) {
    if (!$endDate) return null;
    $ts = strtotime($endDate);
    $days = (int)round(($ts - time()) / 86400);
    return ['days' => $days, 'overdue' => $days < 0];
}

/**
 * กำหนดสีฟอนต์ตามหน่วยงาน
 */
function divColor($id) {
    if (!$id) return 'inherit';
    $map = [
        26 => '#8100D1', // งานระบบคอมพิวเตอร์ (Purple)
        27 => '#1565C0', // งานการเงินและบัญชี (Blue)
        28 => '#00695C', // งานจัดเก็บรายได้ (Teal)
        29 => '#D81B60', // งานพัสดุ (Pink)
        25 => '#FF99FF', // งานธุรการ (Pink)
        31 => '#1B5E20', // งานผลิต (Dark Green)
        30 => '#FF0000', // งานจำหน่ายและบริการ (Red)
        33 => '#4527A0', // ผู้อำนวยการ (Purple)
    ];
    // Dynamic color for others: Green, Yellow, Red, Purple, Pink, Orange
    if (isset($map[$id])) return $map[$id];
    $colors = ['#2E7D32','#B98F00','#C62828','#6A1B9A','#C2185B','#E65100'];
    return $colors[$id % count($colors)];
}

/**
 * สร้าง HTML Badge สำหรับหน่วยงาน (ชื่องาน)
 */
function divBadgeHtml($id, $name) {
    if (!$id || !$name) return '';
    $color = divColor($id);
    if ($color === 'inherit') return '<span>' . htmlspecialchars($name) . '</span>';
    
    // ใช้สีพื้นหลังแบบจางๆ (Alpha 0.1) และขอบแบบจางๆ (Alpha 0.25)
    $style = "background-color: {$color}15; color: $color; border-color: {$color}35; box-shadow: 0 2px 4px {$color}10;";
    return '<span class="division-pill" style="' . $style . '">' . htmlspecialchars($name) . '</span>';
}

/**
 * ส่งความแจ้งเตือนผ่าน Telegram Bot
 */
function sendTelegram($message) {
    $token  = getSetting('telegram_bot_token');
    $chatId = getSetting('telegram_chat_id');

    if (!$token || !$chatId || !$message) return false;

    $url  = "https://api.telegram.org/bot{$token}/sendMessage";
    $data = [
        'chat_id'    => $chatId,
        'text'       => $message,
        'parse_mode' => 'HTML',
    ];

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL,            $url);
    curl_setopt($ch, CURLOPT_POST,           true);
    curl_setopt($ch, CURLOPT_POSTFIELDS,     http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT,        10);
    $result = curl_exec($ch);
    curl_close($ch);

    return $result;
}
