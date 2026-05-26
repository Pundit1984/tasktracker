<?php
// fix_charset.php - Diagnose and fix Thai encoding issues
// IMPORTANT: Delete this file after use!

require_once __DIR__ . '/config/database.php';
$pdo = getDB();

$action = $_GET['action'] ?? 'check';

header('Content-Type: text/html; charset=UTF-8');
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<title>Fix Thai Charset</title>
<style>
body { font-family: sans-serif; padding: 20px; background: #f5f5f5; }
.card { background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
table { border-collapse: collapse; width: 100%; }
th, td { border: 1px solid #ddd; padding: 8px 12px; text-align: left; font-size: 13px; }
th { background: #f0f0f0; }
.ok { color: green; font-weight: bold; }
.bad { color: red; font-weight: bold; }
.warn { color: orange; font-weight: bold; }
.btn { display: inline-block; padding: 10px 20px; background: #1565C0; color: white; border-radius: 6px; text-decoration: none; margin: 5px; font-size: 14px; cursor: pointer; border: none; }
.btn-danger { background: #C62828; }
.btn-green { background: #2E7D32; }
pre { background: #f5f5f5; padding: 10px; border-radius: 4px; overflow-x: auto; font-size: 12px; }
</style>
</head>
<body>
<h2>🔍 Thai Charset Diagnostic & Fix Tool</h2>
<p style="color:red;font-weight:bold">⚠️ ลบไฟล์นี้ทันทีหลังใช้งาน!</p>

<?php

// === Step 1: Check MySQL server charset ===
echo '<div class="card">';
echo '<h3>1. MySQL Server Character Settings</h3>';
$vars = $pdo->query("SHOW VARIABLES LIKE 'character%'")->fetchAll();
echo '<table><tr><th>Variable</th><th>Value</th><th>Status</th></tr>';
foreach ($vars as $row) {
    $ok = strpos($row['Value'], 'utf8') !== false || $row['Variable_name'] === 'character_set_filesystem';
    $status = $ok ? '<span class="ok">✓ OK</span>' : '<span class="bad">✗ NOT UTF-8</span>';
    echo "<tr><td>{$row['Variable_name']}</td><td>{$row['Value']}</td><td>$status</td></tr>";
}
echo '</table></div>';

// === Step 2: Check Database charset ===
echo '<div class="card">';
echo '<h3>2. Database Charset</h3>';
$dbInfo = $pdo->query("SELECT DEFAULT_CHARACTER_SET_NAME, DEFAULT_COLLATION_NAME
                        FROM information_schema.SCHEMATA
                        WHERE SCHEMA_NAME = DATABASE()")->fetch();
$dbOk = strpos($dbInfo['DEFAULT_CHARACTER_SET_NAME'], 'utf8') !== false;
echo '<table><tr><th>Charset</th><th>Collation</th><th>Status</th></tr>';
echo "<tr><td>{$dbInfo['DEFAULT_CHARACTER_SET_NAME']}</td><td>{$dbInfo['DEFAULT_COLLATION_NAME']}</td>";
echo '<td>' . ($dbOk ? '<span class="ok">✓ OK</span>' : '<span class="bad">✗ NOT UTF-8 - ต้องแก้!</span>') . '</td></tr>';
echo '</table>';

if (!$dbOk) {
    echo '<p class="bad">⚠️ Database charset เป็น latin1 - นี่คือสาเหตุที่ภาษาไทยเพี้ยน!</p>';
}
echo '</div>';

// === Step 3: Check all tables ===
echo '<div class="card">';
echo '<h3>3. Table Charsets</h3>';
$tables = $pdo->query("SELECT TABLE_NAME, TABLE_COLLATION
                        FROM information_schema.TABLES
                        WHERE TABLE_SCHEMA = DATABASE()
                        ORDER BY TABLE_NAME")->fetchAll();
$badTables = [];
echo '<table><tr><th>Table</th><th>Collation</th><th>Status</th></tr>';
foreach ($tables as $t) {
    $ok = strpos($t['TABLE_COLLATION'] ?? '', 'utf8') !== false;
    if (!$ok) $badTables[] = $t['TABLE_NAME'];
    $status = $ok ? '<span class="ok">✓ OK</span>' : '<span class="bad">✗ latin1 - ต้องแก้!</span>';
    echo "<tr><td>{$t['TABLE_NAME']}</td><td>{$t['TABLE_COLLATION']}</td><td>$status</td></tr>";
}
echo '</table></div>';

// === Step 4: Test insert/read ===
echo '<div class="card">';
echo '<h3>4. ทดสอบ Insert/Read ภาษาไทย</h3>';
$testThai = 'ทดสอบภาษาไทย สวัสดี';
try {
    $pdo->exec("CREATE TEMPORARY TABLE `thai_test` (`val` VARCHAR(255)) CHARACTER SET utf8mb4");
    $pdo->prepare("INSERT INTO `thai_test` VALUES (?)")->execute([$testThai]);
    $result = $pdo->query("SELECT val FROM `thai_test`")->fetchColumn();
    if ($result === $testThai) {
        echo '<p class="ok">✓ Connection สามารถ Insert/Read ภาษาไทยได้ถูกต้อง</p>';
    } else {
        echo '<p class="bad">✗ Connection มีปัญหา: Input="'.$testThai.'" Output="'.$result.'"</p>';
    }
} catch (Exception $e) {
    echo '<p class="bad">Error: ' . $e->getMessage() . '</p>';
}
echo '</div>';

// === Step 5: Check existing data sample ===
echo '<div class="card">';
echo '<h3>5. ตัวอย่างข้อมูลในตาราง projects</h3>';
try {
    $rows = $pdo->query("SELECT id, name, description FROM projects ORDER BY id DESC LIMIT 5")->fetchAll();
    if ($rows) {
        echo '<table><tr><th>ID</th><th>name</th><th>description (50 chars)</th></tr>';
        foreach ($rows as $row) {
            $hasQuestionMark = strpos($row['name'], '?') !== false;
            $cls = $hasQuestionMark ? ' style="background:#ffeeee"' : '';
            echo "<tr{$cls}><td>{$row['id']}</td><td>" . htmlspecialchars($row['name']) . "</td><td>" . htmlspecialchars(mb_substr($row['description'] ?? '', 0, 50)) . "</td></tr>";
        }
        echo '</table>';
    } else {
        echo '<p>ไม่มีข้อมูลในตาราง projects</p>';
    }
} catch (Exception $e) {
    echo '<p class="bad">Error: ' . $e->getMessage() . '</p>';
}
echo '</div>';

// === Fix Section ===
if (!empty($badTables) || !$dbOk) {
    echo '<div class="card" style="border: 2px solid red">';
    echo '<h3>🔧 แก้ไข Charset (ต้องทำถ้ามี ✗)</h3>';
    echo '<p class="bad">พบ ' . count($badTables) . ' ตารางที่ใช้ latin1</p>';

    if ($action === 'fix') {
        echo '<h4>กำลังแก้ไข...</h4>';

        // Fix database charset
        try {
            $pdo->exec("ALTER DATABASE `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            echo '<p class="ok">✓ แก้ไข Database charset เป็น utf8mb4 แล้ว</p>';
        } catch (Exception $e) {
            echo '<p class="bad">✗ แก้ไข Database ไม่สำเร็จ: ' . $e->getMessage() . '</p>';
        }

        // Fix all tables
        $allTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
        foreach ($allTables as $tbl) {
            try {
                $pdo->exec("ALTER TABLE `$tbl` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                echo '<p class="ok">✓ แก้ไขตาราง <strong>' . $tbl . '</strong> เป็น utf8mb4 แล้ว</p>';
            } catch (Exception $e) {
                echo '<p class="bad">✗ ตาราง ' . $tbl . ' ล้มเหลว: ' . $e->getMessage() . '</p>';
            }
        }

        echo '<hr>';
        echo '<p class="ok"><strong>✅ เสร็จแล้ว! ลองเพิ่มข้อมูลภาษาไทยใหม่อีกครั้ง</strong></p>';
        echo '<p class="warn">⚠️ ข้อมูลเก่าที่เป็น ???? อาจกู้คืนไม่ได้ - ต้องกรอกใหม่</p>';
        echo '<p><a href="' . BASE_URL . '/projects/list.php" class="btn btn-green">กลับสู่ระบบ</a></p>';

    } else {
        // Show SQL that will be run
        echo '<p>คลิกปุ่มด้านล่างเพื่อแก้ไข charset ของทุกตารางให้เป็น utf8mb4:</p>';
        echo '<pre>';
        echo "ALTER DATABASE `" . DB_NAME . "` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
        foreach ($badTables as $tbl) {
            echo "ALTER TABLE `$tbl` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\n";
        }
        echo '</pre>';
        echo '<a href="?action=fix" class="btn btn-danger" onclick="return confirm(\'แน่ใจที่จะแก้ไข charset? ข้อมูลเก่าที่เสียอาจสูญหาย\')">🔧 แก้ไข Charset ทุกตาราง</a>';
    }

    echo '</div>';
} else {
    echo '<div class="card" style="border: 2px solid green">';
    echo '<p class="ok">✅ ทุก Table ใช้ utf8mb4 อยู่แล้ว</p>';
    echo '<p>ถ้ายังมีปัญหา อาจเป็นเพราะข้อมูลเก่าที่เสียอยู่แล้ว ลองตรวจสอบข้อมูลใน Step 5</p>';
    echo '</div>';
}
?>

<div class="card" style="background:#fff8e1">
<h3>📋 วิธีใช้</h3>
<ol>
<li>ดูผลการตรวจสอบด้านบน หากมี <span class="bad">✗ NOT UTF-8</span> หมายความว่า charset ผิด</li>
<li>คลิก "แก้ไข Charset" เพื่อแก้ไข</li>
<li>หลังแก้ไขแล้ว ลองเพิ่มข้อมูลภาษาไทยใหม่</li>
<li><strong>ข้อมูลเก่าที่แสดงเป็น ???? อาจกู้คืนไม่ได้ หากถูก save เป็น ? ไปแล้ว</strong></li>
<li><span style="color:red;font-weight:bold">ลบไฟล์นี้ทันทีหลังใช้!</span></li>
</ol>
</div>

</body>
</html>
