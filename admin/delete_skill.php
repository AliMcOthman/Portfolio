<?php


session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Get skill ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header("Location: skills.php");
    exit;
}

// Get skill information
$stmt = $pdo->prepare("SELECT * FROM skills WHERE id = :id");
$stmt->execute([
    ':id' => $id
]);

$skill = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$skill) {
    header("Location: skills.php");
    exit;
}

// Delete skill after confirmation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $stmt = $pdo->prepare(
        "DELETE FROM skills WHERE id = :id"
    );

    $stmt->execute([
        ':id' => $id
    ]);

    header("Location: skills.php?success=deleted");
    exit;
}

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Skill löschen</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f6f9;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 550px;
            margin: 80px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
        }

        h1 {
            color: #b91c1c;
        }

        p {
            color: #444;
            line-height: 1.6;
        }

        .buttons {
            margin-top: 25px;
            display: flex;
            justify-content: center;
            gap: 12px;
        }

        button, .cancel {
            padding: 12px 22px;
            border: none;
            border-radius: 5px;
            font-size: 15px;
            cursor: pointer;
            text-decoration: none;
        }

        button {
            background: #dc2626;
            color: white;
        }

        button:hover {
            background: #b91c1c;
        }

        .cancel {
            background: #e5e7eb;
            color: #333;
        }

        .cancel:hover {
            background: #d1d5db;
        }
    </style>

</head>

<body>

<div class="container">

    <h1>Skill löschen?</h1>

    <p>Möchtest du diesen Skill wirklich löschen?</p>

    <h3>
        <?= htmlspecialchars($skill['name']) ?>
    </h3>

    <p>
        Category: <?= htmlspecialchars($skill['category'] ?? '') ?>
    </p>

    <p>
        Diese Aktion kann nicht rückgängig gemacht werden.
    </p>

    <div class="buttons">

        <form method="POST">
            <button type="submit">
                Ja, löschen
            </button>
        </form>

        <a href="skills.php" class="cancel">
            Abbrechen
        </a>

    </div>

</div>

</body>
</html>
