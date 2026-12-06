<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";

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

// Update education entry
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $institution = trim($_POST['institution'] ?? '');
    $degree = trim($_POST['degree'] ?? '');
    $fieldOfStudy = trim($_POST['field_of_study'] ?? '');
    $startDate = $_POST['start_date'] ?: null;
    $endDate = $_POST['end_date'] ?: null;
    $description = trim($_POST['description'] ?? '');
    $sortOrder = (int) ($_POST['sort_order'] ?? 0);

    if ($institution === '') {

        $error = "Bitte geben Sie die Institution ein.";

    } elseif ($startDate && !DateTime::createFromFormat('Y-m-d', $startDate)) {

        $error = "Ungültiges Startdatum.";

    } elseif ($endDate && !DateTime::createFromFormat('Y-m-d', $endDate)) {

        $error = "Ungültiges Enddatum.";

    } elseif ($startDate && $endDate && $endDate < $startDate) {

        $error = "Das Enddatum darf nicht vor dem Startdatum liegen.";

    } else {

        $sql = "UPDATE education SET
                    institution = :institution,
                    degree = :degree,
                    field_of_study = :field_of_study,
                    start_date = :start_date,
                    end_date = :end_date,
                    description = :description,
                    sort_order = :sort_order
                WHERE id = :id";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ':institution' => $institution,
            ':degree' => $degree ?: null,
            ':field_of_study' => $fieldOfStudy ?: null,
            ':start_date' => $startDate,
            ':end_date' => $endDate,
            ':description' => $description ?: null,
            ':sort_order' => $sortOrder,
            ':id' => $id
        ]);

        header("Location: cv.php");
        exit;
    }

    // Keep submitted values in the form if validation fails
    $education = array_merge($education, $_POST);
}

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ausbildung bearbeiten</title>
</head>
<body>

<h1>Ausbildung bearbeiten</h1>

<p>
    <a href="cv.php">Zurück zum Lebenslauf</a>
</p>

<?php if ($error): ?>
    <p style="color: red;">
        <?= htmlspecialchars($error) ?>
    </p>
<?php endif; ?>

<form method="POST">

    <div>
        <label>Institution *</label><br>
        <input
            type="text"
            name="institution"
            required
            value="<?= htmlspecialchars($education['institution'] ?? '') ?>"
        >
    </div>

    <br>

    <div>
        <label>Abschluss</label><br>
        <input
            type="text"
            name="degree"
            value="<?= htmlspecialchars($education['degree'] ?? '') ?>"
        >
    </div>

    <br>

    <div>
        <label>Fachrichtung</label><br>
        <input
            type="text"
            name="field_of_study"
            value="<?= htmlspecialchars($education['field_of_study'] ?? '') ?>"
        >
    </div>

    <br>

    <div>
        <label>Startdatum</label><br>
        <input
            type="date"
            name="start_date"
            value="<?= htmlspecialchars($education['start_date'] ?? '') ?>"
        >
    </div>

    <br>

    <div>
        <label>Enddatum</label><br>
        <input
            type="date"
            name="end_date"
            value="<?= htmlspecialchars($education['end_date'] ?? '') ?>"
        >
    </div>

    <br>

    <div>
        <label>Beschreibung</label><br>
        <textarea name="description" rows="5"><?= htmlspecialchars($education['description'] ?? '') ?></textarea>
    </div>

    <br>

    <div>
        <label>Sortierung</label><br>
        <input
            type="number"
            name="sort_order"
            min="0"
            value="<?= htmlspecialchars((string)($education['sort_order'] ?? 0)) ?>"
        >
    </div>

    <br>

    <button type="submit">Änderungen speichern</button>

</form>

</body>
</html>
