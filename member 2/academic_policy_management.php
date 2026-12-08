<?php
require_once "admin_auth.php";
require_once "db.php";

// Available policy titles
$policyTitles = [
    "Attendance Requirements",
    "Grading System",
    "CGPA Calculation Rules",
    "Retake & Improvement Policy"
];

$message = "";
$messageType = "";

// Add Policy
if (isset($_POST["add_policy"])) {

    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $content = trim($_POST["content"]);

    if (
        !in_array($title, $policyTitles, true) ||
        $description === "" ||
        $content === ""
    ) {
        header("Location: academic_policy_management.php?status=invalid");
        exit();
    }

    // Prevent duplicate policy titles
    $check = mysqli_prepare(
        $conn,
        "SELECT id FROM academic_policies WHERE title = ?"
    );

    mysqli_stmt_bind_param($check, "s", $title);
    mysqli_stmt_execute($check);

    $checkResult = mysqli_stmt_get_result($check);

    if (mysqli_num_rows($checkResult) > 0) {

        header("Location: academic_policy_management.php?status=duplicate");
        exit();

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO academic_policies (title, description, content)
             VALUES (?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sss",
            $title,
            $description,
            $content
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: academic_policy_management.php?status=added");
            exit();
        }
    }
}


// Update Policy
if (isset($_POST["update_policy"])) {

    $id = (int) $_POST["id"];
    $title = trim($_POST["title"]);
    $description = trim($_POST["description"]);
    $content = trim($_POST["content"]);

    if (
        !in_array($title, $policyTitles, true) ||
        $description === "" ||
        $content === ""
    ) {
        header("Location: academic_policy_management.php?status=invalid");
        exit();
    }

    // Check duplicate title excluding current policy
    $check = mysqli_prepare(
        $conn,
        "SELECT id FROM academic_policies
         WHERE title = ? AND id != ?"
    );

    mysqli_stmt_bind_param($check, "si", $title, $id);
    mysqli_stmt_execute($check);

    $checkResult = mysqli_stmt_get_result($check);

    if (mysqli_num_rows($checkResult) > 0) {

        header("Location: academic_policy_management.php?status=duplicate");
        exit();

    } else {

        $stmt = mysqli_prepare(
            $conn,
            "UPDATE academic_policies
             SET title = ?, description = ?, content = ?
             WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "sssi",
            $title,
            $description,
            $content,
            $id
        );

        if (mysqli_stmt_execute($stmt)) {
            header("Location: academic_policy_management.php?status=updated");
            exit();
        }
    }
}


// Delete Policy
if (isset($_POST["delete_policy"])) {

    $id = (int) $_POST["id"];

    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM academic_policies WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    header("Location: academic_policy_management.php?status=deleted");
    exit();
}


// Edit selected policy
$editPolicy = null;

if (isset($_GET["edit"])) {

    $id = (int) $_GET["edit"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT * FROM academic_policies WHERE id = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $editPolicy = mysqli_fetch_assoc($result);

    if (!$editPolicy) {
        header("Location: academic_policy_management.php");
        exit();
    }
}


// Get all policies
$policyResult = mysqli_query(
    $conn,
    "SELECT * FROM academic_policies ORDER BY id ASC"
);


// Status messages
$messages = [
    "added" => "Academic policy added successfully!",
    "updated" => "Academic policy updated successfully!",
    "deleted" => "Academic policy deleted successfully!",
    "duplicate" => "This policy title has already been added!",
    "invalid" => "Please select a valid policy and fill in all fields."
];

$status = $_GET["status"] ?? "";

if (isset($messages[$status])) {
    $message = $messages[$status];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Academic Policy Management | UMS Admin</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #f4f6fb;
    color: #26334a;
}

/* SIDEBAR */

.sidebar {
    width: 240px;
    height: 100vh;
    background: #172b4d;
    color: white;
    position: fixed;
    padding: 28px 20px;
    overflow-y: auto;
}

.sidebar h2 {
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    color: #dce5f5;
    text-decoration: none;
    padding: 14px;
    margin-bottom: 10px;
    border-radius: 8px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #2d568d;
}

/* MAIN CONTENT */

.main {
    margin-left: 240px;
    padding: 30px;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 30px;
    flex-wrap: wrap;
    gap: 15px;
}

.topbar p {
    color: #7d899d;
    margin-top: 7px;
}

.logout {
    background: #e74c3c;
    color: white;
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 7px;
}

/* POLICY FORM */

.policy-container {
    max-width: 1100px;
}

.policy-container h1 {
    margin-bottom: 8px;
    color: #172b4d;
}

.subtitle {
    color: #64748b;
    margin-bottom: 25px;
}

.policy-form {
    background: white;
    padding: 28px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,.05);
    margin-bottom: 35px;
}

