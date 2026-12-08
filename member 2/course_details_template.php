<?php
require_once "auth.php";
require_once "db.php";

$allowedSections = [
    "Course Syllabus",
    "Course Outline",
    "Credit Distribution",
    "Course Prerequisites"
];

if (!isset($sectionType) || !in_array($sectionType, $allowedSections, true)) {
    die("Invalid course section.");
}

// Get information from selected section
$sql = "SELECT id, section_type, course_code, course_credit,
               title, description, details
        FROM course_information
        WHERE section_type = ?
        ORDER BY title ASC, id ASC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Database query error: " . mysqli_error($conn));
}

mysqli_stmt_bind_param($stmt, "s", $sectionType);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

$courses = [];

// Group information course-wise
while ($row = mysqli_fetch_assoc($result)) {

    $courseName = trim($row["title"] ?? "");
    $courseCode = trim($row["course_code"] ?? "");

    // Prefer course code; use course name for older records without code
    $groupKey = ($courseCode !== "")
        ? "CODE_" . strtoupper($courseCode)
        : "NAME_" . strtolower($courseName);

    if (!isset($courses[$groupKey])) {

        $courses[$groupKey] = [
            "course_name" => $courseName,
            "course_code" => $courseCode,
            "course_credit" => $row["course_credit"],
            "items" => []
        ];
    }

    $courses[$groupKey]["items"][] = $row;

    if (empty($courses[$groupKey]["course_code"]) && $courseCode !== "") {
        $courses[$groupKey]["course_code"] = $courseCode;
    }

    if (empty($courses[$groupKey]["course_credit"]) && !empty($row["course_credit"])) {
        $courses[$groupKey]["course_credit"] = $row["course_credit"];
    }
}

$pageTitle = $sectionType;

// Section-wise labels
$descriptionLabels = [
    "Course Syllabus" => "Syllabus Topics",
    "Course Outline" => "Course Rationale",
    "Credit Distribution" => "Theory Credit",
    "Course Prerequisites" => "Required Knowledge"
];

$detailsLabels = [
    "Course Syllabus" => "Learning Objectives & Outcomes",
    "Course Outline" => "Course Content",
    "Credit Distribution" => "Lab Credit",
    "Course Prerequisites" => "Prerequisite Details"
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($pageTitle); ?> | UMS</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .course-details-page {
            max-width: 1100px;
            margin: 35px auto;
            padding: 20px;
        }

        .course-details-header {
            margin-bottom: 30px;
        }

        .course-details-header h1 {
            color: #1e3a8a;
            margin-bottom: 10px;
        }

        .course-details-header p {
            color: #64748b;
        }

        .course-detail-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 25px;
            margin-bottom: 25px;
            box-shadow: 0 5px 18px rgba(0,0,0,0.05);
        }

        .course-detail-card h2 {
            color: #1e40af;
            margin-bottom: 10px;
        }

        .course-code-label {
            display: inline-block;
            background: #eff6ff;
            color: #1d4ed8;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            margin-bottom: 15px;
        }

        .course-credit-label {
            color: #475569;
            margin-bottom: 15px;
        }

        .course-info-item {
            padding: 16px 0;
            border-top: 1px solid #e2e8f0;
        }

        .course-info-item h3 {
            color: #1e40af;
            margin-bottom: 10px;
        }

        .course-info-item p {
            color: #475569;
            line-height: 1.8;
            margin: 7px 0;
        }

        .course-back-link {
            display: inline-block;
            margin-bottom: 25px;
            color: #2563eb;
            text-decoration: none;
            font-weight: 600;
        }

        .no-course-message {
            background: #f8fafc;
            padding: 25px;
            border-radius: 12px;
            color: #64748b;
        }
    </style>
</head>

<body class="academic-new">

<main class="course-details-page">

    <a href="academics.php#ap-course" class="course-back-link">
        ← Back to Academic Management
    </a>

    <div class="course-details-header">
        <h1><?php echo htmlspecialchars($pageTitle); ?></h1>
        <p>Course-wise academic information.</p>
    </div>

    <?php if (!empty($courses)): ?>

        <?php foreach ($courses as $course): ?>

            <section class="course-detail-card">

                <!-- Course Name -->
                <h2>
                    <?php echo htmlspecialchars(
                        $course["course_name"] ?: "Course Information"
                    ); ?>
                </h2>

                <!-- Course Code -->
                <?php if ($course["course_code"] !== ""): ?>
                    <span class="course-code-label">
                        Course Code:
                        <?php echo htmlspecialchars($course["course_code"]); ?>
                    </span>
                <?php endif; ?>

                <!-- Course Credit -->
                <?php if (
                    in_array($sectionType, [
                        "Course Outline",
                        "Credit Distribution"
                    ], true)
                    && $course["course_credit"] !== null
                    && $course["course_credit"] !== ""
                ): ?>

                    <p class="course-credit-label">
                        <strong>
                            <?php
                            echo $sectionType === "Credit Distribution"
                                ? "Total Credit:"
                                : "Course Credit:";
                            ?>
                        </strong>

                        <?php echo htmlspecialchars($course["course_credit"]); ?>
                    </p>

                <?php endif; ?>

                <!-- Course Information -->
                <?php foreach ($course["items"] as $item): ?>

                    <div class="course-info-item">

                        <?php if (!empty($item["description"])): ?>

                            <h3>
                                <?php
                                echo htmlspecialchars(
                                    $descriptionLabels[$sectionType]
                                );
                                ?>
                            </h3>

                            <p>
                                <?php echo nl2br(htmlspecialchars($item["description"])); ?>
                            </p>

                        <?php endif; ?>

                        <?php if (!empty($item["details"])): ?>

                            <h3>
                                <?php
                                echo htmlspecialchars(
                                    $detailsLabels[$sectionType]
                                );
                                ?>
                            </h3>

                            <p>
                                <?php echo nl2br(htmlspecialchars($item["details"])); ?>
                            </p>

                        <?php endif; ?>

                    </div>

                <?php endforeach; ?>

            </section>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="no-course-message">
            No information has been published in this section yet.
        </div>

    <?php endif; ?>

</main>

</body>
</html>