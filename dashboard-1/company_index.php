<?php
// ========== 1. ตั้งค่าการเชื่อมต่อฐานข้อมูล ==========
require '../api-DB/conn.php'; // ปรับแก้ Path ให้สอดคล้องกับไฟล์ก่อนหน้า

// ========== 2. ดึงข้อมูลและประมวลผล ==========
$conn->set_charset("utf8mb4");
$table_name = 'company_survey_responses';

// --- ภาพรวม ---
$total_responses_result = $conn->query("SELECT COUNT(id) as total FROM {$table_name}");
$total_responses = $total_responses_result->fetch_assoc()['total'];

// --- ตอนที่ 1: ข้อมูลทั่วไป ---
// เพศ (กราฟวงกลม)
$gender_result = $conn->query("SELECT gender, COUNT(id) as count FROM {$table_name} WHERE gender IS NOT NULL GROUP BY gender ORDER BY count DESC");
$gender_data = ['labels' => [], 'counts' => []];
while ($row = $gender_result->fetch_assoc()) {
    $gender_data['labels'][] = $row['gender'];
    $gender_data['counts'][] = $row['count'];
}

// ช่วงอายุ (กราฟแท่ง)
$age_range_result = $conn->query("SELECT age_range, COUNT(id) as count FROM {$table_name} WHERE age_range IS NOT NULL GROUP BY age_range ORDER BY count DESC");
$age_range_data = ['labels' => [], 'counts' => []];
while ($row = $age_range_result->fetch_assoc()) {
    $age_range_data['labels'][] = $row['age_range'];
    $age_range_data['counts'][] = $row['count'];
}

// ระดับการศึกษา (กราฟแท่ง)
$education_result = $conn->query("SELECT education_level, COUNT(id) as count FROM {$table_name} WHERE education_level IS NOT NULL GROUP BY education_level ORDER BY count DESC");
$education_data = ['labels' => [], 'counts' => []];
while ($row = $education_result->fetch_assoc()) {
    $education_data['labels'][] = $row['education_level'];
    $education_data['counts'][] = $row['count'];
}

// อาชีพ (กราฟแท่ง)
$career_result = $conn->query("SELECT career, COUNT(id) as count FROM {$table_name} WHERE career IS NOT NULL GROUP BY career ORDER BY count DESC");
$career_data = ['labels' => [], 'counts' => []];
while ($row = $career_result->fetch_assoc()) {
    $career_data['labels'][] = $row['career'];
    $career_data['counts'][] = $row['count'];
}

// --- ตอนที่ 2 & 4: ประมวลผลข้อมูล Checkbox ---
// จุดเด่นนักศึกษา (student_strengths)
$strengths_result = $conn->query("SELECT student_strengths FROM {$table_name} WHERE student_strengths IS NOT NULL AND student_strengths != ''");
$strengths_counts = [];
while ($row = $strengths_result->fetch_assoc()) {
    $strengths = explode(',', $row['student_strengths']);
    foreach ($strengths as $strength) {
        $strength = trim($strength);
        if (empty($strength)) continue;
        if (!isset($strengths_counts[$strength])) {
            $strengths_counts[$strength] = 0;
        }
        $strengths_counts[$strength]++;
    }
}
arsort($strengths_counts); // Sort by count descending
$strengths_chart_data = ['labels' => array_keys($strengths_counts), 'counts' => array_values($strengths_counts)];

// ทักษะ Soft Skills ที่ต้องการ (required_soft_skills)
$soft_skills_result = $conn->query("SELECT required_soft_skills FROM {$table_name} WHERE required_soft_skills IS NOT NULL AND required_soft_skills != ''");
$soft_skills_counts = [];
while ($row = $soft_skills_result->fetch_assoc()) {
    $skills = explode(',', $row['required_soft_skills']);
    foreach ($skills as $skill) {
        $skill = trim($skill);
        if (empty($skill)) continue;
        if (!isset($soft_skills_counts[$skill])) {
            $soft_skills_counts[$skill] = 0;
        }
        $soft_skills_counts[$skill]++;
    }
}
arsort($soft_skills_counts); // Sort by count descending
$soft_skills_chart_data = ['labels' => array_keys($soft_skills_counts), 'counts' => array_values($soft_skills_counts)];


