<?php
require_once "admin_auth.php";
require_once "db.php";

$message = "";

$allowedSections = [
    "Assignment Guidelines",
    "Assessment Criteria",
    "Project Submission Rules",
    "Presentation Guidelines"
];

// Add new information
if (isset($_POST["add_assignment"])) {

    $courseName = trim($_POST["course_name"] ?? "");
    $courseCode = trim($_POST["course_code"] ?? "");
    $sectionType = trim($_POST["section_type"] ?? "");
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($courseName === "" || $courseCode === "") {
        $message = "Please enter course name and course code.";

    } elseif (!in_array($sectionType, $allowedSections, true)) {
        $message = "Please select a valid section.";

    } elseif ($title === "" || $description === "") {
        $message = "Please fill in all required fields.";

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO assignment_assessment
            (course_name, course_code, section_type, title, description)
            VALUES (?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "sssss",
            $courseName,
            $courseCode,
            $sectionType,
            $title,
            $description
        );

        if ($stmt->execute()) {
            header("Location: assignment_management.php?success=added");
            exit();
        } else {
            $message = "Failed to add information.";
        }
    }
}


// Update information
if (isset($_POST["update_assignment"])) {

    $id = (int)($_POST["assignment_id"] ?? 0);
    $courseName = trim($_POST["course_name"] ?? "");
    $courseCode = trim($_POST["course_code"] ?? "");
    $sectionType = trim($_POST["section_type"] ?? "");
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if (
        $id <= 0 ||
        $courseName === "" ||
        $courseCode === "" ||
        !in_array($sectionType, $allowedSections, true)
    ) {
        $message = "Please enter valid information.";

    } elseif ($title === "" || $description === "") {
        $message = "Please fill in all required fields.";

    } else {

        $stmt = $conn->prepare(
            "UPDATE assignment_assessment
             SET course_name = ?,
                 course_code = ?,
                 section_type = ?,
                 title = ?,
                 description = ?
             WHERE id = ?"
        );

        $stmt->bind_param(
            "sssssi",
            $courseName,
            $courseCode,
            $sectionType,
            $title,
            $description,
            $id
        );

        if ($stmt->execute()) {
            header("Location: assignment_management.php?success=updated");
            exit();
        } else {
            $message = "Failed to update information.";
        }
    }
}


// Delete information
if (isset($_POST["delete_assignment"])) {

    $id = (int)$_POST["delete_assignment"];

    $stmt = $conn->prepare(
        "DELETE FROM assignment_assessment WHERE id = ?"
    );

    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        header("Location: assignment_management.php?success=deleted");
        exit();
    } else {
        $message = "Failed to delete information.";
    }
}


// Edit selected information
$editAssignment = null;

if (isset($_GET["edit"])) {

    $id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM assignment_assessment WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $editResult = $stmt->get_result();
    $editAssignment = $editResult->fetch_assoc();

    if (!$editAssignment) {
        $message = "Information not found.";
    }
}


// Success messages
if (isset($_GET["success"])) {

    if ($_GET["success"] === "added") {
        $message = "Information added successfully!";
    } elseif ($_GET["success"] === "updated") {
        $message = "Information updated successfully!";
    } elseif ($_GET["success"] === "deleted") {
        $message = "Information deleted successfully!";
    }
}


// Get all information
$result = $conn->query(
    "SELECT * FROM assignment_assessment ORDER BY id DESC"
);
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Assignment & Assessment Management</title>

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
    min-height: 120px;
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

.update-btn {
    background: #15803d;
}

.update-btn:hover {
    background: #166534;
}

.delete-btn {
    background: #dc2626;
    margin: 0;
}

.delete-btn:hover {
    background: #b91c1c;
}

