<?php
require_once "auth.php";
require_once "db.php";

$id = isset($_GET["id"]) ? (int)$_GET["id"] : 0;

$stmt = mysqli_prepare(
    $conn,
    "SELECT title, description, content
     FROM academic_policies
     WHERE id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$policy = mysqli_fetch_assoc($result);

if (!$policy) {
    die("Academic Policy Not Found!");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?php echo htmlspecialchars($policy["title"]); ?> | UMS</title>

    <link rel="stylesheet" href="style.css">

    <style>
        .policy-details-container {
            max-width: 850px;
            margin: 60px auto;
            padding: 35px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.08);
        }

        .policy-details-container h1 {
            color: #1e3a8a;
            margin: 15px 0;
        }

        .policy-description {
            color: #64748b;
            line-height: 1.7;
        }

        .policy-content {
            margin-top: 25px;
            line-height: 1.9;
            color: #334155;
        }

        .back-link {
            display: inline-block;
            margin-top: 30px;
            color: #2563eb;
            text-decoration: none;
            font-weight: bold;
        }
    </style>
</head>

<body>

    <div class="policy-details-container">

        <span>UNIVERSITY REGULATIONS</span>

        <h1>
            <?php echo htmlspecialchars($policy["title"]); ?>
        </h1>

        <p class="policy-description">
            <?php echo htmlspecialchars($policy["description"]); ?>
        </p>

        <hr>

        <div class="policy-content">
            <?php
            $content = $policy["content"];

            $allowedTags = '<h3><h4><p><br><strong><b><em><i><ul><ol><li><table><thead><tbody><tr><th><td>';

            $content = strip_tags($content, $allowedTags);

            // If HTML tags exist, preserve paragraphs and tables
            if (strip_tags($content) !== $content) {

                echo $content;

            } else {

                // For plain text, remove excessive blank lines
                $content = preg_replace("/\r\n|\r/", "\n", $content);
                $content = preg_replace("/\n{2,}/", "\n", $content);

                echo nl2br(htmlspecialchars($content));
            }
            ?>
        </div>

        <a href="academics.php#ap-policy" class="back-link">
            ← Back to Academic Management
        </a>

    </div>

</body>
</html>