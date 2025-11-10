<?php
// ========== 1. ตั้งค่าการเชื่อมต่อฐานข้อมูล ==========
require '../api-DB/conn.php'; // ปรับแก้ Path ให้สอดคล้องกับไฟล์ก่อนหน้า

// ========== 2. ดึงข้อมูลและประมวลผล ==========
$conn->set_charset("utf8mb4");
$table_name = 'student_survey_responses';

// --- ภาพรวม ---
$total_responses_result = $conn->query("SELECT COUNT(response_id) as total FROM {$table_name}");
$total_responses = $total_responses_result->fetch_assoc()['total'];

// --- ข้อมูลทั่วไป (ตอนที่ 1) ---
// เพศ
$gender_result = $conn->query("SELECT gender, COUNT(response_id) as count FROM {$table_name} WHERE gender IS NOT NULL GROUP BY gender ORDER BY count DESC");
$gender_data = ['labels' => [], 'counts' => []];
while ($row = $gender_result->fetch_assoc()) {
    $gender_data['labels'][] = $row['gender'];
    $gender_data['counts'][] = $row['count'];
}

// ระดับการศึกษา
$edu_result = $conn->query("SELECT education_level, COUNT(response_id) as count FROM {$table_name} WHERE education_level IS NOT NULL GROUP BY education_level ORDER BY count DESC");
$edu_data = ['labels' => [], 'counts' => []];
while ($row = $edu_result->fetch_assoc()) {
    $edu_data['labels'][] = $row['education_level'];
    $edu_data['counts'][] = $row['count'];
}

// --- ค่าเฉลี่ยความคาดหวัง (ตอนที่ 2) ---
$question_groups = [
    'factor' => [
        "factor_1" => "ชื่อเสียงของมหาวิทยาลัย",
        "factor_2" => "ที่ตั้งของมหาวิทยาลัย",
        "factor_3" => "การประชาสัมพันธ์",
        "factor_4" => "หลักสูตรมีความทันสมัย",
        "factor_5" => "การจัดการเรียนการสอนได้มาตรฐาน",
        "factor_6" => "อัตราการได้งานทำสูง",
        "factor_7" => "ค่าใช้จ่ายเหมาะสม",
        "factor_8" => "การให้โควตา",
        "factor_9" => "มี Idol เป็นศิษย์เก่า",
        "factor_10" => "ได้รับคำแนะนำจากคนรอบข้าง"
    ],
    'course' => [
        "course_1" => "หลักสูตรสอดคล้องกับตลาดแรงงาน",
        "course_2" => "มีกิจกรรมเสริมหลักสูตรที่เป็นประโยชน์",
        "course_3" => "ส่งเสริมคุณธรรมและทักษะที่จำเป็น"
    ],
    'teacher' => [
        "teacher_1" => "อาจารย์มีความรู้ความเชี่ยวชาญ",
        "teacher_2" => "สามารถถ่ายทอดความรู้ได้ดี",
        "teacher_3" => "เน้นการสอนให้นักศึกษาได้ปฏิบัติจริง"
    ],
    'service' => [
        "service_1" => "อาคารเรียน ห้องเรียน เพียงพอ",
        "service_2" => "สภาพแวดล้อมเหมาะสมต่อการเรียนรู้",
        "service_3" => "คอมพิวเตอร์และอุปกรณ์ทั่วถึง",
        "service_4" => "ระบบอินเทอร์เน็ตและ Wi-Fi มีประสิทธิภาพ",
        "service_5" => "ความทันสมัยของอุปกรณ์ในห้องปฏิบัติการ"
    ],
    'skill' => [
        "skill_1" => "การเขียนโปรแกรม (Programming)",
        "skill_2" => "AI and Machine Learning",
        "skill_3" => "Data Science and Data Analytics",
        "skill_4" => "การสร้างและดูแลระบบเครือข่าย",
        "skill_5" => "การพัฒนาและควบคุมอุปกรณ์ IoT",
        "skill_6" => "การแก้ปัญหาอย่างเป็นระบบ",
        "skill_7" => "การทำงานเป็นทีม",
        "skill_8" => "การสื่อสารและการนำเสนอ"
    ],
    'career' => [
        "career_1" => "ต้องการศึกษาต่อ",
        "career_2" => "ต้องการทำงานในหน่วยงานรัฐ",
        "career_3" => "ต้องการทำงานในหน่วยงานเอกชน"
    ]
];