.cancel-btn {
    background: #64748b;
    text-decoration: none;
    color: white;
    padding: 11px 20px;
    border-radius: 7px;
    display: inline-block;
    margin-top: 15px;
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

.edit-btn {
    background: #2563eb;
    color: white;
    text-decoration: none;
    padding: 8px 13px;
    border-radius: 6px;
    display: inline-block;
    margin-bottom: 8px;
}

.action-form {
    display: inline;
}

</style>
</head>

<body>

<div class="container">

<h1>Assignment & Assessment Management</h1>

<p>Add and manage academic assignment and assessment information.</p>

<?php if ($message !== ""): ?>
    <div class="message">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>


<!-- ADD / EDIT FORM -->

<div class="form-box">

<?php if ($editAssignment): ?>
    <h2>Edit Assignment Information</h2>
<?php else: ?>
    <h2>Add Assignment Information</h2>
<?php endif; ?>


<form method="POST">

    <?php if ($editAssignment): ?>

        <input type="hidden"
               name="assignment_id"
               value="<?php echo (int)$editAssignment["id"]; ?>">

    <?php endif; ?>


    <!-- COURSE NAME -->

    <label>Course Name</label>

    <input
        type="text"
        name="course_name"
        placeholder="Enter course name (e.g. Artificial Intelligence)"
        value="<?php
        echo $editAssignment
            ? htmlspecialchars($editAssignment["course_name"] ?? "")
            : "";
        ?>"
        required
    >


    <!-- COURSE CODE -->

    <label>Course Code</label>

    <input
        type="text"
        name="course_code"
        placeholder="Enter course code (e.g. CSE-422)"
        value="<?php
        echo $editAssignment
            ? htmlspecialchars($editAssignment["course_code"] ?? "")
            : "";
        ?>"
        required
    >


    <!-- SECTION SELECTION -->

    <label>Section Type</label>

    <select name="section_type" required>

        <option value="">Select Section</option>

        <?php foreach ($allowedSections as $section): ?>

            <option
                value="<?php echo htmlspecialchars($section); ?>"
                <?php
                if (
                    $editAssignment &&
                    $editAssignment["section_type"] === $section
                ) {
                    echo "selected";
                }
                ?>
            >
                <?php echo htmlspecialchars($section); ?>
            </option>

        <?php endforeach; ?>

    </select>


    <!-- TITLE -->

    <label>Title</label>

    <input
        type="text"
        name="title"
        placeholder="Enter title"
        value="<?php
        echo $editAssignment
            ? htmlspecialchars($editAssignment["title"])
            : "";
        ?>"
        required
    >


    <!-- DESCRIPTION -->

    <label>Description / Guidelines</label>

    <textarea
        name="description"
        placeholder="Enter detailed information and guidelines"
        required><?php
        echo $editAssignment
            ? htmlspecialchars($editAssignment["description"])
            : "";
        ?></textarea>


    <?php if ($editAssignment): ?>

        <button
            type="submit"
            name="update_assignment"
            class="update-btn"
        >
            Update Information
        </button>

        <a href="assignment_management.php" class="cancel-btn">
            Cancel
        </a>

    <?php else: ?>

        <button type="submit" name="add_assignment">
            Add Information
        </button>

    <?php endif; ?>

</form>

</div>


<!-- EXISTING INFORMATION -->

<div class="list-box">

<h2>Existing Assignment & Assessment Information</h2>

<div class="table-wrap">

<table>

<tr>
    <th>Course Name</th>
    <th>Course Code</th>
    <th>Section</th>
    <th>Title</th>
    <th>Description</th>
    <th>Action</th>
</tr>


<?php if ($result && $result->num_rows > 0): ?>

    <?php while ($item = $result->fetch_assoc()): ?>

    <tr>

        <td>
            <?php echo htmlspecialchars($item["course_name"] ?? ""); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($item["course_code"]); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($item["section_type"]); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($item["title"]); ?>
        </td>

        <td>
            <?php echo nl2br(htmlspecialchars($item["description"])); ?>
        </td>

        <td>

            <a
                class="edit-btn"
                href="assignment_management.php?edit=<?php echo (int)$item["id"]; ?>"
            >
                Edit
            </a>

            <form
                method="POST"
                class="action-form"
                onsubmit="return confirm('Are you sure you want to delete this information?');"
            >

                <button
                    class="delete-btn"
                    type="submit"
                    name="delete_assignment"
                    value="<?php echo (int)$item["id"]; ?>"
                >
                    Delete
                </button>

            </form>

        </td>

    </tr>

    <?php endwhile; ?>

<?php else: ?>

    <tr>
        <td colspan="6">
            No assignment information added yet.
        </td>
    </tr>

<?php endif; ?>

</table>

</div>
</div>


<p>
    <a href="admin_dashboard.php">← Back to Admin Dashboard</a>
</p>

</div>

</body>
</html>