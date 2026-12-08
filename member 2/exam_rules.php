
<?php
require_once "auth.php";
require_once "db.php";

$pageKey = "exam_rules";
$pageTitle = "Exam Rules & Regulations";

$stmt = $conn->prepare(
    "SELECT title, description FROM exam_information
     WHERE page_key = ? ORDER BY id ASC"
);
$stmt->bind_param("s", $pageKey);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>

    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f7fb;
            color: #263247;
        }
        .container {
            max-width: 900px;
            margin: 45px auto;
            padding: 30px;
        }
        .header {
            background: #1e3a5f;
            color: white;
            padding: 30px;
            border-radius: 12px;
        }
        .card {
            background: white;
            padding: 25px;
            margin-top: 18px;
            border-radius: 10px;
            border: 1px solid #e3e9f1;
            line-height: 1.7;
        }
        .card h2 { color: #1e3a5f; }
        .back {
            display: inline-block;
            margin-top: 25px;
            padding: 12px 20px;
            background: #2563eb;
            color: white;
            text-decoration: none;
            border-radius: 7px;
        }
    </style>
</head>
<body>

<div class="container">

    <div class="header">
        <h1><?= htmlspecialchars($pageTitle) ?></h1>
        <p>Important guidelines students should follow during examinations.</p>
    </div>

    <?php if ($result->num_rows > 0): ?>

        <?php while ($row = $result->fetch_assoc()): ?>
            <div class="card">
                <h2><?= htmlspecialchars($row["title"]) ?></h2>
                <p><?= nl2br(htmlspecialchars($row["description"])) ?></p>
            </div>
        <?php endwhile; ?>

    <?php else: ?>
        <div class="card">
            <p>No examination information available yet.</p>
        </div>
    <?php endif; ?>

    <a href="academics.php" class="back">← Back to Academics</a>

</div>

</body>
</html>

<?php $stmt->close(); ?>