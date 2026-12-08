<?php
require_once "admin_auth.php";
require_once "db.php";

$message = "";
$editData = null;

// Delete information
if (isset($_POST["delete_id"])) {
    $id = (int) $_POST["delete_id"];

    $stmt = $conn->prepare("DELETE FROM exam_information WHERE id = ?");
    $stmt->bind_param("i", $id);

    if ($stmt->execute()) {
        $message = "Information deleted successfully.";
    } else {
        $message = "Unable to delete information.";
    }

    $stmt->close();
}

// Add or Update information
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_information"])) {

    $id = (int) ($_POST["id"] ?? 0);
    $title = trim($_POST["title"] ?? "");
    $description = trim($_POST["description"] ?? "");
    $pageKey = $_POST["page_key"] ?? "";

    $allowedPages = [
        "exam_types",
        "exam_rules",
        "exam_registration",
        "admit_card"
    ];

    if ($title === "" || $description === "" ||
        !in_array($pageKey, $allowedPages, true)) {

        $message = "Please fill in all fields correctly.";

    } elseif ($id > 0) {

        $stmt = $conn->prepare(
            "UPDATE exam_information
             SET title = ?, description = ?, page_key = ?
             WHERE id = ?"
        );

        $stmt->bind_param("sssi", $title, $description, $pageKey, $id);

        if ($stmt->execute()) {
            $message = "Information updated successfully.";
        } else {
            $message = "Unable to update information.";
        }

        $stmt->close();

    } else {

        $stmt = $conn->prepare(
            "INSERT INTO exam_information (title, description, page_key)
             VALUES (?, ?, ?)"
        );

        $stmt->bind_param("sss", $title, $description, $pageKey);

        if ($stmt->execute()) {
            $message = "Information added successfully.";
        } else {
            $message = "Unable to add information.";
        }

        $stmt->close();
    }
}

// Load information for editing
if (isset($_GET["edit"])) {
    $id = (int) $_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM exam_information WHERE id = ?"
    );

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $result = $stmt->get_result();
    $editData = $result->fetch_assoc();

    $stmt->close();
}

// Load all information
$result = $conn->query(
    "SELECT * FROM exam_information ORDER BY page_key, id DESC"
);

function e($value) {
    return htmlspecialchars($value ?? "", ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Exam Information Management</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            padding: 30px;
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #263247;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        h1 {
            color: #1e3a5f;
        }

        .form-box, .table-box {
            background: white;
            padding: 25px;
            margin-top: 22px;
            border-radius: 12px;
            border: 1px solid #e3e9f1;
        }

        label {
            display: block;
            margin-top: 15px;
            margin-bottom: 7px;
            font-weight: bold;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccd5e1;
            border-radius: 7px;
            font-size: 15px;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        button, .back-btn {
            display: inline-block;
            margin-top: 18px;
            padding: 11px 18px;
            border: none;
            border-radius: 7px;
            background: #2563eb;
            color: white;
            cursor: pointer;
            text-decoration: none;
            font-size: 14px;
        }

        button:hover, .back-btn:hover {
            background: #1d4ed8;
        }

        .edit-btn {
            background: #0d9488;
        }

        .delete-btn {
            background: #dc2626;
        }

        .message {
            background: #e0f2fe;
            color: #075985;
            padding: 12px;
            border-radius: 7px;
            margin-top: 15px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            min-width: 650px;
        }

        th, td {
            padding: 13px;
            border-bottom: 1px solid #e5e7eb;
            text-align: left;
            vertical-align: top;
        }

        th {
            background: #edf2f8;
        }

        .actions {
            white-space: nowrap;
        }

        .actions a {
            display: inline-block;
            padding: 7px 10px;
            color: white;
            background: #0d9488;
            text-decoration: none;
            border-radius: 5px;
        }

        .actions button {
            margin: 0;
            padding: 7px 10px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Examination Information Management</h1>
    <p>Manage examination information for students.</p>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <div class="form-box">

        <h2>
            <?= $editData ? "Edit Information" : "Add New Information" ?>
        </h2>

        <form method="POST">

            <input type="hidden" name="id"
                value="<?= e($editData["id"] ?? "") ?>">

            <label>Page Category</label>

            <select name="page_key" required>
                <option value="">Select a page</option>

                <option value="exam_types"
                    <?= (($editData["page_key"] ?? "") === "exam_types") ? "selected" : "" ?>>
                    Exam Types
                </option>

                <option value="exam_rules"
                    <?= (($editData["page_key"] ?? "") === "exam_rules") ? "selected" : "" ?>>
                    Exam Rules & Regulations
                </option>

                <option value="exam_registration"
                    <?= (($editData["page_key"] ?? "") === "exam_registration") ? "selected" : "" ?>>
                    Exam Registration
                </option>

                <option value="admit_card"
                    <?= (($editData["page_key"] ?? "") === "admit_card") ? "selected" : "" ?>>
                    Admit Card Information
                </option>
            </select>

            <label>Information Title</label>

            <input type="text" name="title"
                placeholder="Enter information title"
                value="<?= e($editData["title"] ?? "") ?>"
                required>

            <label>Description</label>

            <textarea name="description"
                placeholder="Write information here..."
                required><?= e($editData["description"] ?? "") ?></textarea>

            <button type="submit" name="save_information">
                <?= $editData ? "Update Information" : "Add Information" ?>
            </button>

            <?php if ($editData): ?>
                <a href="exam_information_management.php"
                   class="back-btn">Cancel Edit</a>
            <?php endif; ?>

        </form>

    </div>

    <div class="table-box">

        <h2>Existing Examination Information</h2>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Page</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result && $result->num_rows > 0): ?>

                    <?php while ($row = $result->fetch_assoc()): ?>

                        <tr>
                            <td><?= e($row["id"]) ?></td>
                            <td><?= e($row["page_key"]) ?></td>
                            <td><?= e($row["title"]) ?></td>
                            <td><?= e($row["description"]) ?></td>

                            <td class="actions">

                                <a href="exam_information_management.php?edit=<?= e($row["id"]) ?>">
                                    Edit
                                </a>

                                <form method="POST"
                                    onsubmit="return confirm('Are you sure you want to delete this information?');"
                                    style="display:inline;">

                                    <input type="hidden"
                                        name="delete_id"
                                        value="<?= e($row["id"]) ?>">

                                    <button type="submit" class="delete-btn">
                                        Delete
                                    </button>

                                </form>

                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5">No information available yet.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

    <a href="admin_dashboard.php" class="back-btn">
        ← Back to Admin Dashboard
    </a>

</div>

</body>
</html>