<?php
header('Content-Type: application/json');

// --- 1. ตั้งค่าการเชื่อมต่อฐานข้อมูล ---
// *** (กรุณาแก้ไขเป็นข้อมูลของคุณ) ***
$servername = "localhost";
$username = "root"; // (ชื่อผู้ใช้เริ่มต้นของ XAMPP/MariaDB)
$password = "";     // (รหัสผ่านเริ่มต้นของ XAMPP/MariaDB)
$dbname = "scan_system"; // (จากไฟล์ SQL ของคุณ)

// --- 2. ตั้งชื่อตารางและคอลัมน์ของคุณ ---
$table_name = "students";
$col_id = "student_id";
$col_name = "fullname";
$col_photo = "image_path"; // *** แก้ไขตาม SQL ของคุณ ***


// สร้างการเชื่อมต่อ
$conn = new mysqli($servername, $username, $password, $dbname);

// ตรวจสอบการเชื่อมต่อ
if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}
$conn->set_charset("utf8");

// --- 3. ดึงข้อมูลนักเรียนทั้งหมด ---
$sql = "SELECT $col_id, $col_name, $col_photo 
        FROM $table_name 
        WHERE $col_photo IS NOT NULL AND $col_photo != ''";

$result = $conn->query($sql);

$students = [];
if ($result && $result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        // เปลี่ยนชื่อคีย์ให้ตรงกับที่ JavaScript คาดหวัง
        $students[] = [
            'student_id' => $row[$col_id],
            'fullname' => $row[$col_name],
            'photo' => $row[$col_photo] // JS จะใช้ key นี้ (ค่าคือ '28650.jpg')
        ];
    }
}

echo json_encode($students); // ส่งข้อมูลกลับเป็น JSON Array

$conn->close();
?>