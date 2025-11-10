<?php
require 'conn.php';

// ตั้งค่า character set เป็น utf8mb4 เพื่อรองรับภาษาไทย
if (!$conn->set_charset("utf8mb4")) {
    die("Error loading character set utf8mb4: " . $conn->error);
}

// ========== ตรวจสอบว่ามีการส่งข้อมูลมาแบบ POST หรือไม่ ==========
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405); // Method Not Allowed
    echo "Invalid request method.";
    exit();
}

// ========== เริ่มต้น Transaction ==========
$conn->begin_transaction();

try {
    // --- 1. สร้างผู้ใช้งานใหม่ในตาราง users ---
    $user_type = 'student';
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

    // --- 2. เตรียม SQL Statement สำหรับ student_survey_responses ---
    $sql_response = "INSERT INTO student_survey_responses (
                        user_id, gender, education_level, previous_school, province,
                        factor_1, factor_2, factor_3, factor_4, factor_5, factor_6, factor_7, factor_8, factor_9, factor_10,
                        course_1, course_2, course_3,
                        teacher_1, teacher_2, teacher_3,
                        service_1, service_2, service_3, service_4, service_5,
                        skill_1, skill_2, skill_3, skill_4, skill_5, skill_6, skill_7, skill_8,
                        career_1, career_2, career_3,
                        additional_expectations
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

    $stmt_response = $conn->prepare($sql_response);

    if ($stmt_response === false) {
        throw new Exception("Prepare failed (student_survey): " . $conn->error);
    }
    
    // --- 3. เตรียมข้อมูลและ Bind Parameters ---
    // กำหนดประเภทข้อมูลของแต่ละ parameter
    // i = integer, s = string
    $types = "issss" . str_repeat("i", 32) . "s";

    // รวบรวมค่าจาก $_POST ทั้งหมดใส่ใน Array เพื่อให้โค้ดสะอาดขึ้น
    $params = [
        $user_id, // user_id ที่ได้มาใหม่
        // ตอนที่ 1
        $_POST['gender'] ?? null,
        $_POST['education'] ?? null,
        $_POST['school'] ?? null,
        $_POST['province'] ?? null,
        // ปัจจัย (factor)
        $_POST['factor1'] ?? null, $_POST['factor2'] ?? null, $_POST['factor3'] ?? null, $_POST['factor4'] ?? null, $_POST['factor5'] ?? null,
        $_POST['factor6'] ?? null, $_POST['factor7'] ?? null, $_POST['factor8'] ?? null, $_POST['factor9'] ?? null, $_POST['factor10'] ?? null,
        // หลักสูตร (course)
        $_POST['course1'] ?? null, $_POST['course2'] ?? null, $_POST['course3'] ?? null,
        // อาจารย์ (teacher)
        $_POST['teacher1'] ?? null, $_POST['teacher2'] ?? null, $_POST['teacher3'] ?? null,
        // บริการ (service)
        $_POST['service1'] ?? null, $_POST['service2'] ?? null, $_POST['service3'] ?? null, $_POST['service4'] ?? null, $_POST['service5'] ?? null,
        // ทักษะ (skill)
        $_POST['skill1'] ?? null, $_POST['skill2'] ?? null, $_POST['skill3'] ?? null, $_POST['skill4'] ?? null, $_POST['skill5'] ?? null,
        $_POST['skill6'] ?? null, $_POST['skill7'] ?? null, $_POST['skill8'] ?? null,
        // อาชีพ (career)
        $_POST['career1'] ?? null, $_POST['career2'] ?? null, $_POST['career3'] ?? null,
        // ตอนที่ 3
        $_POST['expectation'] ?? null
    ];
    
    // ใช้ ... (splat operator) เพื่อส่งค่าจาก array ทั้งหมดเป็น arguments
    $stmt_response->bind_param($types, ...$params);

    // --- 4. Execute Statement ---
    $stmt_response->execute();
    
    // --- 5. ยืนยัน Transaction ถ้าทุกอย่างสำเร็จ ---
    $conn->commit();

    // --- 6. แสดงผลลัพธ์ ---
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

    $stmt_response->close();

} catch (Exception $e) {
    // หากเกิดข้อผิดพลาด ให้ยกเลิก Transaction
    $conn->rollback();
    http_response_code(500); // Internal Server Error
    echo "Error: " . $e->getMessage();

} finally {
    // ปิดการเชื่อมต่อฐานข้อมูลเสมอ
    $conn->close();
}
?>