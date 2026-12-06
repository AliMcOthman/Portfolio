<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";

// Skill-ID aus der URL lesen
$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die("Ungültige Skill-ID.");
}

// Skill aus der Datenbank laden
$sql = "SELECT * FROM skills WHERE id = :id";
$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);

$skill = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$skill) {
    die("Skill wurde nicht gefunden.");
}

// Skill aktualisieren
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $category = trim($_POST['category'] ?? '');
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $level = trim($_POST['level'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    if ($category === '' || $name === '' || $level === '') {

        $error = "Bitte alle Pflichtfelder ausfüllen.";

    } elseif ($sortOrder < 0) {

        $error = "Die Sortierung darf nicht negativ sein.";

    } else {

        $sql = "UPDATE skills SET
                    category = :category,
                    name = :name,
                    description = :description,
                    level = :level,
                    sort_order = :sort_order
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
                ':category' => $category,
                ':name' => $name,
                ':description' => $description,
                ':level' => $level,
                ':sort_order' => $sortOrder,
                ':id' => $id
        ]);

        header("Location: skills.php?success=updated");
        exit;
    }

    // Eingaben nach einem Fehler im Formular behalten
    $skill['category'] = $category;
    $skill['name'] = $name;
    $skill['description'] = $description;
    $skill['level'] = $level;
    $skill['sort_order'] = $sortOrder;
}

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Skill bearbeiten</title>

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
            max-width: 650px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        h1 {
            color: #333;
        }

        label {
            display: block;
            margin-top: 20px;
            font-weight: bold;
        }

        input,
        textarea {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-family: Arial, sans-serif;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
        }

        button {
            margin-top: 25px;
            padding: 12px 25px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        button:hover {
            background: #1d4ed8;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 5px;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #2563eb;
            text-decoration: none;
        }
    </style>

</head>

<body>

<div class="container">

    <h1>Skill bearbeiten</h1>

    <?php if ($error): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label for="category">Kategorie</label>

        <input
                type="text"
                id="category"
                name="category"
                required
                value="<?= htmlspecialchars($skill['category'] ?? '') ?>"
        >

        <label for="name">Skill Name</label>

        <input
                type="text"
                id="name"
                name="name"
                required
                value="<?= htmlspecialchars($skill['name']) ?>"
        >

        <label for="description">Beschreibung</label>

        <textarea
                id="description"
                name="description"
        ><?= htmlspecialchars($skill['description'] ?? '') ?></textarea>

        <label for="level">Selbsteinschätzung (Level)</label>

        <input
                type="text"
                id="level"
                name="level"
                required
                value="<?= htmlspecialchars($skill['level'] ?? '') ?>"
        >

        <label for="sort_order">Sortierung</label>

        <input
                type="number"
                id="sort_order"
                name="sort_order"
                min="0"
                required
                value="<?= htmlspecialchars((string)($skill['sort_order'] ?? 0)) ?>"
        >

        <button type="submit">
            Änderungen speichern
        </button>

    </form>

    <a href="skills.php" class="back">
        ← Zurück zu Skills
    </a>

</div>

</body>
</html>
