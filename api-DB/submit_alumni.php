<?php
require 'conn.php';

// --- ตั้งค่า Character Set เพื่อรองรับภาษาไทย ---
$conn->set_charset("utf8mb4");

// --- ตรวจสอบว่าข้อมูลถูกส่งมาแบบ POST หรือไม่ ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {

    // --- เริ่มต้น Transaction เพื่อความถูกต้องของข้อมูล ---
    $conn->begin_transaction();

    try {
        // --- 1. สร้างผู้ใช้งานใหม่ในตาราง users ก่อน ---
        $user_type = 'alumni';
        $sql_user = "INSERT INTO users (user_type) VALUES (?)";
        $stmt_user = $conn->prepare($sql_user);
        
        if ($stmt_user === false) {
            throw new Exception("เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL (users): " . $conn->error);
        }

        $stmt_user->bind_param("s", $user_type);
        $stmt_user->execute();

        // --- ดึง user_id ของแถวที่เพิ่งสร้าง ---
        $user_id = $conn->insert_id;

        // --- ปิด statement ของ user ---
        $stmt_user->close();

        // --- 2. ดึงข้อมูลจากฟอร์มและเตรียมตัวแปรสำหรับ alumni_survey_responses ---
        // ตอนที่ 1: ข้อมูลทั่วไป
        $gender      = $_POST['gender'] ?? null;
        $age_group   = $_POST['age_group'] ?? null;
        $work_status = $_POST['current_work_status'] ?? null;
        $work_type   = null;
        $work_type_other = null;

        if ($work_status === 'ทำงาน') {
            $work_type = $_POST['work_type'] ?? null;
            if ($work_type === 'อื่นๆ') {
                $work_type_other = trim($_POST['work_detail_other_text']) ?? null;
            }
        }

        // ตอนที่ 2: ความพึงพอใจ
        $factor_1  = $_POST['factor_1'] ?? null;
        $factor_2  = $_POST['factor_2'] ?? null;
        $factor_3  = $_POST['factor_3'] ?? null;
        $factor_4  = $_POST['factor_4'] ?? null;
        $factor_5  = $_POST['factor_5'] ?? null;
        $factor_6  = $_POST['factor_6'] ?? null;
        $factor_7  = $_POST['factor_7'] ?? null;
        $teacher_1 = $_POST['teacher_1'] ?? null;
        $teacher_2 = $_POST['teacher_2'] ?? null;
        $teacher_3 = $_POST['teacher_3'] ?? null;
        $teacher_4 = $_POST['teacher_4'] ?? null;
        $service_1 = $_POST['service_1'] ?? null;
        $service_2 = $_POST['service_2'] ?? null;
        $service_3 = $_POST['service_3'] ?? null;

        // ตอนที่ 3: ทักษะเพิ่มเติม
        $soft_skills = isset($_POST['soft_skills']) ? implode(', ', $_POST['soft_skills']) : null;
        $soft_skills_other = trim($_POST['soft_skills_other_text']) ?? null;
        
        $knowledge_skills = isset($_POST['knowledge_skills']) ? implode(', ', $_POST['knowledge_skills']) : null;
        $knowledge_skills_other = trim($_POST['knowledge_skills_other_text']) ?? null;

        // ตอนที่ 4: ข้อเสนอแนะ
        $additional_comments = trim($_POST['additional_expectation']) ?? null;

        // --- 3. เตรียมคำสั่ง SQL สำหรับ alumni_survey_responses ---
        $sql_response = "INSERT INTO alumni_survey_responses (
                            user_id, gender, age_group, work_status, work_type, work_type_other,
                            factor_1, factor_2, factor_3, factor_4, factor_5, factor_6, factor_7,
                            teacher_1, teacher_2, teacher_3, teacher_4,
                            service_1, service_2, service_3,
                            soft_skills, soft_skills_other, knowledge_skills, knowledge_skills_other,
                            additional_comments
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt_response = $conn->prepare($sql_response);

        if ($stmt_response === false) {
            throw new Exception("เกิดข้อผิดพลาดในการเตรียมคำสั่ง SQL (alumni_survey_responses): " . $conn->error);
        }

        // --- 4. ผูกตัวแปร (Bind Parameters) ---
        // i = integer, s = string
        $stmt_response->bind_param(
            "isssssiiiiiiiiiiiiissssss",
            $user_id, $gender, $age_group, $work_status, $work_type, $work_type_other,
            $factor_1, $factor_2, $factor_3, $factor_4, $factor_5, $factor_6, $factor_7,
            $teacher_1, $teacher_2, $teacher_3, $teacher_4,
            $service_1, $service_2, $service_3,
            $soft_skills, $soft_skills_other, $knowledge_skills, $knowledge_skills_other,
            $additional_comments
        );

        // --- 5. ประมวลผลคำสั่ง ---
        $stmt_response->execute();
        
        // --- ยืนยัน Transaction ถ้าทุกอย่างสำเร็จ ---
        $conn->commit();

        // --- 6. แสดงผลลัพธ์ว่าสำเร็จ ---
        echo "<!DOCTYPE html>
              <html lang='th'>
              <head>
                  <meta charset='UTF-8'>
                  <title>ส่งข้อมูลสำเร็จ</title>
                  <style>
                      body { font-family: 'Sarabun', sans-serif; text-align: center; padding-top: 50px; background-color: #f4f7f6; }
                      .card { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); display: inline-block; }
                      h1 { color: #28a745; }
                      p { font-size: 1.2em; }
                  </style>
                  <link href='https://fonts.googleapis.com/css2?family=Sarabun&display=swap' rel='stylesheet'>
              </head>
              <body>
                  <div class='card'>
                      <h1>ส่งข้อมูลสำเร็จ!</h1>
                      <p>ขอขอบคุณสำหรับความคิดเห็นและข้อเสนอแนะของท่าน</p>
                  </div>
              </body>
              </html>";

        // ปิด statement
        $stmt_response->close();

    } catch (Exception $e) {
        // --- หากเกิดข้อผิดพลาด ให้ยกเลิก Transaction ---
        $conn->rollback();
        echo "<!DOCTYPE html>
              <html lang='th'>
              <head><title>เกิดข้อผิดพลาด</title></head>
              <body>
                  <h1>เกิดข้อผิดพลาดในการบันทึกข้อมูล</h1>
                  <p>Error: " . $e->getMessage() . "</p>
              </body>
              </html>";
    }

    // --- 7. ปิดการเชื่อมต่อ ---
    $conn->close();

} else {
    // ถ้าไม่ได้เข้ามาผ่านเมธอด POST
    echo "<h1>การเข้าถึงไม่ถูกต้อง</h1>";
    echo "<p>กรุณากรอกข้อมูลผ่านแบบฟอร์ม</p>";
}
?>