<?php
require_once "admin_auth.php";
require_once "db.php";

$message = "";

if (isset($_POST["add_course"])) {

    $sectionType = trim($_POST["section_type"] ?? "");
    $title = trim($_POST["title"] ?? "");
    $courseCode = trim($_POST["course_code"] ?? "");
    $courseCredit = (float)($_POST["course_credit"] ?? 0);
    $description = trim($_POST["description"] ?? "");
    $details = trim($_POST["details"] ?? "");

    $allowedSections = [
        "Course Syllabus",
        "Course Outline",
        "Credit Distribution",
        "Course Prerequisites"
    ];

    if (!in_array($sectionType, $allowedSections, true)) {
        $message = "Please select a valid section.";
    } elseif ($title === "" || $description === "" || $details === "") {
        $message = "Please fill in all required fields.";
    } elseif (
        in_array($sectionType, ["Course Outline", "Credit Distribution"], true)
        && ($courseCode === "" && $sectionType === "Course Outline")
    ) {
        $message = "Please enter the Course Code.";
    } elseif (
        in_array($sectionType, ["Course Outline", "Credit Distribution"], true)
        && $courseCredit <= 0
    ) {
        $message = "Please enter a valid Course Credit.";
    } else {

        $stmt = $conn->prepare(
            "INSERT INTO course_information
            (section_type, course_code, course_credit, title, description, details)
            VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "ssdsss",
            $sectionType,
            $courseCode,
            $courseCredit,
            $title,
            $description,
            $details
        );

        if ($stmt->execute()) {
            header("Location: course_management.php?success=1");
            exit();
        } else {
            $message = "Failed to add information.";
        }
    }
}

// Delete information
if (isset($_POST["delete_course"])) {

    $id = (int)$_POST["delete_course"];

    $stmt = $conn->prepare(
        "DELETE FROM course_information WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: course_management.php");
    exit();
}

if (isset($_GET["success"])) {
    $message = "Information added successfully!";
}

$result = $conn->query(
    "SELECT * FROM course_information ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Course Information Management</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f7fb;
    margin: 0;
    padding: 30px;
    color: #1e293b;
}

.container {
    max-width: 1000px;
    margin: auto;
}

h1 {
    color: #173b70;
}

