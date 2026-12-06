<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";

// Unternehmen laden
$stmt = $pdo->prepare("
    SELECT id, name
    FROM employers
    ORDER BY name ASC
");
$stmt->execute();
$employers = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Tätigkeiten laden
$stmt = $pdo->prepare("
    SELECT id, title
    FROM activities
    ORDER BY title ASC
");
$stmt->execute();
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Orte laden
$stmt = $pdo->prepare("
    SELECT id, name
    FROM locations
    ORDER BY name ASC
");
$stmt->execute();
$locations = $stmt->fetchAll(PDO::FETCH_ASSOC);


if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $employerId = (int)($_POST['employer_id'] ?? 0);
    $activityId = (int)($_POST['activity_id'] ?? 0);
    $locationId = (int)($_POST['location_id'] ?? 0);

    $startMonth = trim($_POST['start_date'] ?? '');
    $endMonth = trim($_POST['end_date'] ?? '');

    $sortOrder = (int)($_POST['sort_order'] ?? 0);

    // Monat in DATE umwandeln
    $startDate = $startMonth !== ''
            ? $startMonth . '-01'
            : null;

    $endDate = $endMonth !== ''
            ? $endMonth . '-01'
            : null;

    // Prüfen, ob alle IDs existieren
    $employerIds = array_column($employers, 'id');
    $activityIds = array_column($activities, 'id');
    $locationIds = array_column($locations, 'id');

    if (
            !in_array($employerId, $employerIds) ||
            !in_array($activityId, $activityIds) ||
            !in_array($locationId, $locationIds)
    ) {
        $error = "Bitte Unternehmen, Tätigkeit und Ort auswählen.";

    } elseif ($startMonth === '') {
        $error = "Bitte geben Sie den Beginn an.";

    } elseif (
            !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $startMonth) ||
            ($endMonth !== '' &&
                    !preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $endMonth))
    ) {
        $error = "Bitte geben Sie gültige Monate an.";

    } elseif (
            $endMonth !== '' &&
            $endMonth < $startMonth
    ) {
        $error = "Das Enddatum darf nicht vor dem Beginn liegen.";

    } elseif ($sortOrder < 0) {
        $error = "Die Sortierung darf nicht negativ sein.";

    } else {

        $sql = "INSERT INTO experiences (
                    employer_id,
                    activity_id,
                    location_id,
                    start_date,
                    end_date,
                    sort_order
                ) VALUES (
                    :employer_id,
                    :activity_id,
                    :location_id,
                    :start_date,
                    :end_date,
                    :sort_order
                )";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
                ':employer_id' => $employerId,
                ':activity_id' => $activityId,
                ':location_id' => $locationId,
                ':start_date' => $startDate,
                ':end_date' => $endDate,
                ':sort_order' => $sortOrder
        ]);

        header("Location: cv.php");
        exit;
    }
}

