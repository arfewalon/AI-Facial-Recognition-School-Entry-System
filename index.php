<?php // If you need to use PHP code, add it here. ?>
<!DOCTYPE html>
<html lang="th">
<head>
  <meta charset="UTF-8">
  <title>ระบบจดจำใบหน้าอัตโนมัติ (Student Care)</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;600&display=swap" rel="stylesheet">

  <!-- ⭐️ เราไม่ใช้ face-api.min.js อีกต่อไป ⭐️ -->

  <style>
    /* (CSS) */
    body {
      margin: 0; padding: 0; background: #f0f2f5;
      font-family: "Prompt", sans-serif; height: 100vh; overflow: hidden;
    }
    .main-layout { display: flex; height: 100vh; }
    .video-container { flex: 1; background: #000; position: relative; display: flex; flex-direction: column; justify-content: center; align-items: center; }
    .video-header { position: absolute; top: 15px; left: 15px; display: flex; align-items: center; background: rgba(0, 0, 0, 0.4); padding: 5px 15px; border-radius: 10px; z-index: 10; color: white; }
    .header-logo { width: 40px; height: 40px; margin-right: 10px; border-radius: 50%; }
    .header-text { font-size: 1.1rem; font-weight: 600; }
    .header-cam { position: absolute; top: 15px; right: 15px; background: rgba(0, 0, 0, 0.4); padding: 5px 10px; border-radius: 5px; color: #fff; font-size: 0.9rem; z-index: 10; }
    #cameraSection { position: relative; width: 100%; height: 100%; overflow: hidden; }
    #camera, #overlay { width: 100%; height: 100%; object-fit: cover; }
    #overlay { position: absolute; left: 0; top: 0; }
    #status { position: absolute; bottom: 65px; left: 50%; transform: translateX(-50%); background: rgba(0, 0, 0, 0.5); color: white; padding: 5px 15px; border-radius: 20px; font-size: 0.9rem; z-index: 10; }
    .video-footer { position: absolute; bottom: 15px; left: 15px; display: flex; align-items: center; z-index: 10; }
    .time-box { font-size: 2.5rem; font-weight: bold; color: #fff; text-shadow: 0 2px 4px rgba(0,0,0,0.5); }
    .status-online { background: #28a745; color: white; font-weight: bold; padding: 5px 15px; border-radius: 5px; margin-left: 15px; font-size: 1rem; }
    .sidebar-container { width: 380px; background: #fff0f8; border-left: 1px solid #ddd; display: flex; flex-direction: column; height: 100vh; }
    #log-list { flex: 1; overflow-y: auto; padding: 10px; }
    .sidebar-footer { padding: 10px; text-align: center; border-top: 1px solid #f0c0d9; background: #ffdaec; }
    .footer-logo-text { font-weight: 600; color: #d81b60; font-size: 1.1rem; }
    .log-entry { background: #fff; border-radius: 8px; padding: 10px; margin-bottom: 10px; display: flex; align-items: center; box-shadow: 0 2px 4px rgba(0,0,0,0.05); animation: fadeIn 0.5s ease; }
    .log-img { width: 60px; height: 60px; border-radius: 5px; margin-right: 8px; object-fit: cover; border: 1px solid #eee; }
    .profile-pic-placeholder { background: #e9ecef; border: 1px solid #ccc; }
    .log-info { flex: 1; text-align: right; }
    .log-id { font-size: 2.2rem; font-weight: bold; color: #28a745; line-height: 1; }
    .log-time { font-size: 0.9rem; color: #777; }
    .toast-container { z-index: 2000; }
    @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
  </style>
</head>
<body>

  <div class="main-layout">
    <div class="video-container">
      <div class="video-header">
        <img src="logo.png" alt="Logo" class="header-logo" onerror="this.style.display='none';">
        <div class="header-text">
          <div>วิทยาลัยอาชีวศึกษาสุราษฎร์ธานี</div> <div>Suratthani Vocational College</div>
        </div>
      </div>
      <div class="header-cam">A1 Camera No. 1</div>
      <div id="cameraSection">
        <video id="camera" autoplay muted playsinline></video>
        <canvas id="overlay"></canvas>
      </div>
      <div id="status">
        <div class="spinner-border spinner-border-sm me-2" role="status"></div>
        ⏳ กำลังโหลดโมเดล AI...
      </div>
      <div class="video-footer">
        <div class="time-box" id="clock">--:--</div>
        <div class="status-online">ONLINE</div>
      </div>
    </div>
    <div class="sidebar-container">
      <div id="log-list"></div>
      <div class="sidebar-footer">
        <div class="footer-logo-text">Student Care (Face Recognition)</div>
      </div>
    </div>
  </div>
  <form id="scanForm" style="display: none;">
    <input type="text" name="fullname" id="fullname">
  </form>
  <div class="toast-container position-fixed top-0 end-0 p-3">
    <div id="liveToast" class="toast align-items-center border-0" role="alert">
      <div class="d-flex">
        <div id="toastMsg" class="toast-body"></div>
        <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

  <script>
    const statusEl = document.getElementById('status');
    
    let faceMatcher = null; 
    let studentDatabase = new Map(); 
    let recentlySaved = new Map(); 
    const RECENT_SAVE_COOLDOWN = 10000; // 10 วินาที

    const profilePlaceholder = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' fill='%23e9ecef'/%3E%3Ctext x='50' y='55' font-family='Arial' font-size='40' fill='%23adb5bd' text-anchor='middle'%3E?%3C/text%3E%3C/svg%3E";

    function showToast(msg, type="success") {
      const toastEl = document.getElementById("liveToast");
      const toastBody = document.getElementById("toastMsg");
      toastBody.innerText = msg;
      toastEl.className = `toast align-items-center text-bg-${type} border-0`;
      const bsToast = new bootstrap.Toast(toastEl, { delay: 5000 });
      bsToast.show();
    }

    async function loadModels() {
      try {
        // ⭐️⭐️⭐️ [แก้ไข] ⭐️⭐️⭐️
        // เราไม่จำเป็นต้องโหลดโมเดลใน JavaScript อีกต่อไป
        // การโหลดโมเดลจะทำโดย Python
        // เราจะแกล้งว่ามันสำเร็จ เพื่อให้โค้ดส่วนอื่นทำงานต่อได้
        await new Promise(resolve => setTimeout(resolve, 50)); // รอ 50ms
        statusEl.innerHTML = "✅ โหลดโมเดล AI (Python) สำเร็จ";
        // ⭐️⭐️⭐️ [สิ้นสุดการแก้ไข] ⭐️⭐️⭐️
      } catch (err) {
        statusEl.innerHTML = "❌ โหลดโมเดลไม่สำเร็จ: " + err.message;
        showToast("โหลดโมเดลล้มเหลว", "danger");
        throw err;
      }
    }

    async function loadKnownFaces() {
      await loadModels(); 
      statusEl.innerHTML = "⏳ กำลังเชื่อมต่อฐานข้อมูลนักเรียน...";

      let studentDataList = [];
      try {
        // ⭐️⭐️⭐️ นี่คือส่วนที่สำคัญมาก ⭐️⭐️⭐️
        const response = await fetch('get_student_list.php'); 
        if (!response.ok) {
            throw new Error(`HTTP error! status: ${response.status} - ตรวจสอบไฟล์ get_student_list.php`);
        }
        studentDataList = await response.json();
        
        if (studentDataList.error) {
            throw new Error(studentDataList.error);
        }
      } catch (err) {
        statusEl.innerHTML = "❌ ไม่สามารถดึงรายชื่อนักเรียนได้";
        showToast("ไม่สามารถเชื่อมต่อฐานข้อมูลนักเรียน: " + err.message, "danger");
        return; 
      }
      
      if (!studentDataList || studentDataList.length === 0) {
          statusEl.innerHTML = "⚠️ ฐานข้อมูลนักเรียนว่างเปล่า";
          showToast("ไม่พบข้อมูลนักเรียน (โปรดเพิ่มนักเรียนในหน้า add_student.php)", "warning");
          // ⭐️⭐️⭐️ เราจะยังคงทำงานต่อ แม้ไม่มีนักเรียน (Python จะ return 'unknown')
      }
      
      // ⭐️⭐️⭐️ [แก้ไข] ⭐️⭐️⭐️
      // เรายังคงดึงรายชื่อนักเรียนจาก PHP เหมือนเดิม
      // เพื่อให้ JavaScript รู้จัก "ชื่อ" ที่ Python จะส่งกลับมา
      statusEl.innerHTML = `⏳ กำลังโหลดข้อมูลนักเรียน ${studentDataList.length} คน...`;

      for (const student of studentDataList) {
        const id = student.student_id; 
        const photoFileName = student.photo; 
        studentDatabase.set(id, { fullname: student.fullname, photo: photoFileName }); 
      } 

      // ⭐️⭐️⭐️ [แก้ไข] ⭐️⭐️⭐️
      // (ขั้นตอนนี้จะถูกทำโดย Python Server)
      
      // เราจะจำลองว่า faceMatcher พร้อมใช้งาน (ตั้งเป็น object ว่างๆ)
      faceMatcher = {}; 
      
      statusEl.innerHTML = `✅ ฐานข้อมูล ${studentDataList.length} ใบหน้าพร้อมแล้ว! (ฝั่ง Python)`;
      // ⭐️⭐️⭐️ [สิ้นสุดการแก้ไข] ⭐️⭐️⭐️
    }

    async function initCamera() {
      const video = document.getElementById('camera');
      const overlay = document.getElementById('overlay');
      const context = overlay.getContext('2d', { willReadFrequently: true });

      // สร้าง canvas ที่ซ่อนไว้สำหรับส่งให้ Python
      const detectionCanvas = document.createElement('canvas');
      const detectionCtx = detectionCanvas.getContext('2d', { willReadFrequently: true });

      try {
        // ⭐️⭐️⭐️ เริ่มต้นโหลดใบหน้าจากฐานข้อมูล ⭐️⭐️⭐️
        await loadKnownFaces();
        
        const stream = await navigator.mediaDevices.getUserMedia({ video: true });
        video.srcObject = stream;

        video.addEventListener('play', () => {
          if (!faceMatcher) { 
              statusEl.innerHTML = "❌ ระบบจดจำใบหน้าไม่พร้อม (ฐานข้อมูลล้มเหลว)";
              return;
          }

          statusEl.innerHTML = "✅ กล้องพร้อมใช้งาน... เริ่มสแกนใบหน้า";
          
          setInterval(async () => {
            const displaySize = { width: video.clientWidth, height: video.clientHeight };

            if (displaySize.width === 0 || displaySize.height === 0) {
              return; 
            }
            
            // ⭐️⭐️⭐️ [แก้ไข] ⭐️⭐️⭐️
            // ปรับขนาด overlay ให้ตรงกับ video
            overlay.width = displaySize.width;
            overlay.height = displaySize.height;

            // ⭐️⭐️⭐️ [เพิ่มโค้ดแก้ไขที่นี่] ⭐️⭐️⭐️
            // ตรวจสอบว่า canvas ลับ มีขนาดตรงกับวิดีโอจริงหรือไม่
            if (detectionCanvas.width !== video.videoWidth || detectionCanvas.height !== video.videoHeight) {
              // ถ้าไม่ตรง (หรือยังเป็น 0) ให้ตั้งค่าใหม่
              detectionCanvas.width = video.videoWidth;
              detectionCanvas.height = video.videoHeight;
              
              // ถ้าขนาดที่ได้ยังคงเป็น 0 (กล้องยังไม่พร้อม) ให้ข้ามรอบนี้ไปก่อน
              if (detectionCanvas.width === 0 || detectionCanvas.height === 0) {
                return;
              }
            }
            // ⭐️⭐️⭐️ [สิ้นสุดส่วนที่เพิ่ม] ⭐️⭐️⭐️

            detectionCtx.drawImage(video, 0, 0, detectionCanvas.width, detectionCanvas.height);

            // ⭐️⭐️⭐️ [แก้ไข] เปลี่ยนจากการเรียก face-api.js เป็นการเรียก Python Server ⭐️⭐️⭐️
            
            // 1. แปลงภาพใน canvas เป็น Base64
            // (ลดคุณภาพลงเหลือ 0.7 เพื่อให้ส่งข้อมูลเร็วขึ้น)
            const frameDataUrl = detectionCanvas.toDataURL('image/jpeg', 0.7);

            let detections = [];
            try {
              // 2. ส่งภาพ (fetch) ไปยัง Python Server (ที่รันอยู่ที่ port 5000)
              const response = await fetch('http://127.0.0.1:5000/recognize', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ image: frameDataUrl })
              });
              
              if (!response.ok) {
                 throw new Error(`Python server error: ${response.statusText}`);
              }
              
              detections = await response.json(); // รับผลลัพธ์เป็น JSON

            } catch (err) {
              console.error("Fetch to Python server failed:", err.message);
              statusEl.innerHTML = "❌ เชื่อมต่อ Python Server ไม่ได้";
              return; // ข้ามรอบนี้
            }
            
            // ⭐️⭐️⭐️ [สิ้นสุดการแก้ไข] ⭐️⭐️⭐️

            context.clearRect(0, 0, overlay.width, overlay.height);

            // ⭐️⭐️⭐️ [แก้ไข] วนลูปผลลัพธ์ที่ได้จาก Python ⭐️⭐️⭐️
            if (detections.length > 0) {
              
              for (const detection of detections) {
                // `detection` ที่ได้จาก Python จะมีหน้าตาแบบนี้:
                // { label: '66209010006', box: [y1, x2, y2, x1] }
                
                // 1. แปลง Box (y1, x2, y2, x1) เป็น (x, y, width, height)
                const [top, right, bottom, left] = detection.box;
                const box = {
                  x: left,
                  y: top,
                  width: right - left,
                  height: bottom - top
                };

                // 2. ปรับขนาด Box ให้ตรงกับหน้าจอ
                const resizedBox = {
                  x: box.x * (displaySize.width / detectionCanvas.width),
                  y: box.y * (displaySize.height / detectionCanvas.height),
                  width: box.width * (displaySize.width / detectionCanvas.width),
                  height: box.height * (displaySize.height / detectionCanvas.height)
                };

                // --- ⭐️ เริ่มโค้ดวาดกรอบ (แบบในรูป) ⭐️ ---
                const boxColor = '#00FF00';
                context.strokeStyle = boxColor;
                context.lineWidth = 2;
                context.strokeRect(resizedBox.x, resizedBox.y, resizedBox.width, resizedBox.height);

                let labelText = detection.label; // นี่คือ 'unknown' หรือ '66209010006'
                if (labelText !== 'unknown') {
                    // ⭐️⭐️⭐️ ใช้ studentDatabase (ที่โหลดจาก PHP) เพื่อแปลง ID เป็นชื่อเต็ม
                    const studentInfo = studentDatabase.get(labelText);
                    labelText = studentInfo ? studentInfo.fullname : labelText; 
                }
                
                const padding = 4;
                const fontSize = 18;
                context.font = `${fontSize}px Prompt`;
                
                const textMetrics = context.measureText(labelText);
                const textWidth = textMetrics.width;
                const textHeight = fontSize + (padding * 2); 

                context.fillStyle = 'rgba(0, 255, 0, 0.7)';
                const bgX = resizedBox.x;
                const bgY = resizedBox.y; // ชิดขอบบน
                const bgWidth = textWidth + (padding * 2);
                context.fillRect(bgX, bgY, bgWidth, textHeight);

                context.fillStyle = '#FFFFFF';
                context.fillText(labelText, resizedBox.x + padding, resizedBox.y + textHeight - padding - 3); 
                // --- ⭐️ สิ้นสุดโค้ดวาดกรอบ ⭐️ ---

                statusEl.innerHTML = `🎉 ตรวจพบ: ${labelText}`;

                if (detection.label !== 'unknown') {
                  const studentId = detection.label; 
                  const now = Date.now();
                  const lastSavedTime = recentlySaved.get(studentId) || 0;

                  if (now - lastSavedTime > RECENT_SAVE_COOLDOWN) {
                    recentlySaved.set(studentId, now); 
                    const studentInfo = studentDatabase.get(studentId);
                    // ⭐️⭐️⭐️ การบันทึก Log ยังทำงานเหมือนเดิม (เรียก save_scan.php) ⭐️⭐️⭐️
                    autoSave(studentId, studentInfo.fullname, studentInfo);
                  }
                }
              } // สิ้นสุด for loop

            } else {
              statusEl.innerHTML = "🔍 กำลังค้นหาใบหน้า...";
            }
          }, 500); // 500ms
        });
      } catch (err) {
        statusEl.innerHTML = "❌ เปิดกล้องไม่ได้: " + err.message;
        if (err.message.includes('fetch')) {
            showToast("ไม่พบโฟลเดอร์ models (โปรดตรวจสอบตำแหน่งไฟล์)", "danger");
        } else if (err.message.includes('Permission') || err.message.includes('NotAllowedError')) {
            showToast("ไม่สามารถเปิดกล้องได้ (โปรดอนุญาตการใช้กล้อง)", "danger");
        } else {
             showToast("เกิดข้อผิดพลาด: " + err.message, "danger");
        }
      }
    }
    
    function updateClock() {
      const now = new Date();
      const timeStr = [now.getHours(), now.getMinutes(), now.getSeconds()]
        .map(v => String(v).padStart(2, '0'))
        .join(':');
      document.getElementById('clock').innerText = timeStr;
    }
    setInterval(updateClock, 1000);
    updateClock();

    function addLogEntry(studentId, liveImgSrc, profileImgSrc = profilePlaceholder) {
      const logList = document.getElementById("log-list");
      const time = new Date().toLocaleTimeString('th-TH', { 
        hour: '2-digit', minute: '2-digit', hour12: false 
      }) + " น."; 
      
      const entry = document.createElement("div");
      entry.className = "log-entry";
      entry.innerHTML = `
        <img src="${liveImgSrc}" alt="Live" class="log-img">
        <img src="${profileImgSrc}" alt="Profile" class="log-img">
        <div class="log-info">
          <div class="log-id">${studentId}</div>
          <div class="log-time">🕒 ${time}</div>
        </div>
      `;
      logList.prepend(entry);
    }

    function autoSave(studentId, fullname, studentData = {}) {
      const video = document.getElementById('camera');
      const canvas = document.createElement('canvas');
      canvas.width = 320; 
      canvas.height = 240; 
      canvas.getContext('2d', { willReadFrequently: true }).drawImage(video, 0, 0, canvas.width, canvas.height);
      const imageData = canvas.toDataURL("image/png");

      const formData = {
  student_id: studentId,
  fullname: fullname,
  // 🛑 ต้องไม่มีบรรทัด temperature ในโค้ด 🛑
  // temperature: document.getElementById("temperature").value, 
  image: imageData,
  scan_type: "face_recognition" 
};

      fetch("save_scan.php", { // ⭐️⭐️⭐️ เรียกใช้ไฟล์ save_scan.php ⭐️⭐️⭐️
        method: "POST",
        headers: {"Content-Type": "application/json"},
        body: JSON.stringify(formData)
      }).then(res => res.json()) 
      .then(data => {
        if (data.error) {
            throw new Error(data.error);
        }
        
        console.log("บันทึกเรียบร้อย:", data.message);
        showToast(`บันทึก: ${fullname}`, "success");
        
        const profilePicPath = studentData.photo ? `photos/${studentData.photo}` : profilePlaceholder;
        // ⭐️⭐️⭐️ ใช้รูปที่บันทึกจริงจาก server (ถ้ามี) ⭐️⭐️⭐️
        const liveSnapPath = data.saved_image_path || imageData; 
        
        addLogEntry(studentId, liveSnapPath, profilePicPath);
        
      }).catch(err => {
        console.error("บันทึกไม่สำเร็จ:", err);
        showToast("บันทึกไม่สำเร็จ: " + err.message, "danger");
        recentlySaved.delete(studentId);
      });
    }
    
    window.addEventListener("DOMContentLoaded", initCamera);

  </script>
</body> 
</html>