.policy-form h2 {
    margin-bottom: 22px;
    color: #26334a;
}

.policy-form label {
    display: block;
    margin: 17px 0 8px;
    font-weight: 600;
}

.policy-form input,
.policy-form select,
.policy-form textarea {
    width: 100%;
    padding: 13px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    font-size: 15px;
    color: #26334a;
    background: white;
}

.policy-form textarea {
    resize: vertical;
    min-height: 100px;
}

.policy-form input:focus,
.policy-form select:focus,
.policy-form textarea:focus {
    outline: none;
    border-color: #2563eb;
}

.submit-btn {
    margin-top: 22px;
    background: #2563eb;
    color: white;
    border: none;
    padding: 13px 23px;
    border-radius: 7px;
    cursor: pointer;
    font-weight: 600;
}

.submit-btn:hover {
    background: #1d4ed8;
}

.cancel-btn {
    display: inline-block;
    margin-left: 12px;
    color: #475569;
    text-decoration: none;
}

/* MESSAGE */

.message {
    padding: 13px;
    border-radius: 7px;
    margin-bottom: 20px;
    background: #dcfce7;
    color: #166534;
}

/* EXISTING POLICIES */

.section-title {
    margin-bottom: 20px;
}

.policy-list {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.policy-card {
    background: white;
    padding: 24px;
    border-radius: 12px;
    box-shadow: 0 3px 15px rgba(0,0,0,.05);
    border: 1px solid #e2e8f0;
}

.policy-card h3 {
    color: #172b4d;
    margin-bottom: 13px;
}

.policy-card p {
    color: #64748b;
    line-height: 1.6;
    margin-bottom: 12px;
    overflow-wrap: anywhere;
}

.policy-actions {
    display: flex;
    gap: 10px;
    margin-top: 18px;
}

.policy-actions a,
.policy-actions button {
    padding: 9px 15px;
    border: none;
    border-radius: 6px;
    text-decoration: none;
    cursor: pointer;
    font-size: 14px;
}

.edit-btn {
    background: #dbeafe;
    color: #1d4ed8;
}

.delete-btn {
    background: #fee2e2;
    color: #dc2626;
}

.policy-actions form {
    display: inline;
}

.empty-message {
    background: white;
    padding: 20px;
    border-radius: 8px;
    color: #64748b;
}

.back-link {
    display: inline-block;
    margin-top: 30px;
    color: #245fbd;
    text-decoration: none;
}

@media(max-width:700px) {

    .sidebar {
        width: 100%;
        height: auto;
        position: static;
    }

    .main {
        margin-left: 0;
        padding: 20px;
    }

}

</style>

</head>

<body>

<!-- SIDEBAR -->

<div class="sidebar">

    <h2>UMS Admin</h2>

    <a href="admin_dashboard.php">
        Dashboard
    </a>

    <a href="Student_Management.php">
        Student Management
    </a>

    <a href="announcement_management.php">
        Announcement Management
    </a>

    <a href="exam_management.php">
        Exam & Academic Management
    </a>

    <a href="course_management.php">
        Course Information Management
    </a>

    <a href="assignment_management.php">
        Assignment & Assessment Management
    </a>

    <a href="academic_policy_management.php" class="active">
        Academic Policy Management
    </a>

    <a href="#">
        Event Management
    </a>

</div>


<!-- MAIN CONTENT -->

<div class="main">

    <div class="topbar">

        <div>
            <h2>Academic Policy Management</h2>
            <p>Manage university academic policies.</p>
        </div>

        <a href="admin_logout.php" class="logout">
            Logout
        </a>

    </div>


    <div class="policy-container">

        <h1>Academic Policy Management</h1>

        <p class="subtitle">
            Add, update and manage university academic policies.
        </p>


        <?php if ($message !== ""): ?>

            <div class="message">
                <?php echo htmlspecialchars($message); ?>
            </div>

        <?php endif; ?>


        <!-- ADD / EDIT FORM -->

        <div class="policy-form">

            <h2>
                <?php echo $editPolicy ? "Edit Academic Policy" : "Add New Academic Policy"; ?>
            </h2>

            <form method="POST">

                <?php if ($editPolicy): ?>

                    <input type="hidden" name="id"
                           value="<?php echo (int)$editPolicy["id"]; ?>">

                <?php endif; ?>


                <label>Policy Title</label>

                <select name="title" required>

                    <option value="">-- Select Academic Policy --</option>

                    <?php foreach ($policyTitles as $title): ?>

                        <option
                            value="<?php echo htmlspecialchars($title); ?>"
                            <?php
                            if (($editPolicy["title"] ?? "") === $title) {
                                echo "selected";
                            }
                            ?>
                        >
                            <?php echo htmlspecialchars($title); ?>
                        </option>

                    <?php endforeach; ?>

                </select>


                <label>Short Description</label>

                <textarea
                    name="description"
                    required
                    placeholder="Enter short description"
                ><?php echo htmlspecialchars($editPolicy["description"] ?? ""); ?></textarea>


                <label>Full Policy Details</label>

                <textarea
                    name="content"
                    rows="7"
                    required
                    placeholder="Write complete policy details here..."
                ><?php echo htmlspecialchars($editPolicy["content"] ?? ""); ?></textarea>


                <?php if ($editPolicy): ?>

                    <button type="submit"
                            name="update_policy"
                            class="submit-btn">
                        Update Policy
                    </button>

                    <a href="academic_policy_management.php"
                       class="cancel-btn">
                        Cancel
                    </a>

                <?php else: ?>

                    <button type="submit"
                            name="add_policy"
                            class="submit-btn">
                        Add Policy
                    </button>

                <?php endif; ?>

            </form>

        </div>


        <!-- EXISTING POLICIES -->

        <h2 class="section-title">
            Existing Academic Policies
        </h2>


        <div class="policy-list">

            <?php if ($policyResult && mysqli_num_rows($policyResult) > 0): ?>

                <?php while ($policy = mysqli_fetch_assoc($policyResult)): ?>

                    <div class="policy-card">

                        <h3>
                            <?php echo htmlspecialchars($policy["title"]); ?>
                        </h3>

                        <p>
                            <?php echo nl2br(htmlspecialchars($policy["description"])); ?>
                        </p>

                        <p>
                            <?php echo nl2br(htmlspecialchars($policy["content"])); ?>
                        </p>

                        <div class="policy-actions">

                            <a href="?edit=<?php echo (int)$policy["id"]; ?>"
                               class="edit-btn">
                                Edit
                            </a>

                            <form method="POST"
                                  onsubmit="return confirm('Are you sure you want to delete this policy?');">

                                <input type="hidden" name="id"
                                       value="<?php echo (int)$policy["id"]; ?>">

                                <button type="submit"
                                        name="delete_policy"
                                        class="delete-btn">
                                    Delete
                                </button>

                            </form>

                        </div>

                    </div>

                <?php endwhile; ?>

            <?php else: ?>

                <p class="empty-message">
                    No academic policies added yet.
                </p>

            <?php endif; ?>

        </div>


        <a href="admin_dashboard.php" class="back-link">
            ← Back to Admin Dashboard
        </a>

    </div>

</div>

</body>
</html>