$avg_selects = [];
foreach ($question_groups as $group_name => $questions_map) {
    foreach (array_keys($questions_map) as $col_name) {
        $avg_selects[] = "AVG(NULLIF({$col_name}, 0)) as avg_{$col_name}";
    }
}

$avg_sql = "SELECT " . implode(", ", $avg_selects) . " FROM {$table_name}";
$avg_result = $conn->query($avg_sql);
$averages = $avg_result->fetch_assoc();

$chart_data_averages = [];
foreach ($question_groups as $group_name => $questions_map) {
    $chart_data_averages[$group_name]['labels'] = array_values($questions_map);
    $chart_data_averages[$group_name]['scores'] = [];
    foreach (array_keys($questions_map) as $col_name) {
        $chart_data_averages[$group_name]['scores'][] = round($averages["avg_{$col_name}"] ?? 0, 2);
    }
}

// --- ความคาดหวังเพิ่มเติม (ตอนที่ 3) ---
// *** จุดที่แก้ไข: เพิ่ม JOIN เพื่อให้สามารถ ORDER BY created_at ได้ ***
$expectations_sql = "
    SELECT res.additional_expectations 
    FROM {$table_name} AS res
    JOIN users AS u ON res.user_id = u.user_id
    WHERE res.additional_expectations IS NOT NULL AND res.additional_expectations != '' 
    ORDER BY u.created_at DESC
";
$expectations_result = $conn->query($expectations_sql);

$conn->close();
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard สรุปผลแบบสอบถามนักเรียน</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="index.css">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background-color: #f4f7f6;
            color: #333;
            margin: 0;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        h1,
        h2 {
            color: #0056b3;
            text-align: center;
            margin-bottom: 20px;
        }

        .grid-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .card {
            background-color: #ffffff;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 20px;
        }

        .kpi-card {
            text-align: center;
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
        }

        .kpi-number {
            font-size: 3.5em;
            font-weight: 700;
            margin: 0;
        }

        .kpi-label {
            font-size: 1.4em;
            margin: 0;
            opacity: 0.9;
        }

        .full-width {
            grid-column: 1 / -1;
        }

        .expectations-list {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #e0e0e0;
            padding: 15px;
            border-radius: 5px;
        }

        .expectations-list p {
            background-color: #f0f8ff;
            padding: 10px;
            border-left: 4px solid #007bff;
            margin: 10px 0;
            border-radius: 4px;
        }

        canvas {
            max-height: 400px;
            width: 100% !important;
            height: auto !important;
        }
    </style>
</head>

