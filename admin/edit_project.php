<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

$error = "";

// Get project ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: projects.php");
    exit;
}

// Get current project
$stmt = $pdo->prepare("SELECT * FROM projects WHERE id = :id");
$stmt->execute([':id' => $id]);

$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    header("Location: projects.php");
    exit;
}

$imageFolder = __DIR__ . "/../images/projects/";

// Create image folder if necessary
if (!is_dir($imageFolder)) {
    mkdir($imageFolder, 0755, true);
}

// Load existing links
$stmt = $pdo->prepare("
    SELECT *
    FROM project_links
    WHERE project_id = :project_id
    ORDER BY id ASC
");
$stmt->execute([':project_id' => $id]);
$existingLinks = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Load existing images
$stmt = $pdo->prepare("
    SELECT *
    FROM project_images
    WHERE project_id = :project_id
    ORDER BY sort_order ASC, id ASC
");
$stmt->execute([':project_id' => $id]);
$existingImages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Load all contributors
$stmt = $pdo->prepare("
    SELECT *
    FROM contributors
    ORDER BY name ASC
");
$stmt->execute();
$allContributors = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Load selected contributors
$stmt = $pdo->prepare("
    SELECT contributor_id
    FROM project_contributors
    WHERE project_id = :project_id
");
$stmt->execute([':project_id' => $id]);

$selectedContributors = array_map(
        'intval',
        $stmt->fetchAll(PDO::FETCH_COLUMN)
);

// Helper function for image uploads
function uploadProjectImage(array $file, string $imageFolder): string
{
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException("Fehler beim Hochladen eines Bildes.");
    }

    if (!is_uploaded_file($file['tmp_name'])) {
        throw new RuntimeException("Ungültige Bilddatei.");
    }

    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException("Ein Bild darf maximal 5 MB groß sein.");
    }

    $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
    ];

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $fileType = $fileInfo->file($file['tmp_name']);

    if (!isset($allowedTypes[$fileType])) {
        throw new RuntimeException(
                "Nur JPG, PNG und WEBP sind erlaubt."
        );
    }

    $extension = $allowedTypes[$fileType];
    $fileName = bin2hex(random_bytes(16)) . "." . $extension;

    if (!move_uploaded_file(
            $file['tmp_name'],
            $imageFolder . $fileName
    )) {
        throw new RuntimeException(
                "Bild konnte nicht gespeichert werden."
        );
    }

    return $fileName;
}

// Form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $uploadedFiles = [];
    $oldMainImage = $project['image'];
    $image = $project['image'];

    $deleteAfterCommit = [];

    $title = trim($_POST['title'] ?? '');
    $shortDescription = trim($_POST['short_description'] ?? '');
    $detailedDescription = trim($_POST['detailed_description'] ?? '');
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $githubUrl = trim($_POST['github_url'] ?? '');

    $linkTitles = $_POST['link_title'] ?? [];
    $linkUrls = $_POST['link_url'] ?? [];

    $contributorIds = $_POST['contributors'] ?? [];
    $imagesToDelete = $_POST['delete_images'] ?? [];

    try {

        // Validate title
        if ($title === '') {
            throw new RuntimeException(
                    "Der Projekttitel ist erforderlich."
            );
        }

        // Validate dates
        if ($startDate !== '' &&
                !DateTime::createFromFormat('!Y-m-d', $startDate)) {
            throw new RuntimeException("Ungültiges Startdatum.");
        }

        if ($endDate !== '' &&
                !DateTime::createFromFormat('!Y-m-d', $endDate)) {
            throw new RuntimeException("Ungültiges Enddatum.");
        }

        if (
                $startDate !== '' &&
                $endDate !== '' &&
                $endDate < $startDate
        ) {
            throw new RuntimeException(
                    "Das Enddatum darf nicht vor dem Startdatum liegen."
            );
        }

        // Validate GitHub URL
        if (
                $githubUrl !== '' &&
                !isValidHttpUrl($githubUrl)
        ) {
            throw new RuntimeException(
                    "Bitte geben Sie eine gültige GitHub-URL ein."
            );
        }

        // Validate additional links
        if (!is_array($linkTitles) || !is_array($linkUrls)) {
            throw new RuntimeException("Ungültige Link-Daten.");
        }

        foreach ($linkTitles as $index => $linkTitle) {

            $linkTitle = trim($linkTitle);
            $linkUrl = trim($linkUrls[$index] ?? '');

            if ($linkTitle === '' && $linkUrl === '') {
                continue;
            }

            if ($linkTitle === '' || $linkUrl === '') {
                throw new RuntimeException(
                        "Bitte geben Sie für jeden Link Titel und URL ein."
                );
            }

            if (!isValidHttpUrl($linkUrl)) {
                throw new RuntimeException(
                        "Eine der eingegebenen URLs ist ungültig."
                );
            }
        }

        // Validate contributor IDs
        if (!is_array($contributorIds)) {
            throw new RuntimeException("Ungültige Mitarbeiter-Auswahl.");
        }

        $contributorIds = array_values(array_unique(array_filter(
                array_map('intval', $contributorIds),
                fn($value) => $value > 0
        )));

        if (!empty($contributorIds)) {

            $placeholders = implode(
                    ',',
                    array_fill(0, count($contributorIds), '?')
            );

            $stmt = $pdo->prepare("
                SELECT id
                FROM contributors
                WHERE id IN ($placeholders)
            ");

            $stmt->execute($contributorIds);

            $validContributorIds = array_map(
                    'intval',
                    $stmt->fetchAll(PDO::FETCH_COLUMN)
            );

            if (count($validContributorIds) !== count($contributorIds)) {
                throw new RuntimeException(
                        "Eine ausgewählte Person existiert nicht."
                );
            }
        }

        // Validate image deletion IDs
        if (!is_array($imagesToDelete)) {
            throw new RuntimeException("Ungültige Bild-Auswahl.");
        }

        $imagesToDelete = array_values(array_unique(array_filter(
                array_map('intval', $imagesToDelete),
                fn($value) => $value > 0
        )));

        // Upload new main image
        if (
                isset($_FILES['image']) &&
                $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE
        ) {
            $newImage = uploadProjectImage(
                    $_FILES['image'],
                    $imageFolder
            );

            $uploadedFiles[] = $imageFolder . $newImage;
            $image = $newImage;
        }

        // Upload additional images
        $newAdditionalImages = [];

        if (
                isset($_FILES['images']) &&
                is_array($_FILES['images']['name'])
        ) {

            foreach ($_FILES['images']['name'] as $index => $fileName) {

                if (
                        $_FILES['images']['error'][$index]
                        === UPLOAD_ERR_NO_FILE
                ) {
                    continue;
                }

                $file = [
                        'name' => $_FILES['images']['name'][$index],
                        'type' => $_FILES['images']['type'][$index],
                        'tmp_name' => $_FILES['images']['tmp_name'][$index],
                        'error' => $_FILES['images']['error'][$index],
                        'size' => $_FILES['images']['size'][$index]
                ];

                $newFileName = uploadProjectImage(
                        $file,
                        $imageFolder
                );

                $uploadedFiles[] = $imageFolder . $newFileName;

                $newAdditionalImages[] = [
                        'path' => 'images/projects/' . $newFileName,
                        'alt' => $title
                ];
            }
        }

        // Start database transaction
        $pdo->beginTransaction();

        // Update main project data
        $stmt = $pdo->prepare("
            UPDATE projects
            SET
                title = :title,
                short_description = :short_description,
                detailed_description = :detailed_description,
                pro_desc = :pro_desc,
                start_date = :start_date,
                end_date = :end_date,
                project_datum = :project_datum,
                github_url = :github_url,
                image = :image
            WHERE id = :id
        ");

        $stmt->execute([
                ':title' => $title,
                ':short_description' => $shortDescription ?: null,
                ':detailed_description' => $detailedDescription ?: null,
                ':pro_desc' => $shortDescription ?: null,
                ':start_date' => $startDate ?: null,
                ':end_date' => $endDate ?: null,
                ':project_datum' => $startDate ?: null,
                ':github_url' => $githubUrl ?: null,
                ':image' => $image,
                ':id' => $id
        ]);

        // Replace additional links
        $stmt = $pdo->prepare("
            DELETE FROM project_links
            WHERE project_id = :project_id
        ");
        $stmt->execute([':project_id' => $id]);

        $insertLink = $pdo->prepare("
            INSERT INTO project_links
                (project_id, title, url)
            VALUES
                (:project_id, :title, :url)
        ");

        foreach ($linkTitles as $index => $linkTitle) {

            $linkTitle = trim($linkTitle);
            $linkUrl = trim($linkUrls[$index] ?? '');

            if ($linkTitle === '' && $linkUrl === '') {
                continue;
            }

            $insertLink->execute([
                    ':project_id' => $id,
                    ':title' => $linkTitle,
                    ':url' => $linkUrl
            ]);
        }

        // Delete selected additional images from database
        if (!empty($imagesToDelete)) {

            $placeholders = implode(
                    ',',
                    array_fill(0, count($imagesToDelete), '?')
            );

            $stmt = $pdo->prepare("
                SELECT image_path
                FROM project_images
                WHERE project_id = ?
                AND id IN ($placeholders)
            ");

            $stmt->execute(array_merge([$id], $imagesToDelete));

            $imagesToRemove = $stmt->fetchAll(PDO::FETCH_COLUMN);

            $stmt = $pdo->prepare("
                DELETE FROM project_images
                WHERE project_id = ?
                AND id IN ($placeholders)
            ");

            $stmt->execute(array_merge([$id], $imagesToDelete));

            foreach ($imagesToRemove as $imagePath) {
                $deleteAfterCommit[] = __DIR__ . "/../" . $imagePath;
            }
        }

        // Save new additional images
        $stmt = $pdo->prepare("
            INSERT INTO project_images
                (project_id, image_path, alt_text, sort_order)
            VALUES
                (:project_id, :image_path, :alt_text, :sort_order)
        ");

        foreach ($newAdditionalImages as $index => $newImageData) {

            $stmt->execute([
                    ':project_id' => $id,
                    ':image_path' => $newImageData['path'],
                    ':alt_text' => $newImageData['alt'],
                    ':sort_order' => 100 + $index
            ]);
        }

        // Replace project contributors
        $stmt = $pdo->prepare("
            DELETE FROM project_contributors
            WHERE project_id = :project_id
        ");
        $stmt->execute([':project_id' => $id]);

        $insertContributor = $pdo->prepare("
            INSERT INTO project_contributors
                (project_id, contributor_id)
            VALUES
                (:project_id, :contributor_id)
        ");

        foreach ($contributorIds as $contributorId) {

            $insertContributor->execute([
                    ':project_id' => $id,
                    ':contributor_id' => $contributorId
            ]);
        }

        // Commit changes
        $pdo->commit();

        // Delete old main image after successful update
        if (
                $image !== $oldMainImage &&
                !empty($oldMainImage)
        ) {
            $oldPath = $imageFolder . basename($oldMainImage);

            if (is_file($oldPath)) {
                unlink($oldPath);
            }
        }

        // Delete removed additional image files
        foreach ($deleteAfterCommit as $filePath) {

            $realFolder = realpath($imageFolder);
            $realFile = realpath($filePath);

            if (
                    $realFolder !== false &&
                    $realFile !== false &&
                    str_starts_with(
                            $realFile,
                            $realFolder . DIRECTORY_SEPARATOR
                    ) &&
                    is_file($realFile)
            ) {
                unlink($realFile);
            }
        }

        header("Location: projects.php?success=updated");
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        // Remove newly uploaded files if saving failed
        foreach ($uploadedFiles as $uploadedFile) {
            if (is_file($uploadedFile)) {
                unlink($uploadedFile);
            }
        }

        $error = $e instanceof RuntimeException
                ? $e->getMessage()
                : "Das Projekt konnte nicht gespeichert werden.";
    }

    // Keep form values after an error
    $project['title'] = $title;
    $project['short_description'] = $shortDescription;
    $project['detailed_description'] = $detailedDescription;
    $project['pro_desc'] = $shortDescription;
    $project['start_date'] = $startDate;
    $project['end_date'] = $endDate;
    $project['github_url'] = $githubUrl;
}

// Values displayed in the form
$formLinks = $_POST['link_title'] ?? null;

if (!is_array($formLinks)) {
    $formLinks = array_column($existingLinks, 'title');
}

$formLinkUrls = $_POST['link_url'] ?? null;

if (!is_array($formLinkUrls)) {
    $formLinkUrls = array_column($existingLinks, 'url');
}

$formSelectedContributors = $_POST['contributors'] ?? $selectedContributors;

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Projekt bearbeiten</title>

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
            max-width: 850px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        h1, h2 {
            color: #333;
        }

        h2 {
            margin-top: 35px;
            border-bottom: 1px solid #ddd;
            padding-bottom: 10px;
        }

        label {
            display: block;
            margin-top: 18px;
            font-weight: bold;
        }

        input,
        textarea,
        select {
            width: 100%;
            padding: 12px;
            margin-top: 8px;
            border: 1px solid #ccc;
            border-radius: 5px;
        }

        textarea {
            min-height: 120px;
            resize: vertical;
        }

        select[multiple] {
            min-height: 160px;
        }

        .current-image {
            margin-top: 10px;
            max-width: 220px;
            display: block;
            border-radius: 6px;
        }

        .gallery {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }

        .gallery-item {
            border: 1px solid #ddd;
            padding: 10px;
            border-radius: 6px;
        }

        .gallery-item img {
            width: 100%;
            height: 120px;
            object-fit: cover;
            border-radius: 5px;
        }

        .gallery-item label {
            font-weight: normal;
            margin-top: 10px;
        }

        .link-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 12px;
        }

        .help {
            color: #666;
            font-size: 13px;
            margin-top: 6px;
        }

        button {
            margin-top: 25px;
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

        @media (max-width: 600px) {
            body {
                padding: 12px;
            }

            .container {
                padding: 18px;
            }

            .link-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Projekt bearbeiten</h1>

    <?php if (!empty($error)): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">

        <h2>Projektinformationen</h2>

        <label for="title">Projekttitel *</label>
        <input
                type="text"
                id="title"
                name="title"
                required
                value="<?= htmlspecialchars($project['title']) ?>"
        >

        <label for="short_description">Kurzbeschreibung</label>
        <textarea
                id="short_description"
                name="short_description"
        ><?= htmlspecialchars($project['short_description'] ?? $project['pro_desc'] ?? '') ?></textarea>

        <label for="detailed_description">Ausführliche Beschreibung</label>
        <textarea
                id="detailed_description"
                name="detailed_description"
        ><?= htmlspecialchars($project['detailed_description'] ?? '') ?></textarea>

        <label for="start_date">Beginn</label>
        <input
                type="date"
                id="start_date"
                name="start_date"
                value="<?= htmlspecialchars($project['start_date'] ?? $project['project_datum'] ?? '') ?>"
        >

        <label for="end_date">Ende</label>
        <input
                type="date"
                id="end_date"
                name="end_date"
                value="<?= htmlspecialchars($project['end_date'] ?? '') ?>"
        >

        <label for="github_url">GitHub URL</label>
        <input
                type="url"
                id="github_url"
                name="github_url"
                value="<?= htmlspecialchars($project['github_url'] ?? '') ?>"
                placeholder="https://github.com/..."
        >

        <h2>Projektbild</h2>

        <label>Aktuelles Hauptbild</label>

        <?php if (!empty($project['image'])): ?>
            <img
                    class="current-image"
                    src="../images/projects/<?= htmlspecialchars(basename($project['image'])) ?>"
                    alt="<?= htmlspecialchars($project['title']) ?>"
            >
        <?php else: ?>
            <p>Kein Bild vorhanden.</p>
        <?php endif; ?>

        <label for="image">Neues Hauptbild (optional)</label>
        <input
                type="file"
                id="image"
                name="image"
                accept=".jpg,.jpeg,.png,.webp"
        >

        <p class="help">Erlaubt: JPG, PNG, WEBP. Maximal 5 MB.</p>

        <h2>Weitere Projektbilder</h2>

        <?php if (!empty($existingImages)): ?>

            <div class="gallery">

                <?php foreach ($existingImages as $projectImage): ?>

                    <div class="gallery-item">

                        <img
                                src="../<?= htmlspecialchars($projectImage['image_path']) ?>"
                                alt="<?= htmlspecialchars($projectImage['alt_text'] ?? '') ?>"
                        >

                        <label>
                            <input
                                    type="checkbox"
                                    name="delete_images[]"
                                    value="<?= (int) $projectImage['id'] ?>"
                                    style="width:auto;"
                            >
                            Bild löschen
                        </label>

                    </div>

                <?php endforeach; ?>

            </div>

        <?php else: ?>

            <p>Keine zusätzlichen Bilder vorhanden.</p>

        <?php endif; ?>

        <label for="images">Neue Bilder hinzufügen</label>
        <input
                type="file"
                id="images"
                name="images[]"
                accept=".jpg,.jpeg,.png,.webp"
                multiple
        >

        <p class="help">
            Du kannst mehrere Bilder auswählen. Jedes Bild darf maximal 5 MB groß sein.
        </p>

        <h2>Weitere Links</h2>

        <?php
        $linkCount = max(3, count($formLinks));
        ?>

        <?php for ($i = 0; $i < $linkCount; $i++): ?>

            <div class="link-row">

                <div>
                    <label>Link-Titel</label>
                    <input
                            type="text"
                            name="link_title[]"
                            value="<?= htmlspecialchars($formLinks[$i] ?? '') ?>"
                            placeholder="z. B. Projektbeschreibung"
                    >
                </div>

                <div>
                    <label>URL</label>
                    <input
                            type="url"
                            name="link_url[]"
                            value="<?= htmlspecialchars($formLinkUrls[$i] ?? '') ?>"
                            placeholder="https://example.com"
                    >
                </div>

            </div>

        <?php endfor; ?>

        <h2>Mitarbeiter / Mitwirkende</h2>

        <label for="contributors">
            Mitarbeiter auswählen
        </label>

        <select
                id="contributors"
                name="contributors[]"
                multiple
        >

            <?php foreach ($allContributors as $contributor): ?>

                <option
                        value="<?= (int) $contributor['id'] ?>"
                        <?= in_array(
                                (int) $contributor['id'],
                                array_map('intval', $formSelectedContributors),
                                true
                        ) ? 'selected' : '' ?>
                >
                    <?= htmlspecialchars($contributor['name']) ?>
                    <?php if (!empty($contributor['role'])): ?>
                        (<?= htmlspecialchars($contributor['role']) ?>)
                    <?php endif; ?>
                </option>

            <?php endforeach; ?>

        </select>

        <p class="help">
            Halte die Strg-Taste gedrückt, um mehrere Mitarbeiter auszuwählen.
        </p>

        <button type="submit">
            Änderungen speichern
        </button>

    </form>

    <a class="back" href="projects.php">
        ← Zurück zu Projekte
    </a>

</div>

</body>
</html>
