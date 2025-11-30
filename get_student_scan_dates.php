<?php
// ⭐️ 1. (สำคัญ) ตั้งค่าเขตเวลาให้เป็นกรุงเทพ
date_default_timezone_set('Asia/Bangkok'); 

header('Content-Type: application/json');

// --- 1. ตั้งค่าการเชื่อมต่อ ---
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "scan_system";

$table_scans = "scans";
$col_scan_student_id = "student_id";
$col_scan_time = "scan_time";

// --- 2. ดึง student_id จาก URL ---
if (!isset($_GET['student_id'])) {
    die(json_encode(['error' => 'ไม่ได้ระบุ student_id']));
}
$student_id = $_GET['student_id'];

// --- 3. เชื่อมต่อฐานข้อมูล ---
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}
$conn->set_charset("utf8");

// --- 4. Query ดึงวันที่สแกน (ย้อนหลัง 7 วัน) ---
$seven_days_ago = date('Y-m-d H:i:s', strtotime('-7 days'));

try {
    // ⭐️ 2. (แก้ไข SQL) เลือกคอลัมน์เวลาเต็มๆ (ไม่ใช่ DATE())
    $sql = "SELECT $col_scan_time AS scan_date
            FROM $table_scans
            WHERE $col_scan_student_id = ? 
              AND $col_scan_time >= ?
            ORDER BY scan_date DESC"; // เรียงจากล่าสุดไปเก่าสุด
            
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $student_id, $seven_days_ago);
    $stmt->execute();
    $result = $stmt->get_result();

    $dates_array = []; 

    // ⭐️ 3. (แก้ไข Loop) แปลงเวลาให้เป็น ISO 8601 (+07:00)
    while ($row = $result->fetch_assoc()) {
        
        $db_date_string = $row['scan_date'];
        
        // สร้าง PHP DateTime object
        $date_obj = new DateTime($db_date_string);
        
        // จัดรูปแบบเป็น ATOM (ISO 8601) -> "2025-11-23T09:15:00+07:00"
        $iso_date_string = $date_obj->format(DateTime::ATOM); 

        // เก็บค่าที่จัดรูปแบบแล้วลงใน Array
        $dates_array[] = ['scan_date' => $iso_date_string];
    }
    
    // 5. ส่ง array ที่แปลงค่าแล้วกลับไป
    echo json_encode(['dates' => $dates_array]);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

$stmt->close();
$conn->close();
?>