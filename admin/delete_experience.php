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

// Get experience entry with related data
$sql = "SELECT
            e.id,
            e.start_date,
            e.end_date,
            em.name AS company,
            a.title AS position,
            l.name AS location
        FROM experiences e
        LEFT JOIN employers em ON e.employer_id = em.id
        LEFT JOIN activities a ON e.activity_id = a.id
        LEFT JOIN locations l ON e.location_id = l.id
        WHERE e.id = :id";

$stmt = $pdo->prepare($sql);
$stmt->execute([':id' => $id]);

$experience = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$experience) {
    header("Location: cv.php");
    exit;
}

// Delete experience entry only
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $stmt = $pdo->prepare(
            "DELETE FROM experiences WHERE id = :id"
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
    <title>Berufserfahrung löschen</title>
</head>
<body>

<h1>Berufserfahrung löschen</h1>

<p>Möchten Sie diesen Eintrag wirklich löschen?</p>

<p>
    <strong>Unternehmen:</strong>
    <?= htmlspecialchars($experience['company'] ?? '') ?>
</p>

<p>
    <strong>Tätigkeit:</strong>
    <?= htmlspecialchars($experience['position'] ?? '') ?>
</p>

<p>
    <strong>Ort:</strong>
    <?= htmlspecialchars($experience['location'] ?? '') ?>
</p>

<p>
    <strong>Beginn:</strong>
    <?= !empty($experience['start_date'])
            ? date('m/Y', strtotime($experience['start_date']))
            : '-' ?>
</p>

<p>
    <strong>Ende:</strong>
    <?= !empty($experience['end_date'])
            ? date('m/Y', strtotime($experience['end_date']))
            : '-' ?>
</p>

<form method="POST">

    <button type="submit">
        Ja, löschen
    </button>

    <a href="cv.php">Abbrechen</a>

</form>

</body>
</html>
