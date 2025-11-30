<?php
header("Content-Type: application/json; charset=utf-8");

require("./db.php");

$student_id = $_GET['id'] ?? '';
$student_id = trim($student_id);       // กันช่องว่างหัว-ท้าย
$student_id = str_replace(["\r","\n"," "], "", $student_id); // กัน CR/LF จากสแกนเนอร์

if ($student_id === '') {
    echo json_encode(["error" => "missing id"]);
    exit();
}

$stmt = $mysqli->prepare("SELECT fullname FROM students WHERE student_id = ?");
$stmt->bind_param("s", $student_id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    echo json_encode(["student_id" => $student_id, "fullname" => $row["fullname"]]);
} else {
    echo json_encode(["error" => "not found"]);
}

$stmt->close();
