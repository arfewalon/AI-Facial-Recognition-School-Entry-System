import face_recognition
import cv2
import numpy as np
import os
import glob
import re # สำหรับการถอดรหัส Base64
import base64
from flask import Flask, request, jsonify
from flask_cors import CORS # ⭐️ สำคัญมาก! สำหรับอนุญาตการเชื่อมต่อจาก JavaScript

# --- 1. ส่วนการตั้งค่า Flask Server ---
app = Flask(__name__)
# ⭐️ อนุญาตให้ http://localhost (XAMPP ของคุณ) เรียกมาหาเซิร์ฟเวอร์นี้ได้
CORS(app, resources={r"/recognize": {"origins": "*"}}) 

# --- 2. ส่วนการโหลดใบหน้าที่รู้จัก (Known Faces) ---
# เราจะทำส่วนนี้แค่ "ครั้งเดียว" ตอนที่เซิร์ฟเวอร์เริ่มทำงาน
known_face_encodings = []
known_face_labels = []

print("กำลังโหลดใบหน้าที่รู้จัก จากโฟลเดอร์ photos/...")

# ⭐️ ค้นหารูปภาพทั้งหมดในโฟลเดอร์ photos (เหมือนที่ add_student.php ทำ)
# (รองรับ .jpg, .png, .jpeg)
image_files = glob.glob("photos/*.jpg") + glob.glob("photos/*.png") + glob.glob("photos/*.jpeg")

if not image_files:
    print("!!! คำเตือน: ไม่พบไฟล์รูปภาพในโฟลเดอร์ photos/ !!!")
    print("!!! โปรดเพิ่มนักเรียนผ่าน add_student.php ก่อน !!!")

for image_path in image_files:
    try:
        # 1. ดึง "รหัสนักเรียน" จาก "ชื่อไฟล์"
        # เช่น "photos/66209010006.jpg" -> "66209010006"
        label = os.path.splitext(os.path.basename(image_path))[0]
        
        # 2. โหลดรูปภาพ
        image = face_recognition.load_image_file(image_path)
        
        # 3. ค้นหาใบหน้าและสร้าง Encoding (ลายเซ็นใบหน้า)
        # ⭐️ เราสมมติว่ามี 1 ใบหน้าต่อรูป (เหมือนใน add_student.php)
        encodings = face_recognition.face_encodings(image)
        
        if encodings:
            known_face_encodings.append(encodings[0])
            known_face_labels.append(label)
            print(f"  ✅ โหลดสำเร็จ: {label}")
        else:
            print(f"  ❌ ล้มเหลว: ไม่พบใบหน้าใน {image_path}")
            
    except Exception as e:
        print(f"  ❌ เกิดข้อผิดพลาดในการโหลด {image_path}: {e}")

print(f"--- โหลดใบหน้าเสร็จสิ้น {len(known_face_labels)} ใบหน้า ---")


# --- 3. ฟังก์ชันสำหรับถอดรหัส Base64 (ที่ JS ส่งมา) ---
def base64_to_cv2_img(base64_string):
    # ลบส่วนหัว "data:image/jpeg;base64," ออก
    base64_data = re.sub('^data:image/.+;base64,', '', base64_string)
    img_data = base64.b64decode(base64_data)
    img_np = np.frombuffer(img_data, dtype=np.uint8)
    # แปลงเป็นภาพ OpenCV
    img = cv2.imdecode(img_np, cv2.IMREAD_COLOR)
    return img

# --- 4. สร้าง "Endpoint" (URL) สำหรับการจดจำใบหน้า ---
@app.route('/recognize', methods=['POST'])
def recognize_face():
    try:
        data = request.get_json()
        if 'image' not in data:
            return jsonify({'error': 'ไม่พบข้อมูล image'}), 400
        
        # 1. รับภาพ Base64 จาก JS แล้วแปลงเป็นภาพ OpenCV
        frame = base64_to_cv2_img(data['image'])
        
        if frame is None:
            return jsonify({'error': 'ไม่สามารถถอดรหัส Base64 ได้'}), 400

        # 2. (ทางเลือก) ย่อขนาดภาพลงเพื่อการประมวลผลที่เร็วขึ้น
        # small_frame = cv2.resize(frame, (0, 0), fx=0.5, fy=0.5) 
        # (ตอนนี้ใช้ขนาดเต็มไปก่อน)
        
        # 3. แปลง BGR (OpenCV) เป็น RGB (face_recognition)
        rgb_frame = cv2.cvtColor(frame, cv2.COLOR_BGR2RGB)

        # 4. ค้นหา "ทุกใบหน้า" ในเฟรมปัจจุบัน
        face_locations = face_recognition.face_locations(rgb_frame)
        face_encodings = face_recognition.face_encodings(rgb_frame, face_locations)

        results = []

        # 5. วนลูปทุกใบหน้าที่เจอในเฟรม
        for (top, right, bottom, left), face_encoding in zip(face_locations, face_encodings):
            
            # 6. เปรียบเทียบใบหน้าที่เจอ กับใบหน้าที่ "รู้จัก" ทั้งหมด
            matches = face_recognition.compare_faces(known_face_encodings, face_encoding, tolerance=0.6)
            
            label = "unknown" # ค่าเริ่มต้น

            # 7. ค้นหาค่าที่ "คล้ายที่สุด"
            face_distances = face_recognition.face_distance(known_face_encodings, face_encoding)
            if len(face_distances) > 0:
                best_match_index = np.argmin(face_distances)
                if matches[best_match_index]:
                    label = known_face_labels[best_match_index] # ⭐️ ได้รหัสนักเรียน!
            
            # 8. เพิ่มผลลัพธ์ (Box เป็นแบบ [y1, x2, y2, x1])
            results.append({
                "label": label,
                "box": [top, right, bottom, left]
            })

        # 9. ส่งผลลัพธ์ทั้งหมดกลับไปให้ JavaScript เป็น JSON
        return jsonify(results)

    except Exception as e:
        print(f"[Error] /recognize: {e}")
        return jsonify({'error': str(e)}), 500

# --- 5. สั่งให้เซิร์ฟเวอร์เริ่มทำงาน ---
if __name__ == '__main__':
    # ⭐️ รันที่พอร์ต 5000
    app.run(host='127.0.0.1', port=5000, debug=True)