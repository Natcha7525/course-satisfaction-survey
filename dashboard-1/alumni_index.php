<?php
// ========== 1. ตั้งค่าการเชื่อมต่อฐานข้อมูล ==========
require '../api-DB/conn.php'; // ปรับแก้ Path ให้สอดคล้องกับไฟล์ก่อนหน้า

// ========== 2. ดึงข้อมูลและประมวลผล ==========
$conn->set_charset("utf8mb4");
$table_name = 'alumni_survey_responses';

// --- ภาพรวม ---
$total_responses_result = $conn->query("SELECT COUNT(id) as total FROM {$table_name}");
$total_responses = $total_responses_result->fetch_assoc()['total'];

// --- ข้อมูลทั่วไป (ตอนที่ 1) ---
// เพศ (กราฟวงกลม)
$gender_result = $conn->query("SELECT gender, COUNT(id) as count FROM {$table_name} WHERE gender IS NOT NULL GROUP BY gender ORDER BY count DESC");
$gender_data = ['labels' => [], 'counts' => []];
while ($row = $gender_result->fetch_assoc()) {
    $gender_data['labels'][] = $row['gender'];
    $gender_data['counts'][] = $row['count'];
}

// กลุ่มอายุ (กราฟแท่ง)
$age_group_result = $conn->query("SELECT age_group, COUNT(id) as count FROM {$table_name} WHERE age_group IS NOT NULL GROUP BY age_group ORDER BY count DESC");
$age_group_data = ['labels' => [], 'counts' => []];
while ($row = $age_group_result->fetch_assoc()) {
    $age_group_data['labels'][] = $row['age_group'];
    $age_group_data['counts'][] = $row['count'];
}

// สถานภาพการทำงาน (กราฟแท่ง)
$work_status_result = $conn->query("SELECT work_status, COUNT(id) as count FROM {$table_name} WHERE work_status IS NOT NULL GROUP BY work_status ORDER BY count DESC");
$work_status_data = ['labels' => [], 'counts' => []];
while ($row = $work_status_result->fetch_assoc()) {
    $work_status_data['labels'][] = $row['work_status'];
    $work_status_data['counts'][] = $row['count'];
}


