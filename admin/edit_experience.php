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

// Get experience entry
$stmt = $pdo->prepare(
        "SELECT * FROM experiences WHERE id = :id"
);
$stmt->execute([':id' => $id]);

$experience = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$experience) {
    header("Location: cv.php");
    exit;
}

// Load dropdown data
$employers = $pdo->query(
        "SELECT id, name FROM employers ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$activities = $pdo->query(
        "SELECT id, title FROM activities ORDER BY title ASC"
)->fetchAll(PDO::FETCH_ASSOC);

$locations = $pdo->query(
        "SELECT id, name FROM locations ORDER BY name ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Update experience entry
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $employerId = filter_input(INPUT_POST, 'employer_id', FILTER_VALIDATE_INT);
    $activityId = filter_input(INPUT_POST, 'activity_id', FILTER_VALIDATE_INT);
    $locationId = filter_input(INPUT_POST, 'location_id', FILTER_VALIDATE_INT);

    $startMonth = trim($_POST['start_date'] ?? '');
    $endMonth = trim($_POST['end_date'] ?? '');

    $sortOrder = (int) ($_POST['sort_order'] ?? 0);

    if (!$employerId || !$activityId || !$locationId) {

        $error = "Bitte wählen Sie Unternehmen, Tätigkeit und Ort aus.";

    } elseif (
            ($startMonth !== '' && !preg_match('/^\d{4}-\d{2}$/', $startMonth)) ||
            ($endMonth !== '' && !preg_match('/^\d{4}-\d{2}$/', $endMonth))
    ) {

        $error = "Bitte geben Sie gültige Datumsangaben ein.";

    } else {

        // Convert YYYY-MM to YYYY-MM-01
        $startDate = $startMonth !== ''
                ? $startMonth . '-01'
                : null;

        $endDate = $endMonth !== ''
                ? $endMonth . '-01'
                : null;

        // Get selected reference data
        $stmt = $pdo->prepare(
                "SELECT name FROM employers WHERE id = :id"
        );
        $stmt->execute([':id' => $employerId]);
        $company = $stmt->fetchColumn();

        $stmt = $pdo->prepare(
                "SELECT title, description FROM activities WHERE id = :id"
        );
        $stmt->execute([':id' => $activityId]);
        $activity = $stmt->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare(
                "SELECT name FROM locations WHERE id = :id"
        );
        $stmt->execute([':id' => $locationId]);
        $location = $stmt->fetchColumn();

        if (!$company || !$activity || !$location) {

            $error = "Die ausgewählten Daten wurden nicht gefunden.";

        } else {

            $sql = "UPDATE experiences SET
                        company = :company,
                        position = :position,
                        location = :location,
                        description = :description,
                        employer_id = :employer_id,
                        activity_id = :activity_id,
                        location_id = :location_id,
                        start_date = :start_date,
                        end_date = :end_date,
                        sort_order = :sort_order
                    WHERE id = :id";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                    ':company' => $company,
                    ':position' => $activity['title'],
                    ':location' => $location,
                    ':description' => $activity['description'],
                    ':employer_id' => $employerId,
                    ':activity_id' => $activityId,
                    ':location_id' => $locationId,
                    ':start_date' => $startDate,
                    ':end_date' => $endDate,
                    ':sort_order' => $sortOrder,
                    ':id' => $id
            ]);

            header("Location: cv.php");
            exit;
        }
    }

    // Keep submitted values if validation fails
    $experience = array_merge($experience, $_POST);
}

// Convert stored dates to YYYY-MM for month inputs
$startValue = !empty($experience['start_date'])
        ? date('Y-m', strtotime($experience['start_date']))
        : '';

$endValue = !empty($experience['end_date'])
        ? date('Y-m', strtotime($experience['end_date']))
        : '';

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Berufserfahrung bearbeiten</title>
</head>
<body>

<h1>Berufserfahrung bearbeiten</h1>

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
        <label>Unternehmen *</label><br>

        <select name="employer_id" required>
            <option value="">Bitte auswählen</option>

            <?php foreach ($employers as $employer): ?>
                <option
                        value="<?= $employer['id'] ?>"
                        <?= (string)($experience['employer_id'] ?? '') === (string)$employer['id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($employer['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <br>

    <div>
        <label>Tätigkeit *</label><br>

        <select name="activity_id" required>
            <option value="">Bitte auswählen</option>

            <?php foreach ($activities as $activity): ?>
                <option
                        value="<?= $activity['id'] ?>"
                        <?= (string)($experience['activity_id'] ?? '') === (string)$activity['id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($activity['title']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <br>

    <div>
        <label>Ort *</label><br>

        <select name="location_id" required>
            <option value="">Bitte auswählen</option>

            <?php foreach ($locations as $locationOption): ?>
                <option
                        value="<?= $locationOption['id'] ?>"
                        <?= (string)($experience['location_id'] ?? '') === (string)$locationOption['id'] ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($locationOption['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <br>

    <div>
        <label>Beginn (Monat/Jahr)</label><br>
        <input
                type="month"
                name="start_date"
                value="<?= htmlspecialchars($_POST['start_date'] ?? $startValue) ?>"
        >
    </div>

    <br>

    <div>
        <label>Ende (Monat/Jahr)</label><br>
        <input
                type="month"
                name="end_date"
                value="<?= htmlspecialchars($_POST['end_date'] ?? $endValue) ?>"
        >
    </div>

    <br>

    <div>
        <label>Sortierung</label><br>
        <input
                type="number"
                name="sort_order"
                min="0"
                value="<?= htmlspecialchars((string)($experience['sort_order'] ?? 0)) ?>"
        >
    </div>

    <br>

    <button type="submit">Änderungen speichern</button>

</form>

</body>
</html>