// --- ตอนที่ 3: ค่าเฉลี่ยความพึงพอใจ ---
$question_groups = [
    'factor' => [
        "factor_1" => "ความทันสมัยของเนื้อหารายวิชา",
        "factor_2" => "เนื้อหาวิชาที่เรียนตรงกับความต้องการของตลาดแรงงาน",
        "factor_3" => "การบูรณาการความรู้ทางทฤษฎีและปฏิบัติ",
        "factor_4" => "ความทันสมัยของเทคโนโลยีและเครื่องมือที่ใช้ในการเรียนการสอน",
    ],
    'course' => [
        "course_1" => "นักศึกษามีความรู้ความสามารถตรงตามมาตรฐานวิชาชีพ",
        "course_2" => "นักศึกษาสามารถนำความรู้ไปประยุกต์ใช้ในการทำงานได้จริง",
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

// --- ตอนที่ 5: ความคาดหวังเพิ่มเติม ---
// *** จุดที่แก้ไข: เพิ่ม JOIN เพื่อให้สามารถ ORDER BY created_at ได้ ***
$comments_sql = "
    SELECT res.additional_expectations 
    FROM {$table_name} AS res
    JOIN users AS u ON res.user_id = u.user_id
    WHERE res.additional_expectations IS NOT NULL AND res.additional_expectations != '' 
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
    <title>Dashboard สรุปผลแบบสอบถามสถานประกอบการ</title>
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
            color: #005a9c;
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

        .suggestions-list {
            max-height: 400px;
            overflow-y: auto;
            border: 1px solid #e0e0e0;
            padding: 15px;
            border-radius: 5px;
        }

        .suggestions-list p {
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

<body class="theme-company">
    <div class="container">
        <header class="header-intro">
            <h1>📊 Dashboard สรุปผลความพึงพอใจจากสถานประกอบการ</h1>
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
                    <h2>เพศ</h2><canvas id="genderChart"></canvas>
                </div>
                <div class="card">
                    <h2>ช่วงอายุ</h2><canvas id="ageRangeChart"></canvas>
                </div>
                <div class="card">
                    <h2>ระดับการศึกษา</h2><canvas id="educationChart"></canvas>
                </div>
                <div class="card">
                    <h2>อาชีพ</h2><canvas id="careerChart"></canvas>
                </div>
            </div>
            <div class="page-wrapper">
                <div class="grid-container">
                    <div class="card full-width">
                        <h2>ตอนที่ 2: จุดเด่นของนักศึกษา</h2><canvas id="strengthsChart"></canvas>
                    </div>
                    <div class="card full-width">
                        <h2>ตอนที่ 4: ทักษะ Soft skills ที่บัณฑิตควรมี</h2><canvas id="softSkillsChart"></canvas>
                    </div>
                </div>

                <div class="grid-container">
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ด้านเนื้อหาหลักสูตร (เต็ม 5)</h2><canvas id="factorChart"></canvas>
                    </div>
                    <div class="card full-width">
                        <h2>คะแนนเฉลี่ย: ด้านความคาดหวังต่อหลักสูตร (เต็ม 5)</h2><canvas id="courseChart"></canvas>
                    </div>
                </div>

                <div class="grid-container">
                    <div class="card full-width">
                        <h2>ตอนที่ 5: ความคาดหวังเพิ่มเติม</h2>
                        <div class="suggestions-list">
                            <?php
                            if ($comments_result->num_rows > 0) {
                                while ($row = $comments_result->fetch_assoc()) {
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
        const generateColors = (numColors) => {
            const colors = [];
            const baseHue = 210;
            for (let i = 0; i < numColors; i++) {
                const hue = (baseHue + (i * 45)) % 360;
                colors.push(`hsla(${hue}, 70%, ${60 - (i % 3) * 7}%, 0.85)`);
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
                        backgroundColor: generateColors(<?php echo count($gender_data['labels'] ?? []); ?>)
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        tooltip: {
                            callbacks: {
                                label: (item) => `${item.label}: ${item.raw} คน (${(item.raw / item.dataset.data.reduce((a, b) => a + b, 0) * 100).toFixed(2)}%)`
                            }
                        }
                    }
                }
            });

            // ฟังก์ชันสร้างกราฟแท่งแนวตั้ง (สำหรับข้อมูลทั่วไป)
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
            createVerticalBarChart('ageRangeChart', <?php echo json_encode($age_range_data); ?>, 'จำนวนคน');
            createVerticalBarChart('educationChart', <?php echo json_encode($education_data); ?>, 'จำนวนคน');
            createVerticalBarChart('careerChart', <?php echo json_encode($career_data); ?>, 'จำนวนคน');

            // ฟังก์ชันสร้างกราฟแท่งแนวนอน (สำหรับคะแนนเฉลี่ยและ checkbox)
            const createHorizontalBarChart = (canvasId, chartData, label, isRating = false) => {
                if (!chartData || chartData.labels.length === 0) return; // ป้องกัน error ถ้าไม่มีข้อมูล
                const ctx = document.getElementById(canvasId).getContext('2d');
                ctx.canvas.height = chartData.labels.length * (isRating ? 35 : 30);
                new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: chartData.labels,
                        datasets: [{
                            label: label,
                            data: isRating ? chartData.scores : chartData.counts,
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
                                max: isRating ? 5 : undefined
                            }
                        },
                        plugins: {
                            legend: {
                                display: false
                            },
                            tooltip: {
                                callbacks: {
                                    label: (item) => `${label}: ${isRating ? item.raw.toFixed(2) : item.raw}`
                                }
                            }
                        }
                    }
                });
            };

            // กราฟ Checkbox
            createHorizontalBarChart('strengthsChart', <?php echo json_encode($strengths_chart_data); ?>, 'จำนวนที่เลือก', false);
            createHorizontalBarChart('softSkillsChart', <?php echo json_encode($soft_skills_chart_data); ?>, 'จำนวนที่เลือก', false);

            // กราฟคะแนนเฉลี่ย
            const averagesData = <?php echo json_encode($chart_data_averages); ?>;
            createHorizontalBarChart('factorChart', averagesData['factor'], 'คะแนนเฉลี่ย', true);
            createHorizontalBarChart('courseChart', averagesData['course'], 'คะแนนเฉลี่ย', true);
        });
    </script>
</body>

</html>