// --- ค่าเฉลี่ยความพึงพอใจ (ตอนที่ 2) ---
$question_groups = [
    'factor' => [
        "factor_1" => "ความทันสมัยของเนื้อหารายวิชา",
        "factor_2" => "เนื้อหาวิชาตรงกับความต้องการของตลาดแรงงาน",
        "factor_3" => "โครงสร้างหลักสูตรจบได้ตามเวลาที่กำหนด",
        "factor_4" => "ความทันสมัยของเทคโนโลยี/เครื่องมือที่ใช้สอน",
        "factor_5" => "สามารถบูรณาการความรู้ทางทฤษฎีและปฏิบัติ",
        "factor_6" => "หลักสูตรช่วยพัฒนาคุณธรรมและวินัย",
        "factor_7" => "หลักสูตรยังเป็นที่ต้องการของตลาดแรงงาน"
    ],
    'teacher' => [
        "teacher_1" => "อาจารย์เน้นการสอนแบบฝึกปฏิบัติจริง",
        "teacher_2" => "อาจารย์มีประสบการณ์และความรู้ดี",
        "teacher_3" => "อาจารย์มีจรรยาบรรณและเป็นแบบอย่างที่ดี",
        "teacher_4" => "อาจารย์ให้คำปรึกษาได้เหมาะสม"
    ],
    'service' => [
        "service_1" => "ห้องเรียนมีอุปกรณ์เหมาะสมและเพียงพอ",
        "service_2" => "ห้องปฏิบัติการมีอุปกรณ์เหมาะสมและเพียงพอ",
        "service_3" => "ระบบบริการสารสนเทศเหมาะสม"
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

// --- ข้อเสนอแนะ (ตอนที่ 4) ---
// *** จุดที่แก้ไข: เพิ่ม JOIN เพื่อให้สามารถ ORDER BY created_at ได้ ***
$comments_sql = "
    SELECT res.additional_comments 
    FROM {$table_name} AS res
    JOIN users AS u ON res.user_id = u.user_id
    WHERE res.additional_comments IS NOT NULL AND res.additional_comments != '' 
    ORDER BY u.created_at DESC
";
$comments_result = $conn->query($comments_sql);

$conn->close();
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard สรุปผลแบบสอบถามศิษย์เก่า</title>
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
            color: #28a745;
            text-align: center;
            margin-bottom: 20px;
        }

        /* Changed color for alumni */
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
            background: linear-gradient(135deg, #28a745, #218838);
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

        .suggestions-list {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #e0e0e0;
            padding: 15px;
            border-radius: 5px;
        }

        .suggestions-list p {
            background-color: #eafaf1;
            padding: 10px;
            border-left: 4px solid #28a745;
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

<body class="theme-alumni">
    <div class="container">
        <header class="header-intro">
            <h1>📊 Dashboard สรุปผลความพึงพอใจจากศิษย์เก่า</h1>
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
                    <h2>เพศของผู้ตอบ</h2>
                    <canvas id="genderChart"></canvas>
                </div>
                <div class="card">
                    <h2>กลุ่มอายุ</h2>
                    <canvas id="ageGroupChart"></canvas>
                </div>
                <div class="card">
                    <h2>สถานภาพการทำงาน</h2>
                    <canvas id="workStatusChart"></canvas>
                </div>
            </div>
            <div class="page-wrapper">
                <div class="grid-container">
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ด้านหลักสูตร (เต็ม 5)</h2>
                        <canvas id="factorChart"></canvas>
                    </div>
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ด้านอาจารย์ผู้สอน (เต็ม 5)</h2>
                        <canvas id="teacherChart"></canvas>
                    </div>
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ด้านสภาพแวดล้อมการเรียนรู้ (เต็ม 5)</h2>
                        <canvas id="serviceChart"></canvas>
                    </div>
                </div>

                <div class="grid-container">
                    <div class="card full-width">
                        <h2>ตอนที่ 4: ข้อเสนอแนะเพิ่มเติม</h2>
                        <div class="suggestions-list">
                            <?php
                            if ($comments_result->num_rows > 0) {
                                while ($row = $comments_result->fetch_assoc()) {
                                    echo "<p>" . nl2br(htmlspecialchars($row['additional_comments'])) . "</p>";
                                }
                            } else {
                                echo "<p>ยังไม่มีข้อมูลข้อเสนอแนะเพิ่มเติม</p>";
                            }
                            ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        const generateColors = (numColors) => {
            const colors = [];
            const baseHue = 130; // Green tone
            for (let i = 0; i < numColors; i++) {
                const hue = (baseHue + (i * 45)) % 360;
                colors.push(`hsla(${hue}, 65%, ${55 - (i % 3) * 7}%, 0.85)`);
            }
            return colors;
        };

        document.addEventListener('DOMContentLoaded', () => {
            // กราฟเพศ (Pie Chart)
            new Chart(document.getElementById('genderChart').getContext('2d'), {
                type: 'pie',
                data: {
                    labels: <?php echo json_encode($gender_data['labels'] ?? []); ?>,
                    datasets: [{
                        data: <?php echo json_encode($gender_data['counts'] ?? []); ?>,
                        backgroundColor: generateColors(<?php echo count($gender_data['labels'] ?? []); ?>),
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'top'
                        },
                        tooltip: {
                            callbacks: {
                                label: (item) => {
                                    const total = item.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = total > 0 ? (item.raw / total * 100).toFixed(2) : 0;
                                    return `${item.label}: ${item.raw} คน (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });

            // ฟังก์ชันสำหรับสร้างกราฟแท่งแนวตั้ง
            const createVerticalBarChart = (canvasId, chartData, label) => {
                new Chart(document.getElementById(canvasId).getContext('2d'), {
                    type: 'bar',
                    data: {
                        labels: chartData.labels,
                        datasets: [{
                            label: label,
                            data: chartData.counts,
                            backgroundColor: generateColors(chartData.labels.length)
                        }]
                    },
                    options: {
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
                                    label: (item) => `${item.dataset.label}: ${item.raw} คน`
                                }
                            }
                        }
                    }
                });
            };

            createVerticalBarChart('ageGroupChart', <?php echo json_encode($age_group_data); ?>, 'จำนวนคน');
            createVerticalBarChart('workStatusChart', <?php echo json_encode($work_status_data); ?>, 'จำนวนคน');

            // ฟังก์ชันสร้างกราฟแท่งแนวนอนสำหรับคะแนนเฉลี่ย
            const createHorizontalBarChart = (canvasId, chartData) => {
                const ctx = document.getElementById(canvasId).getContext('2d');
                ctx.canvas.height = chartData.labels.length * 35;
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: chartData.labels,
                        datasets: [{
                            label: 'คะแนนเฉลี่ย',
                            data: chartData.scores,
                            backgroundColor: generateColors(chartData.labels.length)
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        maintainAspectRatio: false,
                        scales: {
                            x: {
                                beginAtZero: true,
                                max: 5
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: (item) => 'คะแนนเฉลี่ย: ' + item.raw.toFixed(2)
                                }
                            }
                        }
                    }
                });
            };

            const averagesData = <?php echo json_encode($chart_data_averages); ?>;
            createHorizontalBarChart('factorChart', averagesData['factor']);
            createHorizontalBarChart('teacherChart', averagesData['teacher']);
            createHorizontalBarChart('serviceChart', averagesData['service']);
        });
    </script>
</body>

</html>