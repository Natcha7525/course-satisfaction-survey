<?php
// ========== 1. การตั้งค่าและเชื่อมต่อฐานข้อมูล ==========
require 'conn.php'; // เรียกใช้ไฟล์เชื่อมต่อฐานข้อมูล

// ตั้งค่า Character Set เพื่อรองรับภาษาไทย
$conn->set_charset("utf8mb4");

// ========== 2. ตรวจสอบว่าเป็น Request แบบ POST หรือไม่ ==========
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); // Method Not Allowed
    echo json_encode(['status' => 'error', 'message' => 'Invalid request method.']);
    exit();
}

// ========== 3. เริ่มต้น Transaction และประมวลผลข้อมูล ==========
$conn->begin_transaction();

try {
    // --- ขั้นตอน A: สร้างผู้ใช้งานใหม่ในตาราง users ---
    $user_type = 'company';
    $sql_user = "INSERT INTO users (user_type) VALUES (?)";
    $stmt_user = $conn->prepare($sql_user);
    if ($stmt_user === false) {
        throw new Exception("SQL prepare failed (user): " . $conn->error);
    }
    $stmt_user->bind_param("s", $user_type);
    $stmt_user->execute();
    
    // --- ดึง user_id ของแถวที่เพิ่งสร้าง ---
    $user_id = $conn->insert_id;
    $stmt_user->close();

    // --- ขั้นตอน B: ดึงและประมวลผลข้อมูลจากฟอร์ม ---
    
    // --- ตอนที่ 1: ข้อมูลทั่วไป ---
    $gender = $_POST['gender'] ?? null;
    $age_range = $_POST['age'] ?? null;
    $education_level = $_POST['education'] ?? null;
    $career = $_POST['career'] ?? null;
    $career_other = !empty($_POST['career_other_text']) ? trim($_POST['career_other_text']) : null;

    // --- ตอนที่ 2: ลักษณะของนักศึกษา (Checkbox) ---
    $student_strengths = isset($_POST['strengths']) && is_array($_POST['strengths']) ? implode(',', $_POST['strengths']) : null;
    $student_strengths_other = !empty($_POST['strengths_other_text']) ? trim($_POST['strengths_other_text']) : null;

    // --- ตอนที่ 3: ความคิดเห็นเกี่ยวกับหลักสูตร (Rating) ---
    $factor_1 = $_POST['factor1'] ?? null;
    $factor_2 = $_POST['factor2'] ?? null;
    $factor_3 = $_POST['factor3'] ?? null;
    $factor_4 = $_POST['factor4'] ?? null;
    $course_1 = $_POST['course1'] ?? null;
    $course_2 = $_POST['course2'] ?? null;

    // --- ตอนที่ 4: ความต้องการของผู้มีส่วนได้ส่วนเสีย (Checkbox) ---
    $required_soft_skills = isset($_POST['soft_skills']) && is_array($_POST['soft_skills']) ? implode(',', $_POST['soft_skills']) : null;
    $required_soft_skills_other = !empty($_POST['soft_skills_other_text']) ? trim($_POST['soft_skills_other_text']) : null;

    // --- ตอนที่ 5: ความคาดหวังเพิ่มเติม ---
    $additional_expectations = !empty($_POST['expectation']) ? trim($_POST['expectation']) : null;

    // ========== 4. เตรียมคำสั่ง SQL แบบ Prepared Statement ==========
    $sql = "INSERT INTO company_survey_responses (
                user_id, gender, age_range, education_level, career, career_other,
                student_strengths, student_strengths_other,
                factor_1, factor_2, factor_3, factor_4, course_1, course_2,
                required_soft_skills, required_soft_skills_other, additional_expectations
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        throw new Exception("SQL prepare failed (company_survey): " . $conn->error);
    }

    // ========== 5. Bind Parameters (กำหนดชนิดข้อมูลและผูกตัวแปร) ==========
    // i = integer, s = string
    $stmt->bind_param(
        "isssssssiiiiiisss", // <-- แก้ไข Type String ให้ถูกต้อง
        $user_id,
        $gender,
        $age_range,
        $education_level,
        $career,
        $career_other,
        $student_strengths,
        $student_strengths_other,
        $factor_1,
        $factor_2,
        $factor_3,
        $factor_4,
        $course_1,
        $course_2,
        $required_soft_skills,
        $required_soft_skills_other,
        $additional_expectations
    );

    // ========== 6. Execute และส่งผลลัพธ์กลับ ==========
    $stmt->execute();
    $conn->commit(); // ยืนยัน Transaction

    // แสดงข้อความขอบคุณแบบ HTML
    echo '<!DOCTYPE html>
          <html lang="th">
          <head>
              <meta charset="UTF-8">
              <title>ส่งข้อมูลสำเร็จ</title>
              <link href="https://fonts.googleapis.com/css2?family=Sarabun&display=swap" rel="stylesheet">
              <style>
                  body { font-family: "Sarabun", sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background-color: #f4f4f4; margin: 0; }
                  .thank-you-message { text-align: center; padding: 40px; border-radius: 8px; background-color: #fff; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
                  h2 { color: #007bff; }
              </style>
          </head>
          <body>
              <div class="thank-you-message">
                  <h2>🙏 ขอขอบคุณ</h2>
                  <p>เราได้รับข้อมูลของท่านเรียบร้อยแล้ว<br>ความคิดเห็นของท่านมีคุณค่าในการพัฒนาหลักสูตรของเรา</p>
              </div>
          </body>
          </html>';

    // ========== 7. ปิด Statement ==========
    $stmt->close();

} catch (Exception $e) {
    // หากเกิดข้อผิดพลาด ให้ยกเลิก Transaction ทั้งหมด
    $conn->rollback();
    http_response_code(500); // Internal Server Error
    // แสดงข้อความ Error แบบง่ายๆ หรือจะ log เก็บไว้ก็ได้
    echo "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage();
} finally {
    // ปิดการเชื่อมต่อฐานข้อมูลเสมอ
    $conn->close();
}
?>