function e($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Berufserfahrung hinzufügen | Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Inter', sans-serif;
            background: #080e1a;
            color: #e5e7eb;
            min-height: 100vh;
            padding: 40px 20px;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .container {
            width: 100%;
            max-width: 850px;
            margin: 0 auto;
        }

        /* Header */

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 32px;
        }

        .header-text .eyebrow {
            color: #60a5fa;
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 2px;
            text-transform: uppercase;
            margin-bottom: 10px;
        }

        .header-text h1 {
            font-size: 30px;
            font-weight: 800;
            color: #f8fafc;
            margin-bottom: 8px;
        }

        .header-text p {
            color: #94a3b8;
            font-size: 14px;
            line-height: 1.6;
        }

        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 9px;
            padding: 11px 17px;
            background: #172338;
            border: 1px solid #263750;
            border-radius: 9px;
            color: #cbd5e1;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
            transition: 0.2s;
        }

        .back-button:hover {
            background: #22334d;
            color: #fff;
        }

        /* Form Card */

        .form-card {
            background: #101b2d;
            border: 1px solid #1e3049;
            border-radius: 16px;
            padding: 32px;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.18);
        }

        .card-heading {
            display: flex;
            align-items: center;
            gap: 14px;
            padding-bottom: 24px;
            margin-bottom: 26px;
            border-bottom: 1px solid #24344b;
        }

        .heading-icon {
            width: 46px;
            height: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(59, 130, 246, 0.13);
            border: 1px solid rgba(59, 130, 246, 0.25);
            border-radius: 12px;
            color: #60a5fa;
            font-size: 22px;
        }

        .card-heading h2 {
            font-size: 17px;
            color: #f1f5f9;
            margin-bottom: 5px;
        }

        .card-heading p {
            font-size: 12px;
            color: #94a3b8;
        }

        /* Fields */

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 24px 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 9px;
        }

        .form-group.full-width {
            grid-column: 1 / -1;
        }

        label {
            color: #cbd5e1;
            font-size: 13px;
            font-weight: 600;
        }

        .required {
            color: #f87171;
            margin-left: 3px;
        }

        input,
        select {
            width: 100%;
            height: 47px;
            padding: 0 14px;
            background: #0a1424;
            border: 1px solid #2a3b54;
            border-radius: 9px;
            color: #e2e8f0;
            font-family: inherit;
            font-size: 13px;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            color-scheme: dark;
        }

        select {
            cursor: pointer;
        }

        input:focus,
        select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }

        input::placeholder {
            color: #64748b;
        }

        select option {
            background: #101b2d;
            color: #e2e8f0;
        }

        .field-hint {
            color: #718198;
            font-size: 11px;
            line-height: 1.5;
        }

        /* Alert */

        .error-alert {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 15px 17px;
            margin-bottom: 24px;
            background: rgba(239, 68, 68, 0.09);
            border: 1px solid rgba(239, 68, 68, 0.3);
            border-radius: 10px;
            color: #fca5a5;
            font-size: 13px;
            line-height: 1.5;
        }

        .error-icon {
            font-size: 17px;
        }

        /* Actions */

        .form-actions {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 12px;
            margin-top: 32px;
            padding-top: 24px;
            border-top: 1px solid #24344b;
        }

        .cancel-button,
        .submit-button {
            min-height: 45px;
            padding: 0 20px;
            display: inline-flex;
            justify-content: center;
            align-items: center;
            gap: 9px;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            transition: 0.2s;
        }

        .cancel-button {
            background: #172338;
            border: 1px solid #2a3b54;
            color: #cbd5e1;
        }

        .cancel-button:hover {
            background: #22334d;
        }

        .submit-button {
            background: #2563eb;
            border: 1px solid #3b82f6;
            color: #fff;
        }

        .submit-button:hover {
            background: #1d4ed8;
            transform: translateY(-1px);
        }

        /* Responsive */

        @media (max-width: 600px) {
            body {
                padding: 25px 14px;
            }

            .page-header {
                flex-direction: column;
                align-items: flex-start;
            }

            .header-text h1 {
                font-size: 24px;
            }

            .form-card {
                padding: 22px 18px;
            }

            .form-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .form-group.full-width {
                grid-column: auto;
            }

            .form-actions {
                flex-direction: column-reverse;
            }

            .cancel-button,
            .submit-button {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <header class="page-header">

        <div class="header-text">
            <div class="eyebrow">Admin Dashboard / Lebenslauf</div>

            <h1>Berufserfahrung hinzufügen</h1>

            <p>
                Erstellen Sie einen neuen Eintrag für Ihren beruflichen Werdegang.
            </p>
        </div>

        <a href="cv.php" class="back-button">
            <span>←</span>
            Zurück zum Lebenslauf
        </a>

    </header>


    <main class="form-card">

        <div class="card-heading">

            <div class="heading-icon">＋</div>

            <div>
                <h2>Neue Berufserfahrung</h2>
                <p>Füllen Sie die folgenden Angaben aus.</p>
            </div>

        </div>


        <?php if ($error): ?>

            <div class="error-alert">
                <span class="error-icon">⚠</span>
                <span><?= e($error) ?></span>
            </div>

        <?php endif; ?>


        <form method="POST">

            <div class="form-grid">

                <div class="form-group">
                    <label for="employer_id">
                        Unternehmen <span class="required">*</span>
                    </label>

                    <select name="employer_id" id="employer_id" required>

                        <option value="">Unternehmen auswählen</option>

                        <?php foreach ($employers as $employer): ?>

                            <option
                                    value="<?= e($employer['id']) ?>"
                                    <?= (int)($_POST['employer_id'] ?? 0) === (int)$employer['id'] ? 'selected' : '' ?>
                            >
                                <?= e($employer['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="form-group">
                    <label for="activity_id">
                        Tätigkeit <span class="required">*</span>
                    </label>

                    <select name="activity_id" id="activity_id" required>

                        <option value="">Tätigkeit auswählen</option>

                        <?php foreach ($activities as $activity): ?>

                            <option
                                    value="<?= e($activity['id']) ?>"
                                    <?= (int)($_POST['activity_id'] ?? 0) === (int)$activity['id'] ? 'selected' : '' ?>
                            >
                                <?= e($activity['title']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="form-group full-width">
                    <label for="location_id">
                        Ort <span class="required">*</span>
                    </label>

                    <select name="location_id" id="location_id" required>

                        <option value="">Ort auswählen</option>

                        <?php foreach ($locations as $location): ?>

                            <option
                                    value="<?= e($location['id']) ?>"
                                    <?= (int)($_POST['location_id'] ?? 0) === (int)$location['id'] ? 'selected' : '' ?>
                            >
                                <?= e($location['name']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>
                </div>


                <div class="form-group">
                    <label for="start_date">
                        Beginn (Monat) <span class="required">*</span>
                    </label>

                    <input
                            type="month"
                            id="start_date"
                            name="start_date"
                            required
                            value="<?= e($_POST['start_date'] ?? '') ?>"
                    >
                </div>


                <div class="form-group">
                    <label for="end_date">Ende (Monat)</label>

                    <input
                            type="month"
                            id="end_date"
                            name="end_date"
                            value="<?= e($_POST['end_date'] ?? '') ?>"
                    >

                    <small class="field-hint">
                        Leer lassen, wenn die Tätigkeit noch läuft.
                    </small>
                </div>


                <div class="form-group full-width">
                    <label for="sort_order">Sortierung</label>

                    <input
                            type="number"
                            id="sort_order"
                            name="sort_order"
                            min="0"
                            value="<?= e($_POST['sort_order'] ?? '0') ?>"
                    >

                    <small class="field-hint">
                        Kleinere Werte werden in der Lebenslauf-Verwaltung zuerst angezeigt.
                    </small>
                </div>

            </div>


            <div class="form-actions">

                <a href="cv.php" class="cancel-button">
                    Abbrechen
                </a>

                <button type="submit" class="submit-button">
                    <span>✓</span>
                    Berufserfahrung speichern
                </button>

            </div>

        </form>

    </main>

</div>

</body>
</html>
