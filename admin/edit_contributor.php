<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";

// Get contributor ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: contributors.php");
    exit;
}

// Load contributor
$stmt = $pdo->prepare("
    SELECT *
    FROM contributors
    WHERE id = :id
");

$stmt->execute([':id' => $id]);

$contributor = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$contributor) {
    header("Location: contributors.php");
    exit;
}

// Update contributor
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $role = trim($_POST['role'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $website = trim($_POST['website'] ?? '');

    if ($name === '') {
        $error = "Bitte geben Sie den Namen ein.";
    } elseif (
        $website !== '' &&
        !isValidHttpUrl($website)
    ) {
        $error = "Bitte geben Sie eine gültige Webseite ein.";
    } else {

        $stmt = $pdo->prepare("
            UPDATE contributors
            SET
                name = :name,
                role = :role,
                description = :description,
                website = :website
            WHERE id = :id
        ");

        $stmt->execute([
            ':name' => $name,
            ':role' => $role !== '' ? $role : null,
            ':description' => $description !== '' ? $description : null,
            ':website' => $website !== '' ? $website : null,
            ':id' => $id
        ]);

        header("Location: contributors.php?success=updated");
        exit;
    }

    // Keep entered values if validation fails
    $contributor['name'] = $name;
    $contributor['role'] = $role;
    $contributor['description'] = $description;
    $contributor['website'] = $website;
}

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Mitarbeiter bearbeiten</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f4f4f4;
            margin: 0;
            padding: 30px;
        }

        .container {
            max-width: 700px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
        }

        h1 {
            margin-top: 0;
        }

        label {
            display: block;
            margin-top: 18px;
            margin-bottom: 6px;
            font-weight: bold;
        }

        input,
        textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #ccc;
            border-radius: 5px;
            box-sizing: border-box;
            font-size: 15px;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        button {
            margin-top: 22px;
            padding: 12px 20px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .back {
            display: inline-block;
            margin-left: 10px;
            color: #333;
            text-decoration: none;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Mitarbeiter bearbeiten</h1>

    <?php if ($error !== ''): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label for="name">Name *</label>
        <input
            type="text"
            id="name"
            name="name"
            value="<?= htmlspecialchars($contributor['name']) ?>"
            required
        >

        <label for="role">Rolle / Tätigkeit</label>
        <input
            type="text"
            id="role"
            name="role"
            value="<?= htmlspecialchars($contributor['role'] ?? '') ?>"
        >

        <label for="description">Beschreibung</label>
        <textarea
            id="description"
            name="description"
        ><?= htmlspecialchars($contributor['description'] ?? '') ?></textarea>

        <label for="website">Webseite</label>
        <input
            type="url"
            id="website"
            name="website"
            value="<?= htmlspecialchars($contributor['website'] ?? '') ?>"
            placeholder="https://example.com"
        >

        <button type="submit">Änderungen speichern</button>

        <a href="contributors.php" class="back">
            Zurück
        </a>

    </form>

</div>

</body>
</html>
