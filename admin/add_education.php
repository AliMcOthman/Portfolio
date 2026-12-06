<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";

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

        $sql = "INSERT INTO education (
                    institution,
                    degree,
                    field_of_study,
                    start_date,
                    end_date,
                    description,
                    sort_order
                ) VALUES (
                    :institution,
                    :degree,
                    :field_of_study,
                    :start_date,
                    :end_date,
                    :description,
                    :sort_order
                )";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
                ':institution' => $institution,
                ':degree' => $degree ?: null,
                ':field_of_study' => $fieldOfStudy ?: null,
                ':start_date' => $startDate,
                ':end_date' => $endDate,
                ':description' => $description ?: null,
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

    <title>Ausbildung hinzufügen | Admin</title>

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

        .eyebrow {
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

        /* Form Fields */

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

        .full-width {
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
        textarea {
            width: 100%;
            padding: 13px 14px;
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

        input {
            height: 47px;
        }

        textarea {
            min-height: 130px;
            resize: vertical;
            line-height: 1.7;
        }

        input:focus,
        textarea:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }

        input::placeholder,
        textarea::placeholder {
            color: #64748b;
        }

        .field-hint {
            color: #718198;
            font-size: 11px;
            line-height: 1.5;
        }

        /* Error */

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

        /* Buttons */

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

            .full-width {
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

            <h1>Ausbildung hinzufügen</h1>

            <p>
                Fügen Sie einen neuen Bildungsabschluss zu Ihrem Lebenslauf hinzu.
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
                <h2>Neue Ausbildung</h2>
                <p>Tragen Sie Ihre Ausbildungsdaten ein.</p>
            </div>

        </div>


        <?php if ($error): ?>

            <div class="error-alert">
                <span>⚠</span>
                <span><?= e($error) ?></span>
            </div>

        <?php endif; ?>


        <form method="POST">

            <div class="form-grid">

                <div class="form-group full-width">
                    <label for="institution">
                        Institution <span class="required">*</span>
                    </label>

                    <input
                            type="text"
                            id="institution"
                            name="institution"
                            required
                            placeholder="z. B. Universität ..."
                            value="<?= e($_POST['institution'] ?? '') ?>"
                    >
                </div>


                <div class="form-group">
                    <label for="degree">Abschluss</label>

                    <input
                            type="text"
                            id="degree"
                            name="degree"
                            placeholder="z. B. Bachelor of Science"
                            value="<?= e($_POST['degree'] ?? '') ?>"
                    >
                </div>


                <div class="form-group">
                    <label for="field_of_study">Fachrichtung</label>

                    <input
                            type="text"
                            id="field_of_study"
                            name="field_of_study"
                            placeholder="z. B. Computer Systems Engineering"
                            value="<?= e($_POST['field_of_study'] ?? '') ?>"
                    >
                </div>


                <div class="form-group">
                    <label for="start_date">Startdatum</label>

                    <input
                            type="date"
                            id="start_date"
                            name="start_date"
                            value="<?= e($_POST['start_date'] ?? '') ?>"
                    >
                </div>


                <div class="form-group">
                    <label for="end_date">Enddatum</label>

                    <input
                            type="date"
                            id="end_date"
                            name="end_date"
                            value="<?= e($_POST['end_date'] ?? '') ?>"
                    >

                    <small class="field-hint">
                        Leer lassen, wenn die Ausbildung noch läuft.
                    </small>
                </div>


                <div class="form-group full-width">
                    <label for="description">Beschreibung</label>

                    <textarea
                            id="description"
                            name="description"
                            placeholder="Weitere Informationen über Ihre Ausbildung ..."
                    ><?= e($_POST['description'] ?? '') ?></textarea>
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
                    Ausbildung speichern
                </button>

            </div>

        </form>

    </main>

</div>

</body>
</html>
