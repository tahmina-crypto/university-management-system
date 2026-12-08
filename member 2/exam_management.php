<?php
require_once "admin_auth.php";
require_once "db.php";

$message = "";

// Add Exam
if (isset($_POST["add_exam"])) {
    $courseName = trim($_POST["course_name"]);
    $examDate = $_POST["exam_date"];
    $examTime = trim($_POST["exam_time"]);

    if ($courseName !== "" && $examDate !== "" && $examTime !== "") {
        $stmt = $conn->prepare(
            "INSERT INTO exams (course_name, exam_date, exam_time) VALUES (?, ?, ?)"
        );
        $stmt->bind_param("sss", $courseName, $examDate, $examTime);

        if ($stmt->execute()) {
            header("Location: exam_management.php?success=1");
            exit();
        } else {
            $message = "Failed to add exam.";
        }
    } else {
        $message = "Please fill in all fields.";
    }
}

// Delete Exam
if (isset($_POST["delete_exam"])) {
    $id = (int)$_POST["delete_exam"];

    $stmt = $conn->prepare("DELETE FROM exams WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();

    header("Location: exam_management.php");
    exit();
}

if (isset($_GET["success"])) {
    $message = "Exam added successfully!";
}

$result = $conn->query("SELECT * FROM exams ORDER BY exam_date ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Exam & Academic Management</title>

<style>
body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    margin: 0;
    padding: 30px;
}

.container {
    max-width: 1000px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 10px;
}

h2 {
    color: #1e293b;
}

input {
    width: 100%;
    padding: 12px;
    margin: 10px 0;
    border: 1px solid #ccc;
    border-radius: 5px;
    box-sizing: border-box;
}

button {
    background: #2563eb;
    color: white;
    padding: 10px 18px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.delete-btn {
    background: #dc2626;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 25px;
}

th, td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: left;
}

th {
    background: #1e293b;
    color: white;
}

.message {
    color: green;
    margin: 15px 0;
}

.back {
    display: inline-block;
    margin-bottom: 20px;
    color: #2563eb;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="container">

<a class="back" href="admin_dashboard.php">
    ← Back to Admin Dashboard
</a>

<h2>Exam & Academic Management</h2>

<h3>Add Examination Details</h3>

<?php if ($message !== ""): ?>
<p class="message">
    <?php echo htmlspecialchars($message); ?>
</p>
<?php endif; ?>

<form method="POST">

    <input type="text"
           name="course_name"
           placeholder="Course Name"
           required>

    <input type="date"
           name="exam_date"
           required>

    <input type="text"
           name="exam_time"
           placeholder="Exam Time (e.g. 10:00 AM)"
           required>

    <button type="submit" name="add_exam">
        Add Exam
    </button>

</form>

<h3>Examination Schedule</h3>

<table>

<tr>
    <th>Course Name</th>
    <th>Exam Date</th>
    <th>Exam Time</th>
    <th>Action</th>
</tr>

<?php if ($result && $result->num_rows > 0): ?>

    <?php while ($exam = $result->fetch_assoc()): ?>

    <tr>
        <td>
            <?php echo htmlspecialchars($exam["course_name"]); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($exam["exam_date"]); ?>
        </td>

        <td>
            <?php echo htmlspecialchars($exam["exam_time"]); ?>
        </td>

        <td>
            <form method="POST">
                <button class="delete-btn"
                        type="submit"
                        name="delete_exam"
                        value="<?php echo (int)$exam["id"]; ?>"
                        onclick="return confirm('Delete this exam?')">
                    Delete
                </button>
            </form>
        </td>
    </tr>

    <?php endwhile; ?>

<?php else: ?>

    <tr>
        <td colspan="4">No examination details added yet.</td>
    </tr>

<?php endif; ?>

</table>

</div>

</body>
</html>