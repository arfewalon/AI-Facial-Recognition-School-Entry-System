<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>Dashboard สรุปรายสัปดาห์</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: "Prompt", sans-serif;
            background-color: #f4f7f6;
        }
        .container {
            padding-top: 2rem;
            padding-bottom: 4rem; 
        }
        .stat-card {
            background: #fff;
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            text-align: center;
        }
        .stat-card h3 {
            font-size: 1.2rem;
            color: #6c757d;
        }
        .stat-card .stat-number {
            font-size: 3rem;
            font-weight: 600;
            color: #0d6efd;
        }
        .list-container { 
            background: #fff;
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .student-card {
            display: flex;
            align-items: center;
            background: #f8f9fa;
            border-radius: 8px;
            padding: 12px 15px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            transition: all 0.2s ease;
            height: 100%;
            cursor: pointer; 
        }
        .student-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0,0,0,0.05);
        }
        .student-photo {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            object-fit: cover;
            margin-right: 15px;
            border: 2px solid #e9ecef;
            background-color: #e9ecef;
        }
        .student-rank {
            font-size: 1.1rem;
            font-weight: 600;
            color: #6c757d;
            margin-right: 15px;
            min-width: 30px; 
        }
        .student-info {
            flex: 1; 
            overflow: hidden;
        }
        .student-name {
            font-size: 1.1rem;
            font-weight: 500;
            color: #333;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .student-days {
            font-size: 1.8rem;
            font-weight: 600;
            color: #0d6efd; 
            text-align: right;
            padding-left: 15px;
        }
        .student-days span {
            font-size: 0.9rem;
            color: #6c757d;
            font-weight: 400;
            margin-left: 4px;
        }
        
    </style>
</head>
<body>

    <div class="container">
        <h1 class="mb-4">📊 Dashboard สรุปข้อมูล 7 วันย้อนหลัง</h1>

        <div class="row">
            <div class="col-md-6">
                <div class="stat-card">
                    <h3>ยอดสแกนทั้งหมด (7 วัน)</h3>
                    <div id="total-checkins" class="stat-number">...</div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="stat-card">
                    <h3>จำนวนนักเรียน (7 วัน)</h3>
                    <div id="unique-students" class="stat-number">...</div>
                </div>
            </div>
        </div>

        <div class="row mt-4">
            <div class="col-12">
                <div class="list-container"> 
                    <h5 class="mb-3">สรุปการเข้าเรียนรายบุคคล (7 วันย้อนหลัง)</h5>
                    <div class="row g-3" id="student-card-list"> 
                        <div class="col-12 text-center p-5">กำลังโหลดข้อมูล...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="studentDetailModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="studentDetailModalTitle">กำลังโหลด...</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="studentDetailModalBody">
                    <div class="text-center">
                        <div class="spinner-border" role="status"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">ปิด</button>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        const profilePlaceholder = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' fill='%23e9ecef'/%3E%3Ctext x='50' y='55' font-family='Arial' font-size='40' fill='%23adb5bd' text-anchor='middle'%3E?%3C/text%3E%3C/svg%3E";

        document.addEventListener("DOMContentLoaded", function() {
            // (ดึงข้อมูลหลัก)
            fetch("get_dashboard_data.php")
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        alert("เกิดข้อผิดพลาด: " + data.error);
                        return;
                    }
                    
                    document.getElementById("total-checkins").innerText = data.total_checkins || 0;
                    document.getElementById("unique-students").innerText = data.unique_students || 0;

                    const cardListContainer = document.getElementById("student-card-list");
                    cardListContainer.innerHTML = ""; 
                    
                    if (data.student_attendance && data.student_attendance.length > 0) {
                        let count = 1;
                        
                        data.student_attendance.forEach(student => {
                            if (!student.student_id) {
                                console.error("PHP script must return 'student_id' for each student.", student);
                            }

                            const photoPath = student.photo ? `photos/${student.photo}` : profilePlaceholder;

                            let cardContent = `
                                <div class="student-card" 
                                     data-bs-toggle="modal" 
                                     data-bs-target="#studentDetailModal" 
                                     data-student-id="${student.student_id}"
                                     data-student-name="${student.fullname}">
                                    
                                    <div class="student-rank">${count++}</div>
                                    <img src="${photoPath}" 
                                         class="student-photo" 
                                         onerror="this.src='${profilePlaceholder}'">
                                    <div class="student-info">
                                        <div class="student-name">${student.fullname}</div>
                                    </div>
                                    <div class="student-days">
                                        ${student.days_attended}<span>วัน</span>
                                    </div>
                                </div>
                            `;

                            let colHtml = `<div class="col-lg-4 col-md-6">${cardContent}</div>`;
                            cardListContainer.innerHTML += colHtml; 
                        });
                        
                    } else {
                        cardListContainer.innerHTML = '<div class="col-12 text-center p-5">ไม่พบข้อมูลการเข้าเรียนใน 7 วันที่ผ่านมา</div>';
                    }
                })
                .catch(error => {
                    console.error('Fetch Error:', error);
                    alert("ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้");
                    document.getElementById("student-card-list").innerHTML = '<div class="col-12"><div class="alert alert-danger">ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้</div></div>';
                });
            
            // ========================================================
            // ⭐️ Event Listener (สำหรับ Modal ที่แก้เรื่องเวลาแล้ว) ⭐️
            // ========================================================
            const detailModal = document.getElementById('studentDetailModal');
            const modalTitle = document.getElementById('studentDetailModalTitle');
            const modalBody = document.getElementById('studentDetailModalBody');

            detailModal.addEventListener('show.bs.modal', function (event) {
                const card = event.relatedTarget; 
                const studentId = card.getAttribute('data-student-id');
                const studentName = card.getAttribute('data-student-name');

                modalTitle.textContent = `ประวัติการสแกน: ${studentName}`;
                modalBody.innerHTML = `<div class="text-center"><div class="spinner-border" role="status"></div></div>`;

                fetch(`get_student_scan_dates.php?student_id=${studentId}`)
                    .then(response => response.json())
                    .then(scanData => {
                        if (scanData.error) {
                            throw new Error(scanData.error);
                        }
                        
                        if (scanData.dates && scanData.dates.length > 0) {
                            let dateListHtml = '<ul class="list-group">';
                            
                            scanData.dates.forEach(item => {
                                // PHP ส่งค่า "2025-11-23T09:15:00+07:00" มาให้
                                // new Date() จะเข้าใจค่านี้ถูกต้อง 100%
                                const d = new Date(item.scan_date); 
                                
                                // จัดรูปแบบการแสดงผล
                                const dateTimeString = d.toLocaleString('th-TH', {
                                    year: 'numeric',
                                    month: 'long',
                                    day: 'numeric',
                                    hour: '2-digit',
                                    minute: '2-digit',
                                    hour12: false // (ถ้าต้องการ 12 ชั่วโมง ให้แก้เป็น true)
                                });

                                dateListHtml += `<li class="list-group-item">✅ ${dateTimeString}</li>`;
                            });

                            dateListHtml += '</ul>';
                            modalBody.innerHTML = dateListHtml;
                        } else {
                            modalBody.innerHTML = '<div class="alert alert-warning">ไม่พบข้อมูลการสแกนใน 7 วันที่ผ่านมา</div>';
                        }
                    })
                    .catch(err => {
                        modalBody.innerHTML = `<div class="alert alert-danger">เกิดข้อผิดพลาด: ${err.message}</div>`;
                    });
            });
        });
    </script>

</body>
</html>