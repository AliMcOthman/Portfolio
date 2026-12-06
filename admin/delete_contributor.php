<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Get contributor ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: contributors.php");
    exit;
}

// Check if contributor exists
$stmt = $pdo->prepare("
    SELECT id, name
    FROM contributors
    WHERE id = :id
");

$stmt->execute([':id' => $id]);

$contributor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$contributor) {
    header("Location: contributors.php");
    exit;
}

// Delete contributor only after POST confirmation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        $pdo->beginTransaction();

        // Remove project assignments first
        $stmt = $pdo->prepare("
            DELETE FROM project_contributors
            WHERE contributor_id = :contributor_id
        ");

        $stmt->execute([':contributor_id' => $id]);

        // Delete contributor
        $stmt = $pdo->prepare("
            DELETE FROM contributors
            WHERE id = :id
        ");

        $stmt->execute([':id' => $id]);

        $pdo->commit();

        header("Location: contributors.php?success=deleted");
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = "Der Mitwirkende konnte nicht gelöscht werden.";
    }
}

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mitwirkenden löschen</title>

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
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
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
            align-items: center;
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

        .error {
            color: #b91c1c;
            margin-top: 15px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Mitwirkenden löschen</h1>

    <p>
        Möchtest du den Mitwirkenden
        <strong><?= htmlspecialchars($contributor['name']) ?></strong>
        wirklich löschen?
    </p>

    <?php if (!empty($error)): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form method="POST">

        <div class="buttons">

            <button type="submit">
                Ja, löschen
            </button>

            <a href="contributors.php" class="cancel">
                Abbrechen
            </a>

        </div>

    </form>

</div>

</body>
</html>
