<?php

session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

// Get project ID
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    header("Location: projects.php");
    exit;
}

// Get project information
$stmt = $pdo->prepare("
    SELECT *
    FROM projects
    WHERE id = :id
");

$stmt->execute([':id' => $id]);

$project = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$project) {
    header("Location: projects.php");
    exit;
}

$error = "";

// Delete project after confirmation
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    try {

        // Get additional project images
        $stmt = $pdo->prepare("
            SELECT image_path
            FROM project_images
            WHERE project_id = :project_id
        ");

        $stmt->execute([':project_id' => $id]);

        $additionalImages = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Start transaction
        $pdo->beginTransaction();

        // Delete additional image records
        $stmt = $pdo->prepare("
            DELETE FROM project_images
            WHERE project_id = :project_id
        ");

        $stmt->execute([':project_id' => $id]);

        // Delete project links
        $stmt = $pdo->prepare("
            DELETE FROM project_links
            WHERE project_id = :project_id
        ");

        $stmt->execute([':project_id' => $id]);

        // Delete project-contributor relationships
        $stmt = $pdo->prepare("
            DELETE FROM project_contributors
            WHERE project_id = :project_id
        ");

        $stmt->execute([':project_id' => $id]);

        // Delete project itself
        $stmt = $pdo->prepare("
            DELETE FROM projects
            WHERE id = :id
        ");

        $stmt->execute([':id' => $id]);

        // Commit database changes
        $pdo->commit();

        // Delete main project image
        $imageFolder = realpath(__DIR__ . "/../images/projects/");

        if (
                !empty($project['image']) &&
                $imageFolder !== false
        ) {

            $mainImage = realpath(
                    $imageFolder . DIRECTORY_SEPARATOR .
                    basename($project['image'])
            );

            if (
                    $mainImage !== false &&
                    is_file($mainImage) &&
                    str_starts_with(
                            $mainImage,
                            $imageFolder . DIRECTORY_SEPARATOR
                    )
            ) {
                unlink($mainImage);
            }
        }

        // Delete additional image files
        if ($imageFolder !== false) {

            foreach ($additionalImages as $imagePath) {

                $fullPath = realpath(
                        __DIR__ . "/../" . $imagePath
                );

                if (
                        $fullPath !== false &&
                        is_file($fullPath) &&
                        str_starts_with(
                                $fullPath,
                                $imageFolder . DIRECTORY_SEPARATOR
                        )
                ) {
                    unlink($fullPath);
                }
            }
        }

        header("Location: projects.php?success=deleted");
        exit;

    } catch (Throwable $e) {

        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = "Das Projekt konnte nicht gelöscht werden.";
    }
}

?>

<!DOCTYPE html>
<html lang="de">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Projekt löschen</title>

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
            max-width: 550px;
            margin: 80px auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        }

        h1 {
            color: #b91c1c;
        }

        p {
            color: #444;
            line-height: 1.6;
        }

        .buttons {
            margin-top: 25px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 12px;
        }

        button, .cancel {
            padding: 12px 22px;
            border: none;
            border-radius: 5px;
            font-size: 15px;
            cursor: pointer;
            text-decoration: none;
        }

        button {
            background: #dc2626;
            color: white;
        }

        button:hover {
            background: #b91c1c;
        }

        .cancel {
            background: #e5e7eb;
            color: #333;
        }

        .cancel:hover {
            background: #d1d5db;
        }

        img {
            max-width: 180px;
            margin-top: 15px;
            border-radius: 6px;
        }

        .error {
            background: #fee2e2;
            color: #991b1b;
            padding: 12px;
            border-radius: 5px;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Projekt löschen?</h1>

    <?php if ($error !== ''): ?>
        <p class="error">
            <?= htmlspecialchars($error) ?>
        </p>
    <?php endif; ?>

    <p>
        Möchtest du dieses Projekt wirklich löschen?
    </p>

    <h3>
        <?= htmlspecialchars($project['title']) ?>
    </h3>

    <?php if (!empty($project['image'])): ?>

        <img
                src="../images/projects/<?= htmlspecialchars(basename($project['image'])) ?>"
                alt="<?= htmlspecialchars($project['title']) ?>"
        >

    <?php endif; ?>

    <p>
        Alle Projektbilder, Links und Mitarbeiter-Zuordnungen
        werden ebenfalls gelöscht.
    </p>

    <p>
        Diese Aktion kann nicht rückgängig gemacht werden.
    </p>

    <div class="buttons">

        <form method="POST">

            <button type="submit">
                Ja, löschen
            </button>

        </form>

        <a href="projects.php" class="cancel">
            Abbrechen
        </a>

    </div>

</div>

</body>
</html>
