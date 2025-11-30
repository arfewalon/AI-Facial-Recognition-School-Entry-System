<?php
$message = null; // สำหรับเก็บข้อความแจ้งเตือน

// ตรวจสอบว่ามีการกด submit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // --- 1. ย้าย require มาไว้ข้างในนี้ ---
    require("./db.php"); 

    // --- 2. ตรวจสอบทันทีว่า $mysqli ถูกสร้างและเชื่อมต่อสำเร็จหรือไม่ ---
    if (!isset($mysqli) || $mysqli->connect_error) {
        $message = "ผิดพลาด: ไม่สามารถเชื่อมต่อฐานข้อมูลได้ ❌ " . (isset($mysqli) ? $mysqli->connect_error : 'ตัวแปร $mysqli ไม่ถูกสร้าง (ตรวจสอบ db.php)');
    } else {

        // --- 3. ส่วนการอัพโหลดรูปภาพ (เหมือนเดิม) ---
        $student_id = trim($_POST['student_id']);
        $fullname = trim($_POST['fullname']);
        $image_name_for_db = null; 

        if (!empty($_FILES['image']['name'])) {
            $target_dir = "photos/"; 
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }
            $file_extension = strtolower(pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION));
            $new_filename = $student_id . "." . $file_extension;
            $target_file_path = $target_dir . $new_filename;

            if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file_path)) {
                $image_name_for_db = $new_filename; 
            } else {
                $message = "เกิดข้อผิดพลาดในการอัพโหลดรูปภาพ ❌";
            }
        } else {
            $message = "กรุณาเลือกรูปภาพสำหรับจดจำใบหน้า ❌";
        }

        // --- 4. บันทึกข้อมูลลงฐานข้อมูล ---
        if ($image_name_for_db !== null && $message === null) { 
            
            $stmt = $mysqli->prepare("INSERT INTO students (student_id, fullname, image_path) VALUES (?, ?, ?)");
            
            if ($stmt === false) {
                $message = "ผิดพลาด (SQL Prepare failed): " . $mysqli->error;
            } else {
                
                $stmt->bind_param("sss", $student_id, $fullname, $image_name_for_db);

                // ⭐️⭐️⭐️ [เพิ่มส่วนแก้ไข try...catch] ⭐️⭐️⭐️
                // ห่อหุ้ม execute() ด้วย try...catch เพื่อดักจับ Fatal Error (like Duplicate Entry)
                try {
                    if ($stmt->execute()) {
                        $message = "เพิ่มข้อมูลนักเรียน '$fullname' เรียบร้อยแล้ว ✅";
                    } else {
                        // (ส่วนนี้อาจจะไม่ถูกเรียกใช้ถ้า error ทั้งหมดถูกโยนเป็น exception)
                        $message = "ผิดพลาด (Execute failed): " . $stmt->error;
                    }
                } catch (mysqli_sql_exception $e) {
                    // ⭐️ ดักจับ exception ที่ถูกโยนมา
                    if ($e->getCode() == 1062) { 
                        // Error 1062 คือ Duplicate Entry
                        $message = "ผิดพลาด: รหัสนักเรียน '$student_id' นี้มีอยู่ในระบบแล้ว ❌";
                    } else {
                        // Error อื่นๆ
                        $message = "ผิดพลาด (Exception): " . $e->getMessage();
                    }
                }
                // ⭐️⭐️⭐️ [สิ้นสุดส่วนแก้ไข] ⭐️⭐️⭐️
                
                $stmt->close();
            }
        }

        // --- 6. ปิดการเชื่อมต่อ ---
        $mysqli->close();
    }
}
?>

<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>เพิ่มข้อมูลนักเรียน</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">

  <style>
    body {
      font-family: 'Prompt', sans-serif;
      background: #f4f7f6;
    }
    .main-container {
      max-width: 600px;
      margin-top: 3rem;
    }
    .card-header {
      background-color: #d81b60; /* สีชมพูธีมเดียวกับ Sidebar */
      color: white;
    }
  </style>
</head>
<body>

  <div class="container main-container">
    <div class="card shadow-sm">
      <div class="card-header">
        <h2 class="h4 mb-0">🧑‍🎓 เพิ่มข้อมูลนักเรียน (สำหรับจดจำใบหน้า)</h2>
      </div>
      <div class="card-body">
        
        <?php if (!empty($message)): ?>
          <div class="alert <?php echo str_contains($message, 'ผิดพลาด') ? 'alert-danger' : 'alert-success'; ?>" role="alert">
            <?php echo htmlspecialchars($message); // ⭐️ เพิ่ม htmlspecialchars เพื่อความปลอดภัย ⭐️ ?>
          </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
          <div class="mb-3">
            <label for="student_id" class="form-label">รหัสนักเรียน:</label>
            <input type="text" class="form-control" id="student_id" name="student_id" required>
          </div>

          <div class="mb-3">
            <label for="fullname" class="form-label">ชื่อ-นามสกุล:</label>
            <input type="text" class="form-control" id="fullname" name="fullname" required>
          </div>

          <div class="mb-3">
            <label for="image" class="form-label">อัพโหลดรูปภาพ:</label>
            <input type="file" class="form-control" id="image" name="image" accept="image/jpeg, image/png, image/jpg" required>
            <div class="form-text">
              สำคัญ: ต้องเป็นรูปหน้าตรง, ชัดเจน, และมีใบหน้าเดียวเท่านั้น
            </div>
          </div>
          <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary btn-lg">บันทึกข้อมูล</button>
          </div>
        </form>
        
        <hr>
        <div class="text-center">
            <a href="index.php" class="btn btn-outline-secondary btn-sm">กลับไปหน้าสแกน</a>
            <a href="dashboard.php" class="btn btn-outline-info btn-sm">ไปหน้า Dashboard</a>
        </div>

      </div>
    </div>
  </div>

</body>
</html>