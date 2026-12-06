<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";

// Contributors für die Auswahlliste laden
$contributorStmt = $pdo->query("
    SELECT id, name, role
    FROM contributors
    ORDER BY name ASC
");

$contributors = $contributorStmt->fetchAll(PDO::FETCH_ASSOC);


// Upload-Funktion
function uploadProjectImage($file, $folder)
{
    if ($file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Fehler beim Hochladen eines Bildes.");
    }

    $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp'
    ];

    $fileType = mime_content_type($file['tmp_name']);

    if (!isset($allowedTypes[$fileType])) {
        throw new Exception("Nur JPG, PNG und WEBP sind erlaubt.");
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new Exception("Jedes Bild darf maximal 5 MB groß sein.");
    }

    if (!is_dir($folder)) {
        mkdir($folder, 0755, true);
    }

    $extension = $allowedTypes[$fileType];
    $fileName = bin2hex(random_bytes(16)) . "." . $extension;

    if (!move_uploaded_file(
            $file['tmp_name'],
            $folder . $fileName
    )) {
        throw new Exception("Bild konnte nicht gespeichert werden.");
    }

    return $fileName;
}


// Form bearbeiten
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $title = trim($_POST['title'] ?? '');
    $shortDescription = trim($_POST['short_description'] ?? '');
    $detailedDescription = trim($_POST['detailed_description'] ?? '');

    $startDate = $_POST['start_date'] ?? null;
    $endDate = $_POST['end_date'] ?? null;

    $githubUrl = trim($_POST['github_url'] ?? '');

    $linkTitles = $_POST['link_titles'] ?? [];
    $linkUrls = $_POST['link_urls'] ?? [];

    $selectedContributors = $_POST['contributors'] ?? [];

    $uploadedFiles = [];

    try {

        if ($title === '') {
            throw new Exception("Bitte geben Sie einen Projekttitel ein.");
        }

        // Datumsprüfung
        $startDate = $startDate ?: null;
        $endDate = $endDate ?: null;

        if ($startDate && !DateTime::createFromFormat('Y-m-d', $startDate)) {
            throw new Exception("Ungültiges Startdatum.");
        }

        if ($endDate && !DateTime::createFromFormat('Y-m-d', $endDate)) {
            throw new Exception("Ungültiges Enddatum.");
        }

        if ($startDate && $endDate && $endDate < $startDate) {
            throw new Exception("Das Enddatum darf nicht vor dem Startdatum liegen.");
        }

        // GitHub URL prüfen
        if ($githubUrl !== '' && !isValidHttpUrl($githubUrl)) {
            throw new Exception("Bitte geben Sie eine gültige GitHub-URL ein.");
        }

        // Links prüfen
        foreach ($linkTitles as $index => $linkTitle) {

            $linkTitle = trim($linkTitle);
            $linkUrl = trim($linkUrls[$index] ?? '');

            if ($linkTitle === '' && $linkUrl === '') {
                continue;
            }

            if ($linkTitle === '' || !isValidHttpUrl($linkUrl)) {
                throw new Exception("Bitte prüfen Sie die Projektreferenzen.");
            }
        }

        $imageFolder = __DIR__ . "/../images/projects/";

        // Hauptbild hochladen
        $mainImage = null;

        if (isset($_FILES['image'])) {
            $mainImage = uploadProjectImage($_FILES['image'], $imageFolder);

            if ($mainImage !== null) {
                $uploadedFiles[] = $mainImage;
            }
        }

        // Zusätzliche Bilder hochladen
        $galleryImages = [];

        if (isset($_FILES['images'])) {

            foreach ($_FILES['images']['name'] as $index => $name) {

                if ($_FILES['images']['error'][$index] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                $file = [
                        'name' => $_FILES['images']['name'][$index],
                        'type' => $_FILES['images']['type'][$index],
                        'tmp_name' => $_FILES['images']['tmp_name'][$index],
                        'error' => $_FILES['images']['error'][$index],
                        'size' => $_FILES['images']['size'][$index]
                ];

                $fileName = uploadProjectImage($file, $imageFolder);

                if ($fileName !== null) {
                    $galleryImages[] = $fileName;
                    $uploadedFiles[] = $fileName;
                }
            }
        }

        // Contributor-IDs prüfen
        $selectedContributors = array_values(
                array_unique(
                        array_filter(
                                array_map('intval', $selectedContributors),
                                fn($id) => $id > 0
                        )
                )
        );

        if (!empty($selectedContributors)) {

            $placeholders = implode(',', array_fill(0, count($selectedContributors), '?'));

            $checkStmt = $pdo->prepare("
                SELECT id
                FROM contributors
                WHERE id IN ($placeholders)
            ");

            $checkStmt->execute($selectedContributors);

            if ($checkStmt->rowCount() !== count($selectedContributors)) {
                throw new Exception("Ungültige Auswahl bei den Mitwirkenden.");
            }
        }


        // Projekt und zugehörige Daten speichern
        $pdo->beginTransaction();

        $sql = "
            INSERT INTO projects (
                title,
                pro_desc,
                short_description,
                detailed_description,
                project_datum,
                start_date,
                end_date,
                github_url,
                image
            ) VALUES (
                :title,
                :pro_desc,
                :short_description,
                :detailed_description,
                :project_datum,
                :start_date,
                :end_date,
                :github_url,
                :image
            )
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
                ':title' => $title,
                ':pro_desc' => $shortDescription ?: null,
                ':short_description' => $shortDescription ?: null,
                ':detailed_description' => $detailedDescription ?: null,
                ':project_datum' => $startDate ?: null,
                ':start_date' => $startDate,
                ':end_date' => $endDate,
                ':github_url' => $githubUrl ?: null,
                ':image' => $mainImage
        ]);

        $projectId = (int)$pdo->lastInsertId();


        // Projektlinks speichern
        $linkStmt = $pdo->prepare("
            INSERT INTO project_links (
                project_id,
                title,
                url
            ) VALUES (
                :project_id,
                :title,
                :url
            )
        ");

        foreach ($linkTitles as $index => $linkTitle) {

            $linkTitle = trim($linkTitle);
            $linkUrl = trim($linkUrls[$index] ?? '');

            if ($linkTitle === '' && $linkUrl === '') {
                continue;
            }

            $linkStmt->execute([
                    ':project_id' => $projectId,
                    ':title' => $linkTitle,
                    ':url' => $linkUrl
            ]);
        }


        // Zusätzliche Bilder speichern
        $imageStmt = $pdo->prepare("
            INSERT INTO project_images (
                project_id,
                image_path,
                sort_order
            ) VALUES (
                :project_id,
                :image_path,
                :sort_order
            )
        ");

        foreach ($galleryImages as $index => $fileName) {

            $imageStmt->execute([
                    ':project_id' => $projectId,
                    ':image_path' => 'images/projects/' . $fileName,
                    ':sort_order' => $index
            ]);
        }


        // Contributors mit dem Projekt verbinden
        $contributorInsert = $pdo->prepare("
            INSERT INTO project_contributors (
                project_id,
                contributor_id
            ) VALUES (
                :project_id,
                :contributor_id
            )
        ");

        foreach ($selectedContributors as $contributorId) {

            $contributorInsert->execute([
                    ':project_id' => $projectId,
                    ':contributor_id' => $contributorId
            ]);
        }


        $pdo->commit();

        header("Location: projects.php?success=added");
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Hochgeladene Dateien bei einem Fehler entfernen
        foreach ($uploadedFiles as $fileName) {

            $filePath = __DIR__ . "/../images/projects/" . $fileName;

            if (is_file($filePath)) {
                unlink($filePath);
            }
        }

        $error = $e->getMessage();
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

    <title>Neues Projekt hinzufügen | Admin</title>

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
            max-width: 900px;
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
            flex-shrink: 0;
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

        /* Sections */

        .form-section {
            margin-bottom: 30px;
        }

        .section-heading {
            display: flex;
            align-items: center;
            gap: 10px;
            padding-bottom: 14px;
            margin-bottom: 22px;
            border-bottom: 1px solid #24344b;
        }

        .section-icon {
            width: 32px;
            height: 32px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(59, 130, 246, 0.12);
            border-radius: 8px;
            color: #60a5fa;
            font-size: 15px;
        }

        .section-heading h3 {
            font-size: 15px;
            font-weight: 700;
            color: #f1f5f9;
        }

        .section-heading p {
            color: #718198;
            font-size: 11px;
            margin-top: 4px;
        }

        /* Fields */

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 22px 20px;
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
        textarea,
        select {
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
        }

        input {
            height: 47px;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
            line-height: 1.6;
        }

        select {
            cursor: pointer;
        }

        input:focus,
        textarea:focus,
        select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.12);
        }

        input::placeholder,
        textarea::placeholder {
            color: #64748b;
        }

        select option {
            background: #101b2d;
            color: #e2e8f0;
            padding: 8px;
        }

        .field-hint {
            color: #718198;
            font-size: 11px;
            line-height: 1.6;
        }

        /* File Inputs */

        input[type="file"] {
            height: auto;
            min-height: 47px;
            padding: 9px;
            cursor: pointer;
            color: #94a3b8;
        }

        input[type="file"]::file-selector-button {
            padding: 8px 13px;
            margin-right: 12px;
            background: #172338;
            border: 1px solid #2a3b54;
            border-radius: 7px;
            color: #cbd5e1;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        input[type="file"]::file-selector-button:hover {
            background: #22334d;
        }

        /* Links */

        .links-container {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .link-row {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 2fr) auto;
            gap: 12px;
            align-items: center;
        }

        .link-row input {
            min-width: 0;
        }

        .remove-link-button {
            width: 42px;
            height: 47px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: rgba(239, 68, 68, 0.09);
            border: 1px solid rgba(239, 68, 68, 0.25);
            border-radius: 9px;
            color: #fca5a5;
            font-size: 18px;
            cursor: pointer;
            transition: 0.2s;
        }

        .remove-link-button:hover {
            background: rgba(239, 68, 68, 0.18);
        }

        .add-link-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            min-height: 40px;
            padding: 0 14px;
            margin-top: 14px;
            background: #172338;
            border: 1px solid #2a3b54;
            border-radius: 8px;
            color: #cbd5e1;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
        }

        .add-link-button:hover {
            background: #22334d;
            color: #fff;
        }

        /* Contributors */

        .contributors-select {
            min-height: 150px;
            padding: 10px;
        }

        .contributors-select option {
            padding: 9px;
            border-radius: 5px;
        }

        .empty-message {
            padding: 13px 15px;
            margin-top: 12px;
            background: rgba(59, 130, 246, 0.07);
            border: 1px solid rgba(59, 130, 246, 0.18);
            border-radius: 9px;
            color: #93c5fd;
            font-size: 12px;
        }

        /* Alert */

        .error-alert {
            display: flex;
            align-items: flex-start;
            gap: 11px;
            padding: 15px 17px;
            margin-bottom: 25px;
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

        @media (max-width: 650px) {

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

            .link-row {
                grid-template-columns: 1fr;
                gap: 8px;
                padding: 12px;
                background: #0a1424;
                border: 1px solid #263750;
                border-radius: 9px;
            }

            .link-row input {
                background: #101b2d;
            }

            .remove-link-button {
                width: 100%;
                height: 38px;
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

            <div class="eyebrow">Admin Dashboard / Projekte</div>

            <h1>Neues Projekt hinzufügen</h1>

            <p>
                Erstellen Sie ein neues Projekt und ergänzen Sie alle wichtigen Informationen.
            </p>

        </div>

        <a href="projects.php" class="back-button">
            <span>←</span>
            Zurück zu Projekten
        </a>

    </header>


    <main class="form-card">

        <div class="card-heading">

            <div class="heading-icon">＋</div>

            <div>
                <h2>Neues Projekt</h2>
                <p>Füllen Sie die folgenden Angaben aus.</p>
            </div>

        </div>


        <?php if (!empty($error)): ?>

            <div class="error-alert">
                <span class="error-icon">⚠</span>
                <span><?= e($error) ?></span>
            </div>

        <?php endif; ?>


        <form method="POST" enctype="multipart/form-data">

            <!-- Projektinformationen -->

            <section class="form-section">

                <div class="section-heading">

                    <div class="section-icon">▤</div>

                    <div>
                        <h3>Projektinformationen</h3>
                        <p>Grundlegende Informationen über das Projekt</p>
                    </div>

                </div>


                <div class="form-grid">

                    <div class="form-group full-width">

                        <label for="title">
                            Projekttitel <span class="required">*</span>
                        </label>

                        <input
                                type="text"
                                id="title"
                                name="title"
                                placeholder="Projekttitel eingeben"
                                required
                                value="<?= e($_POST['title'] ?? '') ?>"
                        >

                    </div>


                    <div class="form-group full-width">

                        <label for="short_description">
                            Kurzbeschreibung
                        </label>

                        <textarea
                                id="short_description"
                                name="short_description"
                                placeholder="Kurze Beschreibung des Projekts..."
                        ><?= e($_POST['short_description'] ?? '') ?></textarea>

                        <small class="field-hint">
                            Diese Beschreibung kann auf der Projektübersicht angezeigt werden.
                        </small>

                    </div>


                    <div class="form-group full-width">

                        <label for="detailed_description">
                            Ausführliche Beschreibung
                        </label>

                        <textarea
                                id="detailed_description"
                                name="detailed_description"
                                placeholder="Beschreiben Sie das Projekt ausführlich..."
                                style="min-height: 180px;"
                        ><?= e($_POST['detailed_description'] ?? '') ?></textarea>

                        <small class="field-hint">
                            Hier können Sie Funktionen, Technologien und weitere Projektdetails beschreiben.
                        </small>

                    </div>

                </div>

            </section>


            <!-- Zeitraum -->

            <section class="form-section">

                <div class="section-heading">

                    <div class="section-icon">◷</div>

                    <div>
                        <h3>Projektzeitraum</h3>
                        <p>Beginn und Ende des Projekts</p>
                    </div>

                </div>


                <div class="form-grid">

                    <div class="form-group">

                        <label for="start_date">
                            Startdatum
                        </label>

                        <input
                                type="date"
                                id="start_date"
                                name="start_date"
                                value="<?= e($_POST['start_date'] ?? '') ?>"
                        >

                    </div>


                    <div class="form-group">

                        <label for="end_date">
                            Enddatum
                        </label>

                        <input
                                type="date"
                                id="end_date"
                                name="end_date"
                                value="<?= e($_POST['end_date'] ?? '') ?>"
                        >

                        <small class="field-hint">
                            Leer lassen, wenn das Projekt noch läuft.
                        </small>

                    </div>

                </div>

            </section>


            <!-- Links -->

            <section class="form-section">

                <div class="section-heading">

                    <div class="section-icon">↗</div>

                    <div>
                        <h3>Projektlinks</h3>
                        <p>GitHub und weitere Projektverweise</p>
                    </div>

                </div>


                <div class="form-grid">

                    <div class="form-group full-width">

                        <label for="github_url">
                            GitHub URL
                        </label>

                        <input
                                type="url"
                                id="github_url"
                                name="github_url"
                                placeholder="https://github.com/username/project"
                                value="<?= e($_POST['github_url'] ?? '') ?>"
                        >

                    </div>


                    <div class="form-group full-width">

                        <label>Weitere Links</label>

                        <div id="links-container" class="links-container">

                            <?php
                            $oldLinkTitles = $_POST['link_titles'] ?? [];
                            $oldLinkUrls = $_POST['link_urls'] ?? [];

                            $linkCount = max(
                                    1,
                                    count($oldLinkTitles),
                                    count($oldLinkUrls)
                            );
                            ?>

                            <?php for ($i = 0; $i < $linkCount; $i++): ?>

                                <div class="link-row">

                                    <input
                                            type="text"
                                            name="link_titles[]"
                                            placeholder="Linktitel, z. B. Live Demo"
                                            value="<?= e($oldLinkTitles[$i] ?? '') ?>"
                                    >

                                    <input
                                            type="url"
                                            name="link_urls[]"
                                            placeholder="https://example.com"
                                            value="<?= e($oldLinkUrls[$i] ?? '') ?>"
                                    >

                                    <button
                                            type="button"
                                            class="remove-link-button"
                                            onclick="removeLinkRow(this)"
                                            title="Link entfernen"
                                    >
                                        ×
                                    </button>

                                </div>

                            <?php endfor; ?>

                        </div>


                        <button
                                type="button"
                                class="add-link-button"
                                onclick="addLinkRow()"
                        >
                            <span>＋</span>
                            Weiteren Link hinzufügen
                        </button>

                        <small class="field-hint">
                            Sie können mehrere externe Links zum Projekt hinzufügen.
                        </small>

                    </div>

                </div>

            </section>


            <!-- Bilder -->

            <section class="form-section">

                <div class="section-heading">

                    <div class="section-icon">▧</div>

                    <div>
                        <h3>Projektbilder</h3>
                        <p>Hauptbild und zusätzliche Bildergalerie</p>
                    </div>

                </div>


                <div class="form-grid">

                    <div class="form-group full-width">

                        <label for="image">
                            Hauptbild des Projekts
                        </label>

                        <input
                                type="file"
                                id="image"
                                name="image"
                                accept=".jpg,.jpeg,.png,.webp"
                        >

                        <small class="field-hint">
                            Dieses Bild wird auf der Projektkarte angezeigt.
                            Erlaubt: JPG, PNG, WEBP. Maximal 5 MB.
                        </small>

                    </div>


                    <div class="form-group full-width">

                        <label for="images">
                            Weitere Projektbilder
                        </label>

                        <input
                                type="file"
                                id="images"
                                name="images[]"
                                accept=".jpg,.jpeg,.png,.webp"
                                multiple
                        >

                        <small class="field-hint">
                            Sie können mehrere Bilder gleichzeitig auswählen.
                            Jedes Bild darf maximal 5 MB groß sein.
                        </small>

                    </div>

                </div>

            </section>


            <!-- Contributors -->

            <section class="form-section">

                <div class="section-heading">

                    <div class="section-icon">♙</div>

                    <div>
                        <h3>Mitarbeiter / Mitwirkende</h3>
                        <p>Personen auswählen, die am Projekt beteiligt waren</p>
                    </div>

                </div>


                <div class="form-grid">

                    <div class="form-group full-width">

                        <label for="contributors">
                            Mitwirkende auswählen
                        </label>

                        <select
                                name="contributors[]"
                                id="contributors"
                                class="contributors-select"
                                multiple
                        >

                            <?php foreach ($contributors as $contributor): ?>

                                <option
                                        value="<?= (int)$contributor['id'] ?>"
                                        <?= in_array(
                                                (int)$contributor['id'],
                                                array_map('intval', $_POST['contributors'] ?? [])
                                        ) ? 'selected' : '' ?>
                                >
                                    <?= e($contributor['name']) ?>

                                    <?php if (!empty($contributor['role'])): ?>
                                        (<?= e($contributor['role']) ?>)
                                    <?php endif; ?>

                                </option>

                            <?php endforeach; ?>

                        </select>


                        <small class="field-hint">
                            Halten Sie STRG gedrückt, um mehrere Personen auszuwählen.
                        </small>


                        <?php if (empty($contributors)): ?>

                            <div class="empty-message">
                                Es sind noch keine Mitwirkenden vorhanden.
                                Sie können diese zuerst über die Mitarbeiterverwaltung hinzufügen.
                            </div>

                        <?php endif; ?>

                    </div>

                </div>

            </section>


            <!-- Actions -->

            <div class="form-actions">

                <a href="projects.php" class="cancel-button">
                    Abbrechen
                </a>

                <button type="submit" class="submit-button">
                    <span>✓</span>
                    Projekt speichern
                </button>

            </div>

        </form>

    </main>

</div>


<script>

    function addLinkRow() {

        const container = document.getElementById('links-container');

        const row = document.createElement('div');

        row.className = 'link-row';

        row.innerHTML = `
            <input
                type="text"
                name="link_titles[]"
                placeholder="Linktitel, z. B. Live Demo"
            >

            <input
                type="url"
                name="link_urls[]"
                placeholder="https://example.com"
            >

            <button
                type="button"
                class="remove-link-button"
                onclick="removeLinkRow(this)"
                title="Link entfernen"
            >
                ×
            </button>
        `;

        container.appendChild(row);
    }


    function removeLinkRow(button) {

        const container = document.getElementById('links-container');
        const rows = container.querySelectorAll('.link-row');

        if (rows.length > 1) {
            button.closest('.link-row').remove();
        } else {
            const inputs = button.closest('.link-row').querySelectorAll('input');
            inputs.forEach(input => input.value = '');
        }
    }

</script>

</body>
</html>
