<?php
header('Content-Type: application/json');

// (ส่วนตั้งค่า... เหมือนเดิม)
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "scan_system";
$table_scans = "scans";
$col_scan_student_id = "student_id";
$col_scan_time = "scan_time";
$col_scan_type = "scan_type";
$table_students = "students";
$col_students_id = "student_id";
$col_students_fullname = "fullname";
$col_students_photo = "image_path";

// (ส่วนเชื่อมต่อ... เหมือนเดิม)
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die(json_encode(['error' => 'Connection failed: ' . $conn->connect_error]));
}
$conn->set_charset("utf8");

// (ส่วน Query 1, 2, 3, 4 ... เหมือนเดิม)
$data = [];
$seven_days_ago = date('Y-m-d H:i:s', strtotime('-7 days'));

try {
    // (Query 1: total_checkins ... เหมือนเดิม)
    $sql_total = "SELECT COUNT(*) as total FROM $table_scans WHERE $col_scan_time >= ?";
    $stmt = $conn->prepare($sql_total);
    $stmt->bind_param("s", $seven_days_ago);
    $stmt->execute();
    $data['total_checkins'] = $stmt->get_result()->fetch_assoc()['total'];
    $stmt->close();

    // (Query 2: unique_students ... เหมือนเดิม)
    $sql_unique = "SELECT COUNT(DISTINCT $col_scan_student_id) as unique_students FROM $table_scans WHERE $col_scan_time >= ?";
    $stmt = $conn->prepare($sql_unique);
    $stmt->bind_param("s", $seven_days_ago);
    $stmt->execute();
    $data['unique_students'] = $stmt->get_result()->fetch_assoc()['unique_students'];
    $stmt->close();

    // (Query 3: daily_chart ... ละไว้เพื่อความกระชับ)
    $sql_daily_chart = "SELECT DATE($col_scan_time) as scan_date, COUNT(*) as count FROM $table_scans WHERE $col_scan_time >= ? GROUP BY DATE($col_scan_time) ORDER BY scan_date ASC";
    $stmt = $conn->prepare($sql_daily_chart);
    $stmt->bind_param("s", $seven_days_ago); $stmt->execute(); $result = $stmt->get_result();
    $daily_data = ['labels' => [], 'values' => []];
    while ($row = $result->fetch_assoc()) { $daily_data['labels'][] = $row['scan_date']; $daily_data['values'][] = (int)$row['count']; }
    $data['daily_chart'] = $daily_data; $stmt->close();

    // (Query 4: type_chart ... ละไว้เพื่อความกระชับ)
    $sql_type_chart = "SELECT $col_scan_type, COUNT(*) as count FROM $table_scans WHERE $col_scan_time >= ? GROUP BY $col_scan_type";
    $stmt = $conn->prepare($sql_type_chart);
    $stmt->bind_param("s", $seven_days_ago); $stmt->execute(); $result = $stmt->get_result();
    $type_data = ['labels' => [], 'values' => []];
    while ($row = $result->fetch_assoc()) { $type_data['labels'][] = $row[$col_scan_type]; $type_data['values'][] = (int)$row['count']; }
    $data['type_chart'] = $type_data; $stmt->close();


    // --- ⭐️ (แก้ไข Query 5) ⭐️ ---
    // (นี่คือเวอร์ชันที่คุณส่งมา ซึ่งถูกต้องแล้วครับ)
    $sql_attendance = "
        SELECT 
            t_std.$col_students_id AS student_id, /* ⭐️ เพิ่ม SELECT นี้ ⭐️ */
            t_std.$col_students_fullname AS fullname, 
            t_std.$col_students_photo AS photo,
            COUNT(DISTINCT DATE(t_scan.$col_scan_time)) AS days_attended
        FROM 
            $table_scans AS t_scan
        JOIN 
            $table_students AS t_std ON t_scan.$col_scan_student_id = t_std.$col_students_id
        WHERE 
            t_scan.$col_scan_time >= ?
        GROUP BY 
            t_std.$col_students_id, 
            t_std.$col_students_fullname,
            t_std.$col_students_photo
        ORDER BY 
            days_attended DESC, t_std.$col_students_fullname ASC
    ";
    $stmt = $conn->prepare($sql_attendance);
    $stmt->bind_param("s", $seven_days_ago);
    $stmt->execute();
    $result = $stmt->get_result();
    $student_attendance_data = [];
    while ($row = $result->fetch_assoc()) {
        $student_attendance_data[] = $row;
    }
    $data['student_attendance'] = $student_attendance_data;
    $stmt->close();

    echo json_encode($data);

} catch (Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

$conn->close();
?>