<body class="theme-student">
    <div class="container">
        <header class="header-intro">
            <h1>📊 Dashboard สรุปผลความพึงพอใจจากนักเรียน</h1>
            <p>สรุปข้อมูลความพึงพอใจต่อหลักสูตร วศ.บ.วิศวกรรมคอมพิวเตอร์</p>
        </header>
        <nav class="navbar">
            <a href="../Fontend/regis.html">🏠 หน้าหลัก</a>
            <a href="std_index.php">👩‍🎓 นักเรียน</a>
            <a href="alumni_index.php">🎓 ศิษย์เก่า</a>
            <a href="company_index.php">🏢 สถานประกอบการ</a>
        </nav>
        <div class="page-wrapper">
            <div class="grid-container">
                <div class="card kpi-card full-width">
                    <p class="kpi-number"><?php echo $total_responses; ?></p>
                    <p class="kpi-label">จำนวนผู้ตอบแบบสอบถามทั้งหมด</p>
                </div>
                <div class="card">
                    <h2>เพศของผู้ตอบ</h2><canvas id="genderChart"></canvas>
                </div>
                <div class="card">
                    <h2>ระดับการศึกษา</h2><canvas id="educationChart"></canvas>
                </div>
            </div>
            <div class="page-wrapper">
                <div class="grid-container">
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ปัจจัยที่มีผลต่อการเลือกเรียน (เต็ม 5)</h2><canvas id="factorChart"></canvas>
                    </div>
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ความคาดหวังต่อหลักสูตร (เต็ม 5)</h2><canvas id="courseChart"></canvas>
                    </div>
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ความคาดหวังต่ออาจารย์ผู้สอน (เต็ม 5)</h2><canvas id="teacherChart"></canvas>
                    </div>
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ความคาดหวังต่อการให้บริการทางการศึกษา (เต็ม 5)</h2><canvas id="serviceChart"></canvas>
                    </div>
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ความคาดหวังด้านทักษะที่จะได้รับ (เต็ม 5)</h2><canvas id="skillChart"></canvas>
                    </div>
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ความคาดหวังด้านการศึกษาต่อ/ได้งานทำ (เต็ม 5)</h2><canvas id="careerChart"></canvas>
                    </div>
                </div>

                <div class="grid-container">
                    <div class="card full-width">
                        <h2>ตอนที่ 3: ความคาดหวังเพิ่มเติม</h2>
                        <div class="expectations-list">
                            <?php
                            if ($expectations_result->num_rows > 0) {
                                while ($row = $expectations_result->fetch_assoc()) {
                                    echo "<p>" . nl2br(htmlspecialchars($row['additional_expectations'])) . "</p>";
                                }
                            } else {
                                echo "<p>ยังไม่มีข้อมูลความคาดหวังเพิ่มเติม</p>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const generateColors = (numColors) => {
                const colors = [];
                const baseHue = 210;
                for (let i = 0; i < numColors; i++) {
                    const hue = (baseHue + (i * 45)) % 360;
                    colors.push(`hsla(${hue}, 70%, ${60 - (i % 3) * 7}%, 0.85)`);
                }
                return colors;
            };

            const createChart = (canvasId, type, data, options) => {
                const ctx = document.getElementById(canvasId).getContext('2d');
                if (type === 'bar' && options.indexAxis === 'y') {
                    ctx.canvas.height = data.labels.length * 35;
                }
                new Chart(ctx, {
                    type,
                    data,
                    options
                });
            };

            // --- ข้อมูลทั่วไป ---
            createChart('genderChart', 'pie', {
                labels: <?php echo json_encode($gender_data['labels'] ?? []); ?>,
                datasets: [{
                    data: <?php echo json_encode($gender_data['counts'] ?? []); ?>,
                    backgroundColor: generateColors(<?php echo count($gender_data['labels'] ?? []); ?>)
                }]
            }, {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top'
                    },
                    tooltip: {
                        callbacks: {
                            label: item => {
                                const total = item.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = total > 0 ? (item.raw / total * 100).toFixed(2) : 0;
                                return `${item.label}: ${item.raw} คน (${percentage}%)`;
                            }
                        }
                    }
                }
            });

            createChart('educationChart', 'bar', {
                labels: <?php echo json_encode($edu_data['labels'] ?? []); ?>,
                datasets: [{
                    label: 'จำนวนคน',
                    data: <?php echo json_encode($edu_data['counts'] ?? []); ?>,
                    backgroundColor: generateColors(<?php echo count($edu_data['labels'] ?? []); ?>)
                }]
            }, {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            stepSize: 1
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: item => `${item.dataset.label}: ${item.raw} คน`
                        }
                    }
                }
            });

            // --- กราฟคะแนนเฉลี่ย ---
            const ratingChartOptions = {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    x: {
                        beginAtZero: true,
                        max: 5
                    },
                    y: {
                        ticks: {
                            autoSkip: false,
                            callback: function(value) {
                                const label = this.getLabelForValue(value);
                                if (label.length > 35) {
                                    const words = label.split(' ');
                                    let lines = [''];
                                    words.forEach(word => {
                                        if ((lines[lines.length - 1] + word).length > 35) lines.push(word);
                                        else lines[lines.length - 1] += ' ' + word;
                                    });
                                    return lines.map(l => l.trim());
                                }
                                return label;
                            }
                        }
                    }
                },
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: item => `คะแนนเฉลี่ย: ${item.raw.toFixed(2)}`
                        }
                    }
                }
            };

            const averageChartsData = <?php echo json_encode($chart_data_averages); ?>;
            for (const [key, value] of Object.entries(averageChartsData)) {
                createChart(`${key}Chart`, 'bar', {
                    labels: value.labels,
                    datasets: [{
                        label: 'คะแนนเฉลี่ย',
                        data: value.scores,
                        backgroundColor: generateColors(value.labels.length)
                    }]
                }, ratingChartOptions);
            }
        });
    </script>
</body>

</html>