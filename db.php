<?php
// --- db.php ---

$db_host = 'localhost';
$db_user = 'root';
$db_pass = ''; 
$db_name = 'scan_system'; 

// ⭐️ ตั้งค่า mysqli ให้รายงาน Error เป็น Exception 
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $mysqli = new mysqli($db_host, $db_user, $db_pass, $db_name);
    $mysqli->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    // ⭐️ ถ้าเชื่อมต่อล้มเหลว ให้หยุดทันที
    // ใช้ die() หรือ echo json_error() ขึ้นอยู่กับว่าไฟล์ไหนเรียกใช้
    // ในไฟล์ที่ถูก fetch (get_student_list, save_scan) เราจะจัดการ error ในไฟล์นั้นๆ
    
    // สำหรับ add_student.php, การใช้ die() ก็สมเหตุสมผล
    // die("การเชื่อมต่อฐานข้อมูลล้มเหลว: " . $e->getMessage());
    
    // แต่เราจะปล่อยให้ $mysqli เป็น null หรือมี error
    // แล้วให้ไฟล์ที่เรียกใช้ (เช่น add_student.php) จัดการเอง
}

// ⭐️ ไม่ต้อง close() ที่นี่
// $mysqli->close(); 
?>