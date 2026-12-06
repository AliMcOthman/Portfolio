<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: cv.php");
    exit;
}

// Get education entry
$stmt = $pdo->prepare(
    "SELECT * FROM education WHERE id = :id"
);
$stmt->execute([':id' => $id]);

$education = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$education) {
    header("Location: cv.php");
    exit;
}

// Delete education entry
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $pdo->prepare(
        "DELETE FROM education WHERE id = :id"
    );

    $stmt->execute([':id' => $id]);

    header("Location: cv.php");
    exit;
}

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ausbildung löschen</title>
</head>
<body>

<h1>Ausbildung löschen</h1>

<p>Möchten Sie diesen Eintrag wirklich löschen?</p>

<p>
    <strong>Institution:</strong>
    <?= htmlspecialchars($education['institution']) ?>
</p>

<p>
    <strong>Abschluss:</strong>
    <?= htmlspecialchars($education['degree'] ?? '') ?>
</p>

<form method="POST">

    <button type="submit">
        Ja, löschen
    </button>

    <a href="cv.php">Abbrechen</a>

</form>

</body>
</html>
