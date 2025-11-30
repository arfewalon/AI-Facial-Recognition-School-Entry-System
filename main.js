const video = document.getElementById("video");
const statusEl = document.getElementById("status");

async function loadModels() {
  try {
    const MODEL_URL = "../models"; // ⭐️ ใช้ ../ เพื่อถอยหลังไป 1 โฟลเดอร์
    await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);
    await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);
    await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);
    await faceapi.nets.faceExpressionNet.loadFromUri(MODEL_URL);
    statusEl.innerText = "✅ โหลดโมเดลเสร็จแล้ว กำลังเปิดกล้อง...";
    startVideo();
  } catch (err) {
    statusEl.innerText = "❌ โหลดโมเดลไม่สำเร็จ: " + err.message;
  }
}

function startVideo() {
  navigator.mediaDevices.getUserMedia({ video: {} })
    .then(stream => {
      video.srcObject = stream;
      statusEl.innerText = "📷 กล้องทำงานแล้ว กำลังตรวจจับใบหน้า...";
    })
    .catch(err => {
      statusEl.innerText = "❌ ไม่สามารถเปิดกล้องได้: " + err.message;
    });
}

video.addEventListener("play", () => {
  const canvas = faceapi.createCanvasFromMedia(video);
  document.body.append(canvas);

  const displaySize = { width: video.width, height: video.height };
  faceapi.matchDimensions(canvas, displaySize);

  setInterval(async () => {
    const detections = await faceapi.detectAllFaces(video, new faceapi.TinyFaceDetectorOptions())
      .withFaceLandmarks().withFaceExpressions();

    const resizedDetections = faceapi.resizeResults(detections, displaySize);

    canvas.getContext("2d").clearRect(0, 0, canvas.width, canvas.height);
    faceapi.draw.drawDetections(canvas, resizedDetections);
    faceapi.draw.drawFaceLandmarks(canvas, resizedDetections);
    faceapi.draw.drawFaceExpressions(canvas, resizedDetections);

    if (detections.length > 0) {
      statusEl.innerText = "😀 ตรวจพบใบหน้าแล้ว! กำลังบันทึก...";
      saveScan();
    } else {
      statusEl.innerText = "❌ ไม่พบใบหน้า";
    }
  }, 1000);
});

function saveScan() {
  fetch("save_scan.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({
      fullname: "ไม่ทราบชื่อ",
      student_id: "0000",
      scan_type: "face"
    }),
  })
  .then(res => res.text())
  .then(data => console.log("บันทึกสำเร็จ:", data))
  .catch(err => console.error("บันทึกล้มเหลว:", err));
}

// เริ่มโหลดโมเดล
loadModels();
