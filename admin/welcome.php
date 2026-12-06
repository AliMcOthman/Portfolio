<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";
$success = "";

// Get personal information
$stmt = $pdo->prepare("SELECT * FROM personal_info LIMIT 1");
$stmt->execute();

$personalInfo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$personalInfo) {
    die("Keine persönlichen Informationen gefunden.");
}

// Update welcome text
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $about = trim($_POST['about'] ?? '');

    if ($about === '') {
        $error = "Der Willkommenstext darf nicht leer sein.";
    } else {

        $sql = "UPDATE personal_info
                SET about = :about
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':about' => $about,
            ':id' => $personalInfo['id']
        ]);

        // Post/Redirect/Get: prevents duplicate submission on refresh
        header("Location: welcome.php?success=1");
        exit;
    }
}

if (isset($_GET['success'])) {
    $success = "Willkommenstext wurde erfolgreich aktualisiert.";
}

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Willkommenstext bearbeiten</title>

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
            max-width: 700px;
            margin: 50px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        h1 {
            color: #333;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin-bottom: 10px;
            font-weight: bold;
        }

        textarea {
            width: 100%;
            min-height: 180px;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-family: Arial, sans-serif;
            font-size: 15px;
            resize: vertical;
        }

        button {
            margin-top: 20px;
            padding: 12px 25px;
            background: #2563eb;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 15px;
        }

        button:hover {
            background: #1d4ed8;
        }

        .message {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .success {
            background: #dcfce7;
            color: #166534;
        }

        .error {
            background: #fee2e2;
            color: #b91c1c;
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

    <h1>Willkommenstext bearbeiten</h1>

    <?php if ($success): ?>
        <p class="message success">
            <?= htmlspecialchars($success) ?>
        </p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="message error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST">

        <label for="about">Willkommenstext</label>

        <textarea
            id="about"
            name="about"
            required
        ><?= htmlspecialchars($personalInfo['about'] ?? '') ?></textarea>

        <button type="submit">
            Änderungen speichern
        </button>

    </form>

    <a href="dashboard.php" class="back">
        ← Zurück zum Dashboard
    </a>

</div>

</body>
</html>