.form-box, .list-box {
    background: white;
    padding: 25px;
    margin-top: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

label {
    display: block;
    margin: 15px 0 7px;
    font-weight: bold;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #d1d5db;
    border-radius: 7px;
    box-sizing: border-box;
    font-size: 15px;
}

textarea {
    min-height: 90px;
    resize: vertical;
}

button {
    background: #173b70;
    color: white;
    border: none;
    padding: 11px 20px;
    border-radius: 7px;
    cursor: pointer;
    margin-top: 15px;
}

button:hover {
    background: #24549a;
}

.delete-btn {
    background: #dc2626;
    margin: 0;
}

.message {
    background: #dcfce7;
    color: #166534;
    padding: 12px;
    border-radius: 7px;
    margin-top: 15px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #e5e7eb;
    text-align: left;
    vertical-align: top;
}

th {
    background: #eef3fa;
}

.table-wrap {
    overflow-x: auto;
}

a {
    color: #173b70;
}

.field-group {
    margin-top: 5px;
}

.hidden-field {
    display: none;
}
</style>
</head>

<body>

<div class="container">

<h1>Course Information Management</h1>
<p>Add and manage academic course information.</p>

<?php if ($message !== ""): ?>
    <div class="message">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<div class="form-box">

<h2>Add Course Information</h2>

<form method="POST" id="courseForm">

    <label>Section Type</label>
    <select name="section_type" id="sectionType" required>
        <option value="">Select Section</option>
        <option value="Course Syllabus">Course Syllabus</option>
        <option value="Course Outline">Course Outline</option>
        <option value="Credit Distribution">Credit Distribution</option>
        <option value="Course Prerequisites">Course Prerequisites</option>
    </select>

    <label>Course Name / Title</label>
    <input type="text" name="title"
           placeholder="Enter course name" required>

    <div class="field-group hidden-field" id="codeGroup">
        <label>Course Code</label>
        <input type="text" name="course_code" id="courseCode"
               placeholder="Example: CSE 2201">
    </div>

    <div class="field-group hidden-field" id="creditGroup">
        <label id="creditLabel">Course Credit</label>
        <input type="number" name="course_credit" id="courseCredit"
               placeholder="Example: 3.0"
               min="0" max="99.9" step="0.1">
    </div>

    <div class="field-group">
        <label id="descriptionLabel">Description</label>
        <textarea name="description" id="description"
                  placeholder="Enter information" required></textarea>
    </div>

    <div class="field-group">
        <label id="detailsLabel">Additional Details</label>
        <textarea name="details" id="details"
                  placeholder="Enter additional information" required></textarea>
    </div>

    <button type="submit" name="add_course">
        Add Course Information
    </button>

</form>
</div>

<div class="list-box">

<h2>Existing Course Information</h2>

<div class="table-wrap">

<table>
<tr>
    <th>Section</th>
    <th>Course Name</th>
    <th>Course Information</th>
    <th>Action</th>
</tr>

<?php if ($result && mysqli_num_rows($result) > 0): ?>

    <?php while ($course = mysqli_fetch_assoc($result)): ?>

    <tr>
        <td>
            <?php echo htmlspecialchars($course["section_type"]); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($course["title"]); ?>
        </td>

        <td>
            <?php
            $section = $course["section_type"];

            if ($section === "Course Outline") {
                echo "<strong>Course Code:</strong> "
                    . htmlspecialchars($course["course_code"]) . "<br>";

                echo "<strong>Course Credit:</strong> "
                    . htmlspecialchars($course["course_credit"]) . "<br>";
            }

            if ($section === "Credit Distribution") {
                echo "<strong>Total Credit:</strong> "
                    . htmlspecialchars($course["course_credit"]) . "<br>";
            }

            if ($section === "Credit Distribution") {
                echo "<strong>Theory Credit:</strong> ";
            } elseif ($section === "Course Syllabus") {
                echo "<strong>Syllabus Topics:</strong> ";
            } elseif ($section === "Course Prerequisites") {
                echo "<strong>Required Knowledge:</strong> ";
            } else {
                echo "<strong>Course Rationale:</strong> ";
            }

            echo nl2br(htmlspecialchars($course["description"]));

            echo "<br><br><strong>";

            if ($section === "Course Syllabus") {
                echo "Learning Objectives & Outcomes:";
            } elseif ($section === "Course Prerequisites") {
                echo "Prerequisite Details:";
            } elseif ($section === "Credit Distribution") {
                echo "Lab Credit:";
            } elseif ($section === "Course Outline") {
                echo "Course Content:";
            } else {
                echo "Additional Details:";
            }

            echo "</strong><br>";

            echo nl2br(htmlspecialchars($course["details"]));
            ?>
        </td>

        <td>
            <form method="POST"
                  onsubmit="return confirm('Delete this information?');">

                <button class="delete-btn"
                        type="submit"
                        name="delete_course"
                        value="<?php echo (int)$course["id"]; ?>">
                    Delete
                </button>

            </form>
        </td>
    </tr>

    <?php endwhile; ?>

<?php else: ?>

    <tr>
        <td colspan="4">No course information added yet.</td>
    </tr>

<?php endif; ?>

</table>
</div>
</div>

<p><a href="admin_dashboard.php">← Back to Admin Dashboard</a></p>

</div>

<script>
const sectionType = document.getElementById("sectionType");

const codeGroup = document.getElementById("codeGroup");
const creditGroup = document.getElementById("creditGroup");

const courseCode = document.getElementById("courseCode");
const courseCredit = document.getElementById("courseCredit");

const descriptionLabel = document.getElementById("descriptionLabel");
const detailsLabel = document.getElementById("detailsLabel");
const creditLabel = document.getElementById("creditLabel");

const description = document.getElementById("description");
const details = document.getElementById("details");

function updateForm() {

    const section = sectionType.value;

    // Hide optional fields first
    codeGroup.classList.add("hidden-field");
    creditGroup.classList.add("hidden-field");

    courseCode.required = false;
    courseCredit.required = false;

    descriptionLabel.textContent = "Description";
    detailsLabel.textContent = "Additional Details";

    description.placeholder = "Enter information";
    details.placeholder = "Enter additional information";

    if (section === "Course Syllabus") {

        descriptionLabel.textContent = "Syllabus Topics";
        detailsLabel.textContent = "Learning Objectives & Outcomes";

        description.placeholder =
            "Enter the topics included in the syllabus";

        details.placeholder =
            "Enter learning objectives and outcomes";

    }

    else if (section === "Course Outline") {

        codeGroup.classList.remove("hidden-field");
        creditGroup.classList.remove("hidden-field");

        courseCode.required = true;
        courseCredit.required = true;

        creditLabel.textContent = "Course Credit";
        descriptionLabel.textContent = "Course Rationale";
        detailsLabel.textContent = "Course Content";

        description.placeholder =
            "Explain why this course is important";

        details.placeholder =
            "Enter the topics and contents of this course";

    }

    else if (section === "Credit Distribution") {

        creditGroup.classList.remove("hidden-field");

        courseCredit.required = true;

        creditLabel.textContent = "Total Credit";
        descriptionLabel.textContent = "Theory Credit";
        detailsLabel.textContent = "Lab Credit";

        description.placeholder =
            "Example: 2.0";

        details.placeholder =
            "Example: 1.0";

    }

    else if (section === "Course Prerequisites") {

        descriptionLabel.textContent = "Required Knowledge";
        detailsLabel.textContent = "Prerequisite Details";

        description.placeholder =
            "Example: Basic Programming Knowledge";

        details.placeholder =
            "Enter the knowledge students should have before this course";

    }
}

sectionType.addEventListener("change", updateForm);

updateForm();
</script>

</body>
</html>