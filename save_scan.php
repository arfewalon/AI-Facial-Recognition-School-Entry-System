<?php
// --- save_scan.php ---
// ⭐️ ป้องกัน PHP Warning/Notice ที่จะทำให้เกิด JSON SyntaxError ใน JavaScript ⭐️
ini_set('display_errors', 0);
error_reporting(0);

header('Content-Type: application/json');

// 1. ตรวจสอบและรวมไฟล์เชื่อมต่อฐานข้อมูล
// ต้องแน่ใจว่า db.php ใช้งานได้
require("./db.php");

if (!isset($mysqli) || $mysqli->connect_error) {
    echo json_encode(['error' => 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้: ' . (isset($mysqli) ? $mysqli->connect_error : 'ตัวแปร $mysqli ไม่ถูกสร้าง')]);
    exit();
}

// --------------------------------------------------------------------------------
// 2. รับและตรวจสอบข้อมูล
// --------------------------------------------------------------------------------
$data = json_decode(file_get_contents('php://input'), true);

if (!is_array($data) || !isset($data['student_id']) || !isset($data['image'])) {
    echo json_encode(['error' => 'ข้อมูลไม่ครบถ้วนหรือไม่ถูกต้อง (Invalid JSON input)']);
    exit();
}

$student_id = $data['student_id'];
$base64_image = $data['image'];

// --- 3. Logic การสแกนเข้า/ออก (In/Out Logic) ---
$scan_type = 'IN'; // ค่าเริ่มต้น
$current_date = date('Y-m-d');

// ค้นหา Log ล่าสุดของนักเรียนคนนี้ในวันนี้
$sql_last_scan = "SELECT scan_type FROM scans 
                  WHERE student_id = ? AND DATE(scan_time) = ? 
                  ORDER BY scan_time DESC LIMIT 1";
$stmt_last = $mysqli->prepare($sql_last_scan);
$stmt_last->bind_param("ss", $student_id, $current_date);
$stmt_last->execute();
$result_last = $stmt_last->get_result();

if ($result_last->num_rows > 0) {
    $last_scan = $result_last->fetch_assoc();
    // ถ้า Log ล่าสุดคือ 'IN' แสดงว่าการสแกนครั้งนี้คือ 'OUT'
    if ($last_scan['scan_type'] === 'IN') {
        $scan_type = 'OUT';
    }
}
$stmt_last->close();


// --- 4. บันทึก Log และรูปภาพ ---

// (โค้ดบันทึกรูปภาพซ้ำเดิม)
$image_data = explode(',', $base64_image)[1];
$image_blob = base64_decode($image_data);
$target_dir = "scans/";
if (!is_dir($target_dir)) {
    mkdir($target_dir, 0777, true);
}
$filename = $student_id . '_' . date('Ymd_His') . '_' . $scan_type . '_' . uniqid() . '.png';
$filepath = $target_dir . $filename;
if (!file_put_contents($filepath, $image_blob)) {
    echo json_encode(['error' => 'ไม่สามารถบันทึกไฟล์รูปภาพ Snapshot ได้ (ตรวจสอบ Permission ของโฟลเดอร์ scans/)']);
    exit();
}


// --- 5. บันทึก Log ลงฐานข้อมูล ---
try {
    $stmt = $mysqli->prepare("INSERT INTO scans (student_id, scan_type, image_path, scan_time) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("sss", $student_id, $scan_type, $filepath);
    
    $stmt->execute();
    
    $message = ($scan_type === 'IN') ? 'บันทึกการเข้าเรียนเรียบร้อย (IN)' : 'บันทึกการออกเรียนเรียบร้อย (OUT)';

    echo json_encode([
        'message' => $message,
        'saved_image_path' => $filepath,
        'scan_type' => $scan_type 
    ]);
    
    $stmt->close();

} catch (mysqli_sql_exception $e) {
    unlink($filepath);
    echo json_encode(['error' => 'บันทึกลงฐานข้อมูลล้มเหลว: ' . $e->getMessage()]);
}

$mysqli->close();
?>